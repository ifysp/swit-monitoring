{{-- File: resources/views/filament/movement-history.blade.php  (FILE BARU — buat folder resources/views/filament) --}}
{{-- Isi pop-up "Riwayat penempatan" untuk Alat USG & PC. --}}

@if ($movements->isEmpty())
    <p style="text-align:center; padding:1.5rem; opacity:.6;">Belum ada riwayat penempatan.</p>
@else
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
            <thead>
                <tr style="text-align:left; border-bottom:1px solid rgba(128,128,128,.3);">
                    <th style="padding:.5rem;">Tanggal</th>
                    <th style="padding:.5rem;">Dari</th>
                    <th style="padding:.5rem;"></th>
                    <th style="padding:.5rem;">Ke</th>
                    <th style="padding:.5rem;">Alasan</th>
                    <th style="padding:.5rem;">Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($movements as $m)
                    <tr style="border-bottom:1px solid rgba(128,128,128,.15); vertical-align:top;">
                        <td style="padding:.5rem; white-space:nowrap;">{{ $m->moved_at?->format('d/m/Y') }}</td>
                        <td style="padding:.5rem;">
                            @if ($m->fromRoom)
                                <strong>{{ $m->fromRoom->name }}</strong><br>
                                <span style="opacity:.6;">{{ $m->fromRoom->customer?->name }}</span>
                            @else
                                <span style="opacity:.6;">Gudang</span>
                            @endif
                        </td>
                        <td style="padding:.5rem; opacity:.5;">→</td>
                        <td style="padding:.5rem;">
                            @if ($m->toRoom)
                                <strong>{{ $m->toRoom->name }}</strong><br>
                                <span style="opacity:.6;">{{ $m->toRoom->customer?->name }}</span>
                            @else
                                <span style="opacity:.6;">Gudang</span>
                            @endif
                        </td>
                        <td style="padding:.5rem;">{{ $m->reason ?? '-' }}</td>
                        <td style="padding:.5rem; white-space:nowrap; opacity:.7;">{{ $m->user?->name ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif