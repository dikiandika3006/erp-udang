<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductFormResource\Pages;
use App\Models\ProductForm;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ProductFormResource extends Resource
{
    protected static ?string $model = ProductForm::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 5;
    protected static ?string $modelLabel = 'Bentuk Produk';
    protected static ?string $pluralModelLabel = 'Bentuk Produk';
    protected static ?string $slug = 'bentuk-produk';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true)->placeholder('HOSO'),
            TextInput::make('name')->label('Nama')->required()->placeholder('Head On Shell On'),
            TextInput::make('sort_order')->label('Urutan')->numeric()->default(0),
            Textarea::make('description')->label('Keterangan'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('code')->label('Kode')->badge()->color('primary'),
                TextColumn::make('name')->label('Nama'),
                TextColumn::make('description')->label('Keterangan')->limit(60)->wrap(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageProductForms::route('/')];
    }
}
