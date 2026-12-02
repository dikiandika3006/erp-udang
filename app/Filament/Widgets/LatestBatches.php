<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ProductionBatchResource;
use App\Filament\Support\Ui;
use App\Models\ProductionBatch;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestBatches extends TableWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 4;
    protected int|string|array $columnSpan = 'full';
    protected static ?string $heading = 'Batch Produksi Terbaru';

    public function table(Table $table): Table
    {
        return $table
            ->query(ProductionBatch::query()->with('targetProduct')->latest('date')->latest('id')->limit(8))
            ->paginated(false)
            ->recordUrl(fn ($record) => ProductionBatchResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('number')->label('No. Batch')->weight('medium'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y'),
                TextColumn::make('targetProduct.name')->label('Target Produk')->wrap(),
                TextColumn::make('total_input_kg')->label('Input (kg)')->numeric(2),
                TextColumn::make('total_output_kg')->label('Output (kg)')->numeric(2),
                TextColumn::make('yield_percent')->label('Yield')->suffix('%')
                    ->color(fn ($record) => $record->yield_percent === null || $record->standard_yield_percent === null ? null
                        : ((float) $record->yield_percent >= (float) $record->standard_yield_percent ? 'success' : 'danger')),
                TextColumn::make('hpp_per_kg')->label('HPP / kg')->money('IDR', locale: 'id'),
                Ui::status(),
            ]);
    }
}
