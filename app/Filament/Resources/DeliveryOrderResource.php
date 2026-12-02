<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeliveryOrderResource\Pages;
use App\Filament\Support\PostAction;
use App\Filament\Support\Ui;
use App\Models\DeliveryOrder;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\StockLot;
use App\Models\Warehouse;
use App\Services\DocNumber;
use App\Services\PostingService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class DeliveryOrderResource extends Resource
{
    protected static ?string $model = DeliveryOrder::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;
    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'Surat Jalan';
    protected static ?string $pluralModelLabel = 'Pengiriman (DO)';
    protected static ?string $slug = 'pengiriman';
    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Surat Jalan')->columns(4)->columnSpanFull()->schema([
                TextInput::make('number')->label('No. DO')->default(fn () => DocNumber::next('DO', DeliveryOrder::class))
                    ->required()->unique(ignoreRecord: true)->readOnly(),
                DatePicker::make('date')->label('Tanggal Kirim')->default(now())->required()->native(false)->displayFormat('d/m/Y'),
                Select::make('sales_order_id')->label('Sales Order')
                    ->options(fn () => SalesOrder::whereIn('status', ['dikonfirmasi', 'sebagian'])->pluck('number', 'id'))
                    ->getOptionLabelUsing(fn ($value) => SalesOrder::find($value)?->number)
                    ->searchable()->live()
                    ->afterStateUpdated(fn ($state, Set $set) => $set('customer_id', SalesOrder::find($state)?->customer_id)),
                Select::make('customer_id')->label('Customer')->relationship('customer', 'name')->searchable()->preload()->required(),
                Select::make('warehouse_id')->label('Gudang Asal')->relationship('warehouse', 'name')->required()->live()->native(false)
                    ->default(fn () => Warehouse::where('type', 'cold_storage')->value('id')),
                TextInput::make('vehicle_no')->label('No. Kendaraan'),
                TextInput::make('driver')->label('Sopir'),
                TextInput::make('container_no')->label('No. Kontainer'),
                TextInput::make('seal_no')->label('No. Segel'),
                Textarea::make('notes')->label('Catatan')->rows(1)->columnSpan(3),
            ]),
            Section::make('Barang Dikirim (pilih lot — FIFO disarankan)')->columnSpanFull()->schema([
                Repeater::make('items')->hiddenLabel()->relationship()
                    ->table([
                        TableColumn::make('Item SO')->width('30%'),
                        TableColumn::make('Lot Stok')->width('42%'),
                        TableColumn::make('Berat (kg)'),
                        TableColumn::make('Karton'),
                    ])
                    ->schema([
                        Select::make('sales_order_item_id')
                            ->options(fn (Get $get) => SalesOrderItem::with('product')->where('sales_order_id', $get('../../sales_order_id'))->get()->pluck('label', 'id'))
                            ->getOptionLabelUsing(fn ($value) => SalesOrderItem::with('product')->find($value)?->label)
                            ->live(),
                        Select::make('stock_lot_id')
                            ->options(function (Get $get) {
                                $productId = SalesOrderItem::find($get('sales_order_item_id'))?->product_id;

                                return StockLot::with(['product', 'warehouse'])->where('qty_kg', '>', 0)
                                    ->where('warehouse_id', $get('../../warehouse_id'))
                                    ->when($productId, fn ($query) => $query->where('product_id', $productId))
                                    ->orderBy('lot_date')->get()->pluck('label', 'id');
                            })
                            ->getOptionLabelUsing(fn ($value) => StockLot::with(['product', 'warehouse'])->find($value)?->label)
                            ->searchable()->required(),
                        TextInput::make('qty_kg')->numeric()->required()->minValue(0.001),
                        TextInput::make('cartons')->numeric(),
                    ])
                    ->addActionLabel('Tambah lot'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('number')->label('No. DO')->searchable()->sortable()->weight('medium'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('salesOrder.number')->label('SO')->placeholder('-'),
                TextColumn::make('customer.name')->label('Customer')->searchable(),
                TextColumn::make('warehouse.code')->label('Gudang'),
                TextColumn::make('container_no')->label('Kontainer')->toggleable(),
                TextColumn::make('items_sum_qty_kg')->label('Berat (kg)')->sum('items', 'qty_kg')->numeric(2)->alignEnd(),
                Ui::status(),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function documentActions(): array
    {
        return [
            PostAction::make('post', 'Posting Pengiriman', fn (DeliveryOrder $r) => PostingService::postDelivery($r),
                fn (DeliveryOrder $r) => $r->status === 'draft', 'success', 'heroicon-o-truck',
                'Stok akan dikurangi dari lot yang dipilih dan SO diperbarui.'),
        ];
    }

    public static function canEdit(Model $record): bool
    {
        return $record->status === 'draft' && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record->status === 'draft' && parent::canDelete($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliveryOrders::route('/'),
            'create' => Pages\CreateDeliveryOrder::route('/create'),
            'view' => Pages\ViewDeliveryOrder::route('/{record}'),
            'edit' => Pages\EditDeliveryOrder::route('/{record}/edit'),
        ];
    }
}
