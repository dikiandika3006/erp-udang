<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GoodsReceiptResource\Pages;
use App\Filament\Support\PostAction;
use App\Filament\Support\Ui;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\PurchaseOrder;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class GoodsReceiptResource extends Resource
{
    protected static ?string $model = GoodsReceipt::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;
    protected static string|UnitEnum|null $navigationGroup = 'Pembelian';
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'Penerimaan Bahan Baku';
    protected static ?string $pluralModelLabel = 'Penerimaan & Grading';
    protected static ?string $slug = 'penerimaan';
    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Penerimaan')->columns(4)->columnSpanFull()->schema([
                TextInput::make('number')->label('No. Penerimaan')->default(fn () => DocNumber::next('GR', GoodsReceipt::class))
                    ->required()->unique(ignoreRecord: true)->readOnly(),
                DatePicker::make('date')->label('Tanggal')->default(now())->required()->native(false)->displayFormat('d/m/Y'),
                Select::make('supplier_id')->label('Supplier / Tambak')->relationship('supplier', 'name')->searchable()->preload()->required()->live(),
                Select::make('purchase_order_id')->label('Referensi PO')
                    ->options(fn (Get $get) => PurchaseOrder::query()
                        ->when($get('supplier_id'), fn ($q, $s) => $q->where('supplier_id', $s))
                        ->whereIn('status', ['disetujui', 'sebagian'])->pluck('number', 'id'))
                    ->placeholder('Tanpa PO'),
                Select::make('warehouse_id')->label('Gudang Tujuan')->relationship('warehouse', 'name')
                    ->default(fn () => Warehouse::where('type', 'bahan_baku')->value('id'))->required()->native(false),
                TextInput::make('vehicle_no')->label('No. Kendaraan'),
                TextInput::make('arrival_temperature_c')->label('Suhu Kedatangan')->numeric()->suffix('°C'),
                TextInput::make('gross_weight_kg')->label('Timbang Kotor')->numeric()->suffix('kg'),
                TextInput::make('deduction_kg')->label('Potongan Es/Keranjang')->numeric()->default(0)->suffix('kg'),
                Textarea::make('notes')->label('Catatan Mutu')->rows(1)->columnSpan(3),
            ]),
            Section::make('Hasil Grading (per size & grade)')->columnSpanFull()
                ->description('Setiap baris akan menjadi 1 lot stok bahan baku saat diposting.')
                ->schema([
                    Repeater::make('items')->hiddenLabel()->relationship()
                        ->table([
                            TableColumn::make('Produk')->width('34%'),
                            TableColumn::make('Size')->width('13%'),
                            TableColumn::make('Grade')->width('11%'),
                            TableColumn::make('Berat (kg)'),
                            TableColumn::make('Harga / kg'),
                            TableColumn::make('Subtotal'),
                        ])
                        ->schema([
                            Select::make('product_id')->options(fn () => Product::where('category', 'bahan_baku')->pluck('name', 'id'))->required()->searchable(),
                            Select::make('shrimp_size_id')->relationship('size', 'code', fn ($query) => $query->orderBy('sort_order'))->native(false),
                            Select::make('grade_id')->relationship('grade', 'code')->native(false),
                            TextInput::make('qty_kg')->numeric()->required()->minValue(0.001)->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => $set('subtotal', number_format((float) $get('qty_kg') * (float) $get('price_per_kg'), 0, ',', '.'))),
                            TextInput::make('price_per_kg')->numeric()->required()->prefix('Rp')->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => $set('subtotal', number_format((float) $get('qty_kg') * (float) $get('price_per_kg'), 0, ',', '.'))),
                            TextInput::make('subtotal')->prefix('Rp')->readOnly()->dehydrated(false)->formatStateUsing(fn ($state) => $state === null ? null : number_format((float) $state, 0, ',', '.')),
                        ])
                        ->defaultItems(1)->addActionLabel('Tambah hasil grading'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('number')->label('No.')->searchable()->sortable()->weight('medium'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('supplier.name')->label('Supplier')->searchable(),
                TextColumn::make('purchaseOrder.number')->label('PO')->placeholder('-')->toggleable(),
                TextColumn::make('warehouse.code')->label('Gudang'),
                Ui::kg('total_qty_kg', 'Netto (kg)', true),
                Ui::rupiah('total_amount', 'Nilai', true),
                Ui::status(),
            ])
            ->filters([
                SelectFilter::make('status')->options(GoodsReceipt::STATUSES),
                SelectFilter::make('supplier_id')->label('Supplier')->relationship('supplier', 'name'),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function documentActions(): array
    {
        return [
            PostAction::make('post', 'Posting ke Stok', fn (GoodsReceipt $r) => PostingService::postGoodsReceipt($r),
                fn (GoodsReceipt $r) => $r->status === 'draft', 'success', 'heroicon-o-arrow-down-on-square-stack',
                'Hasil grading akan masuk ke stok bahan baku sebagai lot baru. Dokumen tidak dapat diubah lagi.'),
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
            'index' => Pages\ListGoodsReceipts::route('/'),
            'create' => Pages\CreateGoodsReceipt::route('/create'),
            'view' => Pages\ViewGoodsReceipt::route('/{record}'),
            'edit' => Pages\EditGoodsReceipt::route('/{record}/edit'),
        ];
    }
}
