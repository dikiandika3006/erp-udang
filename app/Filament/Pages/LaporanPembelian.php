<?php

namespace App\Filament\Pages;

use App\Models\GoodsReceiptItem;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LaporanPembelian extends Page implements HasTable
{
    use HasPageShield, InteractsWithTable;

    protected string $view = 'filament.pages.report';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;
    protected static string|UnitEnum|null $navigationGroup = 'Laporan';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Pembelian Bahan Baku';
    protected static ?string $title = 'Laporan Penerimaan Bahan Baku';
    protected static ?string $slug = 'laporan/pembelian';

    public function table(Table $table): Table
    {
        return $table
            ->query(GoodsReceiptItem::query()
                ->select('goods_receipt_items.*')
                ->join('goods_receipts', 'goods_receipts.id', '=', 'goods_receipt_items.goods_receipt_id')
                ->where('goods_receipts.status', 'diposting')
                ->with(['goodsReceipt.supplier', 'product', 'size', 'grade']))
            ->defaultSort('goods_receipts.date', 'desc')
            ->groups([
                Group::make('goodsReceipt.supplier.name')->label('Supplier')->collapsible(),
                Group::make('size.code')->label('Size')->collapsible(),
                Group::make('grade.code')->label('Grade')->collapsible(),
            ])
            ->columns([
                TextColumn::make('goodsReceipt.date')->label('Tanggal')->date('d M Y'),
                TextColumn::make('goodsReceipt.number')->label('No. Penerimaan')->searchable(),
                TextColumn::make('goodsReceipt.supplier.name')->label('Supplier')->searchable(),
                TextColumn::make('product.name')->label('Produk')->extraCellAttributes(['style' => 'min-width:15rem'])->wrap(),
                TextColumn::make('size.code')->label('Size'),
                TextColumn::make('grade.code')->label('Grade'),
                TextColumn::make('qty_kg')->label('Berat (kg)')->numeric(2)->alignEnd()->summarize(Sum::make()->label('Total')->numeric(2)),
                TextColumn::make('price_per_kg')->label('Harga / kg')->money('IDR', locale: 'id')->alignEnd(),
                TextColumn::make('subtotal')->label('Nilai')->money('IDR', locale: 'id')->alignEnd()->summarize(Sum::make()->label('Total')->money('IDR', locale: 'id')),
            ])
            ->filters([
                SelectFilter::make('supplier')->label('Supplier')->relationship('goodsReceipt.supplier', 'name'),
                Filter::make('periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false)->default(now()->subDays(29)),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->columns(2)->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('goods_receipts.date', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('goods_receipts.date', '<=', $d))),
            ]);
    }
}
