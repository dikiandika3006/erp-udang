<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockLotResource\Pages;
use App\Filament\Support\Ui;
use App\Models\Product;
use App\Models\StockLot;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StockLotResource extends Resource
{
    protected static ?string $model = StockLot::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;
    protected static string|UnitEnum|null $navigationGroup = 'Persediaan';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'Stok per Lot';
    protected static ?string $pluralModelLabel = 'Stok per Lot';
    protected static ?string $slug = 'stok';

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['product.form', 'warehouse', 'size', 'grade']))
            ->defaultSort('lot_date', 'desc')
            ->groups([
                Group::make('product.name')->label('Produk')->collapsible(),
                Group::make('warehouse.name')->label('Gudang')->collapsible(),
                Group::make('size.code')->label('Size')->collapsible(),
                Group::make('grade.code')->label('Grade')->collapsible(),
            ])
            ->columns([
                TextColumn::make('lot_number')->label('No. Lot')->searchable()->sortable()->weight('medium')->copyable(),
                TextColumn::make('product.name')->label('Produk')->extraCellAttributes(['style' => 'min-width:15rem'])->searchable()->wrap(),
                TextColumn::make('product.form.code')->label('Bentuk')->badge()->color('primary'),
                TextColumn::make('size.code')->label('Size'),
                TextColumn::make('grade.code')->label('Grade'),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('lot_date')->label('Tgl Lot')->date('d M Y')->sortable(),
                TextColumn::make('expiry_date')->label('Kedaluwarsa')->date('d M Y')->toggleable(isToggledHiddenByDefault: true),
                Ui::kg('qty_kg', 'Saldo (kg)', true)->weight('bold'),
                Ui::rupiah('unit_cost', 'Biaya / kg'),
                TextColumn::make('value')->label('Nilai Stok')->state(fn ($record) => (float) $record->qty_kg * (float) $record->unit_cost)
                    ->money('IDR', locale: 'id')->alignEnd(),
            ])
            ->filters([
                Filter::make('available')->label('Hanya yang ada stok')->default()->query(fn (Builder $query) => $query->where('qty_kg', '>', 0)),
                SelectFilter::make('warehouse_id')->label('Gudang')->relationship('warehouse', 'name'),
                SelectFilter::make('category')->label('Kategori Produk')->options(Product::CATEGORIES)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $v) => $q->whereHas('product', fn ($p) => $p->where('category', $v)))),
                SelectFilter::make('shrimp_size_id')->label('Size')->relationship('size', 'code'),
                SelectFilter::make('grade_id')->label('Grade')->relationship('grade', 'code'),
            ])
            ->recordActions([
                Action::make('kartu')->label('Kartu Stok')->icon('heroicon-o-queue-list')
                    ->url(fn (StockLot $r) => StockMovementResource::getUrl('index', ['filters' => ['stock_lot_id' => ['value' => $r->id]]])),
            ]);
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function getPages(): array
    {
        return ['index' => Pages\ListStockLots::route('/')];
    }
}
