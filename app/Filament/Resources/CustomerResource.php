<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\Customer;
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

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'Customer';
    protected static ?string $pluralModelLabel = 'Customer';
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true)->maxLength(20),
            TextInput::make('name')->label('Nama')->required(),
            Select::make('type')->label('Jenis')->options(Customer::TYPES)->default('ekspor')->required()->native(false),
            TextInput::make('country')->label('Negara'),
            TextInput::make('contact_person')->label('Kontak'),
            TextInput::make('phone')->label('Telepon')->tel(),
            TextInput::make('email')->label('Email')->email(),
            Select::make('currency')->label('Mata Uang')->options(['IDR' => 'IDR', 'USD' => 'USD', 'JPY' => 'JPY', 'EUR' => 'EUR'])->default('IDR')->native(false),
            TextInput::make('payment_term_days')->label('Termin Bayar')->numeric()->default(0)->suffix('hari'),
            Textarea::make('address')->label('Alamat')->columnSpanFull(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable()->weight('medium'),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('type')->label('Jenis')->badge()->color(fn ($state) => $state === 'ekspor' ? 'info' : 'gray')->formatStateUsing(fn ($state) => Customer::TYPES[$state] ?? $state),
                TextColumn::make('country')->label('Negara')->searchable(),
                TextColumn::make('contact_person')->label('Kontak')->toggleable(),
                TextColumn::make('currency')->label('Mata Uang'),
                TextColumn::make('payment_term_days')->label('Termin')->suffix(' hari'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([SelectFilter::make('type')->label('Jenis')->options(Customer::TYPES)])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCustomers::route('/')];
    }
}
