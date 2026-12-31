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
    {{-- Latar bergerak: cahaya gradasi, grid samar, dan garis denyut (pulse) yang berjalan --}}
    <div class="swit-bg" aria-hidden="true">
        <span class="swit-blob swit-blob-1"></span>
        <span class="swit-blob swit-blob-2"></span>
        <span class="swit-blob swit-blob-3"></span>
        <span class="swit-grid"></span>
        <svg class="swit-pulse" viewBox="0 0 1200 200" preserveAspectRatio="none">
            <defs>
                <linearGradient id="swit-pulse-g" x1="0" x2="1">
                    <stop offset="0" stop-color="#22d3ee" stop-opacity="0"/>
                    <stop offset=".5" stop-color="#22d3ee"/>
                    <stop offset="1" stop-color="#2563eb" stop-opacity="0"/>
                </linearGradient>
            </defs>
            <path class="swit-pulse-base" d="M0 100H380l30-50 40 110 50-160 45 190 35-120 25 30h595"/>
            <path class="swit-pulse-run" d="M0 100H380l30-50 40 110 50-160 45 190 35-120 25 30h595" pathLength="1000"/>
        </svg>
        <span class="swit-dot swit-dot-1"></span>
        <span class="swit-dot swit-dot-2"></span>
        <span class="swit-dot swit-dot-3"></span>
    </div>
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

    /* ---------- Latar bergerak ---------- */
    .swit-login-side { overflow: hidden; isolation: isolate; }
    .swit-login-side > :not(.swit-bg) { position: relative; z-index: 1; }
    .swit-bg { position: absolute; inset: 0; z-index: 0; pointer-events: none; }
    .swit-blob { position: absolute; border-radius: 999px; filter: blur(70px); opacity: .45; will-change: transform; }
    .swit-blob-1 { width: 26rem; height: 26rem; left: -6rem; bottom: -6rem; background: #14b8a6; animation: swit-float-1 18s ease-in-out infinite alternate; }
    .swit-blob-2 { width: 22rem; height: 22rem; right: -5rem; top: 10%; background: #2563eb; opacity: .35; animation: swit-float-2 22s ease-in-out infinite alternate; }
    .swit-blob-3 { width: 16rem; height: 16rem; left: 40%; top: 45%; background: #22d3ee; opacity: .2; animation: swit-float-3 26s ease-in-out infinite alternate; }
    @keyframes swit-float-1 { to { transform: translate(8rem, -6rem) scale(1.15); } }
    @keyframes swit-float-2 { to { transform: translate(-7rem, 8rem) scale(.9); } }
    @keyframes swit-float-3 { to { transform: translate(-6rem, -5rem) scale(1.2); } }

    .swit-grid {
        position: absolute; inset: 0;
        background-image: linear-gradient(rgba(148,163,184,.07) 1px, transparent 1px), linear-gradient(90deg, rgba(148,163,184,.07) 1px, transparent 1px);
        background-size: 48px 48px;
        mask-image: radial-gradient(ellipse at 50% 60%, #000 30%, transparent 75%);
        -webkit-mask-image: radial-gradient(ellipse at 50% 60%, #000 30%, transparent 75%);
        animation: swit-grid-move 30s linear infinite;
    }
    @keyframes swit-grid-move { to { background-position: 48px 48px, 48px 48px; } }

    .swit-pulse { position: absolute; left: 0; width: 100%; height: 9rem; bottom: 18%; overflow: visible; }
    .swit-pulse path { fill: none; stroke-width: 2.5; stroke-linecap: round; stroke-linejoin: round; vector-effect: non-scaling-stroke; }
    .swit-pulse-base { stroke: rgba(34,211,238,.12); }
    .swit-pulse-run {
        stroke: url(#swit-pulse-g); stroke-width: 3.5;
        stroke-dasharray: 220 780; stroke-dashoffset: 1000;
        filter: drop-shadow(0 0 6px rgba(34,211,238,.7));
        animation: swit-pulse-run 4.5s linear infinite;
    }
    @keyframes swit-pulse-run { to { stroke-dashoffset: 0; } }

    .swit-dot { position: absolute; width: 6px; height: 6px; border-radius: 999px; background: #5eead4; box-shadow: 0 0 12px 3px rgba(94,234,212,.6); animation: swit-blink 3s ease-in-out infinite; }
    .swit-dot-1 { left: 72%; top: 22%; }
    .swit-dot-2 { left: 18%; top: 38%; animation-delay: 1s; }
    .swit-dot-3 { left: 58%; top: 70%; animation-delay: 2s; background: #60a5fa; box-shadow: 0 0 12px 3px rgba(96,165,250,.6); }
    @keyframes swit-blink { 0%, 100% { opacity: .15; transform: scale(.7); } 50% { opacity: 1; transform: scale(1.2); } }

    @media (prefers-reduced-motion: reduce) {
        .swit-blob, .swit-grid, .swit-pulse-run, .swit-dot { animation: none; }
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
