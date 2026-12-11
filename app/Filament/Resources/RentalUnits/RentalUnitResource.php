<?php

namespace App\Filament\Resources\RentalUnits;

use App\Filament\Resources\RentalUnits\Pages\CreateRentalUnit;
use App\Filament\Resources\RentalUnits\Pages\EditRentalUnit;
use App\Filament\Resources\RentalUnits\Pages\ListRentalUnits;
use App\Filament\Resources\RentalUnits\Schemas\RentalUnitForm;
use App\Filament\Resources\RentalUnits\Tables\RentalUnitsTable;
use App\Models\RentalUnit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RentalUnitResource extends Resource
{
    protected static ?string $model = RentalUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return RentalUnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RentalUnitsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRentalUnits::route('/'),
            'create' => CreateRentalUnit::route('/create'),
            'edit' => EditRentalUnit::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('property');
    }
}
