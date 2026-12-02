<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShrimpSpeciesResource\Pages;
use App\Models\ShrimpSpecies;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ShrimpSpeciesResource extends Resource
{
    protected static ?string $model = ShrimpSpecies::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 4;
    protected static ?string $modelLabel = 'Jenis Udang';
    protected static ?string $pluralModelLabel = 'Jenis Udang';
    protected static ?string $slug = 'jenis-udang';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama')->required(),
            TextInput::make('latin_name')->label('Nama Latin'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable(),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('latin_name')->label('Nama Latin'),
                TextColumn::make('products_count')->label('Jumlah Produk')->counts('products'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageShrimpSpecies::route('/')];
    }
}
