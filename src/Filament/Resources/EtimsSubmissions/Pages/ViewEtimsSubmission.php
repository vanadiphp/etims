<?php

declare(strict_types=1);

namespace Vanadi\Etims\Filament\Resources\EtimsSubmissions\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Vanadi\Etims\Enums\SubmissionStatus;
use Vanadi\Etims\Filament\Resources\EtimsSubmissions\EtimsSubmissionResource;
use Vanadi\Etims\Models\EtimsSubmission;
use Vanadi\Etims\Services\FiscalizeMove;

class ViewEtimsSubmission extends ViewRecord
{
    protected static string $resource = EtimsSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('retry')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn (EtimsSubmission $record): bool => in_array($record->status, [
                    SubmissionStatus::Failed,
                    SubmissionStatus::Pending,
                ], true))
                ->action(function (EtimsSubmission $record): void {
                    app(FiscalizeMove::class)->submit($record);
                    $this->refreshFormData(['status', 'attempts', 'last_error', 'response_payload']);
                    Notification::make()->title('Retry submitted')->success()->send();
                }),
        ];
    }
}
