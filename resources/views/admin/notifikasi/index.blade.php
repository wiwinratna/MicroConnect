@extends('layouts.admin')
@section('title', 'Kotak Notifikasi')

@php
  $labelJenis = [
    'registrasi_diterima' => 'Registrasi diterima',
    'akun_aktif'          => 'Akun aktif',
    'pengajuan_ditolak'   => 'Pengajuan ditolak',
    'periode_dibuka'      => 'Periode dibuka',
    'hasil_penilaian'     => 'Hasil penilaian',
    'iuran_terbit'        => 'Tagihan iuran terbit',
    'iuran_pengingat'     => 'Pengingat iuran',
  ];
  $warnaStatus = ['terkirim' => 'success', 'gagal' => 'danger', 'antri' => 'secondary'];
  // In simulation mode nothing leaves the system, so a WhatsApp row is only "recorded".
  $simulasi = config('minect.notif_driver') !== 'whatsapp';
@endphp

@section('content')
<div class="container-fluid p-0">

  <div class="mb-4">
    <h1 class="h3 mb-0">Kotak <strong>Notifikasi</strong></h1>
  </div>

  @if($simulasi)
    <div class="alert alert-info small">
      <strong>Mode simulasi.</strong> Pesan WhatsApp hanya dicatat, tidak dikirim.
      @include('partials.info', ['teks' => 'Untuk mengabari pendaftar, pakai tombol Kirim lewat WhatsApp di detail pengajuan.'])
    </div>
  @endif

  <form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
      <select name="jenis" class="form-select form-select-sm">
        <option value="">Semua jenis</option>
        @foreach($jenisList as $j)
          <option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $labelJenis[$j] ?? $j }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-3">
      <select name="saluran" class="form-select form-select-sm">
        <option value="">Semua saluran</option>
        <option value="whatsapp" @selected(request('saluran') === 'whatsapp')>WhatsApp</option>
        <option value="aplikasi" @selected(request('saluran') === 'aplikasi')>Aplikasi</option>
      </select>
    </div>
    <div class="col-md-3">
      <select name="status" class="form-select form-select-sm">
        <option value="">Semua status</option>
        @foreach(['antri', 'terkirim', 'gagal'] as $s)
          <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-auto">
      <button type="submit" class="btn btn-sm btn-primary">Terapkan</button>
    </div>
  </form>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-top mb-0">
        <thead class="table-light">
          <tr>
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
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada notifikasi.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">{{ $notifikasi->links() }}</div>

</div>
@endsection
