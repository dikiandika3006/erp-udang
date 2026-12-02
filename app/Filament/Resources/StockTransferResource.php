<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockTransferResource\Pages;
use App\Filament\Support\PostAction;
use App\Filament\Support\Ui;
use App\Models\StockLot;
use App\Models\StockTransfer;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StockTransferResource extends Resource
{
    protected static ?string $model = StockTransfer::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;
    protected static string|UnitEnum|null $navigationGroup = 'Persediaan';
    protected static ?int $navigationSort = 3;
    protected static ?string $modelLabel = 'Mutasi Gudang';
    protected static ?string $pluralModelLabel = 'Mutasi Antar Gudang';
    protected static ?string $slug = 'mutasi';
    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mutasi')->columns(4)->columnSpanFull()->schema([
                TextInput::make('number')->label('No. Mutasi')->default(fn () => DocNumber::next('MUT', StockTransfer::class))
                    ->required()->unique(ignoreRecord: true)->readOnly(),
                DatePicker::make('date')->label('Tanggal')->default(now())->required()->native(false)->displayFormat('d/m/Y'),
                Select::make('from_warehouse_id')->label('Dari Gudang')->relationship('fromWarehouse', 'name')->required()->live()->native(false),
                Select::make('to_warehouse_id')->label('Ke Gudang')->relationship('toWarehouse', 'name')->required()->different('from_warehouse_id')->native(false),
                Textarea::make('notes')->label('Catatan')->rows(1)->columnSpanFull(),
            ]),
            Section::make('Lot yang Dipindah')->columnSpanFull()->schema([
                Repeater::make('items')->hiddenLabel()->relationship()
                    ->table([TableColumn::make('Lot')->width('75%'), TableColumn::make('Berat (kg)')])
                    ->schema([
                        Select::make('stock_lot_id')
                            ->options(fn (Get $get) => StockLot::with(['product', 'warehouse'])->where('qty_kg', '>', 0)
                                ->where('warehouse_id', $get('../../from_warehouse_id'))->get()->pluck('label', 'id'))
                            ->getOptionLabelUsing(fn ($value) => StockLot::with(['product', 'warehouse'])->find($value)?->label)
                            ->searchable()->required(),
                        TextInput::make('qty_kg')->numeric()->required()->minValue(0.001),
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
                TextColumn::make('fromWarehouse.name')->label('Dari'),
                TextColumn::make('toWarehouse.name')->label('Ke'),
                TextColumn::make('items_sum_qty_kg')->label('Total (kg)')->sum('items', 'qty_kg')->numeric(2)->alignEnd(),
                Ui::status(),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function documentActions(): array
    {
        return [
            PostAction::make('post', 'Posting Mutasi', fn (StockTransfer $r) => PostingService::postTransfer($r),
                fn (StockTransfer $r) => $r->status === 'draft', 'success', 'heroicon-o-arrows-right-left'),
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
            'index' => Pages\ListStockTransfers::route('/'),
            'create' => Pages\CreateStockTransfer::route('/create'),
            'view' => Pages\ViewStockTransfer::route('/{record}'),
            'edit' => Pages\EditStockTransfer::route('/{record}/edit'),
        ];
    }
}
