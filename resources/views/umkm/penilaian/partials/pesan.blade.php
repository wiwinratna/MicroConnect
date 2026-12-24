{{-- Coaching message and mentoring offer; the admin review note stays admin-only (owner decision 2026-12-09). --}}
@if($n->tindak_lanjut_pembinaan)
	<div class="card mb-3" id="tindak-lanjut-{{ $n->id }}">
		<div class="card-body pn-kartu">
			<p class="pn-sub">Pesan dari KADIN</p>
			<p class="mb-0">{{ $n->tindak_lanjut_pembinaan }}</p>
		</div>
	</div>
@endif
@include('umkm.penilaian.partials.pendampingan')
