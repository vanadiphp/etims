<?php

declare(strict_types=1);

namespace Vanadi\Etims\Clients;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Vanadi\Etims\Support\DeviceInitResult;
use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\FiscalResult;
use Vanadi\Etims\Support\OscuCredentials;
use Vanadi\Etims\Support\OscuSalesRequestBuilder;

final class LiveEtimsClient implements EtimsClient
{
    public function __construct(
        private readonly OscuSalesRequestBuilder $builder = new OscuSalesRequestBuilder,
    ) {}

    public function submitSale(FiscalPayload $payload, OscuCredentials $credentials): FiscalResult
    {
        if ($credentials->cmcKey === '') {
            return FiscalResult::fail('Company cmcKey is missing. Run device init first.');
        }

        $body = $this->builder->build($payload, $credentials);
        $response = $this->http()
            ->withHeaders([
                'tin' => $credentials->tin,
                'bhfId' => $credentials->bhfId,
                'cmcKey' => $credentials->cmcKey,
            ])
            ->post($this->url('saveTrnsSalesOsdc'), $body);

        $raw = $response->json() ?? ['http_status' => $response->status(), 'body' => $response->body()];

        if (! $response->successful()) {
            return FiscalResult::fail('OSCU HTTP '.$response->status(), is_array($raw) ? $raw : []);
        }

        $resultCd = (string) ($raw['resultCd'] ?? '');
        if ($resultCd !== '000') {
            return FiscalResult::fail(
                (string) ($raw['resultMsg'] ?? 'OSCU rejected sale'),
                is_array($raw) ? $raw : [],
            );
        }

        $data = is_array($raw['data'] ?? null) ? $raw['data'] : [];
        $curRcpt = (string) ($data['curRcptNo'] ?? '');
        $sign = (string) ($data['rcptSign'] ?? '');
        $internal = (string) ($data['intrlData'] ?? '');
        $sdcId = $credentials->sdcId ?: 'CU';
        $cu = $sdcId.'/'.$curRcpt;
        $qr = $this->qrUrl($credentials->tin, $credentials->bhfId, $sign);

        return FiscalResult::ok($cu, $curRcpt, $sign, $internal, $qr, is_array($raw) ? $raw : []);
    }

    public function initializeDevice(string $tin, string $bhfId, string $deviceSerial): DeviceInitResult
    {
        $response = $this->http()->post($this->url('selectInitOsdcInfo'), [
            'tin' => $tin,
            'bhfId' => $bhfId,
            'dvcSrlNo' => $deviceSerial,
        ]);

        $raw = $response->json() ?? ['http_status' => $response->status(), 'body' => $response->body()];

        if (! $response->successful()) {
            return DeviceInitResult::fail('OSCU HTTP '.$response->status(), is_array($raw) ? $raw : []);
        }

        $resultCd = (string) ($raw['resultCd'] ?? '');
        if ($resultCd !== '000') {
            return DeviceInitResult::fail(
                (string) ($raw['resultMsg'] ?? 'Device init failed'),
                is_array($raw) ? $raw : [],
            );
        }

        $info = is_array($raw['data']['info'] ?? null) ? $raw['data']['info'] : [];
        $cmcKey = (string) ($info['cmcKey'] ?? '');
        if ($cmcKey === '') {
            return DeviceInitResult::fail('Init succeeded but cmcKey missing', is_array($raw) ? $raw : []);
        }

        return DeviceInitResult::ok(
            cmcKey: $cmcKey,
            sdcId: isset($info['sdcId']) ? (string) $info['sdcId'] : (isset($info['sdicId']) ? (string) $info['sdicId'] : null),
            mrcNo: isset($info['mrcNo']) ? (string) $info['mrcNo'] : null,
            tradeName: isset($info['taxprNm']) ? (string) $info['taxprNm'] : (isset($info['tradeNm']) ? (string) $info['tradeNm'] : null),
            branchName: isset($info['bhfNm']) ? (string) $info['bhfNm'] : null,
            raw: is_array($raw) ? $raw : [],
        );
    }

    public function saveItem(array $item, OscuCredentials $credentials): array
    {
        $body = array_merge([
            'tin' => $credentials->tin,
            'bhfId' => $credentials->bhfId,
        ], $item);

        return $this->postAuthenticated('saveItem', $credentials, $body, static function (array $raw): array {
            return ['successful' => true, 'raw' => $raw];
        });
    }

    public function selectItemClassifications(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
    {
        return $this->postAuthenticated('selectItemClsList', $credentials, [
            'tin' => $credentials->tin,
            'bhfId' => $credentials->bhfId,
            'lastReqDt' => $lastReqDt,
        ], static function (array $raw): array {
            $list = is_array($raw['data']['itemClsList'] ?? null) ? $raw['data']['itemClsList'] : [];

            return ['successful' => true, 'items' => array_values($list), 'raw' => $raw];
        });
    }

    public function selectPurchaseSales(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
    {
        return $this->postAuthenticated('selectTrnsPurchaseSalesList', $credentials, [
            'tin' => $credentials->tin,
            'bhfId' => $credentials->bhfId,
            'lastReqDt' => $lastReqDt,
        ], static function (array $raw): array {
            $list = is_array($raw['data']['saleList'] ?? null) ? $raw['data']['saleList'] : [];

            return ['successful' => true, 'sales' => array_values($list), 'raw' => $raw];
        });
    }

    public function selectCodeList(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
    {
        return $this->postAuthenticated('selectCodeList', $credentials, [
            'tin' => $credentials->tin,
            'bhfId' => $credentials->bhfId,
            'lastReqDt' => $lastReqDt,
        ], static function (array $raw): array {
            $list = is_array($raw['data']['clsList'] ?? null) ? $raw['data']['clsList'] : [];

            return ['successful' => true, 'classes' => array_values($list), 'raw' => $raw];
        });
    }

    public function saveBranchCustomer(array $customer, OscuCredentials $credentials): array
    {
        $body = array_merge([
            'tin' => $credentials->tin,
            'bhfId' => $credentials->bhfId,
        ], $customer);

        return $this->postAuthenticated('saveBhfCustomer', $credentials, $body, static function (array $raw): array {
            return ['successful' => true, 'raw' => $raw];
        });
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $onSuccess
     * @return array<string, mixed>
     */
    private function postAuthenticated(string $path, OscuCredentials $credentials, array $body, callable $onSuccess): array
    {
        if ($credentials->cmcKey === '') {
            return ['successful' => false, 'error' => 'cmcKey missing', 'items' => [], 'sales' => [], 'raw' => []];
        }

        $response = $this->http()
            ->withHeaders([
                'tin' => $credentials->tin,
                'bhfId' => $credentials->bhfId,
                'cmcKey' => $credentials->cmcKey,
            ])
            ->post($this->url($path), $body);

        $raw = $response->json() ?? ['http_status' => $response->status(), 'body' => $response->body()];
        if (! is_array($raw)) {
            $raw = ['body' => $raw];
        }

        if (! $response->successful()) {
            return ['successful' => false, 'error' => 'OSCU HTTP '.$response->status(), 'items' => [], 'sales' => [], 'raw' => $raw];
        }

        if ((string) ($raw['resultCd'] ?? '') !== '000') {
            return [
                'successful' => false,
                'error' => (string) ($raw['resultMsg'] ?? 'OSCU error'),
                'items' => [],
                'sales' => [],
                'raw' => $raw,
            ];
        }

        return $onSuccess($raw);
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('vanadi-etims.http.base_url'), '/'))
            ->timeout((int) config('vanadi-etims.http.timeout', 30))
            ->acceptJson()
            ->asJson();
    }

    private function url(string $path): string
    {
        return '/'.ltrim($path, '/');
    }

    private function qrUrl(string $tin, string $bhfId, string $signature): string
    {
        $base = (string) config('vanadi-etims.http.base_url');
        $host = str_contains($base, 'sbx') || str_contains($base, 'sandbox')
            ? 'etims-sbx.kra.go.ke'
            : 'etims.kra.go.ke';

        return sprintf(
            'https://%s/common/link/etims/receipt/indexEtimsReceiptData?Data=%s',
            $host,
            rawurlencode($tin.$bhfId.$signature),
        );
    }
}
