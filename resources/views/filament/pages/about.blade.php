<x-filament-panels::page>
    <x-filament::section>
        <div style="display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap">
            <img src="{{ asset('images/favicon.svg') }}" alt="" style="width:4.5rem;height:4.5rem">
            <div>
                <div style="font-size:1.6rem;font-weight:800;line-height:1.2">{{ config('erp.name') }}</div>
                <div style="opacity:.7;margin-top:.25rem">{{ config('erp.tagline') }}</div>
                <div style="margin-top:.6rem;display:flex;gap:.5rem;flex-wrap:wrap">
                    <x-filament::badge color="primary">Versi {{ config('erp.version') }}</x-filament::badge>
                    <x-filament::badge color="success" icon="heroicon-m-calendar">Dibuat {{ $this->getInfo()['Dibuat'] }}</x-filament::badge>
                </div>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section heading="Bantuan & Dokumentasi" icon="heroicon-o-book-open">
        <div style="display:flex;gap:.75rem;flex-wrap:wrap">
            <x-filament::button tag="a" :href="\App\Filament\Pages\Panduan::getUrl()" icon="heroicon-m-book-open">Buka Buku Panduan</x-filament::button>
            <x-filament::button tag="a" :href="\App\Filament\Pages\Faq::getUrl()" icon="heroicon-m-question-mark-circle" color="gray">Lihat FAQ</x-filament::button>
            <x-filament::button tag="a" :href="\App\Filament\Pages\ChangePassword::getUrl()" icon="heroicon-m-key" color="gray">Ganti Password</x-filament::button>
        </div>
    </x-filament::section>

    <x-filament::section heading="Informasi Aplikasi" icon="heroicon-o-information-circle">
        <table style="width:100%;border-collapse:collapse">
            @foreach ($this->getInfo() as $label => $value)
                <tr style="border-bottom:1px solid rgba(127,127,127,.15)">
                    <td style="padding:.6rem 0;width:40%;opacity:.7">{{ $label }}</td>
                    <td style="padding:.6rem 0;font-weight:600">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    </x-filament::section>

    <x-filament::section heading="Riwayat Versi" icon="heroicon-o-clock">
        @foreach ($this->getChangelog() as $c)
            <div style="margin-bottom:1rem">
                <div style="display:flex;gap:.5rem;align-items:center">
                    <x-filament::badge>{{ $c['version'] }}</x-filament::badge>
                    <span style="opacity:.7">{{ $c['date_label'] }}</span>
                </div>
                <ul style="margin:.5rem 0 0 1.25rem;list-style:disc;line-height:1.7">
                    @foreach ($c['notes'] as $n)
                        <li>{{ $n }}</li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </x-filament::section>
</x-filament-panels::page>
