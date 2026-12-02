<?php

namespace App\Filament\Pages;

use App\Models\DeliveryOrderItem;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LaporanPenjualan extends Page implements HasTable
{
    use HasPageShield, InteractsWithTable;

    protected string $view = 'filament.pages.report';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;
    protected static string|UnitEnum|null $navigationGroup = 'Laporan';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Pengiriman & Penjualan';
    protected static ?string $title = 'Laporan Pengiriman & Penjualan';
    protected static ?string $slug = 'laporan/penjualan';

    public function table(Table $table): Table
    {
        return $table
            ->query(DeliveryOrderItem::query()
                ->select('delivery_order_items.*')
                ->join('delivery_orders', 'delivery_orders.id', '=', 'delivery_order_items.delivery_order_id')
                ->where('delivery_orders.status', 'diposting')
                ->with(['deliveryOrder.customer', 'stockLot.product', 'stockLot.size', 'salesOrderItem.salesOrder']))
            ->defaultSort('delivery_orders.date', 'desc')
            ->groups([
                Group::make('deliveryOrder.customer.name')->label('Customer')->collapsible(),
                Group::make('stockLot.product.name')->label('Produk')->collapsible(),
            ])
            ->columns([
                TextColumn::make('deliveryOrder.date')->label('Tanggal')->date('d M Y'),
                TextColumn::make('deliveryOrder.number')->label('No. DO')->searchable(),
                TextColumn::make('deliveryOrder.customer.name')->label('Customer'),
                TextColumn::make('stockLot.product.name')->label('Produk')->extraCellAttributes(['style' => 'min-width:15rem'])->wrap(),
                TextColumn::make('stockLot.lot_number')->label('Lot'),
                TextColumn::make('qty_kg')->label('Berat (kg)')->numeric(2)->alignEnd()->summarize(Sum::make()->label('Total')->numeric(2)),
                TextColumn::make('cartons')->label('Karton')->alignEnd()->summarize(Sum::make()->label('Total')),
                TextColumn::make('hpp')->label('HPP')->state(fn ($record) => (float) $record->qty_kg * (float) $record->unit_cost)->money('IDR', locale: 'id')->alignEnd(),
                TextColumn::make('nilai')->label('Nilai Jual (IDR)')->alignEnd()
                    ->state(function ($record) {
                        $soi = $record->salesOrderItem;

                        return $soi ? (float) $record->qty_kg * (float) $soi->price_per_kg * (float) $soi->salesOrder->exchange_rate : null;
                    })->money('IDR', locale: 'id'),
            ])
            ->filters([
                Filter::make('periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false)->default(now()->subDays(29)),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->columns(2)->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('delivery_orders.date', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('delivery_orders.date', '<=', $d))),
            ]);
    }
}
