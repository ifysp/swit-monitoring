{{-- File: resources/views/filament/tricefy-credentials.blade.php  (FILE BARU) --}}
{{-- Isi pop-up "Kredensial akun Tricefy". Password ditampilkan setelah didekripsi. --}}

@php
    $rows = [
        'Email akun' => $installation->account_email,
        'ID akun' => $installation->account_id,
        'Password email' => $installation->email_password,
        'Password Tricefy' => $installation->tricefy_password,
    ];
@endphp

<div x-data="{ copied: null }" style="display:flex; flex-direction:column; gap:.75rem;">
    @foreach ($rows as $label => $value)
        <div>
            <div style="font-size:.75rem; opacity:.6; margin-bottom:.15rem;">{{ $label }}</div>
            <div style="display:flex; align-items:center; gap:.5rem;">
                <code style="flex:1; padding:.4rem .6rem; border-radius:.5rem; background:rgba(128,128,128,.12); font-size:.9rem; word-break:break-all;">{{ $value ?: '-' }}</code>
                @if ($value)
                    <button type="button"
                        x-on:click="navigator.clipboard.writeText(@js($value)); copied = @js($label); setTimeout(() => copied = null, 1500)"
                        style="padding:.35rem .7rem; border-radius:.5rem; border:1px solid rgba(128,128,128,.35); font-size:.8rem; white-space:nowrap;">
                        <span x-show="copied !== @js($label)">Salin</span>
                        <span x-show="copied === @js($label)" style="color:rgb(13,148,136);">Tersalin ✓</span>
                    </button>
                @endif
            </div>
        </div>
    @endforeach
</div>