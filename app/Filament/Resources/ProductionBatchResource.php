<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductionBatchResource\Pages;
use App\Filament\Support\PostAction;
use App\Filament\Support\Ui;
use App\Models\ProcessStage;
use App\Models\Product;
use App\Models\ProductionBatch;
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
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ProductionBatchResource extends Resource
{
    protected static ?string $model = ProductionBatch::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;
    protected static string|UnitEnum|null $navigationGroup = 'Produksi';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'Batch Produksi';
    protected static ?string $pluralModelLabel = 'Batch Produksi';
    protected static ?string $slug = 'produksi';
    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ringkasan Hasil')->columns(6)->columnSpanFull()
                ->visible(fn (?ProductionBatch $record) => $record?->status === 'selesai')
                ->schema([
                    TextInput::make('total_input_kg')->label('Total Input')->suffix('kg')->disabled(),
                    TextInput::make('total_output_kg')->label('Total Output')->suffix('kg')->disabled(),
                    TextInput::make('yield_percent')->label('Yield Aktual')->suffix('%')->disabled(),
                    TextInput::make('standard_yield_percent')->label('Yield Standar')->suffix('%')->disabled(),
                    TextInput::make('total_cost')->label('Total Biaya')->prefix('Rp')->disabled()
                        ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.')),
                    TextInput::make('hpp_per_kg')->label('HPP / kg')->prefix('Rp')->disabled()
                        ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.')),
                ]),
            Section::make('Informasi Batch')->columns(4)->columnSpanFull()->schema([
                TextInput::make('number')->label('No. Batch')->default(fn () => DocNumber::next('PRD', ProductionBatch::class))
                    ->required()->unique(ignoreRecord: true)->readOnly(),
                DatePicker::make('date')->label('Tanggal Produksi')->default(now())->required()->native(false)->displayFormat('d/m/Y'),
                Select::make('target_product_id')->label('Target Produk')->options(fn () => Product::where('category', 'barang_jadi')->pluck('name', 'id'))
                    ->searchable()->columnSpan(2),
                Select::make('output_warehouse_id')->label('Gudang Hasil')->relationship('outputWarehouse', 'name')
                    ->default(fn () => Warehouse::where('type', 'cold_storage')->value('id'))->required()->native(false),
                Select::make('shift')->label('Shift')->options(['Pagi' => 'Pagi', 'Siang' => 'Siang', 'Malam' => 'Malam'])->native(false),
                TextInput::make('supervisor')->label('Supervisor'),
                Textarea::make('notes')->label('Catatan')->rows(1),
            ]),
            Tabs::make('detail')->columnSpanFull()->tabs([
                Tab::make('1. Bahan Baku')->icon('heroicon-o-inbox-stack')->schema([
                    Repeater::make('inputs')->hiddenLabel()->relationship()
                        ->table([
                            TableColumn::make('Lot Stok (lot | produk | gudang | sisa)')->width('70%'),
                            TableColumn::make('Dipakai (kg)'),
                        ])
                        ->schema([
                            Select::make('stock_lot_id')
                                ->options(fn () => StockLot::with(['product', 'warehouse'])->where('qty_kg', '>', 0)
                                    ->whereHas('product', fn ($query) => $query->whereIn('category', ['bahan_baku', 'wip']))
                                    ->orderBy('lot_date')->get()->pluck('label', 'id'))
                                ->getOptionLabelUsing(fn ($value) => StockLot::with(['product', 'warehouse'])->find($value)?->label)
                                ->searchable()->required(),
                            TextInput::make('qty_kg')->numeric()->required()->minValue(0.001),
                        ])
                        ->addActionLabel('Tambah lot bahan baku')->defaultItems(1),
                ]),
                Tab::make('2. Alur Proses & Susut')->icon('heroicon-o-arrows-right-left')->schema([
                    Repeater::make('stages')->hiddenLabel()->relationship()->orderColumn('sort_order')
                        ->table([
                            TableColumn::make('Tahap')->width('26%'),
                            TableColumn::make('Masuk (kg)'),
                            TableColumn::make('Keluar (kg)'),
                            TableColumn::make('Yield Aktual %'),
                            TableColumn::make('Standar %'),
                            TableColumn::make('Operator'),
                        ])
                        ->schema([
                            Select::make('process_stage_id')->options(fn () => ProcessStage::orderBy('sort_order')->pluck('name', 'id'))->required()
                                ->live()->afterStateUpdated(fn ($state, Set $set) => $set('standard_yield_percent', ProcessStage::find($state)?->standard_yield_percent)),
                            TextInput::make('input_kg')->numeric()->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::calcYield($get, $set)),
                            TextInput::make('output_kg')->numeric()->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::calcYield($get, $set)),
                            TextInput::make('yield_percent')->readOnly()->dehydrated(false)->suffix('%'),
                            TextInput::make('standard_yield_percent')->numeric()->suffix('%'),
                            TextInput::make('operator'),
                        ])
                        ->default(fn () => ProcessStage::orderBy('sort_order')->get()->map(fn ($s) => [
                            'process_stage_id' => $s->id,
                            'standard_yield_percent' => $s->standard_yield_percent,
                        ])->all())
                        ->addActionLabel('Tambah tahap'),
                ]),
                Tab::make('3. Hasil Produksi')->icon('heroicon-o-cube')->schema([
                    Repeater::make('outputs')->hiddenLabel()->relationship()
                        ->table([
                            TableColumn::make('Produk Hasil')->width('36%'),
                            TableColumn::make('Size')->width('13%'),
                            TableColumn::make('Grade')->width('11%'),
                            TableColumn::make('Berat (kg)'),
                            TableColumn::make('Karton'),
                            TableColumn::make('By-product'),
                        ])
                        ->schema([
                            Select::make('product_id')->options(fn () => Product::whereIn('category', ['barang_jadi', 'wip', 'by_product'])->pluck('name', 'id'))
                                ->searchable()->required()->live()
                                ->afterStateUpdated(function ($state, Set $set) {
                                    $p = Product::find($state);
                                    $set('shrimp_size_id', $p?->shrimp_size_id);
                                    $set('grade_id', $p?->grade_id);
                                    $set('is_byproduct', $p?->category === 'by_product');
                                }),
                            Select::make('shrimp_size_id')->relationship('size', 'code', fn ($query) => $query->orderBy('sort_order'))->native(false),
                            Select::make('grade_id')->relationship('grade', 'code')->native(false),
                            TextInput::make('qty_kg')->numeric()->required()->minValue(0.001),
                            TextInput::make('cartons')->numeric(),
                            Toggle::make('is_byproduct'),
                        ])
                        ->addActionLabel('Tambah hasil'),
                ]),
                Tab::make('4. Biaya Produksi')->icon('heroicon-o-banknotes')->columns(3)->schema([
                    Ui::rpInput('labor_cost', 'Biaya Tenaga Kerja'),
                    Ui::rpInput('overhead_cost', 'Biaya Overhead (listrik, es, air)'),
                    Ui::rpInput('packaging_cost', 'Biaya Kemasan'),
                ]),
            ]),
        ]);
    }

    protected static function calcYield(Get $get, Set $set): void
    {
        $in = (float) $get('input_kg');
        $set('yield_percent', $in > 0 && $get('output_kg') !== null ? round((float) $get('output_kg') / $in * 100, 2) : null);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('number')->label('No. Batch')->searchable()->sortable()->weight('medium'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('targetProduct.name')->label('Target Produk')->wrap()->toggleable(),
                TextColumn::make('shift')->label('Shift')->toggleable(),
                Ui::kg('total_input_kg', 'Input (kg)', true),
                Ui::kg('total_output_kg', 'Output (kg)', true),
                TextColumn::make('yield_percent')->label('Yield')->suffix('%')->alignEnd()
                    ->color(fn ($record) => $record->yield_percent === null || $record->standard_yield_percent === null ? null
                        : ((float) $record->yield_percent >= (float) $record->standard_yield_percent ? 'success' : 'danger')),
                TextColumn::make('standard_yield_percent')->label('Standar')->suffix('%')->alignEnd()->toggleable(),
                Ui::rupiah('hpp_per_kg', 'HPP / kg'),
                Ui::status(),
            ])
            ->filters([SelectFilter::make('status')->options(ProductionBatch::STATUSES)])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function documentActions(): array
    {
        return [
            PostAction::make('start', 'Mulai Proses', fn (ProductionBatch $r) => $r->update(['status' => 'proses']),
                fn (ProductionBatch $r) => $r->status === 'draft', 'warning', 'heroicon-o-play', 'Batch akan ditandai sedang diproses.'),
            PostAction::make('complete', 'Selesaikan Batch', fn (ProductionBatch $r) => PostingService::completeProduction($r),
                fn (ProductionBatch $r) => in_array($r->status, ['draft', 'proses']), 'success', 'heroicon-o-check-circle',
                'Bahan baku akan dikurangi dari stok, hasil produksi masuk stok dengan HPP terhitung. Dokumen tidak dapat diubah lagi.'),
            PostAction::make('cancel', 'Batalkan', fn (ProductionBatch $r) => $r->update(['status' => 'batal']),
                fn (ProductionBatch $r) => in_array($r->status, ['draft', 'proses']), 'danger', 'heroicon-o-x-circle', 'Batch akan dibatalkan.'),
        ];
    }

    public static function canEdit(Model $record): bool
    {
        return in_array($record->status, ['draft', 'proses']) && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record->status === 'draft' && parent::canDelete($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductionBatches::route('/'),
            'create' => Pages\CreateProductionBatch::route('/create'),
            'view' => Pages\ViewProductionBatch::route('/{record}'),
            'edit' => Pages\EditProductionBatch::route('/{record}/edit'),
        ];
    }
}
