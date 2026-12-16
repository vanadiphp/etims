<?php

declare(strict_types=1);

namespace Vanadi\Etims\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Vanadi\Etims\Models\EtimsSubmission;
use Vanadi\Etims\Services\FiscalizeMove;

class SubmitEtimsSubmissionJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public int $submissionId) {}

    public function handle(FiscalizeMove $fiscalize): void
    {
        $submission = EtimsSubmission::query()->find($this->submissionId);
        if ($submission === null) {
            return;
        }

        $fiscalize->submit($submission);
    }
}
