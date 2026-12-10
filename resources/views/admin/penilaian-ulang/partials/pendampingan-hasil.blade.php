{{-- Mentoring offered on a reviewed re-assessment and the UMKM's answer (FR-37, FR-38). --}}
@php
  $warnaStatus = ['ditawarkan' => 'secondary', 'dipilih' => 'primary', 'tidak_dipilih' => 'light text-muted border', 'selesai' => 'success'];
@endphp

@if($penilaian->tingkat_pendampingan)
  <p class="mb-1">
    Tingkat pendampingan:
    <strong>{{ \App\Models\PenilaianLevel::TINGKAT_PENDAMPINGAN[$penilaian->tingkat_pendampingan] ?? '-' }}</strong>
    <span class="text-muted small">({{ $penilaian->rincian_pendampingan['poin'] ?? 0 }} poin)</span>
  </p>
@endif

@if($penilaian->pendampingan->isNotEmpty())
  <div class="mb-2" id="tawaran-pendampingan">
    <div class="mb-1">
      Pendampingan ditawarkan:
      @if($penilaian->respon_pendampingan_pada)
        <span class="text-muted small">dijawab UMKM {{ $penilaian->respon_pendampingan_pada->format('d/m/Y H:i') }}</span>
      @else
        <span class="badge bg-secondary">Menunggu jawaban UMKM</span>
      @endif
    </div>
    <ul class="list-unstyled small mb-0">
      @foreach($penilaian->pendampingan as $t)
        <li class="mb-1">
          {{ $t->opsi?->nama }}
          <span class="badge bg-{{ $warnaStatus[$t->status] ?? 'secondary' }}">{{ \App\Models\PenilaianPendampingan::STATUS[$t->status] ?? $t->status }}</span>
        </li>
      @endforeach
    </ul>
  </div>
@endif
