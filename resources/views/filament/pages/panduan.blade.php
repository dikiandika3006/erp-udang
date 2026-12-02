<x-filament-panels::page>
    <x-filament::section>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
            <div>
                <div style="font-weight:700;font-size:1.1rem">{{ config('erp.name') }} · Versi {{ config('erp.version') }}</div>
                <div style="opacity:.7">Panduan langkah demi langkah untuk setiap modul.</div>
            </div>
            <x-filament::button tag="a" href="javascript:window.print()" icon="heroicon-m-printer" color="gray">Cetak / Simpan PDF</x-filament::button>
        </div>
        <div style="margin-top:1rem;display:flex;flex-wrap:wrap;gap:.5rem">
            @foreach ($this->getChapters() as $i => $ch)
                <a href="#bab-{{ $i }}"><x-filament::badge color="primary">{{ $ch[0] }}</x-filament::badge></a>
            @endforeach
        </div>
    </x-filament::section>

    @foreach ($this->getChapters() as $i => [$title, $icon, $intro, $steps, $tips])
        <div id="bab-{{ $i }}" style="scroll-margin-top:5rem">
            <x-filament::section :heading="$title" :icon="$icon" :description="$intro">
                <ol style="list-style:decimal;margin-left:1.4rem;line-height:1.8">
                    @foreach ($steps as $s)
                        <li style="padding-left:.25rem">{!! $s !!}</li>
                    @endforeach
                </ol>
                @foreach ($tips as $t)
                    <div style="margin-top:.75rem;padding:.6rem .8rem;border-radius:.5rem;border-left:3px solid rgb(14,165,233);background:rgba(14,165,233,.08)">
                        💡 {!! $t !!}
                    </div>
                @endforeach
            </x-filament::section>
        </div>
    @endforeach
</x-filament-panels::page>
