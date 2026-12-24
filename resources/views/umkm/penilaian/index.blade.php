@extends('layouts.umkm')

@section('title', 'Hasil Penilaian')

@section('content')
<div class="pn-tengah">
	<h1 class="pn-judul">Hasil Penilaian</h1>

	@if($penilaian->isEmpty())
		<div class="card">
			<div class="card-body pn-kartu text-muted">Belum ada penilaian.</div>
		</div>
	@else
		@include('umkm.penilaian.partials.level-sekarang', ['n' => $penilaian->first()])
		@include('umkm.penilaian.partials.pesan', ['n' => $penilaian->first()])

		<div class="card">
			<div class="card-body pn-riwayat">
				@foreach($penilaian as $n)
					@include('umkm.penilaian.partials.penilaian', ['terbaru' => $loop->first])
				@endforeach
			</div>
		</div>
	@endif
</div>
@endsection
