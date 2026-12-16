<?php

declare(strict_types=1);

namespace Vanadi\Etims\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vanadi\Account\Models\Company;

class EtimsCodeList extends Model
{
    protected $fillable = [
        'company_id',
        'cd_cls',
        'cd',
        'cd_nm',
        'cd_desc',
        'srt_ord',
        'use_yn',
    ];

    protected function casts(): array
    {
        return [
            'srt_ord' => 'integer',
            'use_yn' => 'boolean',
        ];
    }

    public function getTable(): string
    {
        return config('vanadi-account.table_prefix', 'vanadi_').'etims_code_lists';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
