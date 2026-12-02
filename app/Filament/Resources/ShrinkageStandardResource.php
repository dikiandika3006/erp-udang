<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShrinkageStandardResource\Pages;
use App\Models\ShrinkageStandard;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ShrinkageStandardResource extends Resource
{
    protected static ?string $model = ShrinkageStandard::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingDown;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 10;
    protected static ?string $modelLabel = 'Standar Susut';
    protected static ?string $pluralModelLabel = 'Standar Susut / Yield';
    protected static ?string $slug = 'standar-susut';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('shrimp_species_id')->label('Jenis Udang')->relationship('species', 'name')->placeholder('Semua jenis')->native(false),
            Select::make('shrimp_size_id')->label('Size')->relationship('size', 'code')->placeholder('Semua size')->native(false),
            Select::make('from_form_id')->label('Dari Bentuk')->relationship('fromForm', 'code')->required()->native(false),
            Select::make('to_form_id')->label('Ke Bentuk')->relationship('toForm', 'code')->required()->native(false),
            TextInput::make('standard_yield_percent')->label('Yield Standar')->numeric()->required()->suffix('%'),
            TextInput::make('tolerance_percent')->label('Toleransi')->numeric()->default(1)->suffix('%'),
            Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('species.name')->label('Jenis')->placeholder('Semua'),
                TextColumn::make('fromForm.code')->label('Dari')->badge(),
                TextColumn::make('toForm.code')->label('Ke')->badge()->color('success'),
                TextColumn::make('size.code')->label('Size')->placeholder('Semua'),
                TextColumn::make('standard_yield_percent')->label('Yield Standar')->suffix('%')->weight('bold'),
                TextColumn::make('susut')->label('Susut Standar')->state(fn ($record) => round(100 - (float) $record->standard_yield_percent, 2))->suffix('%')->color('danger'),
                TextColumn::make('tolerance_percent')->label('Toleransi')->prefix('± ')->suffix('%'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageShrinkageStandards::route('/')];
    }
}
