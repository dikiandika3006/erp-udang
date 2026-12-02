<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Throwable;

class PostAction
{
    /**
     * Tombol aksi dokumen (posting/setujui/selesaikan) dengan konfirmasi & notifikasi error yang ramah.
     */
    public static function make(string $name, string $label, Closure $handler, Closure $visible, string $color = 'success', string $icon = 'heroicon-o-check-circle', ?string $description = null): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->requiresConfirmation()
            ->modalHeading($label)
            ->modalDescription($description ?? 'Setelah diproses, dokumen tidak dapat diubah lagi. Lanjutkan?')
            ->visible($visible)
            ->authorize(fn ($record) => auth()->user()?->can('update', $record))
            ->action(function ($record, $livewire) use ($handler, $label) {
                try {
                    $handler($record);
                } catch (Throwable $e) {
                    Notification::make()->title('Gagal: ' . $label)->body($e->getMessage())->danger()->persistent()->send();

                    return;
                }
                Notification::make()->title($label . ' berhasil')->success()->send();
                $livewire->redirect($livewire::getResource()::getUrl('view', ['record' => $record]));
            });
    }
}
