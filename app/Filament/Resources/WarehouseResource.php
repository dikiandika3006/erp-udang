<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WarehouseResource\Pages;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class WarehouseResource extends Resource
{
    protected static ?string $model = Warehouse::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 8;
    protected static ?string $modelLabel = 'Gudang';
    protected static ?string $pluralModelLabel = 'Gudang & Cold Storage';
    protected static ?string $slug = 'gudang';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama')->required(),
            Select::make('type')->label('Tipe')->options(Warehouse::TYPES)->required()->native(false),
            TextInput::make('temperature_c')->label('Suhu')->numeric()->suffix('°C'),
            TextInput::make('capacity_kg')->label('Kapasitas')->numeric()->suffix('kg'),
            TextInput::make('location')->label('Lokasi'),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->weight('medium'),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('type')->label('Tipe')->badge()
                    ->color(fn ($state) => $state === 'cold_storage' ? 'info' : 'gray')
                    ->formatStateUsing(fn ($state) => Warehouse::TYPES[$state] ?? $state),
                TextColumn::make('temperature_c')->label('Suhu')->suffix(' °C'),
                TextColumn::make('capacity_kg')->label('Kapasitas (kg)')->numeric(0),
                TextColumn::make('stock_lots_sum_qty_kg')->label('Stok Saat Ini (kg)')->sum('stockLots', 'qty_kg')->numeric(2),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageWarehouses::route('/')];
    }
}
