{{-- Halaman Laporan. Data disiapkan di app/Filament/Pages/Reports.php → getViewData(). --}}

<x-filament-panels::page>
    @php
        $rp = fn ($v) => \App\Support\Rupiah::format($v);
        $pct = fn ($part, $whole) => $whole > 0 ? min(100, (int) round($part / $whole * 100)) : 0;
        $periods = ['bulan' => 'Bulan Ini', 'bulan_lalu' => 'Bulan Lalu', 'tahun' => 'Tahun Ini', 'tahun_lalu' => 'Tahun Lalu'];
    @endphp

    <style>
        .swr-bar-track { height: .5rem; border-radius: 999px; background: rgba(128,128,128,.15); overflow: hidden; }
        .swr-bar { height: 100%; border-radius: 999px; }
        .swr-kpi { border: 1px solid rgba(128,128,128,.2); border-radius: .9rem; padding: 1rem 1.1rem; display: flex; flex-direction: column; gap: .35rem; background: rgba(128,128,128,.04); }
        .swr-kpi-label { display: flex; align-items: center; gap: .45rem; font-size: .8rem; opacity: .7; }
        .swr-kpi-value { font-size: 1.35rem; font-weight: 700; white-space: nowrap; }
        .swr-sub { font-size: .78rem; opacity: .6; }
        .swr-row { display: grid; gap: .35rem 1rem; padding: .7rem 0; border-bottom: 1px solid rgba(128,128,128,.12); }
        .swr-row:last-child { border-bottom: 0; }
        .swr-month { grid-template-columns: 7.5rem 1fr; align-items: center; }
        .swr-cust { grid-template-columns: minmax(12rem, 1.4fr) 5rem 1fr 1.3fr 1fr; align-items: center; }
        .swr-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .swr-head { font-size: .75rem; font-weight: 600; opacity: .6; padding-bottom: .4rem; border-bottom: 1px solid rgba(128,128,128,.25); }
        .swr-dot { display: inline-block; width: .6rem; height: .6rem; border-radius: 999px; margin-right: .35rem; }
        .swr-chip { padding: .4rem .8rem; border-radius: .55rem; font-size: .85rem; font-weight: 500; opacity: .75; }
        .swr-chip.is-active { background: rgba(var(--primary-500), .15); background: color-mix(in srgb, var(--primary-500) 18%, transparent); color: var(--primary-400); opacity: 1; }
        @media (max-width: 767px) {
            .swr-cust { grid-template-columns: 1fr auto; }
            .swr-cust .swr-hide-sm { display: none !important; }
            .swr-month { grid-template-columns: 1fr; }
        }
    </style>

    {{-- ===== Filter ===== --}}
    <div style="display:flex; flex-wrap:wrap; gap:.75rem; align-items:center; justify-content:space-between;">
        <div style="display:flex; gap:.25rem; padding:.25rem; border:1px solid rgba(128,128,128,.2); border-radius:.75rem; flex-wrap:wrap;">
            @foreach ($periods as $key => $label)
                <button type="button" wire:click="setPeriod('{{ $key }}')" class="swr-chip {{ $activePeriod === $key ? 'is-active' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:.5rem; align-items:center;">
            <x-filament::input.wrapper>
                <x-filament::input type="date" wire:model.live="from" />
            </x-filament::input.wrapper>
            <span style="opacity:.5;">–</span>
            <x-filament::input.wrapper>
                <x-filament::input type="date" wire:model.live="until" />
            </x-filament::input.wrapper>
            <x-filament::input.wrapper style="min-width:14rem;">
                <x-filament::input.select wire:model.live="customerId">
                    <option value="">Semua Customer</option>
                    @foreach ($customers as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    </div>

    {{-- ===== Ringkasan ===== --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:.75rem;">
        <div class="swr-kpi">
            <div class="swr-kpi-label"><x-filament::icon icon="heroicon-o-receipt-percent" style="width:1.1rem;height:1.1rem;color:var(--primary-500);" /> Total Penjualan</div>
            <div class="swr-kpi-value">{{ $totals['sales'] }}</div>
            <div class="swr-sub">{{ $totals['count'] }} Invoice</div>
        </div>
        <div class="swr-kpi">
            <div class="swr-kpi-label"><x-filament::icon icon="heroicon-o-check-circle" style="width:1.1rem;height:1.1rem;color:var(--success-500);" /> Sudah Dibayar</div>
            <div class="swr-kpi-value" style="color:var(--success-500);">{{ $totals['paid'] }}</div>
            <div class="swr-bar-track"><div class="swr-bar" style="width:{{ $totals['paidPercent'] }}%; background:var(--success-500);"></div></div>
            <div class="swr-sub">{{ $totals['paidPercent'] }}% Dari Penjualan</div>
        </div>
        <div class="swr-kpi">
            <div class="swr-kpi-label"><x-filament::icon icon="heroicon-o-exclamation-circle" style="width:1.1rem;height:1.1rem;color:var(--danger-500);" /> Sisa Tagihan</div>
            <div class="swr-kpi-value" style="color:var(--danger-500);">{{ $totals['outstanding'] }}</div>
            <div class="swr-sub">{{ $totals['unpaidCount'] }} Invoice Belum Lunas</div>
        </div>
        <div class="swr-kpi">
            <div class="swr-kpi-label"><x-filament::icon icon="heroicon-o-banknotes" style="width:1.1rem;height:1.1rem;color:var(--info-500);" /> Uang Masuk</div>
            <div class="swr-kpi-value">{{ $totals['received'] }}</div>
            <div class="swr-sub">Pembayaran Diterima Di Periode Ini</div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap:1rem; align-items:start;">
        {{-- ===== Per Bulan ===== --}}
        <x-filament::section heading="Per Bulan" style="grid-column: span 1;">
            <x-slot name="afterHeader">
                <div class="swr-sub" style="opacity:.8;">
                    <span class="swr-dot" style="background:var(--info-500);"></span>Penjualan
                    <span class="swr-dot" style="background:var(--success-500); margin-left:.75rem;"></span>Uang Masuk
                </div>
            </x-slot>
            @forelse ($byMonth as $row)
                <div class="swr-row swr-month">
                    <div>
                        <div style="font-weight:600; font-size:.875rem;">{{ $row['label'] }}</div>
                        <div class="swr-sub">{{ $row['count'] }} Invoice</div>
                    </div>
                    <div style="display:grid; gap:.3rem;">
                        <div style="display:grid; grid-template-columns:1fr 8.5rem; gap:.6rem; align-items:center;">
                            <div class="swr-bar-track"><div class="swr-bar" style="width:{{ $pct($row['sales'], $maxMonth) }}%; background:var(--info-500);"></div></div>
                            <div class="swr-num" style="font-size:.82rem;">{{ $rp($row['sales']) }}</div>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 8.5rem; gap:.6rem; align-items:center;">
                            <div class="swr-bar-track"><div class="swr-bar" style="width:{{ $pct($row['received'], $maxMonth) }}%; background:var(--success-500);"></div></div>
                            <div class="swr-num" style="font-size:.82rem; opacity:.75;">{{ $rp($row['received']) }}</div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="swr-sub" style="text-align:center; padding:1.5rem 0;">Tidak Ada Invoice</div>
            @endforelse
        </x-filament::section>

        <div style="display:grid; gap:1rem;">
            {{-- ===== Per Produk ===== --}}
            <x-filament::section heading="Per Produk">
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(140px, 1fr)); gap:.75rem;">
                    @foreach ($byProduct as $i => $row)
                        @php $color = $i === 0 ? 'var(--primary-500)' : 'var(--warning-500)'; @endphp
                        <div class="swr-kpi">
                            <div class="swr-kpi-label"><span class="swr-dot" style="background:{{ $color }};"></span>{{ $row['label'] }}</div>
                            <div class="swr-kpi-value">{{ $row['count'] }} <span class="swr-sub" style="font-weight:400;">Terjual</span></div>
                            <div class="swr-bar-track"><div class="swr-bar" style="width:{{ $pct($row['count'], $totalItems) }}%; background:{{ $color }};"></div></div>
                            <div class="swr-sub">{{ $pct($row['count'], $totalItems) }}% Dari Total</div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            {{-- ===== Unduh ===== --}}
            <x-filament::section heading="Unduh Excel">
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:.5rem;">
                    @foreach ([
                        ['exportInvoices', 'Invoice', 'heroicon-o-receipt-percent'],
                        ['exportTerms', 'Penagihan', 'heroicon-o-banknotes'],
                        ['exportAssets', 'Instalasi & Aset', 'heroicon-o-computer-desktop'],
                        ['exportPcs', 'Daftar PC', 'heroicon-o-cpu-chip'],
                        ['exportCustomers', 'Daftar Customer', 'heroicon-o-building-office-2'],
                    ] as [$method, $label, $icon])
                        <x-filament::button color="gray" outlined :icon="$icon" wire:click="{{ $method }}" style="justify-content:flex-start;">
                            {{ $label }}
                        </x-filament::button>
                    @endforeach
                </div>
            </x-filament::section>
        </div>
    </div>

    {{-- ===== Per Customer ===== --}}
    <x-filament::section heading="Per Customer">
        <div class="swr-row swr-cust swr-head">
            <div>Customer</div>
            <div class="swr-num swr-hide-sm">Invoice</div>
            <div class="swr-num swr-hide-sm">Penjualan</div>
            <div class="swr-hide-sm">Terbayar</div>
            <div class="swr-num">Sisa</div>
        </div>
        @forelse ($byCustomer as $row)
            @php $paidPct = $pct($row['paid'], $row['sales']); @endphp
            <div class="swr-row swr-cust">
                <div>
                    <div style="font-weight:600; font-size:.875rem;">{{ $row['name'] }}</div>
                    <div class="swr-sub" style="display:none;">{{ $row['count'] }} Invoice · {{ $rp($row['sales']) }}</div>
                </div>
                <div class="swr-num swr-hide-sm">{{ $row['count'] }}</div>
                <div class="swr-num swr-hide-sm">{{ $rp($row['sales']) }}</div>
                <div class="swr-hide-sm" style="display:grid; grid-template-columns:1fr 2.6rem; gap:.5rem; align-items:center;">
                    <div class="swr-bar-track"><div class="swr-bar" style="width:{{ $paidPct }}%; background:var(--success-500);"></div></div>
                    <div class="swr-sub swr-num">{{ $paidPct }}%</div>
                </div>
                <div class="swr-num" style="{{ $row['outstanding'] > 0 ? 'color:var(--danger-500); font-weight:600;' : 'opacity:.5;' }}">
                    {{ $row['outstanding'] > 0 ? $rp($row['outstanding']) : 'Lunas' }}
                </div>
            </div>
        @empty
            <div class="swr-sub" style="text-align:center; padding:1.5rem 0;">Tidak Ada Data</div>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
