@extends('layouts.umkm')

@section('title', 'Notifikasi')

@php
	$labelJenis = [
		'registrasi_diterima' => 'Registrasi diterima',
		'akun_aktif'          => 'Akun aktif',
		'pengajuan_ditolak'   => 'Pengajuan ditolak',
		'periode_dibuka'      => 'Periode penilaian dibuka',
		'hasil_penilaian'     => 'Hasil penilaian',
		'iuran_terbit'        => 'Tagihan iuran terbit',
		'iuran_pengingat'     => 'Pengingat iuran',
	];
@endphp

@section('content')
<div class="pn-tengah">
	<h1 class="pn-judul">Notifikasi</h1>

	<div class="card">
		<div class="card-body pn-riwayat">
			@forelse($notifikasi as $n)
				<details class="pn-rinci" @if($loop->first) open @endif>
					<summary>
						<span>
							{{ $labelJenis[$n->jenis] ?? $n->jenis }}
							<small>{{ $n->created_at?->locale('id')->translatedFormat('j M Y, H.i') }}</small>
						</span>
						<i data-lucide="chevron-down"></i>
					</summary>
					<div class="pb-3">@include('partials.isi-pesan', ['isi' => $n->isi])</div>
				</details>
			@empty
				<p class="text-muted my-3">Belum ada notifikasi.</p>
			@endforelse
		</div>
	</div>

	<div class="mt-3">{{ $notifikasi->links() }}</div>
</div>
@endsection
