<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ProductionBatchResource;
use App\Models\ProductionBatch;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LaporanProduksi extends Page implements HasTable
{
    use HasPageShield, InteractsWithTable;

    protected string $view = 'filament.pages.report';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected static string|UnitEnum|null $navigationGroup = 'Laporan';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Yield & HPP Produksi';
    protected static ?string $title = 'Laporan Yield & HPP Produksi';
    protected static ?string $slug = 'laporan/produksi';

    public function table(Table $table): Table
    {
        return $table
            ->query(ProductionBatch::query()->where('status', 'selesai')->with('targetProduct'))
            ->defaultSort('date', 'desc')
            ->recordUrl(fn ($record) => ProductionBatchResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('number')->label('Batch')->searchable(),
                TextColumn::make('targetProduct.code')->label('Produk')->tooltip(fn ($record) => $record->targetProduct?->name),
                TextColumn::make('total_input_kg')->label('Input (kg)')->numeric(2)->alignEnd()->summarize(Sum::make()->label('Total')->numeric(2)),
                TextColumn::make('total_output_kg')->label('Output (kg)')->numeric(2)->alignEnd()->summarize(Sum::make()->label('Total')->numeric(2)),
                TextColumn::make('susut')->label('Susut Proses (kg)')->tooltip('Input − total output (termasuk by-product)')->state(fn ($record) => (float) $record->total_input_kg - (float) $record->total_output_kg)->numeric(2)->alignEnd()->color('danger'),
                TextColumn::make('yield_percent')->label('Yield Aktual')->suffix('%')->alignEnd()->sortable()
                    ->summarize(Average::make()->label('Rata²')->numeric(2)),
                TextColumn::make('standard_yield_percent')->label('Standar')->suffix('%')->alignEnd()
                    ->summarize(Average::make()->label('Rata²')->numeric(2)),
                TextColumn::make('selisih')->label('Selisih')->alignEnd()
                    ->state(fn ($record) => $record->standard_yield_percent === null ? null : round((float) $record->yield_percent - (float) $record->standard_yield_percent, 2))
                    ->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '') . number_format((float) $state, 2, ',', '.') . '%')
                    ->badge()->color(fn ($state) => $state >= 0 ? 'success' : 'danger'),
                TextColumn::make('total_cost')->label('Total Biaya')->money('IDR', locale: 'id')->alignEnd()
                    ->summarize(Sum::make()->label('Total')->money('IDR', locale: 'id')),
                TextColumn::make('hpp_per_kg')->label('HPP / kg')->money('IDR', locale: 'id')->alignEnd()->weight('bold')
                    ->summarize(Average::make()->label('Rata²')->money('IDR', locale: 'id')),
            ])
            ->filters([
                Filter::make('periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false)->default(now()->subDays(29)),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->columns(2)->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))),
            ]);
    }
}
