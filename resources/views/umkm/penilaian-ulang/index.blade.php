@extends('layouts.umkm')

@section('title', 'Penilaian Ulang')

@section('content')
<div class="pn-tengah">
	<h1 class="pn-judul">Penilaian Ulang</h1>

	@if($status === 'tutup')
		<div class="card">
			<div class="card-body pn-kartu text-muted">Belum ada periode penilaian ulang.</div>
		</div>

	@elseif($status === 'sudah')
		<div class="card">
			<div class="card-body pn-kartu">
				<p>Anda sudah mengisi penilaian periode ini.</p>
				<a href="{{ route('umkm.penilaian.index') }}" class="btn btn-primary">Lihat hasil</a>
			</div>
		</div>

	@else
		<p class="pn-lead">
			Isi penilaian ulang untuk membuka menu lainnya, paling lambat
			{{ $periode->tanggal_selesai->locale('id')->translatedFormat('j F Y') }}.
		</p>

		@if($errors->any())
			<div class="alert alert-danger">{{ $errors->first() }}</div>
		@endif

		<form method="POST" action="{{ route('umkm.penilaian-ulang.store') }}" id="formPenilaianUlang" class="card">
			@csrf
			<div class="card-body pn-kartu">
				@foreach($indikator as $ind)
					@include('umkm.penilaian-ulang.partials.pertanyaan')
				@endforeach

				<div class="pn-aksi">
					<button type="submit" class="btn btn-primary" id="btnKirim">Kirim penilaian ulang</button>
				</div>
			</div>
		</form>
	@endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/penilaian-ulang.js') }}"></script>
@endpush
