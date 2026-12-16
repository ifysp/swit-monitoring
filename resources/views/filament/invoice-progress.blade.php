{{-- File: resources/views/filament/invoice-progress.blade.php  (FILE BARU) --}}
{{-- Kartu progres tahapan invoice: bar 7 segmen + kartu tiap tahap + langkah berikutnya. --}}
{{-- Dipanggil dari infolist InvoiceResource lewat View::make('filament.invoice-progress'). --}}

@php
    /** @var \App\Models\Invoice $record */
    $record = $getRecord();
    $stages = $record->stages();
    $percent = $record->progressPercent($stages);
    $current = $record->currentStage($stages);
    $hint = $record->nextStepHint($stages);

    $fmt = fn ($date) => $date ? \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') : null;

    $primary = 'var(--primary-500, #14b8a6)';
    $warning = 'var(--warning-500, #f59e0b)';
    $success = 'var(--success-500, #10b981)';
@endphp

<div style="border:1px solid rgba(128,128,128,.2); border-radius:.9rem; padding:1.1rem 1.25rem; display:flex; flex-direction:column; gap:1rem;">

    {{-- Judul + persentase --}}
    <div style="display:flex; justify-content:space-between; align-items:baseline; gap:1rem; flex-wrap:wrap;">
        <div>
            <div style="font-size:.75rem; text-transform:uppercase; letter-spacing:.05em; opacity:.6;">Tahap saat ini</div>
            <div style="font-size:1.15rem; font-weight:700;">
                {{ $current['label'] ?? 'Selesai' }}
                @if (! $current)
                    <span style="color:{{ $success }};">✓</span>
                @endif
            </div>
        </div>
        <div style="font-size:1.6rem; font-weight:800; color:{{ $percent === 100 ? $success : $primary }};">{{ $percent }}%</div>
    </div>

    {{-- Bar 7 segmen --}}
    <div style="display:grid; grid-template-columns:repeat({{ count($stages) }}, 1fr); gap:4px;">
        @foreach ($stages as $s)
            @php
                $isCurrent = $current && $current['key'] === $s['key'];
                $bg = $s['done'] ? $primary : ($isCurrent ? $warning : 'rgba(128,128,128,.2)');
            @endphp
            <div style="height:8px; border-radius:999px; background:{{ $bg }};"></div>
        @endforeach
    </div>

    {{-- Kartu tiap tahap --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr)); gap:.6rem;">
        @foreach ($stages as $i => $s)
            @php
                $isCurrent = $current && $current['key'] === $s['key'];
                $border = $s['done'] ? $primary : ($isCurrent ? $warning : 'rgba(128,128,128,.25)');
                $tint = $s['done'] ? 'rgba(20,184,166,.07)' : ($isCurrent ? 'rgba(245,158,11,.08)' : 'transparent');
            @endphp
            <div style="border:1px solid {{ $border }}; background:{{ $tint }}; border-radius:.7rem; padding:.6rem .75rem;">
                <div style="display:flex; align-items:center; gap:.45rem; font-weight:600; font-size:.875rem;">
                    <span style="display:inline-flex; width:1.35rem; height:1.35rem; border-radius:999px; align-items:center; justify-content:center; font-size:.7rem; font-weight:700; color:#fff;
                        background:{{ $s['done'] ? $primary : ($isCurrent ? $warning : 'rgba(128,128,128,.45)') }};">
                        {{ $s['done'] ? '✓' : $i + 1 }}
                    </span>
                    {{ $s['label'] }}
                </div>
                <div style="font-size:.78rem; margin-top:.3rem; opacity:.75;">
                    {{ $fmt($s['date']) ?? ($s['done'] ? 'Selesai' : ($isCurrent ? 'Sedang berjalan' : 'Belum')) }}
                </div>
                @if ($s['note'])
                    <div style="font-size:.72rem; margin-top:.1rem; opacity:.6;">{{ $s['note'] }}</div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Langkah berikutnya --}}
    <div style="border-radius:.6rem; padding:.6rem .85rem; font-size:.875rem;
        background:{{ $current ? 'rgba(245,158,11,.1)' : 'rgba(16,185,129,.1)' }};
        border:1px solid {{ $current ? 'rgba(245,158,11,.35)' : 'rgba(16,185,129,.35)' }};">
        <strong>{{ $current ? 'Langkah berikutnya:' : 'Status:' }}</strong> {{ $hint }}
    </div>
</div>