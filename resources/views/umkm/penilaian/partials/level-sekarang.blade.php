{{-- The level now: what it is for, what changed in the reports, and the next step. $n = newest assessment. --}}
@php
	$level = $umkm->level;
	$berikut = $level ? $levels->firstWhere('urutan', $level->urutan + 1) : null;
	// Points are only meaningful when the level in force is the one this score led to.
	$kurang = $berikut && $n->level_rekomendasi_id === $level->id ? $berikut->skor_min - $n->total_skor : 0;
	// Same for the change: the Admin may have set another level after this assessment.
	$asal = $level && $n->level_akhir_id === $level->id ? \App\Helpers\PenjelasanLevel::asal($n) : null;
@endphp

@if($level)
	@php
		$arah = \App\Helpers\PenjelasanLevel::arah($level, $asal);
		[$langkah, $jenis] = \App\Helpers\PenjelasanLevel::langkah($n, $level);
	@endphp
	<div class="card mb-3">
		<div class="card-body pn-kartu">
			<p class="pn-sub">Level usaha Anda</p>
			<p class="pn-level">
				{{ $level->nama_pendek }}
				@if($arah)<small class="pn-arah">{{ $arah }}</small>@endif
			</p>

			<ol class="pn-jalur">
				@foreach($levels as $l)
					<li class="{{ $l->id === $level->id ? 'kini' : ($l->urutan < $level->urutan ? 'lewat' : '') }}"
						@if($l->id === $level->id) aria-current="step" @endif>
						<b>{{ $l->urutan }}</b>{{ $l->nama_pendek }}
					</li>
				@endforeach
			</ol>

			<dl class="mb-0">
				<div class="pn-baris"><dt>Gunanya</dt><dd>: {{ \App\Helpers\PenjelasanLevel::gunanya($level, $umkm) }}</dd></div>
				@foreach(\App\Helpers\PenjelasanLevel::perubahan($level, $asal, $umkm) as $label => $isi)
					<div class="pn-baris"><dt>{{ $label }}</dt><dd>: {{ $isi }}</dd></div>
				@endforeach
				<div class="pn-baris"><dt>Langkah Anda</dt><dd>: {{ $langkah }}</dd></div>
				@if($kurang > 0 && $jenis !== 'tunggu')
					<div class="pn-baris"><dt>Level berikutnya</dt><dd>: {{ $berikut->nama_pendek }}, {{ $kurang }} poin lagi</dd></div>
				@endif
			</dl>

			@if($jenis !== 'tunggu')
				<div class="pn-aksi mt-3">
					@if($jenis === 'tawaran')
						<a href="#pendampingan-{{ $n->id }}" class="btn btn-primary">Lihat tawaran</a>
					@elseif($jenis === 'catat')
						<a href="{{ route('umkm.penjualan.index') }}" class="btn btn-primary">Catat penjualan</a>
					@else
						<a href="{{ route('umkm.laporan.index') }}" class="btn btn-primary">Buka laporan</a>
					@endif
				</div>
			@endif
		</div>
	</div>
@endif
