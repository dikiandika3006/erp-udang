<x-filament-panels::page>
    <div style="display:flex;flex-direction:column;gap:1.5rem">
        @foreach ($this->getFaqs() as $group => $items)
            <x-filament::section :heading="$group" icon="heroicon-o-bookmark">
                <div style="display:flex;flex-direction:column;gap:.75rem">
                    @foreach ($items as [$q, $a])
                        <x-filament::section collapsible collapsed compact :heading="$q">
                            <div style="line-height:1.7">{!! $a !!}</div>
                        </x-filament::section>
                    @endforeach
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
