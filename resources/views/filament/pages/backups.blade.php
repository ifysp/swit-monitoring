{{-- File: resources/views/filament/pages/backups.blade.php  (FILE BARU) --}}
{{-- Tampilan menu Backup. Data dari app/Filament/Pages/Backups.php → getViewData(). --}}

<x-filament-panels::page>
    @php
        $th = 'padding:.6rem .75rem; text-align:left; font-weight:600; font-size:.8rem; opacity:.7; border-bottom:1px solid rgba(128,128,128,.25);';
        $td = 'padding:.6rem .75rem; border-bottom:1px solid rgba(128,128,128,.12); vertical-align:middle;';
        $size = fn ($b) => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 0, ',', '.') . ' KB';
    @endphp

    <x-filament::section>
        @if ($backups->isEmpty())
            <p style="text-align:center; padding:1.5rem; opacity:.6;">
                Belum ada backup. Klik <strong>Buat backup sekarang</strong> atau tunggu backup otomatis malam ini.
            </p>
        @else
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
                    <thead>
                        <tr>
                            <th style="{{ $th }}">File</th>
                            <th style="{{ $th }}">Dibuat</th>
                            <th style="{{ $th }} text-align:right;">Ukuran</th>
                            <th style="{{ $th }} text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($backups as $b)
                            <tr wire:key="{{ $b['name'] }}">
                                <td style="{{ $td }} font-family:monospace;">{{ $b['name'] }}</td>
                                <td style="{{ $td }}">
                                    {{ $b['date']->format('d/m/Y H:i') }}
                                    <span style="opacity:.55; font-size:.8rem;">· {{ $b['date']->locale('id')->diffForHumans() }}</span>
                                </td>
                                <td style="{{ $td }} text-align:right; white-space:nowrap;">{{ $size($b['size']) }}</td>
                                <td style="{{ $td }} text-align:right; white-space:nowrap;">
                                    <x-filament::button size="sm" icon="heroicon-o-arrow-down-tray" wire:click="download('{{ $b['name'] }}')">
                                        Unduh
                                    </x-filament::button>
                                    <x-filament::button size="sm" color="danger" outlined icon="heroicon-o-trash"
                                        wire:click="deleteBackup('{{ $b['name'] }}')"
                                        wire:confirm="Hapus {{ $b['name'] }}?">
                                        Hapus
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Cara memulihkan (restore)" collapsible collapsed>
        <ol style="padding-left:1.2rem; line-height:1.8; font-size:.875rem; list-style:decimal;">
            <li>Unduh file backup, lalu ekstrak (klik kanan → <em>Extract All</em>).</li>
            <li><strong>Database:</strong> MySQL Workbench → <em>Server → Data Import</em> → <em>Import from Self-Contained File</em> → pilih <code>database.sql</code> → pilih database <code>swit_monitoring</code> → <em>Start Import</em>.</li>
            <li><strong>File upload:</strong> salin isi folder <code>files</code> ke <code>storage/app/public</code> di project.</li>
            <li>Pastikan <code>APP_KEY</code> di <code>.env</code> sama dengan saat backup dibuat (agar password Tricefy terbaca).</li>
            <li>Jalankan <code>php artisan optimize:clear</code>.</li>
        </ol>
    </x-filament::section>
</x-filament-panels::page>