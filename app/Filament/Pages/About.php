<?php

namespace App\Filament\Pages;

use BackedEnum;
use Composer\InstalledVersions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

class About extends Page
{
    protected string $view = 'filament.pages.about';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInformationCircle;
    protected static string|UnitEnum|null $navigationGroup = 'Bantuan';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Tentang Aplikasi';
    protected static ?string $title = 'Tentang Aplikasi';
    protected static ?string $slug = 'tentang';

    protected static function tanggal(string $d): string
    {
        return Carbon::parse($d)->locale('id')->translatedFormat('j F Y');
    }

    public function getInfo(): array
    {
        return [
            'Nama Aplikasi' => config('erp.name'),
            'Versi' => config('erp.version'),
            'Dibuat' => self::tanggal(config('erp.created_at')),
            'Rilis Versi Ini' => self::tanggal(config('erp.released_at')),
            'Framework' => 'Laravel ' . app()->version() . ' · Filament ' . InstalledVersions::getPrettyVersion('filament/filament'),
            'PHP / Database' => 'PHP ' . PHP_VERSION . ' · MySQL',
        ];
    }

    public function getChangelog(): array
    {
        return collect(config('erp.changelog'))->map(fn ($c) => $c + ['date_label' => self::tanggal($c['date'])])->all();
    }
}
