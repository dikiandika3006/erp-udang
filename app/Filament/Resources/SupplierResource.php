<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages;
use App\Models\Supplier;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'Supplier / Tambak';
    protected static ?string $pluralModelLabel = 'Supplier / Tambak';
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true)->maxLength(20),
            TextInput::make('name')->label('Nama')->required(),
            Select::make('type')->label('Jenis')->options(Supplier::TYPES)->default('tambak')->required()->native(false),
            TextInput::make('owner_name')->label('Pemilik / PIC'),
            TextInput::make('phone')->label('Telepon')->tel(),
            TextInput::make('city')->label('Kota / Kabupaten'),
            TextInput::make('pond_area_ha')->label('Luas Tambak')->numeric()->suffix('ha'),
            TextInput::make('certification')->label('Sertifikasi')->placeholder('CBIB, BAP, ASC'),
            Textarea::make('address')->label('Alamat')->columnSpanFull(),
            Textarea::make('notes')->label('Catatan')->columnSpanFull(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable()->weight('medium'),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('type')->label('Jenis')->badge()->formatStateUsing(fn ($state) => Supplier::TYPES[$state] ?? $state),
                TextColumn::make('owner_name')->label('PIC')->toggleable(),
                TextColumn::make('city')->label('Kota')->searchable(),
                TextColumn::make('phone')->label('Telepon'),
                TextColumn::make('certification')->label('Sertifikasi')->toggleable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->label('Jenis')->options(Supplier::TYPES),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSuppliers::route('/')];
    }
}
