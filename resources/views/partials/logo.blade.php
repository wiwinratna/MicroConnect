{{-- MINECT logo, redrawn as inline SVG from the original logo so it stays sharp on HD screens.
     Same design as before: network nodes above a broad green-to-blue "M", then a heavy
     rounded "inect". Proportions measured from the owner's original logo image (2026-11-29).
     $varian: 'warna' (color, light backgrounds) or 'putih' (white, dark backgrounds).
     $tinggi: CSS height, e.g. '44px'. Text uses Nunito Black (loaded by every layout). --}}
@php
    $varian = $varian ?? 'warna';
    $tinggi = $tinggi ?? '44px';
    $uid = 'mnlogo' . \Illuminate\Support\Str::random(6);
    $putih = $varian === 'putih';
    $isi = fn (string $warna) => $putih ? '#fff' : $warna;
@endphp
<svg class="mn-logo" viewBox="0 0 147 54" style="height: {{ $tinggi }}; width: auto;" role="img" aria-label="MINECT" xmlns="http://www.w3.org/2000/svg">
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

        {{-- "M": left leg, two diagonals meeting in the valley, right leg --}}
        <polygon points="4.7,13.4 11.6,16.4 11.2,50.6 0,53" fill="{{ $putih ? '#fff' : 'url(#' . $uid . 'k)' }}"/>
        <polygon points="8,13.8 15.6,16.8 28.6,40.4 22.4,50.4" fill="{{ $putih ? '#fff' : 'url(#' . $uid . 'd)' }}"/>
        <polygon points="20.4,50.6 30.4,37.6 49.7,17.6 49.7,30 30.6,50.6" fill="{{ $isi('#173F8C') }}"/>
        <polygon points="36.8,27.9 49.7,17.6 49.7,50.8 36.8,50.8" fill="{{ $putih ? '#fff' : 'url(#' . $uid . 'b)' }}"/>

        {{-- Network nodes (on top of the lines) --}}
        <circle cx="10.3" cy="9.2" r="3.6" fill="{{ $isi('#4CB848') }}"/>
        <circle cx="37.4" cy="4.7" r="4.6" fill="{{ $isi('#2F86D3') }}"/>
        <circle cx="48.5" cy="11.7" r="2.8" fill="{{ $isi('#F7941D') }}"/>
        <circle cx="31.2" cy="19.5" r="2" fill="{{ $isi('#14A08F') }}"/>

        <text x="51.6" y="50.8" textLength="92.5" lengthAdjust="spacingAndGlyphs"
              font-family="'Nunito', 'Plus Jakarta Sans', 'Segoe UI', sans-serif" font-size="38" font-weight="900"
              fill="{{ $putih ? '#fff' : 'url(#' . $uid . 't)' }}">inect</text>
    </g>
</svg>
