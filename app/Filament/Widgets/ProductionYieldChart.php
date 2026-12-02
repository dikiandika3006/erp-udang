<?php

namespace App\Filament\Widgets;

use App\Models\ProductionBatch;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class ProductionYieldChart extends ChartWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 2;
    protected ?string $heading = 'Yield Produksi: Aktual vs Standar';
    protected ?string $description = '15 batch terakhir yang selesai';
    protected ?string $maxHeight = '280px';
    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $batches = ProductionBatch::where('status', 'selesai')->orderByDesc('date')->orderByDesc('id')->limit(15)->get()->reverse()->values();

        return [
            'datasets' => [
                [
                    'label' => 'Yield Aktual (%)',
                    'data' => $batches->pluck('yield_percent')->map(fn ($v) => (float) $v)->all(),
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14,165,233,.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Yield Standar (%)',
                    'data' => $batches->pluck('standard_yield_percent')->map(fn ($v) => (float) $v)->all(),
                    'borderColor' => '#f59e0b',
                    'borderDash' => [6, 4],
                    'pointRadius' => 0,
                    'fill' => false,
                ],
            ],
            'labels' => $batches->map(fn ($b) => $b->date->format('d/m') . ' ' . substr($b->number, -4))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
