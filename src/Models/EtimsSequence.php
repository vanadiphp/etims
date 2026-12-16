<?php

declare(strict_types=1);

namespace Vanadi\Etims\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Vanadi\Account\Models\Company;

class EtimsSequence extends Model
{
    protected $fillable = [
        'company_id',
        'branch_id',
        'next_invc_no',
    ];

    public function getTable(): string
    {
        return config('vanadi-account.table_prefix', 'vanadi_').'etims_sequences';
    }

    public static function allocate(Company $company, string $branchId): int
    {
        return (int) DB::transaction(function () use ($company, $branchId): int {
            $row = static::query()->firstOrCreate(
                [
                    'company_id' => $company->id,
                    'branch_id' => $branchId,
                ],
                ['next_invc_no' => 1],
            );

            $row = static::query()->whereKey($row->id)->lockForUpdate()->firstOrFail();
            $current = (int) $row->next_invc_no;
            $row->forceFill(['next_invc_no' => $current + 1])->save();

            return $current;
        });
    }
}
