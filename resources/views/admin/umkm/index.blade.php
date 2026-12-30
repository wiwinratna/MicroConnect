@extends('layouts.admin')
@section('title', 'Kelola UMKM')

@section('content')
<div class="container-fluid p-0">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="h3 mb-1">Kelola <strong>UMKM</strong></h1>
      <p class="text-muted small mb-0">Data dan status UMKM binaan.</p>
    </div>
    <a href="{{ route('admin.umkm.create') }}" class="btn btn-primary px-3 rounded-pill">
        <i data-feather="plus" class="me-1" style="width: 16px;"></i> Daftarkan UMKM Baru
    </a>
  </div>

  {{-- KPI Row --}}
  <div class="row g-3 mb-4">
    <div class="col-sm-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body py-3 d-flex align-items-center">
          <div class="p-2 bg-primary-subtle text-primary rounded-3 me-3">
            <i data-feather="users" style="width: 20px; height: 20px;"></i>
          </div>
          <div>
            <div class="text-muted x-small text-uppercase fw-bold">Total UMKM</div>
            <div class="h4 fw-bold mb-0">{{ $totalUmkm }}</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body py-3 d-flex align-items-center">
          <div class="p-2 bg-success-subtle text-success rounded-3 me-3">
            <i data-feather="user-check" style="width: 20px; height: 20px;"></i>
          </div>
          <div>
            <div class="text-muted x-small text-uppercase fw-bold">UMKM Aktif</div>
            <div class="h4 fw-bold mb-0 text-success">{{ $totalAktif }}</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body py-3 d-flex align-items-center">
          <div class="p-2 bg-danger-subtle text-danger rounded-3 me-3">
            <i data-feather="clock" style="width: 20px; height: 20px;"></i>
          </div>
          <div>
            <div class="text-muted x-small text-uppercase fw-bold">Belum Bayar Iuran</div>
            <div class="h4 fw-bold mb-0 text-danger">{{ $iuranBelumBayar }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Filter & Table Card --}}
  <div class="card border-0 shadow-sm overflow-hidden">
    <div class="card-header bg-white py-3 border-bottom">
        <form method="GET" action="{{ route('admin.umkm.index') }}" class="saring">
          @include('partials.saring-cari', ['petunjuk' => 'Cari nama usaha atau kode'])
          <select name="level" class="form-select" aria-label="Level">
            <option value="">Semua level</option>
            @foreach($levels as $lv)
              <option value="{{ $lv->id }}" @selected(request('level') == $lv->id)>{{ $lv->nama_level }}</option>
            @endforeach
          </select>
          <select name="status" class="form-select" aria-label="Status">
            <option value="">Semua status</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
          </select>
          @include('partials.aksi-saring', ['url' => route('admin.umkm.index')])
        </form>
    </div>
    <div class="table-responsive">
      <table class="tabel-aksi table table-hover mb-0 table-borderless align-middle">
        <thead class="table-light">
          <tr>
            <th class="kol-no">No.</th>
            <th class="ps-4">Kode</th>
            <th>Nama Usaha</th>
            <th>Level</th>
            <th>Kategori Usaha</th>
            <th>Aktivitas</th>
            <th>Metode Inv</th>
            <th>Status</th>
            <th class="pe-4"></th>
          </tr>
        </thead>
        <tbody>
          @forelse($umkmList as $u)
            <tr class="border-bottom-faint">
              <td class="kol-no">{{ $umkmList->firstItem() + $loop->index }}</td>
              <td class="ps-4"><code>{{ $u->kode_umkm }}</code></td>
              <td>
                <div class="fw-bold text-dark">{{ $u->nama_usaha ?? '—' }}</div>
                <div class="text-muted x-small">{{ $u->user->email }}</div>
              </td>
              <td>
                @if($u->level)
                  {{ label_level($u->level->kode) }}
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>{{ $u->jenis_usaha ?? '—' }}</td>
              <td>
                {{ $u->penjualan_count }} transaksi
              </td>
              <td><span class="text-uppercase x-small fw-bold text-muted">{{ $u->inventory_method }}</span></td>
              <td>
                @if($u->status === 'aktif')
                  <span class="badge bg-success-subtle text-success rounded-pill px-2">Aktif</span>
                @else
                  <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2">Nonaktif</span>
                @endif
              </td>
              <td class="text-end pe-4">
                <a href="{{ route('admin.umkm.show', $u->id) }}" class="btn btn-sm btn-outline-primary">Detail</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="text-center text-muted py-5">
                <i data-feather="info" class="mb-2" style="width: 32px; height: 32px; opacity: 0.3;"></i><br>
                Tidak ada UMKM yang cocok.
            </td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    
    @if($umkmList->hasPages())
    <div class="card-footer bg-white border-0 py-3">
        <div class="d-flex justify-content-center">
            {{ $umkmList->links() }}
        </div>
    </div>
    @endif
  </div>

</div>

<style>
    .x-small { font-size: 0.8rem; }
    .bg-primary-subtle { background-color: rgba(35, 59, 99, 0.1) !important; }
    .bg-success-subtle { background-color: rgba(22, 107, 76, 0.1) !important; }
    .bg-danger-subtle { background-color: rgba(174, 42, 32, 0.1) !important; }
    .bg-secondary-subtle { background-color: rgba(92, 106, 128, 0.1) !important; }
    .text-primary { color: var(--mn-primary) !important; }
    .text-success { color: var(--mn-success-text) !important; }
    .text-danger { color: var(--mn-danger-text) !important; }
    .text-secondary { color: var(--mn-text-muted) !important; }
    .border-bottom-faint { border-bottom: 1px solid rgba(0, 0, 0, 0.03) !important; }
</style>
@endsection
