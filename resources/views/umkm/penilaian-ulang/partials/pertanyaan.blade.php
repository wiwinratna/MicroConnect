{{-- One reassessment question. The pre-filled answer is explained once: by the bookkeeping
     figure (omzet, modal) or by the "Jawaban lalu" mark on the earlier answer. --}}
@php
	$terpilih = (string) old('jawaban.' . $ind->id, $bawaan[$ind->id]['pilihan_id']);
	$jenis    = $jenisSistem[$ind->id] ?? null;
	$angka    = $jenis && $sistem['hari_data'] > 0 ? $sistem[$jenis] : null;
	$lalu     = $sebelumnya[$ind->id] ?? null;
@endphp
<fieldset class="pn-tanya">
	<legend>{{ $loop->iteration }}. {{ $ind->pertanyaan }}</legend>

	@if($angka !== null)
		<p class="pn-angka">
			<span>{{ $jenis === 'omzet' ? 'Omzet' : 'Modal' }} di pembukuan Anda{{ $sistem['hari_data'] < 365 ? ' (' . $sistem['hari_data'] . ' hari)' : '' }}</span>
			<strong>{{ rupiah($angka) }}</strong>
		</p>
	@endif

	<div class="pn-pilihan">
		@foreach($ind->pilihan as $p)
			<label class="pn-ubin" for="p{{ $p->id }}">
				<input type="radio" name="jawaban[{{ $ind->id }}]" id="p{{ $p->id }}" value="{{ $p->id }}"
					@checked($terpilih === (string) $p->id) @if($loop->first) required @endif>
				<span>{{ $p->teks }}@if($p->contoh)<small>{{ $p->contoh }}</small>@endif</span>
				@if($angka !== null && $bawaan[$ind->id]['sumber'] === 'sistem' && $bawaan[$ind->id]['pilihan_id'] === $p->id)
					<span class="pn-lalu pn-cocok">Sesuai Pembukuan</span>
				@elseif($lalu === $p->teks)
					<span class="pn-lalu">Jawaban Lalu</span>
				@endif
			</label>
		@endforeach
	</div>
</fieldset>
