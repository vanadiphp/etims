<?php

declare(strict_types=1);

namespace Vanadi\Etims\Filament\Resources\EtimsSubmissions;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Etims\Enums\SubmissionStatus;
use Vanadi\Etims\Filament\Resources\EtimsSubmissions\Pages\ListEtimsSubmissions;
use Vanadi\Etims\Filament\Resources\EtimsSubmissions\Pages\ViewEtimsSubmission;
use Vanadi\Etims\Models\EtimsSubmission;
use Vanadi\Etims\Services\FiscalizeMove;
use Vanadi\Filament\Support\NavigationGate;

class EtimsSubmissionResource extends Resource
{
    protected static ?string $model = EtimsSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'eTIMS';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Submissions';

    protected static ?string $modelLabel = 'eTIMS submission';

    public static function shouldRegisterNavigation(): bool
    {
        if (class_exists(NavigationGate::class)
            && ! NavigationGate::allows('etims')) {
            return false;
        }

        return parent::shouldRegisterNavigation();
    }

    public static function canAccess(): bool
    {
        if (class_exists(NavigationGate::class)
            && ! NavigationGate::allows('etims')) {
            return false;
        }

        return parent::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('status')->disabled(),
            TextInput::make('invc_no')->disabled(),
            TextInput::make('attempts')->disabled(),
            Textarea::make('last_error')->disabled()->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Submission')->schema([
                TextEntry::make('id'),
                TextEntry::make('status')->badge(),
                TextEntry::make('invc_no')->label('Invc #'),
                TextEntry::make('attempts'),
                TextEntry::make('company.name'),
                TextEntry::make('move.name')->label('Move'),
                TextEntry::make('next_attempt_at')->dateTime(),
                TextEntry::make('last_error')->columnSpanFull(),
            ])->columns(2),
            Section::make('Payloads')->schema([
                TextEntry::make('request_payload')->formatStateUsing(fn ($state) => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))->columnSpanFull(),
                TextEntry::make('response_payload')->formatStateUsing(fn ($state) => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('status')->badge()->color(fn (SubmissionStatus $state): string => match ($state) {
                    SubmissionStatus::Signed => 'success',
                    SubmissionStatus::Failed => 'danger',
                    SubmissionStatus::Processing => 'info',
                    default => 'warning',
                }),
                TextColumn::make('invc_no')->label('Invc #'),
                TextColumn::make('company.name'),
                TextColumn::make('move.name')->label('Move')->placeholder('—'),
                TextColumn::make('attempts'),
                TextColumn::make('last_error')->limit(40)->toggleable(),
                TextColumn::make('updated_at')->since()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options(
                    collect(SubmissionStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->name])->all()
                ),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('retry')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (EtimsSubmission $record): bool => in_array($record->status, [
                        SubmissionStatus::Failed,
                        SubmissionStatus::Pending,
                    ], true))
                    ->action(function (EtimsSubmission $record): void {
                        app(FiscalizeMove::class)->submit($record);
                        Notification::make()->title('Retry submitted')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEtimsSubmissions::route('/'),
            'view' => ViewEtimsSubmission::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
