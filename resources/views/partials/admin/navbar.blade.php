{{-- resources/views/partials/admin/navbar.blade.php --}}
@php $namaNav = auth()->user()->name ?? 'User'; @endphp
<nav class="navbar mn-topbar">
    <button type="button" class="mn-icon-btn js-sidebar-toggle" aria-label="Buka atau tutup menu">
        <i data-lucide="menu"></i>
    </button>

    <div class="mn-page-title d-md-none">@yield('title', 'Dashboard Admin')</div>
    @include('partials.cari-menu')

    <button type="button" class="mn-icon-btn js-ukuran-huruf" aria-pressed="false" aria-label="Ubah ukuran huruf" title="Perbesar huruf">
        <span style="font-weight:700; font-size:1rem; line-height:1">Aa</span>
    </button>

    @include('partials.tombol-tema')

    <a class="mn-icon-btn" href="{{ route('admin.notifikasi.index') }}" aria-label="Kotak notifikasi" title="Kotak notifikasi">
        <i data-lucide="bell"></i>
    </a>

    <span class="mn-peran mn-peran-kadin" title="Anda masuk sebagai admin KADIN">
        <i data-lucide="shield-check"></i><span class="d-none d-sm-inline">Akun&nbsp;</span>KADIN
    </span>

    <div class="dropdown">
        <button type="button" class="mn-user" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
            <span class="mn-avatar">{{ strtoupper(substr($namaNav, 0, 2)) }}</span>
            <span class="mn-user-name text-truncate d-none d-md-block">{{ $namaNav }}</span>
            <i data-lucide="chevron-down" class="d-none d-sm-block"></i>
        </button>

        <div class="dropdown-menu dropdown-menu-end mt-2 py-2" style="min-width: 220px; right: 0;">
            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('password.change') }}">
                <i data-lucide="key-round" style="width: 16px; height: 16px;"></i> Ganti Password
            </a>
            <div class="dropdown-divider my-1"></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="dropdown-item d-flex align-items-center gap-2 text-danger" type="submit">
                    <i data-lucide="log-out" style="width: 16px; height: 16px;"></i> Log out
                </button>
            </form>
        </div>
    </div>
</nav>
