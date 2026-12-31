{{-- Tampilan menu Backup. Data dari app/Filament/Pages/Backups.php → getViewData(). --}}

<x-filament-panels::page>
    @php
        $size = fn ($b) => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 0, ',', '.') . ' KB';
    @endphp

    <style>
        .swb-card { border: 1px solid rgba(128,128,128,.2); border-radius: .9rem; padding: 1rem 1.1rem; display: flex; gap: .85rem; align-items: center; background: rgba(128,128,128,.04); }
        .swb-icon { width: 2.5rem; height: 2.5rem; border-radius: .7rem; display: grid; place-items: center; flex-shrink: 0; }
        .swb-label { font-size: .78rem; opacity: .65; }
        .swb-value { font-size: 1rem; font-weight: 700; }
        .swb-sub { font-size: .78rem; opacity: .6; }
        .swb-row { display: flex; align-items: center; gap: .9rem; padding: .8rem 0; border-bottom: 1px solid rgba(128,128,128,.12); }
        .swb-row:last-child { border-bottom: 0; }
        .swb-step { display: flex; gap: .75rem; align-items: flex-start; padding: .55rem 0; font-size: .875rem; line-height: 1.6; }
        .swb-num { width: 1.6rem; height: 1.6rem; border-radius: 999px; display: grid; place-items: center; font-size: .78rem; font-weight: 700; flex-shrink: 0; background: color-mix(in srgb, var(--primary-500) 18%, transparent); color: var(--primary-400); }
        @media (max-width: 639px) { .swb-hide-sm { display: none; } }
    </style>

    {{-- ===== Status ===== --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:.75rem;">
        @php $tone = $isFresh ? 'success' : 'danger'; @endphp
        <div class="swb-card">
            <div class="swb-icon" style="background:color-mix(in srgb, var(--{{ $tone }}-500) 16%, transparent); color:var(--{{ $tone }}-500);">
                <x-filament::icon :icon="$isFresh ? 'heroicon-o-shield-check' : 'heroicon-o-exclamation-triangle'" style="width:1.3rem;height:1.3rem;" />
            </div>
            <div>
                <div class="swb-label">Backup Terakhir</div>
                <div class="swb-value" style="color:var(--{{ $tone }}-500);">{{ $latest ? $latest['date']->locale('id')->diffForHumans() : 'Belum Ada' }}</div>
                <div class="swb-sub">{{ $latest ? $latest['date']->format('d/m/Y H:i') : 'Klik Buat Backup Sekarang' }}</div>
            </div>
        </div>
        <div class="swb-card">
            <div class="swb-icon" style="background:color-mix(in srgb, var(--primary-500) 16%, transparent); color:var(--primary-500);">
                <x-filament::icon icon="heroicon-o-clock" style="width:1.3rem;height:1.3rem;" />
            </div>
            <div>
                <div class="swb-label">Backup Otomatis</div>
                <div class="swb-value">Setiap Hari {{ $runAt }}</div>
                <div class="swb-sub">Disimpan {{ $keepDays }} Hari</div>
            </div>
        </div>
        <div class="swb-card">
            <div class="swb-icon" style="background:color-mix(in srgb, var(--info-500) 16%, transparent); color:var(--info-500);">
                <x-filament::icon icon="heroicon-o-circle-stack" style="width:1.3rem;height:1.3rem;" />
            </div>
            <div>
                <div class="swb-label">Tersimpan Di Server</div>
                <div class="swb-value">{{ $backups->count() }} File</div>
                <div class="swb-sub">Total {{ $size($totalSize) }}</div>
            </div>
        </div>
    </div>

    {{-- ===== Daftar Backup ===== --}}
    <x-filament::section heading="Daftar Backup">
        <x-slot name="afterHeader">
            <span class="swb-sub">Unduh Berkala & Simpan Di Luar Server</span>
        </x-slot>

        @forelse ($backups as $b)
            <div class="swb-row" wire:key="{{ $b['name'] }}">
                <div class="swb-icon swb-hide-sm" style="background:rgba(128,128,128,.12);">
                    <x-filament::icon icon="heroicon-o-archive-box" style="width:1.2rem;height:1.2rem;opacity:.75;" />
                </div>
                <div style="flex:1; min-width:0;">
                    <div style="display:flex; align-items:center; gap:.5rem; flex-wrap:wrap;">
                        <span style="font-weight:600; font-size:.9rem;">{{ $b['date']->locale('id')->translatedFormat('l, j F Y') }}</span>
                        @if ($loop->first)
                            <x-filament::badge color="success" size="sm">Terbaru</x-filament::badge>
                        @endif
                    </div>
                    <div class="swb-sub" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        Jam {{ $b['date']->format('H:i') }} · {{ $size($b['size']) }} · <span style="font-family:monospace;">{{ $b['name'] }}</span>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:.25rem; flex-shrink:0;">
                    <x-filament::button size="sm" icon="heroicon-o-arrow-down-tray" wire:click="download('{{ $b['name'] }}')">
                        Unduh
                    </x-filament::button>
                    {{ ($this->deleteBackupAction)(['name' => $b['name']]) }}
                </div>
            </div>
        @empty
            <div style="text-align:center; padding:2rem 0;">
                <x-filament::icon icon="heroicon-o-archive-box" style="width:2rem;height:2rem;margin:0 auto .5rem;opacity:.4;" />
                <div style="font-weight:600;">Belum Ada Backup</div>
            </div>
        @endforelse
    </x-filament::section>

    {{-- ===== Cara Restore ===== --}}
    <x-filament::section heading="Cara Memulihkan Data (Restore)" icon="heroicon-o-arrow-path" collapsible collapsed>
        @foreach ([
            'Unduh file backup, lalu ekstrak (klik kanan → <em>Extract All</em>).',
            '<strong>Database:</strong> MySQL Workbench → <em>Server → Data Import</em> → <em>Import From Self-Contained File</em> → pilih <code>database.sql</code> → database <code>swit_monitoring</code> → <em>Start Import</em>.',
            '<strong>File Upload:</strong> salin isi folder <code>files</code> ke <code>storage/app/public</code> di project.',
            'Pastikan <code>APP_KEY</code> di <code>.env</code> sama dengan saat backup dibuat, agar password Tricefy tetap terbaca.',
            'Jalankan <code>php artisan optimize:clear</code>.',
        ] as $step)
            <div class="swb-step">
                <span class="swb-num">{{ $loop->iteration }}</span>
                <div>{!! $step !!}</div>
            </div>
        @endforeach
    </x-filament::section>

</x-filament-panels::page>
