<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Move;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Enums\SubmissionStatus;
use Vanadi\Etims\Jobs\SubmitEtimsSubmissionJob;
use Vanadi\Etims\Models\EtimsSequence;
use Vanadi\Etims\Models\EtimsSubmission;
use Vanadi\Etims\Support\OscuCredentials;

/**
 * Soft-fail fiscalization: posting the move never rolls back if KRA fails.
 */
final class FiscalizeMove
{
    public function __construct(
        private readonly EtimsClient $client,
        private readonly FiscalPayloadFactory $payloads,
    ) {}

    public function queue(Move $move): ?EtimsSubmission
    {
        if (! config('vanadi-etims.enabled', true)) {
            return null;
        }

        if (! $move->isPosted()) {
            throw new RuntimeException('Only posted moves can be fiscalized.');
        }

        if (! in_array($move->move_type, [MoveType::OutInvoice, MoveType::OutRefund], true)) {
            return null;
        }

        $submission = $this->ensureSubmission($move);

        if (config('vanadi-etims.queue', true)) {
            SubmitEtimsSubmissionJob::dispatch($submission->id);
        } else {
            $this->submit($submission);
        }

        return $submission->refresh();
    }

    public function submit(EtimsSubmission $submission): EtimsSubmission
    {
        return DB::transaction(function () use ($submission): EtimsSubmission {
            $submission = EtimsSubmission::query()->whereKey($submission->id)->lockForUpdate()->firstOrFail();
            $move = Move::query()->whereKey($submission->move_id)->lockForUpdate()->firstOrFail();
            $move->load(['company', 'partner', 'lines.taxes', 'lines.product', 'reversedEntry']);

            $branch = $move->company->etims_branch_id ?: '00';
            $invcNo = $submission->invc_no ?: EtimsSequence::allocate($move->company, $branch);

            $payload = $this->payloads->fromMove($move, (int) $invcNo);
            $credentials = $this->credentialsFor($move);

            $submission->forceFill([
                'status' => SubmissionStatus::Processing,
                'invc_no' => $invcNo,
                'attempts' => $submission->attempts + 1,
                'request_payload' => [
                    'traderInvoiceNo' => $payload->traderInvoiceNo,
                    'sellerPin' => $payload->sellerPin,
                    'amountTotal' => $payload->amountTotal,
                    'items' => $payload->items,
                    'receiptType' => $payload->receiptType,
                ],
            ])->save();

            $move->forceFill([
                'etims_state' => SubmissionStatus::Processing->value,
                'etims_invc_no' => $invcNo,
            ])->save();

            try {
                $result = $this->client->submitSale($payload, $credentials);
            } catch (\Throwable $e) {
                return $this->fail($submission, $move, $e->getMessage());
            }

            if (! $result->successful) {
                return $this->fail($submission, $move, $result->error ?: 'Unknown eTIMS error', $result->raw);
            }

            $submission->forceFill([
                'status' => SubmissionStatus::Signed,
                'last_error' => null,
                'response_payload' => $result->raw,
                'next_attempt_at' => null,
            ])->save();

            $move->forceFill([
                'etims_state' => SubmissionStatus::Signed->value,
                'etims_cu_invoice_no' => $result->cuInvoiceNo,
                'etims_receipt_no' => $result->receiptNo,
                'etims_signature' => $result->signature,
                'etims_internal_data' => $result->internalData,
                'etims_qr' => $result->qrCode,
                'etims_last_error' => null,
            ])->save();

            return $submission->refresh();
        });
    }

    private function credentialsFor(Move $move): OscuCredentials
    {
        $company = $move->company;
        $tin = $company->kra_pin ?? throw new RuntimeException('Company KRA PIN is required for eTIMS.');
        $cmc = $company->etims_cmc_key
            ?: (string) config('vanadi-etims.cmc_key', '');

        return new OscuCredentials(
            tin: $tin,
            bhfId: $company->etims_branch_id ?: '00',
            cmcKey: $cmc,
            sdcId: $company->etims_sdc_id,
            deviceSerial: $company->etims_device_serial,
        );
    }

    private function ensureSubmission(Move $move): EtimsSubmission
    {
        return EtimsSubmission::query()->firstOrCreate(
            ['move_id' => $move->id],
            [
                'company_id' => $move->company_id,
                'status' => SubmissionStatus::Pending,
                'next_attempt_at' => now(),
            ],
        );
    }

    private function fail(EtimsSubmission $submission, Move $move, string $error, array $raw = []): EtimsSubmission
    {
        $submission->forceFill([
            'status' => SubmissionStatus::Failed,
            'last_error' => $error,
            'response_payload' => $raw ?: null,
            'next_attempt_at' => now()->addMinutes(min(60, 2 ** min(6, $submission->attempts))),
        ])->save();

        $move->forceFill([
            'etims_state' => SubmissionStatus::Failed->value,
            'etims_last_error' => $error,
        ])->save();

        return $submission->refresh();
    }
}
