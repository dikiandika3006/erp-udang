<?php

namespace App\Filament\Widgets;

use App\Models\StockLot;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class StockByWarehouseChart extends ChartWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 3;
    protected ?string $heading = 'Stok per Size (kg)';
    protected ?string $description = 'Barang jadi di seluruh gudang';
    protected ?string $maxHeight = '280px';
    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $rows = StockLot::query()
            ->join('products', 'products.id', '=', 'stock_lots.product_id')
            ->leftJoin('shrimp_sizes', 'shrimp_sizes.id', '=', 'stock_lots.shrimp_size_id')
            ->where('products.category', 'barang_jadi')->where('stock_lots.qty_kg', '>', 0)
            ->selectRaw("COALESCE(shrimp_sizes.code, '-') size, MIN(shrimp_sizes.sort_order) so, SUM(stock_lots.qty_kg) kg")
            ->groupBy('size')->orderBy('so')->get();

        return [
            'datasets' => [[
                'label' => 'Stok (kg)',
                'data' => $rows->pluck('kg')->map(fn ($v) => round((float) $v, 1))->all(),
                'backgroundColor' => ['#0ea5e9', '#38bdf8', '#0284c7', '#7dd3fc', '#0369a1', '#bae6fd', '#075985', '#14b8a6', '#2dd4bf', '#0d9488'],
                'borderRadius' => 6,
            ]],
            'labels' => $rows->pluck('size')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]]];
    }
}
