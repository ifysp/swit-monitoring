{{-- Isi pop-up detail log aktivitas: kolom, nilai lama → nilai baru, ditulis dengan bahasa yang mudah dibaca. --}}

@php
    $labels = \App\Models\ActivityLog::FIELD_LABELS;
    $changes = $log->changes ?? [];
    $isUpdate = $log->event === 'updated';

    // nilai mentah → teks yang mudah dipahami
    $show = function ($value, string $field, $other = null) {
        if ($value === null || $value === '') {
            return 'Kosong';
        }

        if (preg_match('/password|secret|token/i', $field)) {
            return '••••••';
        }

        $isBoolField = str_starts_with($field, 'is_') || str_starts_with($field, 'has_')
            || (in_array($value, [0, 1, '0', '1', true, false], true) && in_array($other, [0, 1, '0', '1', true, false, null, ''], true) && ! preg_match('/number|count|quota|years|sort|amount|price/', $field));
        if (is_bool($value) || ($isBoolField && in_array($value, [0, 1, '0', '1'], true))) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Ya' : 'Tidak';
        }

        if (is_numeric($value) && preg_match('/amount|price|nominal|harga/', $field)) {
            return \App\Support\Rupiah::format((int) $value);
        }

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}(:\d{2})?)?/', $value)) {
            try {
                $date = \Illuminate\Support\Carbon::parse($value);

                return $date->format('H:i:s') === '00:00:00' ? $date->format('d/m/Y') : $date->format('d/m/Y H:i');
            } catch (\Throwable) {
            }
        }

        if (is_string($value) && preg_match('/(file|path|proof)/', $field) && str_contains($value, '/')) {
            return basename($value);
        }

        if (is_string($value) && preg_match('/^[a-z]+(_[a-z]+)+$/', $value)) {
            return ucwords(str_replace('_', ' ', $value));
        }

        if (is_array($value)) {
            return collect($value)->flatten()->implode(', ');
        }

        return (string) $value;
    };
@endphp

<div style="display:grid; gap:.6rem;">
    <div style="font-size:.85rem; opacity:.7;">
        @if ($isUpdate)
            {{ count($changes) }} Kolom Diubah
        @elseif ($log->event === 'created')
            Data Yang Ditambahkan
        @else
            Data Saat Dihapus
        @endif
    </div>

    @foreach ($changes as $field => $change)
        @php
            $old = $change['old'] ?? null;
            $new = $change['new'] ?? null;
        @endphp
        <div style="border:1px solid rgba(128,128,128,.2); border-radius:.75rem; padding:.75rem 1rem; display:grid; gap:.4rem;">
            <div style="font-weight:600; font-size:.9rem;">{{ $labels[$field] ?? ucwords(str_replace('_', ' ', $field)) }}</div>

            @if ($isUpdate)
                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; font-size:.875rem;">
                    <span style="padding:.2rem .6rem; border-radius:.5rem; background:color-mix(in srgb, var(--danger-500) 14%, transparent); color:var(--danger-400); text-decoration:line-through; word-break:break-all;">{{ $show($old, $field, $new) }}</span>
                    <x-filament::icon icon="heroicon-m-arrow-right" style="width:1rem; height:1rem; opacity:.6;" />
                    <span style="padding:.2rem .6rem; border-radius:.5rem; background:color-mix(in srgb, var(--success-500) 14%, transparent); color:var(--success-400); font-weight:600; word-break:break-all;">{{ $show($new, $field, $old) }}</span>
                </div>
            @else
                <div style="font-size:.875rem; word-break:break-all; {{ $log->event === 'created' ? '' : 'opacity:.75;' }}">{{ $show($new ?? $old, $field) }}</div>
            @endif
        </div>
    @endforeach
</div>
