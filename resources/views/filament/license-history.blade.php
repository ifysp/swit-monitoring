{{-- File: resources/views/filament/license-history.blade.php  (FILE BARU) --}}
{{-- Isi pop-up "Riwayat lisensi" ViewPoint. --}}

@if ($licenses->isEmpty())
    <p style="text-align:center; padding:1.5rem; opacity:.6;">Belum ada lisensi.</p>
@else
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
            <thead>
                <tr style="text-align:left; border-bottom:1px solid rgba(128,128,128,.3);">
                    <th style="padding:.5rem;">Dipasang</th>
                    <th style="padding:.5rem;">Jenis</th>
                    <th style="padding:.5rem;">Asal</th>
                    <th style="padding:.5rem;">Berlaku s.d.</th>
                    <th style="padding:.5rem;">File</th>
                    <th style="padding:.5rem;">Status</th>
                    <th style="padding:.5rem;">Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($licenses as $l)
                    <tr style="border-bottom:1px solid rgba(128,128,128,.15); vertical-align:top; {{ $l->is_active ? '' : 'opacity:.6;' }}">
                        <td style="padding:.5rem; white-space:nowrap;">{{ $l->issued_at?->format('d/m/Y') }}</td>
                        <td style="padding:.5rem;">
                            <span style="padding:.1rem .5rem; border-radius:999px; font-weight:600;
                                {{ $l->type?->value === 'final' ? 'background:rgba(16,185,129,.15); color:rgb(5,150,105);' : 'background:rgba(245,158,11,.15); color:rgb(217,119,6);' }}">
                                {{ $l->type?->getLabel() }}
                            </span>
                        </td>
                        <td style="padding:.5rem;">{{ $l->source_site_id ?? '-' }}</td>
                        <td style="padding:.5rem; white-space:nowrap;">{{ $l->valid_until?->format('d/m/Y') ?? '-' }}</td>
                        <td style="padding:.5rem;">
                            <a href="{{ $l->file_url }}" target="_blank" style="color:rgb(13,148,136); text-decoration:underline;">
                                {{ $l->original_name ?? 'Unduh' }}
                            </a>
                        </td>
                        <td style="padding:.5rem;">{{ $l->is_active ? 'Aktif' : 'Diganti' }}</td>
                        <td style="padding:.5rem; opacity:.7;">{{ $l->user?->name ?? '-' }}</td>
                    </tr>
                    @if ($l->notes)
                        <tr><td colspan="7" style="padding:0 .5rem .5rem; opacity:.7; font-size:.8rem;">📝 {{ $l->notes }}</td></tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
@endif