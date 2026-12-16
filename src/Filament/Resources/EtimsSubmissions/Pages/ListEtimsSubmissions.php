<?php

declare(strict_types=1);

namespace Vanadi\Etims\Filament\Resources\EtimsSubmissions\Pages;

use Filament\Resources\Pages\ListRecords;
use Vanadi\Etims\Filament\Resources\EtimsSubmissions\EtimsSubmissionResource;

class ListEtimsSubmissions extends ListRecords
{
    protected static string $resource = EtimsSubmissionResource::class;
}
