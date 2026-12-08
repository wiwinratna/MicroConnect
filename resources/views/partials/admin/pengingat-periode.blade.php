{{-- Reminds Admin to open the yearly reassessment period (done manually, owner decision
     2026-11-28) once the reminder month is reached and no period exists for this year. --}}
@php
    $tahunIni = now()->year;
    $perluPengingat = now()->month >= config('minect.bulan_pengingat_penilaian', 1)
        && !\App\Models\PeriodePenilaian::whereYear('tanggal_mulai', $tahunIni)->exists();
@endphp
@if($perluPengingat)
<div class="alert alert-warning d-flex flex-column flex-md-row gap-2 align-items-md-center justify-content-between mb-3" role="status">
  <div>
    <strong class="d-block">Periode penilaian ulang {{ $tahunIni }} belum dibuka.</strong>
    <span>Buka periode agar UMKM bisa mengisi kuesioner. @include('partials.info', ['teks' => 'Penilaian ulang dilakukan setahun sekali di awal tahun. Setelah periode dibuka, UMKM wajib mengisi kuesioner dulu saat masuk ke sistem.'])</span>
  </div>
  <a href="{{ route('admin.periode.index') }}" class="btn btn-warning text-nowrap">Buka Periode &rarr;</a>
</div>
@endif
