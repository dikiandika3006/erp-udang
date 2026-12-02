<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SalesOrderResource\Pages;
use App\Filament\Support\PostAction;
use App\Filament\Support\Ui;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Services\DocNumber;
use BackedEnum;
use Filament\Actions\Action;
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

class SalesOrderResource extends Resource
{
    protected static ?string $model = SalesOrder::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;
    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'Sales Order';
    protected static ?string $pluralModelLabel = 'Sales Order (SO)';
    protected static ?string $slug = 'sales-order';
    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi SO')->columns(4)->columnSpanFull()->schema([
                TextInput::make('number')->label('No. SO')->default(fn () => DocNumber::next('SO', SalesOrder::class))
                    ->required()->unique(ignoreRecord: true)->readOnly(),
                DatePicker::make('date')->label('Tanggal')->default(now())->required()->native(false)->displayFormat('d/m/Y'),
                Select::make('customer_id')->label('Customer')->relationship('customer', 'name', fn ($query) => $query->where('is_active', true))
                    ->searchable()->preload()->required()->live()->columnSpan(2)
                    ->afterStateUpdated(fn ($state, Set $set) => $set('currency', Customer::find($state)?->currency ?? 'IDR')),
                TextInput::make('customer_po')->label('No. PO Customer'),
                DatePicker::make('delivery_date')->label('Rencana Kirim')->native(false)->displayFormat('d/m/Y'),
                Select::make('currency')->label('Mata Uang')->options(['IDR' => 'IDR', 'USD' => 'USD', 'JPY' => 'JPY', 'EUR' => 'EUR'])->default('IDR')->native(false),
                TextInput::make('exchange_rate')->label('Kurs ke IDR')->numeric()->default(1),
                Textarea::make('notes')->label('Catatan')->rows(1)->columnSpanFull(),
            ]),
            Section::make('Detail Pesanan')->columnSpanFull()->schema([
                Repeater::make('items')->hiddenLabel()->relationship()
                    ->table([
                        TableColumn::make('Produk')->width('40%'),
                        TableColumn::make('Berat (kg)'),
                        TableColumn::make('Karton'),
                        TableColumn::make('Harga / kg'),
                        TableColumn::make('Subtotal'),
                    ])
                    ->schema([
                        Select::make('product_id')->options(fn () => Product::whereIn('category', ['barang_jadi', 'by_product'])->pluck('name', 'id'))
                            ->required()->searchable()->live()
                            ->afterStateUpdated(fn ($state, Set $set) => $set('price_per_kg', Product::find($state)?->selling_price)),
                        TextInput::make('qty_kg')->numeric()->required()->minValue(0.001)->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => $set('subtotal', number_format((float) $get('qty_kg') * (float) $get('price_per_kg'), 2, ',', '.'))),
                        TextInput::make('cartons')->numeric(),
                        TextInput::make('price_per_kg')->numeric()->required()->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => $set('subtotal', number_format((float) $get('qty_kg') * (float) $get('price_per_kg'), 2, ',', '.'))),
                        TextInput::make('subtotal')->readOnly()->dehydrated(false)->formatStateUsing(fn ($state) => $state === null ? null : number_format((float) $state, 2, ',', '.')),
                    ])
                    ->defaultItems(1)->addActionLabel('Tambah produk'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('number')->label('No. SO')->searchable()->sortable()->weight('medium'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('customer.name')->label('Customer')->searchable(),
                TextColumn::make('customer_po')->label('PO Customer')->toggleable(),
                TextColumn::make('delivery_date')->label('Rencana Kirim')->date('d M Y'),
                TextColumn::make('items_sum_qty_kg')->label('Order (kg)')->sum('items', 'qty_kg')->numeric(2)->alignEnd(),
                TextColumn::make('items_sum_delivered_kg')->label('Terkirim (kg)')->sum('items', 'delivered_kg')->numeric(2)->alignEnd(),
                TextColumn::make('total_amount')->label('Total')->alignEnd()
                    ->formatStateUsing(fn ($state, $record) => $record->currency . ' ' . number_format((float) $state, 2, ',', '.')),
                Ui::status(),
            ])
            ->filters([
                SelectFilter::make('status')->options(SalesOrder::STATUSES),
                SelectFilter::make('customer_id')->label('Customer')->relationship('customer', 'name'),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function documentActions(): array
    {
        return [
            PostAction::make('confirm', 'Konfirmasi SO', fn (SalesOrder $r) => $r->update(['status' => 'dikonfirmasi']),
                fn (SalesOrder $r) => $r->status === 'draft', 'info', 'heroicon-o-check-badge', 'SO dikonfirmasi dan siap dikirim.'),
            Action::make('deliver')->label('Buat Surat Jalan')->icon('heroicon-o-truck')->color('primary')
                ->visible(fn (SalesOrder $r) => in_array($r->status, ['dikonfirmasi', 'sebagian']))
                ->url(fn (SalesOrder $r) => DeliveryOrderResource::getUrl('create', ['so' => $r->id])),
            PostAction::make('cancel', 'Batalkan SO', fn (SalesOrder $r) => $r->update(['status' => 'batal']),
                fn (SalesOrder $r) => in_array($r->status, ['draft', 'dikonfirmasi']), 'danger', 'heroicon-o-x-circle', 'SO akan dibatalkan.'),
        ];
    }

    public static function canEdit(Model $record): bool
    {
        return in_array($record->status, ['draft', 'dikonfirmasi']) && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record->status === 'draft' && parent::canDelete($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSalesOrders::route('/'),
            'create' => Pages\CreateSalesOrder::route('/create'),
            'view' => Pages\ViewSalesOrder::route('/{record}'),
            'edit' => Pages\EditSalesOrder::route('/{record}/edit'),
        ];
    }
}
