<?php

declare(strict_types=1);

namespace Vanadi\Etims\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Move;
use Vanadi\Etims\Enums\SubmissionStatus;

class EtimsSubmission extends Model
{
    protected $fillable = [
        'company_id',
        'move_id',
        'status',
        'invc_no',
        'attempts',
        'next_attempt_at',
        'last_error',
        'request_payload',
        'response_payload',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'invc_no' => 'integer',
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'request_payload' => 'array',
            'response_payload' => 'array',
        ];
    }

    public function getTable(): string
    {
        return config('vanadi-account.table_prefix', 'vanadi_').'etims_submissions';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function move(): BelongsTo
    {
        return $this->belongsTo(Move::class);
    }
}
