<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProcessStageResource\Pages;
use App\Models\ProcessStage;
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

class ProcessStageResource extends Resource
{
    protected static ?string $model = ProcessStage::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 9;
    protected static ?string $modelLabel = 'Tahap Proses';
    protected static ?string $pluralModelLabel = 'Alur Proses Produksi';
    protected static ?string $slug = 'tahap-proses';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama Tahap')->required(),
            TextInput::make('sort_order')->label('Urutan')->numeric()->default(0),
            TextInput::make('standard_yield_percent')->label('Yield Standar')->numeric()->default(100)->suffix('%')
                ->helperText('Berat keluar ÷ berat masuk pada tahap ini.'),
            Textarea::make('description')->label('Keterangan')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('sort_order')->label('#'),
                TextColumn::make('code')->label('Kode')->badge(),
                TextColumn::make('name')->label('Tahap'),
                TextColumn::make('standard_yield_percent')->label('Yield Standar')->suffix('%')->color('success'),
                TextColumn::make('description')->label('Keterangan')->wrap()->limit(80),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageProcessStages::route('/')];
    }
}
