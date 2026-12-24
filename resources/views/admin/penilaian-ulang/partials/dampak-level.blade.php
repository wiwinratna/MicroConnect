{{-- What the UMKM will read on its result page for the level chosen in the form; one block per level. --}}
<div class="mt-3">
  <p class="pn-sub">Yang dibaca UMKM</p>
  @foreach($levels as $l)
    <div data-dampak="{{ $l->id }}" @if((int) old('level_akhir_id', $penilaian->level_rekomendasi_id) !== $l->id) hidden @endif>
      @if($arah = \App\Helpers\PenjelasanLevel::arah($l, $levelSaatIni))
        <div class="pn-baris"><span>Perubahan level</span><b>: {{ $arah }}</b></div>
      @endif
      <div class="pn-baris"><span>Gunanya</span><b>: {{ \App\Helpers\PenjelasanLevel::gunanya($l, $penilaian->umkm) }}</b></div>
      @foreach(\App\Helpers\PenjelasanLevel::perubahan($l, $levelSaatIni, $penilaian->umkm) as $label => $isi)
        <div class="pn-baris"><span>{{ $label }}</span><b>: {{ $isi }}</b></div>
      @endforeach
    </div>
  @endforeach
</div>
