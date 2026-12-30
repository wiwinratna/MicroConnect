@extends('layouts.admin')

@section('title', 'Daftar tiket pengaduan UMKM')

@section('content')
<div>
    <div class="container-fluid p-0">
        <h1 class="h3 mb-3"><strong>Tiket</strong> pengaduan</h1>

        

        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="card-header bg-white border-bottom">
                <form action="{{ route('admin.tickets.index') }}" method="GET" class="saring">
                  <select name="status" class="form-select" aria-label="Status">
                    <option value="">Semua status</option>
                    @foreach(['Open' => 'Menunggu', 'In Progress' => 'Diproses', 'Resolved' => 'Selesai'] as $nilai => $label)
                      <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
                    @endforeach
                  </select>
                  <select name="kategori" class="form-select" aria-label="Kategori">
                    <option value="">Semua kategori</option>
                    @foreach(['Kendala Penggunaan Sistem', 'Kendala Pencatatan Transaksi', 'Kendala Laporan Keuangan', 'Kendala Akun / Login', 'Kendala Iuran', 'Konsultasi Usaha', 'Lainnya'] as $nilai)
                      <option value="{{ $nilai }}" @selected(request('kategori') === $nilai)>{{ $nilai }}</option>
                    @endforeach
                  </select>
                  @include('partials.aksi-saring', ['url' => route('admin.tickets.index')])
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="tabel-aksi table table-hover mb-0 table-borderless align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="kol-no">No.</th>
                                <th class="ps-4">Nomor tiket</th>
                                <th>Kendala / UMKM</th>
                                <th class="text-center">Status</th>
                                <th class="text-end pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tickets as $t)
                            <tr class="border-bottom-faint">
                                <td class="kol-no">{{ $loop->iteration }}</td>
                                <td class="ps-4" style="white-space: nowrap;">
                                    <span class="fw-bold text-primary">#{{ $t->kode_ticket }}</span>
                                    <div class="text-muted x-small mt-1">{{ \Carbon\Carbon::parse($t->updated_at)->translatedFormat('j M Y, H.i') }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark mb-0">{{ $t->umkm->nama_usaha ?? '-' }}</div>
                                    <div class="text-dark small small-text mb-1">{{ Str::limit($t->judul, 45) }}</div>
                                    <div class="text-muted small">{{ $t->kategori }}</div>
                                </td>
                                <td class="text-center">
                                    @if($t->status === 'Open')
                                        <span class="badge bg-warning-subtle text-warning rounded-pill px-2" style="font-size: 11px;">Menunggu</span>
                                    @elseif($t->status === 'In Progress')
                                        <span class="badge bg-info-subtle text-info rounded-pill px-2" style="font-size: 11px;">Diproses</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2" style="font-size: 11px;">Selesai</span>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('admin.tickets.show', $t->id) }}" class="btn btn-sm btn-outline-primary">Lihat dan balas</a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-5">Tidak ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .x-small { font-size: 0.8rem; }
    .bg-primary-subtle { background-color: rgba(35, 59, 99, 0.1) !important; }
    .bg-success-subtle { background-color: rgba(22, 107, 76, 0.1) !important; }
    .bg-warning-subtle { background-color: rgba(133, 87, 0, 0.1) !important; }
    .bg-danger-subtle { background-color: rgba(174, 42, 32, 0.1) !important; }
    .bg-secondary-subtle { background-color: rgba(92, 106, 128, 0.1) !important; }
    .bg-info-subtle { background-color: rgba(40, 86, 154, 0.1) !important; }
    .text-primary { color: var(--mn-primary) !important; }
    .text-success { color: var(--mn-success-text) !important; }
    .text-warning { color: var(--mn-warning-text) !important; }
    .text-info { color: var(--mn-info-text) !important; }
    .border-bottom-faint { border-bottom: 1px solid rgba(0, 0, 0, 0.03) !important; }
</style>
@endsection
