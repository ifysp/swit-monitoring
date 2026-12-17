{{-- File: resources/views/filament/activity-changes.blade.php  (FILE BARU) --}}
{{-- Isi pop-up detail log aktivitas: kolom, nilai lama → nilai baru. --}}

@php
    $labels = \App\Models\ActivityLog::FIELD_LABELS;
    $show = fn ($v) => $v === null || $v === '' ? '—' : (is_bool($v) ? ($v ? 'Ya' : 'Tidak') : (string) $v);
@endphp

<div style="overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
        <thead>
            <tr style="text-align:left; border-bottom:1px solid rgba(128,128,128,.3);">
                <th style="padding:.5rem;">Kolom</th>
                @if ($log->event === 'updated')
                    <th style="padding:.5rem;">Sebelum</th>
                @endif
                <th style="padding:.5rem;">{{ $log->event === 'updated' ? 'Sesudah' : 'Nilai' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($log->changes ?? [] as $field => $change)
                <tr style="border-bottom:1px solid rgba(128,128,128,.15); vertical-align:top;">
                    <td style="padding:.5rem; font-weight:600; white-space:nowrap;">{{ $labels[$field] ?? $field }}</td>
                    @if ($log->event === 'updated')
                        <td style="padding:.5rem; opacity:.65; word-break:break-all;">{{ $show($change['old'] ?? null) }}</td>
                    @endif
                    <td style="padding:.5rem; word-break:break-all;">{{ $show($change['new'] ?? null) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>