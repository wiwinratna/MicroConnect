{{-- One row of the history; the figures open on demand. The newest one's messages are already shown above. --}}
<details class="pn-rinci">
	<summary>
		<span>
			Penilaian {{ $n->jenis === 'awal' ? 'awal' : 'ulang' }}
			<small>{{ $n->tanggal_penilaian?->locale('id')->translatedFormat('j M Y') }}</small>
		</span>
		{{ $n->levelAkhir?->nama_pendek ?? 'Ditinjau' }}
		<i data-lucide="chevron-down"></i>
	</summary>

	<dl class="mb-2">
		@foreach($n->detail as $d)
			<div class="pn-baris"><dt>{{ $d->indikator?->nama }}</dt><dd>: {{ $d->teks_pilihan }}</dd><dd>Skor {{ $d->skor }}</dd></div>
		@endforeach
		<div class="pn-baris border-top"><dt>Total Skor</dt><dd>: {{ $n->total_skor }}</dd></div>
		<div class="pn-baris"><dt>Level Rekomendasi Sistem</dt><dd>: {{ $n->levelRekomendasi?->nama_level }}{{ $n->jenis === 'ulang' ? ' (' . $n->arah_rekomendasi . ')' : '' }}</dd></div>
		{{-- BR-02: the decision and its reason are shown only when they differ from the recommendation;
		     otherwise the final level in the heading says it all. --}}
		@if($n->level_akhir_id && $n->level_akhir_id !== $n->level_rekomendasi_id)
			<div class="pn-baris"><dt>Keputusan Admin</dt><dd>: {{ $n->levelAkhir?->nama_level }}</dd></div>
			<div class="pn-baris"><dt>Alasan Penetapan</dt><dd>: {{ $n->alasan_penetapan }}</dd></div>
		@endif
	</dl>

	@unless($terbaru)
		@include('umkm.penilaian.partials.pesan')
	@endunless
</details>
