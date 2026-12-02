<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePassword extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.change-password';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Ganti Password';
    protected static ?string $slug = 'ganti-password';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Ganti Password')
                    ->description('Gunakan minimal 8 karakter. Setelah disimpan, sesi di perangkat lain akan keluar otomatis.')
                    ->icon('heroicon-o-key')
                    ->maxWidth('xl')
                    ->schema([
                        TextInput::make('current_password')->label('Password Lama')->password()->revealable()->required()
                            ->currentPassword(),
                        TextInput::make('password')->label('Password Baru')->password()->revealable()->required()
                            ->rule(Password::min(8))->different('current_password'),
                        TextInput::make('password_confirmation')->label('Ulangi Password Baru')->password()->revealable()->required()
                            ->same('password'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $user = auth()->user();
        $user->forceFill(['password' => Hash::make($data['password'])])->save();

        // perbarui hash sesi agar pengguna ini tetap login, perangkat lain logout
        if (request()->hasSession()) {
            request()->session()->put('password_hash_' . auth()->getDefaultDriver(), $user->getAuthPassword());
        }

        $this->form->fill();
        Notification::make()->title('Password berhasil diganti')->success()->send();
    }
}
