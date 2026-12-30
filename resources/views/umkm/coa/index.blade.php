@extends('layouts.umkm')
@section('title', 'Chart of Accounts (COA)')

@push('styles')
<style>
/* ── Table & Actions ── */
.btn-action-edit {
    width: 32px; height: 32px; border-radius: 8px;
    background: var(--mn-bg-body); border: 1px solid var(--mn-border-color); color: var(--mn-text-muted);
    display: inline-flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .2s;
}
.btn-action-edit:hover { background: var(--mn-bg-soft); border-color: var(--mn-soft-accent); color: var(--mn-primary); }

.btn-action-delete {
    width: 32px; height: 32px; border-radius: 8px;
    background: var(--mn-bg-body); border: 1px solid var(--mn-border-color); color: var(--mn-text-faint);
    display: inline-flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .2s; border: none;
}
.btn-action-delete:hover { background: var(--mn-danger-bg); border-color: var(--mn-danger-border); color: var(--mn-danger-text); border: 1px solid var(--mn-danger-border); }

.table-premium th {
    font-size: 0.8rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.05em; color: var(--mn-text-faint); border-bottom: 1px solid var(--mn-border-color) !important;
    padding: 1rem 1.25rem; background: var(--mn-bg-body);
}
.table-premium td {
    padding: 1rem 1.25rem; border-bottom: 1px solid var(--mn-bg-soft); vertical-align: middle;
}
.table-premium tr:last-child td { border-bottom: none; }
.table-premium tr:hover td { background: var(--mn-bg-body); }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Daftar <strong>Akun (COA)</strong></h1>
        <p class="text-muted mb-0" style="font-size: .85rem;">Akun untuk pencatatan jurnal.</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success rounded-3 mb-4" style="font-size:.85rem; border: none; background: var(--mn-success-bg); color: var(--mn-success-text);">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger rounded-3 mb-4" style="font-size:.85rem; border: none;">
        {{ session('error') }}
    </div>
@endif

<div class="card border-0 shadow-sm" style="border-radius:12px; overflow:hidden;">
    <div class="card-header bg-white border-bottom p-3">
        <div class="kepala-tabel">
            {{-- Filter & Search --}}
            <form action="{{ route('umkm.coa.index') }}" method="GET" class="saring">
              @include('partials.saring-cari', ['petunjuk' => 'Cari kode atau nama akun'])
              <select name="filter_header" class="form-select" aria-label="Header akun">
                <option value="">Semua header</option>
                @foreach(['1' => 'Aset', '2' => 'Kewajiban', '3' => 'Modal', '4' => 'Pendapatan', '5' => 'Beban'] as $kode => $nama)
                  <option value="{{ $kode }}" @selected((string) request('filter_header') === (string) $kode)>{{ $nama }}</option>
                @endforeach
              </select>
              @include('partials.aksi-saring', ['url' => route('umkm.coa.index')])
            </form>

            {{-- Action --}}
            <a href="{{ route('umkm.coa.create') }}" class="btn btn-primary shadow-sm" style="border-radius:8px; padding: 0.5rem 1.25rem; font-size: 0.85rem; font-weight:500;">
                <i data-feather="plus" style="width:14px;height:14px; margin-right:6px; margin-bottom: 2px;"></i> Tambah Akun
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="tabel-aksi table table-borderless table-premium mb-0" style="min-width: 800px;">
            <thead>
                <tr>
                    <th class="kol-no">No.</th>
                    <th style="width: 120px;">Header</th>
                    <th style="width: 100px;">Kode</th>
                    <th>Nama Akun</th>
                    <th style="width: 140px;">Posisi Normal</th>
                    <th class="text-end" style="width: 100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data as $r)
                    <tr>
                        <td class="kol-no">{{ $data->firstItem() + $loop->index }}</td>
                        <td>
                            @php
                                $mapHeader = [
                                    '1' => 'Aset',
                                    '2' => 'Kewajiban',
                                    '3' => 'Modal',
                                    '4' => 'Pendapatan',
                                    '5' => 'Beban'
                                ];
                            @endphp
                            <strong class="text-dark" style="font-size: 0.85rem;">{{ $mapHeader[$r->header_akun] ?? $r->header_akun }}</strong>
                        </td>
                        <td>
                            {{ $r->kode_akun }}
                        </td>
                        <td>
                            <span style="font-size: 0.9rem; color: var(--mn-text-main);">{{ $r->nama_akun }}</span>
                        </td>
                        <td>
                            @if($r->posisi_dr_cr == 'Debit')
                                <span style="background: var(--mn-bg-soft); color: var(--mn-primary); font-size: 0.8rem; font-weight: 600; padding: 0.35rem 0.6rem; border-radius: 6px; display: inline-block;">Debit</span>
                            @else
                                <span style="background: var(--mn-info-bg); color: var(--mn-info-text); font-size: 0.8rem; font-weight: 600; padding: 0.35rem 0.6rem; border-radius: 6px; display: inline-block;">Kredit</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <a href="{{ route('umkm.coa.edit', $r->id) }}" class="btn-action-edit" title="Edit COA">
                                    <i data-feather="edit-2" style="width: 14px; height: 14px;"></i>
                                </a>
                                <button type="button" 
                                        class="btn-action-delete" 
                                        title="Hapus" 
                                        onclick="confirmDeleteCoa('{{ $r->id }}', '{{ addslashes($r->nama_akun) }}')">
                                    <i data-feather="trash-2" style="width: 14px; height: 14px;"></i>
                                </button>
                                <form id="form-delete-{{ $r->id }}" 
                                      action="{{ route('umkm.coa.destroy', $r->id) }}" 
                                      method="POST" 
                                      class="d-none">
                                    @csrf @method('DELETE')
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <div class="mb-3">
                                <div style="width: 64px; height: 64px; background: var(--mn-bg-soft); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;">
                                    <i data-feather="search" style="width: 28px; height: 28px; color: var(--mn-text-faint);"></i>
                                </div>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Akun tidak ditemukan</h6>
                            <p class="text-muted small mb-4">Coba kata kunci atau filter lain.</p>
                            @if(request('search') || request('filter_header'))
                                <a href="{{ route('umkm.coa.index') }}" class="btn btn-outline-primary shadow-sm" style="border-radius: 8px;">
                                    Tampilkan semua akun
                                </a>
                            @else
                                <a href="{{ route('umkm.coa.create') }}" class="btn btn-primary shadow-sm" style="border-radius: 8px;">
                                    <i data-feather="plus" style="width:14px;height:14px; margin-right:4px;"></i> Tambah Akun
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($data->hasPages())
    <div class="mt-4">{{ $data->links() }}</div>
@endif

@endsection

@push('scripts')
<script src="{{ asset('vendor/sweetalert2/11.26.26/sweetalert2.all.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof feather !== 'undefined') feather.replace();
});

function confirmDeleteCoa(id, nama) {
    Swal.fire({
        title: 'Konfirmasi Hapus',
        html: `Hapus akun <strong>${nama}</strong>?<br><br>
               <span style="font-size:0.85rem; color:var(--mn-danger-text);">
               Kalau akun ini sudah dipakai di jurnal, laporan bisa tidak seimbang.
               </span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'var(--mn-danger-text)',
        cancelButtonColor: 'var(--mn-text-muted)',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('form-delete-' + id).submit();
        }
    });
}
</script>
@endpush
