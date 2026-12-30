{{-- Mentoring offered on a reviewed re-assessment and the UMKM's answer (FR-37, FR-38). --}}
@php
  $warnaStatus = ['ditawarkan' => 'secondary', 'dipilih' => 'primary', 'tidak_dipilih' => 'light text-muted border', 'selesai' => 'success'];
@endphp

@if($penilaian->tingkat_pendampingan)
  <div class="pn-baris">
    <span>Tingkat Pendampingan</span>
    <b>: {{ \App\Models\PenilaianLevel::TINGKAT_PENDAMPINGAN[$penilaian->tingkat_pendampingan] ?? '-' }} ({{ $penilaian->rincian_pendampingan['poin'] ?? 0 }} poin)</b>
  </div>
@endif

@if($penilaian->pendampingan->isNotEmpty())
  <div class="mb-2" id="tawaran-pendampingan">
    <h3 class="h6 mt-3 mb-1">
      Pendampingan yang Ditawarkan
      @if($penilaian->respon_pendampingan_pada)
        <span class="text-muted small">Dijawab UMKM {{ $penilaian->respon_pendampingan_pada->translatedFormat('j M Y, H.i') }}</span>
      @else
        <span class="badge bg-secondary">Menunggu Jawaban UMKM</span>
      @endif
    </h3>
    @foreach($penilaian->pendampingan as $t)
      <div class="pn-baris">
        <span>{{ $t->opsi?->nama }}</span>
        <div>: <span class="badge bg-{{ $warnaStatus[$t->status] ?? 'secondary' }}">{{ \App\Models\PenilaianPendampingan::STATUS[$t->status] ?? $t->status }}</span></div>
      </div>
    @endforeach
  </div>
@endif
