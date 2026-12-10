{{-- Mentoring recommendation (FR-36): rule-based points, Admin edits the pre-checked options (BR-16). --}}
@php
  $warnaTingkat = ['tidak' => 'secondary', 'ringan' => 'info', 'sedang' => 'warning', 'berat' => 'danger'];
  $dicentang = old('_token') ? array_map('intval', (array) old('pendampingan', [])) : $tercentang;
  $kelompok = $opsiAktif->groupBy('kelompok');
@endphp

<div class="border rounded p-3 mt-3" id="rekomendasi-pendampingan">
  <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
    <h3 class="h6 mb-0">Rekomendasi pendampingan</h3>
    <span class="badge bg-{{ $warnaTingkat[$rek['tingkat']] ?? 'secondary' }} {{ $rek['tingkat'] === 'sedang' ? 'text-dark' : '' }}">
      {{ \App\Models\PenilaianLevel::TINGKAT_PENDAMPINGAN[$rek['tingkat']] ?? '-' }}
    </span>
    <span class="text-muted small">{{ $rek['poin'] }} poin</span>
  </div>

  @if(count($rek['faktor']))
    <ul class="small mb-2 ps-3">
      @foreach($rek['faktor'] as $f)
        <li>{{ $f['label'] }}@if($f['poin'] > 0) <span class="text-muted">(+{{ $f['poin'] }})</span>@endif</li>
      @endforeach
    </ul>
  @else
    <p class="small text-muted mb-2">Tidak ada tanda penurunan.</p>
  @endif

  <p class="small text-muted mb-2">
    Centang pendampingan yang ditawarkan ke UMKM. Saran sistem sudah dicentang; boleh ditambah atau dikurangi.
    UMKM memilih sendiri mau ikut atau tidak.
  </p>

  <div class="row g-2">
    @foreach(['inti' => 'Pendampingan utama', 'opsional' => 'Pendampingan tambahan (opsional)'] as $kunci => $judul)
      @if(isset($kelompok[$kunci]))
        <div class="col-md-6">
          <div class="fw-semibold small mb-1">{{ $judul }}</div>
          @foreach($kelompok[$kunci] as $o)
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="pendampingan[]" value="{{ $o->id }}"
                     id="opsi-{{ $o->id }}" @checked(in_array($o->id, $dicentang, true))>
              <label class="form-check-label small" for="opsi-{{ $o->id }}">
                {{ $o->nama }}
                @if($kunci === 'inti' && in_array($o->id, $tercentang, true))
                  <span class="badge bg-light text-primary border ms-1">saran sistem</span>
                @endif
                @if($o->deskripsi)<span class="d-block text-muted">{{ $o->deskripsi }}</span>@endif
              </label>
            </div>
          @endforeach
        </div>
      @endif
    @endforeach
  </div>
</div>
