<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 3;
    protected static ?string $modelLabel = 'Produk';
    protected static ?string $pluralModelLabel = 'Produk Udang';
    protected static ?string $slug = 'produk';
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas')->columns(3)->schema([
                TextInput::make('code')->label('Kode Produk')->required()->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama Produk')->helperText('Kosongkan untuk dibuat otomatis dari kombinasi di bawah.')->columnSpan(2),
                Select::make('category')->label('Kategori')->options(Product::CATEGORIES)->default('barang_jadi')->required()->native(false),
                TextInput::make('selling_price')->label('Harga Jual / kg')->numeric()->prefix('Rp'),
                TextInput::make('min_stock_kg')->label('Stok Minimum')->numeric()->suffix('kg'),
            ]),
            Section::make('Spesifikasi Udang')->columns(3)->schema([
                Select::make('shrimp_species_id')->label('Jenis Udang')->relationship('species', 'name')->required()->preload()->native(false),
                Select::make('product_form_id')->label('Bentuk')->relationship('form', 'code')->required()->preload()->native(false),
                Select::make('shrimp_size_id')->label('Size')->relationship('size', 'code', fn ($query) => $query->orderBy('sort_order'))->preload()->native(false),
                Select::make('grade_id')->label('Grade')->relationship('grade', 'code')->preload()->native(false),
                Select::make('freezing_method')->label('Cara Beku')->options(Product::FREEZING)->native(false),
                TextInput::make('glazing_percent')->label('Glazing')->numeric()->default(0)->suffix('%'),
                TextInput::make('packaging')->label('Kemasan')->placeholder('6 x 1,8 kg'),
                TextInput::make('net_weight_per_carton')->label('Berat Bersih / Karton')->numeric()->suffix('kg'),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable()->weight('medium'),
                TextColumn::make('name')->label('Nama')->searchable()->wrap()->extraCellAttributes(['style' => 'min-width:16rem']),
                TextColumn::make('category')->label('Kategori')->badge()
                    ->color(fn ($state) => match ($state) { 'bahan_baku' => 'warning', 'barang_jadi' => 'success', 'by_product' => 'gray', default => 'info' })
                    ->formatStateUsing(fn ($state) => Product::CATEGORIES[$state] ?? $state),
                TextColumn::make('form.code')->label('Bentuk')->badge()->color('primary'),
                TextColumn::make('size.code')->label('Size'),
                TextColumn::make('grade.code')->label('Grade'),
                TextColumn::make('freezing_method')->label('Beku')->formatStateUsing(fn ($state) => Product::FREEZING[$state] ?? $state)->toggleable(),
                TextColumn::make('glazing_percent')->label('Glazing')->suffix('%')->toggleable(),
                TextColumn::make('packaging')->label('Kemasan')->toggleable(),
                TextColumn::make('stock_lots_sum_qty_kg')->label('Stok (kg)')->sum('stockLots', 'qty_kg')->numeric(2)->alignEnd(),
                IconColumn::make('is_active')->label('Aktif')->boolean()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('category')->label('Kategori')->options(Product::CATEGORIES),
                SelectFilter::make('product_form_id')->label('Bentuk')->relationship('form', 'code'),
                SelectFilter::make('shrimp_size_id')->label('Size')->relationship('size', 'code'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageProducts::route('/')];
    }
}
