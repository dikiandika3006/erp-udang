<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockOpnameResource\Pages;
use App\Filament\Support\PostAction;
use App\Filament\Support\Ui;
use App\Models\StockLot;
use App\Models\StockOpname;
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

class StockOpnameResource extends Resource
{
    protected static ?string $model = StockOpname::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;
    protected static string|UnitEnum|null $navigationGroup = 'Persediaan';
    protected static ?int $navigationSort = 4;
    protected static ?string $modelLabel = 'Stok Opname';
    protected static ?string $pluralModelLabel = 'Stok Opname';
    protected static ?string $slug = 'opname';
    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Opname')->columns(3)->columnSpanFull()->schema([
                TextInput::make('number')->label('No. Opname')->default(fn () => DocNumber::next('OPN', StockOpname::class))
                    ->required()->unique(ignoreRecord: true)->readOnly(),
                DatePicker::make('date')->label('Tanggal')->default(now())->required()->native(false)->displayFormat('d/m/Y'),
                Select::make('warehouse_id')->label('Gudang')->relationship('warehouse', 'name')->required()->native(false)->live()
                    ->helperText('Memilih gudang akan memuat semua lot yang masih ada stoknya.')
                    ->afterStateUpdated(fn ($state, Set $set) => $set('items', StockLot::where('warehouse_id', $state)->where('qty_kg', '>', 0)->get()
                        ->mapWithKeys(fn ($l) => [(string) str()->uuid() => [
                            'stock_lot_id' => $l->id,
                            'system_qty_kg' => (float) $l->qty_kg,
                            'actual_qty_kg' => (float) $l->qty_kg,
                            'difference_kg' => 0,
                        ]])->all())),
                Textarea::make('notes')->label('Catatan')->rows(1)->columnSpanFull(),
            ]),
            Section::make('Hasil Hitung Fisik')->columnSpanFull()->schema([
                Repeater::make('items')->hiddenLabel()->relationship()
                    ->table([
                        TableColumn::make('Lot')->width('46%'),
                        TableColumn::make('Sistem (kg)'),
                        TableColumn::make('Fisik (kg)'),
                        TableColumn::make('Selisih (kg)'),
                        TableColumn::make('Keterangan'),
                    ])
                    ->schema([
                        Select::make('stock_lot_id')
                            ->options(fn (Get $get) => StockLot::with(['product', 'warehouse'])->where('warehouse_id', $get('../../warehouse_id'))->get()->pluck('label', 'id'))
                            ->getOptionLabelUsing(fn ($value) => StockLot::with(['product', 'warehouse'])->find($value)?->label)
                            ->searchable()->required()->live()
                            ->afterStateUpdated(fn ($state, Set $set) => $set('system_qty_kg', (float) StockLot::find($state)?->qty_kg)),
                        TextInput::make('system_qty_kg')->numeric()->readOnly(),
                        TextInput::make('actual_qty_kg')->numeric()->required()->minValue(0)->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => $set('difference_kg', round((float) $get('actual_qty_kg') - (float) $get('system_qty_kg'), 3))),
                        TextInput::make('difference_kg')->numeric()->readOnly(),
                        TextInput::make('notes'),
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
                TextColumn::make('number')->label('No.')->searchable()->weight('medium'),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('items_count')->label('Jumlah Lot')->counts('items'),
                TextColumn::make('items_sum_difference_kg')->label('Total Selisih (kg)')->sum('items', 'difference_kg')->numeric(2)->alignEnd()
                    ->color(fn ($state) => (float) $state < 0 ? 'danger' : ((float) $state > 0 ? 'success' : null)),
                Ui::status(),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function documentActions(): array
    {
        return [
            PostAction::make('post', 'Posting Penyesuaian', fn (StockOpname $r) => PostingService::postOpname($r),
                fn (StockOpname $r) => $r->status === 'draft', 'success', 'heroicon-o-clipboard-document-check',
                'Saldo setiap lot akan disesuaikan dengan hasil hitung fisik.'),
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
            'index' => Pages\ListStockOpnames::route('/'),
            'create' => Pages\CreateStockOpname::route('/create'),
            'view' => Pages\ViewStockOpname::route('/{record}'),
            'edit' => Pages\EditStockOpname::route('/{record}/edit'),
        ];
    }
}
