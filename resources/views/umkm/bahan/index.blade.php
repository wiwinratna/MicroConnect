@extends('layouts.umkm')

@section('title', 'Bahan Baku')

@push('styles')
<style>
/* ── Page: full width, sidebar is the natural boundary ── */
/* ── Table tweaks ── */
.kode-chip {
    font-family: 'SF Mono', 'Fira Code', monospace;
    font-size: 0.8rem;
    color: var(--mn-text-muted);
    background: var(--mn-bg-soft);
    border-radius: 5px;
    padding: 1px 7px;
    letter-spacing: 0.03em;
}
</style>
@endpush

@section('content')
<div>
    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-0"><strong>Bahan</strong> Baku</h1>
            <p class="text-muted mb-0" style="font-size:0.8rem; margin-top:2px;">Daftar bahan dan stoknya.</p>
        </div>
        <a href="{{ route('umkm.bahan.create') }}" class="btn btn-primary">
            <i data-feather="plus" style="width:13px;height:13px;margin-right:4px;"></i> Tambah bahan
        </a>
    </div>


    {{-- Table Card --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header kepala-tabel">
            <form method="GET" action="{{ route('umkm.bahan.index') }}" id="search-form" class="saring">
              @include('partials.saring-cari', ['petunjuk' => 'Cari nama atau kode bahan', 'cariNama' => 'q', 'cariId' => 'search-bahan'])
              @include('partials.aksi-saring', ['url' => route('umkm.bahan.index')])
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="tabel-aksi table mb-0 table-hover table-borderless align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="kol-no">No.</th>
                            <th style="width:110px; padding-left:1.25rem;">Kode</th>
                            <th>Nama bahan</th>
                            <th style="width:80px;">Satuan</th>
                            <th style="width:110px;" class="text-end">Stok terkini</th>
                            <th style="width:200px;">Keterangan</th>
                            <th style="width:90px;" class="text-center">Status</th>
                            <th style="width:140px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bahan as $item)
                            <tr class="{{ $item->is_archived ? 'opacity-50' : '' }}">
                                <td class="kol-no">{{ $loop->iteration }}</td>
                                <td style="padding-left:1.25rem;">
                                    <span class="kode-chip">{{ $item->kode_bahan }}</span>
                                </td>
                                <td class="fw-medium" style="color:var(--mn-text-main);">{{ $item->nama_bahan }}</td>
                                <td class="text-muted">{{ $item->satuan }}</td>
                                <td class="text-end fw-semibold" style="color:var(--mn-text-main);">
                                    {{ format_angka($item->current_stok) }}
                                </td>
                                <td class="text-muted" style="
                                    max-width:200px;
                                    overflow:hidden;
                                    text-overflow:ellipsis;
                                    white-space:nowrap;
                                " title="{{ $item->keterangan }}">
                                    {{ $item->keterangan ?: '—' }}
                                </td>
                                <td class="text-center">
                                    @if($item->is_archived)
                                        <span class="badge bg-secondary" style="font-size:0.8rem;">Nonaktif</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success" style="font-size:0.8rem;">Aktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1 flex-nowrap">
                                        <a href="{{ route('umkm.bahan.edit', $item->id) }}"
                                           class="btn btn-sm btn-action btn-action-edit">
                                            <i data-feather="edit-2" style="width:12px;height:12px;"></i> Edit
                                        </a>
                                        @if(!$item->is_archived)
                                            <button type="button"
                                                    class="btn btn-sm btn-action btn-action-delete"
                                                    onclick="confirmDelete({{ $item->id }}, '{{ addslashes($item->nama_bahan) }}')">
                                                <i data-feather="trash-2" style="width:12px;height:12px;"></i> Hapus
                                            </button>
                                        @else
                                            <form action="{{ route('umkm.bahan.destroy', $item->id) }}" method="POST" class="d-inline">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-action" style="color:var(--mn-text-faint);"
                                                        onclick="return confirm('Hapus permanen bahan \'{{ addslashes($item->nama_bahan) }}\' dari sistem?')"
                                                        title="Hapus permanen">
                                                    <i data-feather="trash-2" style="width:12px;height:12px;"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    @if($q ?? false)
                                        <p class="text-muted mb-1">Tidak ada yang cocok dengan "<strong>{{ $q }}</strong>".</p>
                                        <a href="{{ route('umkm.bahan.index') }}" class="btn btn-sm btn-outline-secondary mt-1">Tampilkan semua</a>
                                    @else
                                        <p class="text-muted mb-1">Belum ada bahan baku.</p>
                                        <a href="{{ route('umkm.bahan.create') }}" class="btn btn-sm btn-primary mt-1">+ Tambah sekarang</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Hidden delete form --}}
<form id="formHapusBahan" method="POST" style="display:none;">
    @csrf @method('DELETE')
</form>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof feather !== 'undefined') feather.replace();

    // Auto-submit search on Enter (already done by form submit)
    const searchInput = document.getElementById('search-bahan');
    if (searchInput) searchInput.focus();
});

function confirmDelete(id, nama) {
    Swal.fire({
        title: 'Hapus bahan baku?',
        html: `Anda yakin ingin menghapus <strong>${nama}</strong>?<br>
               <span style="font-size:0.78rem;color:var(--mn-text-muted);margin-top:4px;display:block;">
               Bahan yang sudah dipakai hanya dinonaktifkan.
               </span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'var(--mn-danger-text)',
        cancelButtonColor: 'var(--mn-text-muted)',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        customClass: { popup: 'rounded-4' }
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.getElementById('formHapusBahan');
            form.action = '/umkm/bahan-baku/' + id;
            form.submit();
        }
    });
}
</script>
@endpush
