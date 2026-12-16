<?php

declare(strict_types=1);

namespace Vanadi\Etims\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vanadi\Account\Models\Company;

class EtimsItemClassification extends Model
{
    protected $fillable = [
        'company_id',
        'item_cls_cd',
        'item_cls_nm',
        'item_cls_lvl',
        'tax_ty_cd',
        'use_yn',
    ];

    protected function casts(): array
    {
        return [
            'item_cls_lvl' => 'integer',
            'use_yn' => 'boolean',
        ];
    }

    public function getTable(): string
    {
        return config('vanadi-account.table_prefix', 'vanadi_').'etims_item_classifications';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
