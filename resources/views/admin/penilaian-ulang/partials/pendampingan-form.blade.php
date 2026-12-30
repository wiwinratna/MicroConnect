{{-- Mentoring recommendation (FR-36) in three parts: need, reasons, options. Rule-based points;
     Admin edits the pre-checked options (BR-16). --}}
@php
  $dicentang = old('_token') ? array_map('intval', (array) old('pendampingan', [])) : $tercentang;
  $kelompok = $opsiAktif->groupBy('kelompok');
@endphp

<div class="mt-4 pn-rapat" id="rekomendasi-pendampingan">
  <h3 class="h6 mb-1">Rekomendasi pendampingan</h3>
  <div class="pn-baris"><span>Tingkat kebutuhan</span><b>: {{ \App\Models\PenilaianLevel::TINGKAT_PENDAMPINGAN[$rek['tingkat']] ?? '-' }} ({{ $rek['poin'] }} poin)</b></div>
  @forelse($rek['faktor'] as $f)
    <div class="pn-baris"><span>{{ $loop->first ? 'Alasan' : '' }}</span><b>: {{ $f['label'] }}@if($f['poin'] > 0) (+{{ $f['poin'] }})@endif</b></div>
  @empty
    <div class="pn-baris"><span>Alasan</span><b>: Tidak ada tanda penurunan</b></div>
  @endforelse

  <p class="text-muted mt-3 mb-2">Yang dicentang adalah saran sistem. Ubah bila perlu.</p>
  <div class="row g-3">
    @foreach(['inti' => 'Pendampingan utama', 'opsional' => 'Pendampingan tambahan (opsional)'] as $kunci => $judul)
      @if(isset($kelompok[$kunci]))
        <fieldset class="col-md-6">
          <legend class="form-label fw-semibold">{{ $judul }}</legend>
          @foreach($kelompok[$kunci] as $o)
            <div class="form-check mb-1">
              <input class="form-check-input" type="checkbox" name="pendampingan[]" value="{{ $o->id }}"
                     id="opsi-{{ $o->id }}" @checked(in_array($o->id, $dicentang, true))>
              <label class="form-check-label" for="opsi-{{ $o->id }}">{{ $o->nama }}</label>
            </div>
          @endforeach
        </fieldset>
      @endif
    @endforeach
  </div>
</div>
