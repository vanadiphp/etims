<?php

declare(strict_types=1);

namespace Vanadi\Etims\Filament\Resources\ItemClassifications;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Etims\Filament\Resources\ItemClassifications\Pages\ListItemClassifications;
use Vanadi\Etims\Models\EtimsItemClassification;
use Vanadi\Filament\Support\NavigationGate;

class ItemClassificationResource extends Resource
{
    protected static ?string $model = EtimsItemClassification::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'eTIMS';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Item classifications';

    protected static ?string $modelLabel = 'item classification';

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
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('item_cls_cd')->label('Code')->searchable()->sortable()->weight('medium'),
                TextColumn::make('item_cls_nm')->label('Name')->searchable()->wrap(),
                TextColumn::make('item_cls_lvl')->label('Level')->toggleable(),
                TextColumn::make('tax_ty_cd')->label('taxTyCd')->badge()->toggleable(),
                TextColumn::make('company.name'),
                IconColumn::make('use_yn')->boolean()->label('Active'),
            ])
            ->defaultSort('item_cls_cd')
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItemClassifications::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
