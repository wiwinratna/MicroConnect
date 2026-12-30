{{-- Earlier and later submissions with the same email, WhatsApp number, or NIB. --}}
@php
  $ke = $riwayat->search(fn ($r) => $r->id === $pengajuan->id) + 1;
  $lain = $riwayat->where('id', '!=', $pengajuan->id);
  $jumlahDitolak = $lain->where('status', 'ditolak')->where('id', '<', $pengajuan->id)->count();
@endphp

@if($lain->isEmpty())
  <p class="text-muted small mb-3">Pengajuan ke-{{ $ke }} dari {{ $riwayat->count() }}. Belum pernah mengajukan sebelumnya.</p>
@else
<div class="card border-0 shadow-sm mb-3">
  <div class="card-body">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
      <h2 class="h5 mb-0">Riwayat Pengajuan</h2>
      <span class="badge bg-primary">Pengajuan ke-{{ $ke }} dari {{ $riwayat->count() }}</span>
      @if($jumlahDitolak > 0)
        <span class="badge bg-danger">Sebelumnya ditolak {{ $jumlahDitolak }}&times;</span>
      @endif
    </div>
    <p class="text-muted small mb-0">Email, nomor WhatsApp, atau NIB yang sama.</p>

      <div class="table-responsive mt-2">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr><th class="kol-no">No.</th><th>Diajukan</th><th>Nama Usaha</th><th>Status</th><th>Alasan</th><th>Diputuskan</th><th></th></tr>
          </thead>
          <tbody>
            @foreach($riwayat as $i => $r)
              <tr @class(['table-active' => $r->id === $pengajuan->id])>
                <td class="kol-no">{{ $i + 1 }}</td>
                <td class="text-nowrap">{{ $r->tanggal_pengajuan?->translatedFormat('j M Y, H.i') }}</td>
                <td>{{ $r->nama_usaha }}</td>
                <td>
                  <span class="badge bg-{{ $r->status === 'menunggu' ? 'secondary' : ($r->status === 'disetujui' ? 'success' : 'danger') }}">{{ ucfirst($r->status) }}</span>
                </td>
                <td class="small">{{ $r->alasan_penolakan ?: '-' }}</td>
                <td class="small text-nowrap">
                  @if($r->tanggal_verifikasi)
                    {{ $r->tanggal_verifikasi->translatedFormat('j M Y') }}<div class="text-muted">{{ $r->verifikator?->name }}</div>
                  @else
                    -
                  @endif
                </td>
                <td class="text-end">
                  @if($r->id === $pengajuan->id)
                    <span class="text-muted small">Sedang Dibuka</span>
                  @else
                    <a href="{{ route('admin.pengajuan.show', $r->id) }}" class="btn btn-sm btn-outline-secondary">Lihat</a>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
  </div>
</div>
@endif
