<?php

namespace Tests\Feature;

use App\Filament\Pages\ChangePassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_change_own_password(): void
    {
        $user = User::factory()->create(['password' => 'password', 'is_active' => true]);
        $this->actingAs($user);

        Livewire::test(ChangePassword::class)
            ->fillForm(['current_password' => 'salah', 'password' => 'RahasiaBaru1', 'password_confirmation' => 'RahasiaBaru1'])
            ->call('save')
            ->assertHasFormErrors(['current_password']);

        Livewire::test(ChangePassword::class)
            ->fillForm(['current_password' => 'password', 'password' => 'RahasiaBaru1', 'password_confirmation' => 'RahasiaBaru1'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('RahasiaBaru1', $user->fresh()->password));
    }

    public function test_help_pages_open_for_any_user(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true]));
        foreach (['faq', 'panduan', 'tentang', 'ganti-password'] as $slug) {
            $this->get("/admin/{$slug}")->assertOk();
        }
    }
}
