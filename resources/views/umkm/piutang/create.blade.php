@extends('layouts.umkm')
@section('title', 'Tambah piutang')

@section('content')
<div class="halaman-form">
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h3 mb-1"><strong>Tambah</strong> piutang</h1>
    <p class="text-muted mb-0">Catat tagihan pelanggan yang belum lunas.</p>
  </div>
  <a href="{{ route('umkm.piutang.index') }}" class="btn btn-outline-secondary">← Kembali</a>
</div>

@if($errors->any())
  <div class="alert alert-danger">
    <ul class="mb-0">
      @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
  </div>
@endif

@if($pelanggan->isEmpty())
  <div class="alert alert-warning">
    Belum ada pelanggan. <a href="{{ route('umkm.etalase.pelanggan.index') }}">Tambah pelanggan</a> dulu.
  </div>
@endif

<form method="POST" action="{{ route('umkm.piutang.store') }}">
@csrf
<div class="card border-0 shadow-sm">
  <div class="card-body">

    <div class="isian">
      {{-- Pelanggan --}}
      <div>
        <label class="form-label">Pelanggan <span class="text-danger">*</span></label>
        <select name="pelanggan_id" class="form-select" required>
          <option value="">-- Pilih pelanggan --</option>
          @foreach($pelanggan as $pl)
            <option value="{{ $pl->id }}" {{ old('pelanggan_id') == $pl->id ? 'selected' : '' }}>
              {{ $pl->nama_pelanggan }} @if($pl->no_whatsapp) (WA: {{ $pl->no_whatsapp }}) @endif
            </option>
          @endforeach
        </select>
        <div class="form-text">
          <a href="{{ route('umkm.etalase.pelanggan.index') }}" target="_blank">Tambah pelanggan</a>
        </div>
      </div>

      {{-- Nominal --}}
      <div>
        <label class="form-label">Nominal piutang (Rp) <span class="text-danger">*</span></label>
        <input type="number" name="nominal_awal" class="form-control" data-rupiah required min="1" step="1000"
               value="{{ old('nominal_awal') }}" placeholder="Contoh: 150.000">
      </div>

      {{-- Tanggal --}}
      <div>
        <label class="form-label">Tanggal piutang <span class="text-danger">*</span></label>
        <input type="date" name="tanggal" class="form-control" required value="{{ old('tanggal', date('Y-m-d')) }}">
      </div>

      {{-- Jatuh Tempo --}}
      <div>
        <label class="form-label">Jatuh tempo <span class="text-danger">*</span></label>
        <input type="date" name="jatuh_tempo" class="form-control" required value="{{ old('jatuh_tempo') }}">
        <div class="form-text">Pengingat WA dikirim H-3 dan di hari jatuh tempo.</div>
      </div>

      {{-- Catatan --}}
      <div class="penuh">
        <label class="form-label">Catatan</label>
        <input type="text" name="catatan" class="form-control" value="{{ old('catatan') }}"
               placeholder="Utang makanan 10 Maret">
      </div>
      
      {{-- Pengaturan Email Reminder --}}
      <div class="penuh">
        <div class="card bg-light border-0">
          <div class="card-body">
            <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
              <i data-feather="mail" style="width:18px;"></i> Pengaturan pengingat email
            </h6>
            
            <div class="row g-3">
              <div class="col-md-6">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" role="switch" id="emailReminder" name="email_reminder_enabled" value="1" {{ old('email_reminder_enabled') ? 'checked' : '' }}>
                  <label class="form-check-label fw-semibold" for="emailReminder">Kirim pengingat lewat email</label>
                  <div class="form-text small mt-0">Pelanggan perlu punya email.</div>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label small mb-1">Jam pengiriman (WIB)</label>
                <input type="time" name="reminder_send_time" class="form-control" value="{{ old('reminder_send_time', '09:00') }}">
                <div class="form-text small">Jam kirim pengingat.</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="isian-aksi">
      <button type="submit" class="btn btn-primary" {{ $pelanggan->isEmpty() ? 'disabled' : '' }}>
        Simpan piutang
      </button>
    </div>

  </div>
</div>
</form>
</div>
@endsection
