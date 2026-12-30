{{-- Account menu of both top bars: everything about the account in one place (owner 2026-12-24).
     $nama: shown name, $logo: optional image url, $profil: optional profile url. --}}
<div class="dropdown">
    <button type="button" class="mn-user js-menu-akun" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Menu akun">
        @if($logo ?? null)
            <img src="{{ $logo }}" class="mn-avatar" alt="">
        @else
            <span class="mn-avatar">{{ strtoupper(substr($nama, 0, 2)) }}</span>
        @endif
        <span class="mn-user-name text-truncate d-none d-md-block">{{ $nama }}</span>
        <i data-lucide="chevron-down" class="d-none d-sm-block"></i>
    </button>

    <div class="dropdown-menu dropdown-menu-end mn-menu-akun mt-2 py-2">
        <div class="px-3 py-2 mb-1 d-md-none border-bottom fw-bold">{{ $nama }}</div>
        @if($profil ?? null)
            <a class="dropdown-item" href="{{ $profil }}"><i data-lucide="user"></i> Profil UMKM</a>
        @endif
        <a class="dropdown-item js-ganti-password" href="{{ route('password.change') }}"><i data-lucide="key-round"></i> Ganti password</a>
        <div class="dropdown-divider my-1"></div>
        <button type="button" class="dropdown-item js-ukuran-huruf" aria-pressed="false"><i data-lucide="a-large-small"></i> Huruf besar</button>
        <button type="button" class="dropdown-item js-tema" aria-pressed="false"><i data-lucide="moon"></i> Mode gelap</button>
        <div class="dropdown-divider my-1"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="dropdown-item text-danger" type="submit"><i data-lucide="log-out"></i> Keluar</button>
        </form>
    </div>
</div>
