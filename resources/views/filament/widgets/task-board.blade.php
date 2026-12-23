{{-- File: resources/views/filament/widgets/task-board.blade.php  (FILE BARU — UI-01) --}}
@php
    $dot = ['danger' => '#f43f5e', 'warning' => '#f59e0b', 'gray' => '#64748b'];
    $tabs = ['all' => 'Semua', 'danger' => 'Mendesak', 'warning' => 'Minggu Ini'];
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Perlu Dikerjakan</x-slot>

        <x-slot name="afterHeader">
            <div style="display:flex; gap:.25rem; flex-wrap:wrap;" role="group" aria-label="Filter daftar">
                @foreach ($tabs as $key => $label)
                    <button type="button"
                        wire:click="setFilter('{{ $key }}')"
                        aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                        style="font-size:.8125rem; padding:.3rem .7rem; border-radius:999px; border:0; cursor:pointer;
                               {{ $filter === $key ? 'background:rgba(128,128,128,.22); font-weight:600;' : 'background:transparent; opacity:.7;' }}">
                        {{ $label }} {{ $counts[$key] }}
                    </button>
                @endforeach
            </div>
        </x-slot>

        @if ($items->isEmpty())
            <div style="padding:1.5rem 0; text-align:center; opacity:.7; font-size:.875rem;">
                Tidak Ada Yang Perlu Dikerjakan. Semua Beres.
            </div>
        @else
            <div style="margin:-.25rem -1.5rem;">
                @foreach ($items as $item)
                    <div style="display:flex; align-items:center; gap:.875rem; padding:.7rem 1.5rem; {{ $loop->first ? '' : 'border-top:1px solid rgba(128,128,128,.15);' }}">
                        <span aria-hidden="true" style="width:.5rem; height:.5rem; border-radius:999px; flex:none; background:{{ $dot[$item['level']] ?? $dot['gray'] }};"></span>
                        <div style="flex:1; min-width:0;">
                            <div style="font-size:.875rem; font-weight:600;">{{ $item['title'] }}</div>
                            <div style="font-size:.8125rem; opacity:.65; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $item['subtitle'] }}</div>
                        </div>
                        <x-filament::button size="sm" color="gray" tag="a" :href="$item['url']">
                            {{ $item['action'] }}
                        </x-filament::button>
                    </div>
                @endforeach
            </div>

            @if ($total > \App\Filament\Widgets\TaskBoardWidget::LIMIT)
                <div style="margin-top:.9rem;">
                    <x-filament::link tag="button" wire:click="toggleShowAll" size="sm">
                        {{ $showAll ? 'Tampilkan Lebih Sedikit' : 'Lihat Semua (' . $total . ') →' }}
                    </x-filament::link>
                </div>
            @endif
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
