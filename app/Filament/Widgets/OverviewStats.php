<?php

namespace App\Filament\Widgets;

use App\Models\DeliveryOrder;
use App\Models\GoodsReceipt;
use App\Models\ProductionBatch;
use App\Models\StockLot;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class OverviewStats extends StatsOverviewWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 1;
    protected ?string $pollingInterval = null;
    protected int|array|null $columns = ['default' => 1, 'md' => 2, 'xl' => 4];

    protected function getStats(): array
    {
        $kg = fn ($v) => number_format((float) $v, 0, ',', '.') . ' kg';
        $start = now()->subDays(29)->toDateString();

        $stockByCat = StockLot::query()->join('products', 'products.id', '=', 'stock_lots.product_id')
            ->where('stock_lots.qty_kg', '>', 0)
            ->selectRaw('products.category, SUM(stock_lots.qty_kg) kg, SUM(stock_lots.qty_kg * stock_lots.unit_cost) nilai')
            ->groupBy('products.category')->get()->keyBy('category');

        $value = $stockByCat->sum('nilai');
        $done = ProductionBatch::where('status', 'selesai')->where('date', '>=', $start);
        $avgYield = (clone $done)->avg('yield_percent');
        $avgHpp = (clone $done)->avg('hpp_per_kg');

        $days = collect(range(13, 0))->map(fn ($d) => now()->subDays($d)->toDateString());
        $prodTrend = ProductionBatch::where('status', 'selesai')->where('date', '>=', now()->subDays(13)->toDateString())
            ->selectRaw('date, SUM(total_output_kg) kg')->groupBy('date')->pluck('kg', 'date')
            ->mapWithKeys(fn ($v, $k) => [Carbon::parse($k)->toDateString() => (float) $v]);
        $rcvTrend = GoodsReceipt::where('status', 'diposting')->where('date', '>=', now()->subDays(13)->toDateString())
            ->selectRaw('date, SUM(total_qty_kg) kg')->groupBy('date')->pluck('kg', 'date')
            ->mapWithKeys(fn ($v, $k) => [Carbon::parse($k)->toDateString() => (float) $v]);

        return [
            Stat::make('Stok Bahan Baku', $kg($stockByCat['bahan_baku']->kg ?? 0))
                ->description('Udang segar siap proses')->descriptionIcon('heroicon-m-inbox-stack')->color('warning'),
            Stat::make('Stok Barang Jadi', $kg($stockByCat['barang_jadi']->kg ?? 0))
                ->description('Nilai seluruh persediaan Rp ' . number_format($value / 1e6, 1, ',', '.') . ' jt')
                ->descriptionIcon('heroicon-m-cube')->color('success'),
            Stat::make('Penerimaan 30 Hari', $kg(GoodsReceipt::where('status', 'diposting')->where('date', '>=', $start)->sum('total_qty_kg')))
                ->description('Tren 14 hari terakhir')->descriptionIcon('heroicon-m-arrow-trending-up')
                ->chart($days->map(fn ($d) => $rcvTrend[$d] ?? 0)->all())->color('info'),
            Stat::make('Produksi 30 Hari', $kg((clone $done)->sum('total_output_kg')))
                ->description(sprintf('Yield rata-rata %s%% · HPP Rp %s/kg', number_format((float) $avgYield, 1, ',', '.'), number_format((float) $avgHpp, 0, ',', '.')))
                ->descriptionIcon('heroicon-m-cog-6-tooth')
                ->chart($days->map(fn ($d) => $prodTrend[$d] ?? 0)->all())->color('primary'),
        ];
    }
}
