{{-- File: resources/views/filament/pages/reports.blade.php  (FILE BARU — buat folder resources/views/filament/pages) --}}
{{-- Tampilan halaman Laporan. Data disiapkan di app/Filament/Pages/Reports.php → getViewData(). --}}

<x-filament-panels::page>
    @php
        $rp = fn ($v) => \App\Support\Rupiah::format($v);
        $th = 'padding:.55rem .75rem; text-align:left; font-weight:600; font-size:.8rem; opacity:.7; border-bottom:1px solid rgba(128,128,128,.25);';
        $td = 'padding:.55rem .75rem; border-bottom:1px solid rgba(128,128,128,.12);';
        $num = 'text-align:right; white-space:nowrap;';
        $card = 'border:1px solid rgba(128,128,128,.2); border-radius:.75rem; padding:.9rem 1rem;';
    @endphp

    {{-- ===== Filter ===== --}}
    <x-filament::section>
        <div style="display:flex; flex-wrap:wrap; gap:1rem; align-items:flex-end;">
            <label style="display:flex; flex-direction:column; gap:.3rem; font-size:.85rem;">
                Dari tanggal
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model.live="from" />
                </x-filament::input.wrapper>
            </label>
            <label style="display:flex; flex-direction:column; gap:.3rem; font-size:.85rem;">
                Sampai tanggal
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model.live="until" />
                </x-filament::input.wrapper>
            </label>
            <label style="display:flex; flex-direction:column; gap:.3rem; font-size:.85rem; min-width:16rem;">
                Customer
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="customerId">
                        <option value="">Semua customer</option>
                        @foreach ($customers as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
                <x-filament::button size="sm" color="gray" wire:click="setPeriod('bulan')">Bulan ini</x-filament::button>
                <x-filament::button size="sm" color="gray" wire:click="setPeriod('bulan_lalu')">Bulan lalu</x-filament::button>
                <x-filament::button size="sm" color="gray" wire:click="setPeriod('tahun')">Tahun ini</x-filament::button>
                <x-filament::button size="sm" color="gray" wire:click="setPeriod('tahun_lalu')">Tahun lalu</x-filament::button>
            </div>
        </div>
        <p style="margin-top:.75rem; font-size:.8rem; opacity:.65;">
            Periode: <strong>{{ $periodLabel }}</strong>. Tombol <strong>Unduh Excel</strong> di kanan atas memakai filter ini.
        </p>
    </x-filament::section>

    {{-- ===== Ringkasan ===== --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:.75rem;">
        <div style="{{ $card }}"><div style="font-size:.75rem; opacity:.6;">Invoice terbit</div><div style="font-size:1.3rem; font-weight:700;">{{ $totals['count'] }}</div></div>
        <div style="{{ $card }}"><div style="font-size:.75rem; opacity:.6;">Total penjualan</div><div style="font-size:1.3rem; font-weight:700;">{{ $totals['sales'] }}</div></div>
        <div style="{{ $card }}"><div style="font-size:.75rem; opacity:.6;">Sudah dibayar (dari invoice ini)</div><div style="font-size:1.3rem; font-weight:700; color:var(--success-600, #059669);">{{ $totals['paid'] }}</div></div>
        <div style="{{ $card }}"><div style="font-size:.75rem; opacity:.6;">Sisa tagihan (dari invoice ini)</div><div style="font-size:1.3rem; font-weight:700; color:var(--danger-600, #dc2626);">{{ $totals['outstanding'] }}</div></div>
        <div style="{{ $card }}"><div style="font-size:.75rem; opacity:.6;">Uang masuk dalam periode</div><div style="font-size:1.3rem; font-weight:700;">{{ $totals['received'] }}</div></div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(420px, 1fr)); gap:1rem;">
        {{-- ===== Per bulan ===== --}}
        <x-filament::section heading="Per bulan">
            <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
                <thead><tr><th style="{{ $th }}">Bulan</th><th style="{{ $th }}{{ $num }}">Invoice</th><th style="{{ $th }}{{ $num }}">Penjualan</th><th style="{{ $th }}{{ $num }}">Uang masuk</th></tr></thead>
                <tbody>
                    @forelse ($byMonth as $row)
                        <tr>
                            <td style="{{ $td }}">{{ $row['label'] }}</td>
                            <td style="{{ $td }}{{ $num }}">{{ $row['count'] }}</td>
                            <td style="{{ $td }}{{ $num }}">{{ $rp($row['sales']) }}</td>
                            <td style="{{ $td }}{{ $num }}">{{ $rp($row['received']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="{{ $td }} text-align:center; opacity:.6;">Tidak ada invoice pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        {{-- ===== Per produk ===== --}}
        <x-filament::section heading="Per produk">
            <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
                <thead><tr><th style="{{ $th }}">Produk</th><th style="{{ $th }}{{ $num }}">Jumlah terjual (lisensi/akun)</th></tr></thead>
                <tbody>
                    @foreach ($byProduct as $row)
                        <tr><td style="{{ $td }}">{{ $row['label'] }}</td><td style="{{ $td }}{{ $num }}">{{ $row['count'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>
    </div>

    {{-- ===== Per customer ===== --}}
    <x-filament::section heading="Per customer">
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
                <thead><tr>
                    <th style="{{ $th }}">Customer</th><th style="{{ $th }}{{ $num }}">Invoice</th>
                    <th style="{{ $th }}{{ $num }}">Penjualan</th><th style="{{ $th }}{{ $num }}">Terbayar</th><th style="{{ $th }}{{ $num }}">Sisa</th>
                </tr></thead>
                <tbody>
                    @forelse ($byCustomer as $row)
                        <tr>
                            <td style="{{ $td }}">{{ $row['name'] }}</td>
                            <td style="{{ $td }}{{ $num }}">{{ $row['count'] }}</td>
                            <td style="{{ $td }}{{ $num }}">{{ $rp($row['sales']) }}</td>
                            <td style="{{ $td }}{{ $num }}">{{ $rp($row['paid']) }}</td>
                            <td style="{{ $td }}{{ $num }} {{ $row['outstanding'] > 0 ? 'color:var(--danger-600, #dc2626); font-weight:600;' : '' }}">{{ $rp($row['outstanding']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="{{ $td }} text-align:center; opacity:.6;">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>