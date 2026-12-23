{{-- File: resources/views/filament/theme-toggle.blade.php  (FILE BARU — UI-01) --}}
{{-- Tombol ganti tema terang / gelap di bar atas (memakai mekanisme tema bawaan Filament). --}}
<button
    type="button"
    x-data
    x-on:click="$dispatch('theme-changed', $store.theme === 'dark' ? 'light' : 'dark')"
    x-bind:aria-label="$store.theme === 'dark' ? 'Ganti Ke Tema Terang' : 'Ganti Ke Tema Gelap'"
    x-tooltip="{ content: $store.theme === 'dark' ? 'Tema Terang' : 'Tema Gelap', theme: $store.theme }"
    class="fi-icon-btn fi-size-md"
    style="margin-inline-start:.5rem; display:inline-flex; align-items:center; justify-content:center; width:2.25rem; height:2.25rem; border-radius:.5rem;"
>
    <span x-show="$store.theme === 'dark'" style="display:inline-flex">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedSun) }}
    </span>
    <span x-show="$store.theme !== 'dark'" style="display:inline-flex">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedMoon) }}
    </span>
</button>
