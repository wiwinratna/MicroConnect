{{-- resources/views/partials/umkm/navbar.blade.php --}}
@php
    $umkmNav = auth()->user()->umkm ?? null;
@endphp
<nav class="navbar mn-topbar">
    <button type="button" class="mn-icon-btn js-sidebar-toggle" aria-label="Buka atau tutup menu">
        <i data-lucide="menu"></i>
    </button>

    <div class="mn-page-title d-md-none">@yield('title', 'Dashboard UMKM')</div>
    @include('partials.cari-menu')

    @include('partials.lonceng', ['url' => route('umkm.notifikasi.index'), 'jumlah' => $umkmNav ? \App\Models\Notifikasi::untukUmkm($umkmNav->id)->belumDibaca()->count() : 0])
    @include('partials.menu-akun', [
        'nama' => $umkmNav->nama_usaha ?? auth()->user()->name ?? 'User',
        'logo' => $umkmNav?->logo_path ? asset('storage/' . $umkmNav->logo_path) : null,
        'profil' => route('umkm.profile'),
    ])
</nav>
