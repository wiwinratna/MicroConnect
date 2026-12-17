{{-- MINNECT logo, redrawn as inline SVG from the original logo so it stays sharp on HD screens.
     Network nodes above a folded green-to-blue ribbon "M", then a heavy
     rounded "innect". "M" redrawn from the owner's original logo (2026-12-17).
     $varian: 'warna' (color, light backgrounds) or 'putih' (white, dark backgrounds).
     $tinggi: CSS height, e.g. '44px'. Text uses Nunito Black (loaded by every layout). --}}
@php
    $varian = $varian ?? 'warna';
    $tinggi = $tinggi ?? '44px';
    $uid = 'mnlogo' . \Illuminate\Support\Str::random(6);
    $putih = $varian === 'putih';
    $isi = fn (string $warna) => $putih ? '#fff' : $warna;
@endphp
<svg class="mn-logo" viewBox="0 0 171 54" style="height: {{ $tinggi }}; width: auto;" role="img" aria-label="MINNECT" xmlns="http://www.w3.org/2000/svg">
    @unless($putih)
    <defs>
        <linearGradient id="{{ $uid }}k" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5DBB46"/><stop offset="1" stop-color="#0E9A8C"/></linearGradient>
        <linearGradient id="{{ $uid }}d" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3CAF66"/><stop offset="1" stop-color="#0F857D"/></linearGradient>
        <linearGradient id="{{ $uid }}b" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2A8DDA"/><stop offset="1" stop-color="#1A4C9F"/></linearGradient>
        <linearGradient id="{{ $uid }}t" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2B8CDB"/><stop offset="1" stop-color="#1B4B9F"/></linearGradient>
    </defs>
    @endunless

    <g transform="translate(1 0)">
        {{-- Network lines --}}
        <g stroke-width="1.4" stroke-linecap="round" fill="none">
            <line x1="10.3" y1="9.2" x2="37.4" y2="4.7" stroke="{{ $isi('#1E4F95') }}"/>
            <line x1="10.3" y1="9.2" x2="31.2" y2="19.5" stroke="{{ $isi('#2BA48A') }}"/>
            <line x1="31.2" y1="19.5" x2="37.4" y2="4.7" stroke="{{ $isi('#2C9CC0') }}"/>
            <line x1="31.2" y1="19.5" x2="48.5" y2="11.7" stroke="{{ $isi('#D8B33E') }}"/>
            <line x1="37.4" y1="4.7" x2="48.5" y2="11.7" stroke="{{ $isi('#F49A3A') }}"/>
        </g>

        {{-- "M" as one folded ribbon: left leg (curved top around the green node), two diagonals, right leg.
             White variant: one solid outline, so no seams show between the parts. --}}
        @if($putih)
        <path fill="#fff" d="M3.4 12.6A8 8 0 0 0 14.4 16.3L25.4 31.9L39.3 18H49.7V50.8H39.3V33.9L24.9 48.3L12.4 30.6L10.9 50.8L0 50.8Z"/>
        @else
        <path fill="url(#{{ $uid }}d)" d="M14 15.7L25.8 32.3L18.7 39.4L12 30Z"/>
        <path fill="url(#{{ $uid }}k)" d="M3.4 12.6A8 8 0 0 0 14.4 16.3L12.4 30.6L10.9 50.8L0 50.8Z"/>
        <path fill="#173F8C" d="M18.3 39L39.3 18H40V33.2L24.9 48.3Z"/>
        <path fill="url(#{{ $uid }}b)" d="M39.3 18H49.7V50.8H39.3Z"/>
        @endif

        {{-- Network nodes (on top of the lines) --}}
        <circle cx="10.3" cy="9.2" r="4.2" fill="{{ $isi('#4CB848') }}"/>
        <circle cx="37.4" cy="4.7" r="4.6" fill="{{ $isi('#2F86D3') }}"/>
        <circle cx="48.5" cy="11.7" r="3" fill="{{ $isi('#F7941D') }}"/>
        <circle cx="31.2" cy="19.5" r="2.3" fill="{{ $isi('#14A08F') }}"/>

        <text x="51.6" y="50.8" textLength="116.3" lengthAdjust="spacingAndGlyphs"
              font-family="'Nunito', 'Plus Jakarta Sans', 'Segoe UI', sans-serif" font-size="38" font-weight="900"
              fill="{{ $putih ? '#fff' : 'url(#' . $uid . 't)' }}">innect</text>
    </g>
</svg>
