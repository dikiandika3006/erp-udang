<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;

class Ui
{
    public const STATUS_COLORS = [
        'draft' => 'gray',
        'disetujui' => 'info',
        'dikonfirmasi' => 'info',
        'proses' => 'warning',
        'sebagian' => 'warning',
        'diposting' => 'success',
        'selesai' => 'success',
        'batal' => 'danger',
    ];

    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'disetujui' => 'Disetujui',
        'dikonfirmasi' => 'Dikonfirmasi',
        'proses' => 'Sedang Proses',
        'sebagian' => 'Sebagian',
        'diposting' => 'Diposting',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ];

    public static function status(string $name = 'status'): TextColumn
    {
        return TextColumn::make($name)
            ->label('Status')
            ->badge()
            ->formatStateUsing(fn (?string $state) => self::STATUS_LABELS[$state] ?? $state)
            ->color(fn (?string $state) => self::STATUS_COLORS[$state] ?? 'gray')
            ->sortable();
    }

    public static function kg(string $name, string $label = 'Berat (kg)', bool $sum = false): TextColumn
    {
        $col = TextColumn::make($name)->label($label)->numeric(2)->alignEnd()->sortable();

        return $sum ? $col->summarize(Sum::make()->label('Total')->numeric(2)) : $col;
    }

    public static function rupiah(string $name, string $label, bool $sum = false): TextColumn
    {
        $col = TextColumn::make($name)->label($label)->money('IDR', locale: 'id')->alignEnd()->sortable();

        return $sum ? $col->summarize(Sum::make()->label('Total')->money('IDR', locale: 'id')) : $col;
    }

    public static function kgInput(string $name, string $label = 'Berat (kg)'): TextInput
    {
        return TextInput::make($name)->label($label)->numeric()->minValue(0)->step(0.001)->suffix('kg');
    }

    public static function rpInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->numeric()->minValue(0)->prefix('Rp')->default(0);
    }

    public static function fmtKg($v): string
    {
        return number_format((float) $v, 2, ',', '.') . ' kg';
    }

    public static function fmtRp($v): string
    {
        return 'Rp ' . number_format((float) $v, 0, ',', '.');
    }
}
