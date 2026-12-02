<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockMovementResource\Pages;
use App\Models\StockLot;
use App\Models\StockMovement;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;
    protected static string|UnitEnum|null $navigationGroup = 'Persediaan';
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'Kartu Stok';
    protected static ?string $pluralModelLabel = 'Kartu Stok / Mutasi';
    protected static ?string $slug = 'kartu-stok';

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lot', 'product', 'warehouse', 'user']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('reference_number')->label('Dokumen')->searchable()->weight('medium'),
                TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn ($state) => StockMovement::TYPES[$state] ?? $state)
                    ->color(fn ($record) => (float) $record->qty_kg >= 0 ? 'success' : 'danger'),
                TextColumn::make('lot.lot_number')->label('Lot')->searchable(),
                TextColumn::make('product.name')->label('Produk')->extraCellAttributes(['style' => 'min-width:15rem'])->wrap()->searchable(),
                TextColumn::make('warehouse.code')->label('Gudang'),
                TextColumn::make('qty_kg')->label('Qty (kg)')->numeric(2)->alignEnd()->weight('bold')
                    ->color(fn ($state) => (float) $state >= 0 ? 'success' : 'danger')
                    ->summarize(Sum::make()->label('Net')->numeric(2)),
                TextColumn::make('user.name')->label('Oleh')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('notes')->label('Catatan')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')->label('Jenis')->options(StockMovement::TYPES),
                SelectFilter::make('warehouse_id')->label('Gudang')->relationship('warehouse', 'name'),
                SelectFilter::make('product_id')->label('Produk')->relationship('product', 'name')->searchable(),
                SelectFilter::make('stock_lot_id')->label('Lot')->options(fn () => StockLot::pluck('lot_number', 'id'))->searchable(),
                Filter::make('periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->columns(2)->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))),
            ]);
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function getPages(): array
    {
        return ['index' => Pages\ListStockMovements::route('/')];
    }
}
