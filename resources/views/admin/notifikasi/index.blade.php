@extends('layouts.admin')
@section('title', 'Notifikasi terkirim')

@php
  $labelJenis = \App\Models\Notifikasi::LABEL;
  $warnaStatus = ['terkirim' => 'success', 'gagal' => 'danger', 'antri' => 'secondary'];
  // In simulation mode nothing leaves the system, so a WhatsApp row is only "recorded".
  $simulasi = config('minect.notif_driver') !== 'whatsapp';
@endphp

@section('content')
<div class="container-fluid p-0">

  @include('admin.notifikasi._tab', ['aktif' => 'terkirim'])

  @if($simulasi)
    <div class="alert alert-info small">
      <strong>Mode simulasi.</strong> Pesan WhatsApp hanya dicatat. Untuk mengabari pendaftar, pakai tombol Kirim lewat WhatsApp di detail pengajuan.
    </div>
  @endif

  <div class="card border-0 shadow-sm">
    <div class="card-header">
      <form method="GET" action="{{ route('admin.notifikasi.index') }}" class="saring">
        <input type="hidden" name="kotak" value="terkirim">
        <select name="jenis" class="form-select" aria-label="Jenis">
          <option value="">Semua jenis</option>
          @foreach($jenisList as $j)
            <option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $labelJenis[$j] ?? $j }}</option>
          @endforeach
        </select>
        <select name="saluran" class="form-select" aria-label="Saluran">
          <option value="">Semua saluran</option>
          <option value="whatsapp" @selected(request('saluran') === 'whatsapp')>WhatsApp</option>
          <option value="aplikasi" @selected(request('saluran') === 'aplikasi')>Aplikasi</option>
        </select>
        <select name="status" class="form-select" aria-label="Status">
          <option value="">Semua status</option>
          @foreach(['antri', 'terkirim', 'gagal'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
          @endforeach
        </select>
        @include('partials.aksi-saring', ['url' => route('admin.notifikasi.index', ['kotak' => 'terkirim'])])
      </form>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-top mb-0">
        <thead class="table-light">
          <tr>
            <th class="kol-no">No.</th>
            <th>Waktu</th>
            <th>Jenis</th>
            <th>Tujuan</th>
            <th>Pesan</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse($notifikasi as $n)
            <tr>
              <td class="kol-no">{{ $notifikasi->firstItem() + $loop->index }}</td>
              <td class="text-nowrap">{{ $n->created_at?->translatedFormat('j M Y, H.i') }}</td>
              <td>{{ $labelJenis[$n->jenis] ?? $n->jenis }}</td>
              <td class="text-nowrap">
                {{ ['whatsapp' => 'WhatsApp', 'aplikasi' => 'Aplikasi'][$n->saluran] ?? ucfirst($n->saluran) }}
                <div class="text-muted small">{{ $n->no_tujuan }}</div>
              </td>
              <td style="min-width: 240px;">
                <details class="pn-label">
                  <summary>Lihat pesan</summary>
                  @include('partials.isi-pesan', ['isi' => $n->isiTersamar()])
                </details>
              </td>
              <td>
                @if($simulasi && $n->saluran === 'whatsapp' && $n->status === 'terkirim')
                  <span class="badge bg-secondary">Dicatat (simulasi)</span>
                @else
                  <span class="badge bg-{{ $warnaStatus[$n->status] ?? 'secondary' }}">{{ ucfirst($n->status) }}</span>
                @endif
                @if($n->pesan_galat)
                  <div class="text-danger small mt-1">{{ $n->pesan_galat }}</div>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada notifikasi.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">{{ $notifikasi->links() }}</div>

</div>
@endsection
