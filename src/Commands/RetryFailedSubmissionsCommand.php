<?php

declare(strict_types=1);

namespace Vanadi\Etims\Commands;

use Illuminate\Console\Command;
use Vanadi\Etims\Enums\SubmissionStatus;
use Vanadi\Etims\Models\EtimsSubmission;
use Vanadi\Etims\Services\FiscalizeMove;

class RetryFailedSubmissionsCommand extends Command
{
    protected $signature = 'vanadi-etims:retry-failed
                            {--limit=50 : Max submissions to retry}
                            {--due : Only rows whose next_attempt_at is due}';

    protected $description = 'Retry failed or pending eTIMS outbox submissions';

    public function handle(FiscalizeMove $fiscalize): int
    {
        $query = EtimsSubmission::query()
            ->whereIn('status', [SubmissionStatus::Failed, SubmissionStatus::Pending])
            ->orderBy('id')
            ->limit((int) $this->option('limit'));

        if ($this->option('due')) {
            $query->where(function ($q): void {
                $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now());
            });
        }

        $count = 0;
        foreach ($query->get() as $submission) {
            $fiscalize->submit($submission);
            $count++;
            $this->line("Retried submission #{$submission->id} → {$submission->fresh()->status->value}");
        }

        $this->info("Retried {$count} submission(s).");

        return self::SUCCESS;
    }
}
