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
        <p class="text-muted mb-0">Ringkasan pencatatan & laporan keuangan UMKM periode {{ $namaBulan }}.</p>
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
        <ul class="nav nav-tabs laporan-tab border-bottom-0 gap-2 mb-2 flex-wrap" id="laporanTab" role="tablist">
            @foreach($tabUtama as [$kode, $label, $pane])
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#{{ $pane }}" data-tab-utama>{{ $label }}</button></li>
            @endforeach
            @if($bolehStok && !laporan_lainnya('kartu_stok'))
                <li class="nav-item"><a class="nav-link text-primary" href="{{ route('umkm.laporan.kartu_stok') }}">Kartu Stok &rarr;</a></li>
            @endif
            @if($tabLainnya)
                <li class="nav-item ms-auto">
                    <button class="btn btn-sm btn-outline-secondary mt-1" type="button" data-bs-toggle="collapse"
                            data-bs-target="#laporanLainnya" aria-expanded="false" aria-controls="laporanLainnya">
                        Laporan lainnya ({{ count($tabLainnya) }}) &#9662;
                    </button>
                </li>
            @endif
        </ul>
        @if($tabLainnya)
            <div class="collapse" id="laporanLainnya">
                <div class="bg-light rounded-3 p-2 mb-3">
                    <div class="small text-muted px-2 mb-1">Laporan tambahan, boleh dibuka bila diperlukan.</div>
                    <ul class="nav nav-pills laporan-tab gap-2 flex-wrap px-1" role="tablist">
                        @foreach($tabLainnya as [$kode, $label, $pane])
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#{{ $pane }}">{{ $label }}</button></li>
                        @endforeach
                        @if($bolehStok && laporan_lainnya('kartu_stok'))
                            <li class="nav-item"><a class="nav-link text-primary" href="{{ route('umkm.laporan.kartu_stok') }}">Kartu Stok &rarr;</a></li>
                        @endif
                    </ul>
                </div>
            </div>
        @endif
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
/* Report tabs look like buttons so it is clear they can be clicked */
.nav.laporan-tab .nav-link { border: 1px solid var(--mn-border-color, #d6dde8) !important; border-radius: 10px !important; background: var(--mn-surface); color: var(--mn-primary) !important; font-weight: 500; cursor: pointer; transition: background .15s, border-color .15s, box-shadow .15s; }
.nav.laporan-tab .nav-link:hover:not(.active) { background: rgba(58, 107, 196, .08); border-color: var(--mn-primary) !important; box-shadow: 0 2px 6px rgba(58, 107, 196, .15); }
.nav.laporan-tab .nav-link.active { background: var(--mn-grad-active, var(--mn-primary)) !important; color: #fff !important; border-color: transparent !important; font-weight: 700; box-shadow: 0 6px 14px rgba(58, 107, 196, .3); }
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
    // Restore the last tab from the hash, otherwise open the first main report.
    const hash = window.location.hash;
    let triggerEl = hash ? document.querySelector(`button[data-bs-toggle="tab"][data-bs-target="${hash}"]`) : null;
    if (triggerEl && triggerEl.closest('#laporanLainnya')) {
        new bootstrap.Collapse('#laporanLainnya', { toggle: false }).show();
    }
    triggerEl = triggerEl || document.querySelector('button[data-tab-utama]') || document.querySelector('button[data-bs-toggle="tab"]');
    if (triggerEl) new bootstrap.Tab(triggerEl).show();

    // The tabs live in two rows; Bootstrap only switches within one row, so clear the other row
    // (button and pane) by hand to keep a single report visible.
    document.querySelectorAll('button[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('show.bs.tab', e => {
            document.querySelectorAll('button[data-bs-toggle="tab"].active').forEach(b => {
                if (b === e.target || b.parentElement.parentElement === e.target.parentElement.parentElement) return;
                b.classList.remove('active');
                b.setAttribute('aria-selected', 'false');
                const pane = document.querySelector(b.getAttribute('data-bs-target'));
                if (pane) pane.classList.remove('active', 'show');
            });
        });
    });
    
    // update hash on tab change
    document.querySelectorAll('button[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', e => {
            history.replaceState(null, null, e.target.getAttribute('data-bs-target'));
        });
    });
});
</script>
@endpush
