<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShrimpSizeResource\Pages;
use App\Models\ShrimpSize;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ShrimpSizeResource extends Resource
{
    protected static ?string $model = ShrimpSize::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 6;
    protected static ?string $modelLabel = 'Size';
    protected static ?string $pluralModelLabel = 'Size Udang';
    protected static ?string $slug = 'size';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('Kode Size')->required()->unique(ignoreRecord: true)->placeholder('21/25'),
            Select::make('unit')->label('Satuan Hitung')->options(['lb' => 'ekor / lb', 'kg' => 'ekor / kg'])->default('lb')->native(false),
            TextInput::make('min_count')->label('Ekor Min')->numeric(),
            TextInput::make('max_count')->label('Ekor Maks')->numeric(),
            TextInput::make('sort_order')->label('Urutan')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('code')->label('Size')->badge()->color('info')->searchable(),
                TextColumn::make('unit')->label('Satuan')->formatStateUsing(fn ($state) => "ekor / {$state}"),
                TextColumn::make('min_count')->label('Min'),
                TextColumn::make('max_count')->label('Maks'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageShrimpSizes::route('/')];
    }
}
