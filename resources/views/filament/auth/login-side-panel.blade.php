{{-- File: resources/views/filament/auth/login-side-panel.blade.php  (FILE BARU — UI-02) --}}
{{-- Halaman login, lupa kata sandi & atur ulang kata sandi: panel kiri (logo + kata motivasi acak + footer) dan form gaya garis bawah dengan floating label. --}}
{{-- Disisipkan lewat render hook SIMPLE_LAYOUT_START (hanya di halaman Login, Lupa Kata Sandi & Atur Ulang Kata Sandi), jadi tidak mengubah halaman admin lain --}}
{{-- dan tidak perlu build ulang Vite. Class Filament dicocokkan dengan v5.12.3. --}}

@php
    // Ganti / tambah kata motivasi di sini: ['Teks', 'Penulis']
    $quotes = [
        ['Kualitas Bukan Tindakan, Melainkan Kebiasaan.', 'Aristoteles'],
        ['Data Yang Tercatat Rapi Adalah Keputusan Yang Lebih Baik.', 'Tim SWIT'],
        ['Hal Kecil Yang Dikerjakan Dengan Konsisten Menghasilkan Hal Besar.', 'Tim SWIT'],
        ['Pelayanan Terbaik Dimulai Dari Ketelitian.', 'Tim SWIT'],
        ['Jangan Menunggu Sempurna Untuk Memulai, Mulailah Untuk Menjadi Lebih Baik.', 'Anonim'],
        ['Kerja Keras Mengalahkan Bakat Ketika Bakat Tidak Bekerja Keras.', 'Tim Notke'],
    ];
    [$quote, $author] = $quotes[array_rand($quotes)];
@endphp

<aside class="swit-login-side" aria-hidden="false">
    <div class="swit-login-brand">
        <img src="{{ asset('images/logo-dark.svg') }}" alt="SWIT Monitoring" style="height:2.75rem; width:auto;">
    </div>

    <figure class="swit-login-quote">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.5 6C6.5 6 4 8.6 4 11.8V18h6v-6H7.2c0-2 1-3.4 2.3-3.4V6zm10 0c-3 0-5.5 2.6-5.5 5.8V18h6v-6h-2.8c0-2 1-3.4 2.3-3.4V6z"/></svg>
        <blockquote>{{ $quote }}</blockquote>
        <figcaption>— {{ $author }}</figcaption>
    </figure>

    <div class="swit-login-footer">PT Beyond Medical Indonesia · {{ now()->year }}</div>
</aside>

<style>
    /* ---------- Panel kiri (layar >= 1024px) ---------- */
    .swit-login-side { display: none; }

    @media (min-width: 1024px) {
        .swit-login-side {
            position: fixed; inset: 0 auto 0 0; width: 50%; z-index: 1;
            display: flex; flex-direction: column; justify-content: space-between;
            box-sizing: border-box; padding: 3.5rem 4rem;
            background: #0d1326; color: #e2e8f0;
            background-image: radial-gradient(circle at 15% 85%, rgba(20,184,166,.18), transparent 45%);
        }
        .fi-simple-layout { padding-left: 50%; box-sizing: border-box; }
        .fi-simple-main-ctn { min-height: 100vh; }
    }

    .swit-login-brand { display: flex; align-items: center; gap: .75rem; }
    .swit-login-logo {
        width: 2.5rem; height: 2.5rem; border-radius: .6rem; background: #14b8a6; color: #042f2e;
        display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.15rem;
    }
    .swit-login-name { font-weight: 700; font-size: 1.15rem; letter-spacing: .08em; color: #fff; }
    .swit-login-quote { margin: 0; max-width: 30rem; color: #5eead4; }
    .swit-login-quote blockquote { margin: 1rem 0 0; font-size: 1.9rem; line-height: 1.3; font-weight: 700; color: #fff; }
    .swit-login-quote figcaption { margin-top: 1rem; font-size: 1rem; color: #a8b3c7; }
    .swit-login-footer { font-size: .8125rem; color: #8391ab; }

    /* ---------- Kartu form: polos, tanpa kotak ---------- */
    .fi-simple-main { background: transparent !important; box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important; }

    /* ---------- Field gaya garis bawah + floating label (hanya field teks) ---------- */
    .fi-simple-main .fi-fo-field:has(.fi-input-wrp) { position: relative; padding-top: .9rem; }
    .fi-simple-main .fi-fo-field:has(.fi-input-wrp) .fi-fo-field-label-col {
        position: absolute; left: 0; top: 1.65rem; z-index: 2; pointer-events: none;
        transform-origin: left top; transition: transform .18s ease, top .18s ease, color .18s ease;
    }
    .fi-simple-main .fi-fo-field:has(.fi-input-wrp) .fi-fo-field-label-content { font-weight: 400; color: #64748b; }
    .fi-simple-main .fi-fo-field-label-required-mark { display: none; }

    .fi-simple-main .fi-fo-field:has(.fi-input:focus) .fi-fo-field-label-col,
    .fi-simple-main .fi-fo-field.is-filled .fi-fo-field-label-col,
    .fi-simple-main .fi-fo-field:has(.fi-input:autofill) .fi-fo-field-label-col,
    .fi-simple-main .fi-fo-field:has(.fi-input:-webkit-autofill) .fi-fo-field-label-col {
        top: 0; transform: scale(.8);
    }
    .fi-simple-main .fi-fo-field:has(.fi-input:focus) .fi-fo-field-label-content { color: #0d9488; }

    .fi-simple-main .fi-input-wrp {
        background: transparent !important; box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important;
        border-radius: 0 !important; border-bottom: 2px solid rgba(100,116,139,.35);
        transition: border-color .2s ease;
    }
    .fi-simple-main .fi-input-wrp:focus-within { border-bottom-color: #14b8a6; }
    .fi-simple-main .fi-input { padding-left: 0 !important; background: transparent !important; font-size: 1rem; }

    /* Autofill browser: tanpa latar biru */
    .fi-simple-main .fi-input:-webkit-autofill,
    .fi-simple-main .fi-input:autofill {
        -webkit-box-shadow: 0 0 0 1000px transparent inset !important;
        transition: background-color 9999s ease-out 0s;
        -webkit-text-fill-color: #0f172a;
    }

    /* Link "Lupa Kata Sandi?" bawaan di samping label disembunyikan (dipindah ke bawah tombol) */
    .fi-simple-main .fi-fo-field .fi-fo-field-label-col .fi-link,
    .fi-simple-main .fi-fo-field .fi-sc-text:has(.fi-link) { display: none; }

    /* Tombol Masuk bulat */
    .fi-simple-main .fi-btn[type="submit"] {
        width: 100%; border-radius: 999px; padding-block: .8rem; font-weight: 600; color: #fff;
        box-shadow: 0 8px 20px -8px rgba(20,184,166,.6); transition: transform .15s ease, box-shadow .15s ease;
    }
    .fi-simple-main .fi-btn[type="submit"]:hover { transform: translateY(-1px); box-shadow: 0 12px 24px -8px rgba(20,184,166,.7); }

    .swit-forgot { margin-top: 1.25rem; text-align: center; font-size: .875rem; }
    .swit-forgot a { color: #0d9488; font-weight: 500; }
    .swit-forgot a:hover { text-decoration: underline; }

    /* ---------- Tema gelap ---------- */
    .dark .fi-simple-main .fi-input,
    .dark .fi-simple-main .fi-input:-webkit-autofill { color: #fff; -webkit-text-fill-color: #fff; }
    .dark .fi-simple-main .fi-fo-field:has(.fi-input-wrp) .fi-fo-field-label-content { color: #94a3b8; }
    .dark .fi-simple-main .fi-fo-field:has(.fi-input:focus) .fi-fo-field-label-content { color: #5eead4; }
    .dark .fi-simple-main .fi-input-wrp { border-bottom-color: rgba(148,163,184,.35); }
    .dark .fi-simple-main .fi-input-wrp:focus-within { border-bottom-color: #2dd4bf; }
    .dark .swit-forgot a { color: #5eead4; }

    @media (prefers-reduced-motion: reduce) {
        .fi-simple-main .fi-fo-field-label-col, .fi-simple-main .fi-input-wrp, .fi-simple-main .fi-btn[type="submit"] { transition: none; }
        .fi-simple-main .fi-btn[type="submit"]:hover { transform: none; }
    }
</style>

<script>
    // Tandai field yang sudah terisi (termasuk autofill Chrome yang tidak memicu event "input")
    (() => {
        const mark = () => document.querySelectorAll('.fi-simple-main .fi-fo-field').forEach((field) => {
            const input = field.querySelector('input.fi-input');
            if (input) field.classList.toggle('is-filled', input.value !== '');
        });

        document.addEventListener('input', mark, true);
        document.addEventListener('DOMContentLoaded', mark);
        document.addEventListener('livewire:navigated', mark);
        // setelah Livewire menggambar ulang form (mis. muncul pesan error), class is-filled hilang → tandai ulang
        new MutationObserver(() => requestAnimationFrame(mark)).observe(document.body, { childList: true, subtree: true });
        mark();
        setTimeout(mark, 300);
        setTimeout(mark, 1000);
    })();
</script>
