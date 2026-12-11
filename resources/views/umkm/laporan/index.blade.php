@extends(auth()->user()->user_group === 'admin' ? 'layouts.admin' : 'layouts.umkm')

@section('title', 'Laporan Keuangan')

@section('content')
@php
    use Carbon\Carbon;
    $namaBulan = Carbon::createFromFormat('Y-m', $bulan)->translatedFormat('F Y');
@endphp

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1"><strong>Laporan</strong> Keuangan</h1>
        <p class="text-muted mb-0">Periode {{ $namaBulan }}.</p>
    </div>
    
    <form method="GET" action="{{ request()->url() }}" class="d-flex gap-2">
        <input type="month" name="bulan" class="form-control" value="{{ $bulan }}">
        <button type="submit" class="btn btn-primary">Terapkan</button>
    </form>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        {{-- ===================== TAB NAV ===================== --}}
        @php
            // [report code, label, pane id]; reports placed under "Laporan lainnya" for this
            // level (Laporan per Level setting) go into a collapsed second row.
            $daftarTab = [
                ['ringkasan_kas', 'Ringkasan Kas', 'tab-ringkasan'],
                ['jurnal_umum', 'Jurnal Umum', 'tab-jurnal'],
                ['buku_besar', 'Buku Besar', 'tab-bukubesar'],
                ['laba_rugi', 'Laba Rugi', 'tab-labarugi'],
                ['perubahan_modal', 'Perubahan Modal', 'tab-modal'],
                ['neraca', 'Neraca', 'tab-neraca'],
                ['arus_kas', 'Arus Kas', 'tab-kas'],
                ['kartu_stok', 'Rekap Mutasi Stok', 'tab-stok'],
                ['laporan_pembelian', 'Laporan Pembelian', 'tab-beli'],
                ['laporan_penjualan', 'Laporan Penjualan', 'tab-jual'],
                ['piutang', 'Laporan Piutang', 'tab-piutang'],
            ];
            // Stock reports also follow the business profile: services without stock have none (2026-12-09).
            $bolehStok = feature_can('kartu_stok') && modul_boleh('kartu_stok');
            $tabUtama = [];
            $tabLainnya = [];
            foreach ($daftarTab as $t) {
                if (!feature_can($t[0]) || ($t[0] === 'kartu_stok' && !$bolehStok)) { continue; }
                if (laporan_lainnya($t[0])) { $tabLainnya[] = $t; } else { $tabUtama[] = $t; }
            }
        @endphp
        @php
            // Stock reports sit in one "Persediaan Barang" menu; reports placed under "Laporan lainnya"
            // (Laporan per Level setting) go into the "Lainnya" menu. Owner decision 2026-12-10.
            $stokUtama = $bolehStok && !laporan_lainnya('kartu_stok');
            $tabStok = array_values(array_filter($tabUtama, fn ($t) => $t[0] === 'kartu_stok'));
            $tabUtama = array_values(array_filter($tabUtama, fn ($t) => $t[0] !== 'kartu_stok'));
        @endphp
        <ul class="nav laporan-tab flex-wrap gap-1 mb-2" id="laporanTab" role="tablist">
            @foreach($tabUtama as [$kode, $label, $pane])
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#{{ $pane }}" data-tab-utama>{{ $label }}</button></li>
            @endforeach
            @if($stokUtama)
                <li class="nav-item dropdown">
                    <button class="nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Persediaan Barang</button>
                    <ul class="dropdown-menu" id="laporanPersediaan">
                        @foreach($tabStok as [$kode, $label, $pane])
                            <li><button class="dropdown-item" type="button" data-bs-toggle="tab" data-bs-target="#{{ $pane }}">{{ $label }}</button></li>
                        @endforeach
                        <li><a class="dropdown-item" href="{{ route('umkm.laporan.kartu_stok') }}">Kartu Stok &rarr;</a></li>
                    </ul>
                </li>
            @endif
            @if($tabLainnya || ($bolehStok && !$stokUtama))
                <li class="nav-item dropdown">
                    <button class="nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Lainnya</button>
                    <ul class="dropdown-menu" id="laporanLainnya">
                        @foreach($tabLainnya as [$kode, $label, $pane])
                            <li><button class="dropdown-item" type="button" data-bs-toggle="tab" data-bs-target="#{{ $pane }}">{{ $label }}</button></li>
                        @endforeach
                        @if($bolehStok && !$stokUtama)
                            <li><a class="dropdown-item" href="{{ route('umkm.laporan.kartu_stok') }}">Kartu Stok &rarr;</a></li>
                        @endif
                    </ul>
                </li>
            @endif
        </ul>
        <hr class="mt-0 mb-3">

        {{-- ===================== TAB CONTENT ===================== --}}
        <div class="tab-content" id="laporanTabContent">

            {{-- 0. RINGKASAN UANG MASUK & KELUAR --}}
            @include('umkm.laporan.partials.ringkasan-kas')

            {{-- 1. JURNAL UMUM --}}
            @include('umkm.laporan.partials.jurnal')

            {{-- 2. BUKU BESAR --}}
            @include('umkm.laporan.partials.buku-besar')

            {{-- 3. LABA RUGI --}}
            @include('umkm.laporan.partials.laba-rugi')

            {{-- 4. PERUBAHAN MODAL --}}
            @include('umkm.laporan.partials.perubahan-modal')

            {{-- 4b. NERACA (Level 3) --}}
            @include('umkm.laporan.partials.neraca')

            {{-- 5. ARUS KAS --}}
            @include('umkm.laporan.partials.arus-kas')

            {{-- 6. STOK PERSEDIAAN --}}
            @include('umkm.laporan.partials.stok')

            {{-- 7. PEMBELIAN --}}
            @include('umkm.laporan.partials.pembelian')

            {{-- 8. PENJUALAN --}}
            @include('umkm.laporan.partials.penjualan')

            {{-- 9. PIUTANG --}}
            @include('umkm.laporan.partials.piutang')

        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>
/* Report tabs: plain text, the open report gets a soft blue background (no capsule borders). */
.nav.laporan-tab .nav-link { border: 0 !important; border-radius: 10px !important; background: transparent; color: var(--mn-text-muted, #475569) !important; font-weight: 500; padding: .5rem .9rem; cursor: pointer; transition: background .15s, color .15s; }
.nav.laporan-tab .nav-link:hover:not(.active) { background: var(--mn-bg-soft, rgba(58, 107, 196, .06)); color: var(--mn-primary) !important; }
.nav.laporan-tab .nav-link.active, .nav.laporan-tab .nav-link.dropdown-toggle.active { background: rgba(58, 107, 196, .12) !important; color: var(--mn-primary) !important; font-weight: 700; }
.nav.laporan-tab .dropdown-item.active, .nav.laporan-tab .dropdown-item:active { background: rgba(58, 107, 196, .12); color: var(--mn-primary); font-weight: 600; }
.table-sm td, .table-sm th { padding: 0.5rem; }
.ringkasan-kartu { border: 1px solid var(--mn-border, #e5e7eb); border-left-width: 5px; border-radius: 12px; padding: 1rem; height: 100%; background: var(--mn-surface); }
.ringkasan-label { font-size: .95rem; color: var(--mn-text-muted); margin-bottom: .25rem; }
.ringkasan-angka { font-size: clamp(1.05rem, 0.6rem + 1.1vw, 1.45rem); font-weight: 700; white-space: nowrap; }
.ringkasan-bar { height: 8px; background: #f1f3f5; border-radius: 99px; margin-top: .5rem; overflow: hidden; }
.ringkasan-bar span { display: block; height: 100%; border-radius: 99px; }

@if(auth()->user()->user_group === 'admin')
/* Hide all export functionality and external UMKM routes that aren't mapped for Admin */
.btn-action-pdf, .btn-action-excel, a[href*="/export/"], a[href*="kartu_stok"] {
    display: none !important;
}
@endif
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Restore the last tab from the hash, otherwise open the first main report. Reports inside the
    // dropdown menus are tabs of the same list, so Bootstrap keeps exactly one report open.
    const hash = window.location.hash;
    let triggerEl = hash ? document.querySelector(`[data-bs-toggle="tab"][data-bs-target="${hash}"]`) : null;
    triggerEl = triggerEl || document.querySelector('[data-tab-utama]') || document.querySelector('[data-bs-toggle="tab"]');
    if (triggerEl) new bootstrap.Tab(triggerEl).show();

    // update hash on tab change
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', e => {
            history.replaceState(null, null, e.target.getAttribute('data-bs-target'));
        });
    });
});
</script>
@endpush
