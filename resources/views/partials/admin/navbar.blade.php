{{-- resources/views/partials/admin/navbar.blade.php --}}
<nav class="navbar mn-topbar">
    <button type="button" class="mn-icon-btn js-sidebar-toggle" aria-label="Buka atau tutup menu">
        <i data-lucide="menu"></i>
    </button>

    <div class="mn-page-title d-md-none">@yield('title', 'Dashboard Admin')</div>
    @include('partials.cari-menu')

    @include('partials.lonceng', ['url' => route('admin.notifikasi.index'), 'jumlah' => \App\Models\Notifikasi::untukKadin()->belumDibaca()->count()])
    @include('partials.menu-akun', ['nama' => auth()->user()->name ?? 'Admin'])
</nav>
