<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PurchaseOrderResource\Pages;
use App\Filament\Support\PostAction;
use App\Filament\Support\Ui;
use Filament\Actions\Action;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Services\DocNumber;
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

class PurchaseOrderResource extends Resource
{
    protected static ?string $model = PurchaseOrder::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;
    protected static string|UnitEnum|null $navigationGroup = 'Pembelian';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'Purchase Order';
    protected static ?string $pluralModelLabel = 'Purchase Order (PO)';
    protected static ?string $slug = 'purchase-order';
    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi PO')->columns(4)->columnSpanFull()->schema([
                TextInput::make('number')->label('No. PO')->default(fn () => DocNumber::next('PO', PurchaseOrder::class))
                    ->required()->unique(ignoreRecord: true)->readOnly(),
                DatePicker::make('date')->label('Tanggal')->default(now())->required()->native(false)->displayFormat('d/m/Y'),
                Select::make('supplier_id')->label('Supplier / Tambak')->relationship('supplier', 'name', fn ($query) => $query->where('is_active', true))
                    ->searchable()->preload()->required()->columnSpan(2),
                DatePicker::make('expected_date')->label('Rencana Panen / Kirim')->native(false)->displayFormat('d/m/Y'),
                Textarea::make('notes')->label('Catatan')->rows(1)->columnSpan(3),
            ]),
            Section::make('Detail Pesanan')->columnSpanFull()->schema([
                Repeater::make('items')->hiddenLabel()->relationship()
                    ->table([
                        TableColumn::make('Produk (bahan baku)')->width('40%'),
                        TableColumn::make('Size')->width('13%'),
                        TableColumn::make('Berat (kg)'),
                        TableColumn::make('Harga / kg'),
                        TableColumn::make('Subtotal'),
                    ])
                    ->schema([
                        Select::make('product_id')->options(fn () => Product::where('category', 'bahan_baku')->pluck('name', 'id'))->required()->searchable(),
                        Select::make('shrimp_size_id')->relationship('size', 'code')->native(false),
                        TextInput::make('qty_kg')->numeric()->required()->minValue(0.001)->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => $set('subtotal', number_format((float) $get('qty_kg') * (float) $get('price_per_kg'), 0, ',', '.'))),
                        TextInput::make('price_per_kg')->numeric()->required()->prefix('Rp')->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => $set('subtotal', number_format((float) $get('qty_kg') * (float) $get('price_per_kg'), 0, ',', '.'))),
                        TextInput::make('subtotal')->prefix('Rp')->readOnly()->dehydrated(false)->formatStateUsing(fn ($state) => $state === null ? null : number_format((float) $state, 0, ',', '.')),
                    ])
                    ->defaultItems(1)->addActionLabel('Tambah baris'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('number')->label('No. PO')->searchable()->sortable()->weight('medium'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('supplier.name')->label('Supplier')->searchable(),
                TextColumn::make('expected_date')->label('Rencana')->date('d M Y')->toggleable(),
                TextColumn::make('items_sum_qty_kg')->label('Qty (kg)')->sum('items', 'qty_kg')->numeric(2)->alignEnd(),
                Ui::rupiah('total_amount', 'Total', true),
                Ui::status(),
            ])
            ->filters([
                SelectFilter::make('status')->options(PurchaseOrder::STATUSES),
                SelectFilter::make('supplier_id')->label('Supplier')->relationship('supplier', 'name'),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function documentActions(): array
    {
        return [
            PostAction::make('approve', 'Setujui PO', fn (PurchaseOrder $r) => $r->update(['status' => 'disetujui']),
                fn (PurchaseOrder $r) => $r->status === 'draft', 'info', 'heroicon-o-check-badge', 'PO akan disetujui dan siap diterima.'),
            Action::make('receive')->label('Buat Penerimaan')->icon('heroicon-o-inbox-arrow-down')->color('primary')
                ->visible(fn (PurchaseOrder $r) => in_array($r->status, ['disetujui', 'sebagian']))
                ->url(fn (PurchaseOrder $r) => GoodsReceiptResource::getUrl('create', ['po' => $r->id])),
            PostAction::make('cancel', 'Batalkan PO', fn (PurchaseOrder $r) => $r->update(['status' => 'batal']),
                fn (PurchaseOrder $r) => in_array($r->status, ['draft', 'disetujui']), 'danger', 'heroicon-o-x-circle', 'PO akan dibatalkan.'),
        ];
    }

    public static function canEdit(Model $record): bool
    {
        return in_array($record->status, ['draft', 'disetujui']) && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record->status === 'draft' && parent::canDelete($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchaseOrders::route('/'),
            'create' => Pages\CreatePurchaseOrder::route('/create'),
            'view' => Pages\ViewPurchaseOrder::route('/{record}'),
            'edit' => Pages\EditPurchaseOrder::route('/{record}/edit'),
        ];
    }
}
