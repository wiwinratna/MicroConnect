@extends('layouts.auth')

@section('title', 'Daftar UMKM | MINECT')

@push('styles')
	<link href="{{ asset('css/minect-theme/register.css') }}" rel="stylesheet">
@endpush

@php
	// Jika ada galat hanya di kuesioner/persetujuan, buka langkah 2; selain itu langkah 1.
	$kunciGalat   = collect($errors->keys());
	$bukaLangkah2 = $kunciGalat->isNotEmpty()
		&& $kunciGalat->every(fn ($k) => str_starts_with($k, 'jawaban') || $k === 'persetujuan_data_pribadi');
@endphp

@section('content')
<main class="mn-center">
	<span class="mn-center-logo">@include('partials.logo', ['tinggi' => '48px'])</span>
	<h1 class="mn-title">Daftar UMKM</h1>
	<p class="mn-lead">Isi data usaha, lalu jawab kuesioner singkat.</p>

	<ol class="mn-steps" aria-label="Langkah pendaftaran">
		<li id="tanda1" @unless($bukaLangkah2) aria-current="step" @endunless><b>1</b><span>Data pemilik, akun, dan usaha</span></li>
		<li id="tanda2" @if($bukaLangkah2) aria-current="step" @endif><b>2</b><span>Kuesioner</span></li>
	</ol>

	@if($errors->any())
		<div class="mn-notice mn-notice-error mn-panel-wide" role="alert" style="width: 100%;">
			<ul style="margin: 0; padding-left: 1.1rem;">
				@foreach($errors->all() as $pesan)
					<li>{{ $pesan }}</li>
				@endforeach
			</ul>
		</div>
	@endif

	<form id="formDaftar" method="POST" action="{{ route('register.process') }}" class="mn-panel mn-panel-wide">
		@csrf

		<p class="form-text" style="margin: 0 0 1rem;">Isian bertanda <span class="mn-wajib">*</span> wajib diisi.</p>

		{{-- ============ LANGKAH 1: DATA ============ --}}
		<div id="langkah1" @if($bukaLangkah2) hidden @endif>
			<h2 class="mn-section-title"><i data-lucide="user" aria-hidden="true"></i> Data pemilik</h2>
			<div class="mn-grid">
				<div class="mn-field mn-span">
					<label class="form-label" for="nama_pemilik">Nama pemilik</label>
					<input type="text" id="nama_pemilik" name="nama_pemilik" class="form-control"
						value="{{ old('nama_pemilik') }}" placeholder="Nama sesuai KTP" maxlength="150" required>
				</div>
			</div>

			<h2 class="mn-section-title"><i data-lucide="lock" aria-hidden="true"></i> Akun usaha</h2>
			<p class="form-text" style="margin: -.25rem 0 .75rem;">
				Satu akun untuk satu usaha. Punya lebih dari satu usaha?
				Daftarkan masing-masing dengan email dan nomor WhatsApp yang berbeda.
			</p>
			<div class="mn-grid">
				<div class="mn-field">
					<label class="form-label" for="email">Email usaha (dipakai untuk masuk)</label>
					<input type="email" id="email" name="email" class="form-control"
						value="{{ old('email') }}" placeholder="email@contoh.com" maxlength="150" required>
				</div>

				<div class="mn-field">
					<label class="form-label" for="no_wa">Nomor WhatsApp usaha</label>
					<input type="tel" id="no_wa" name="no_wa" class="form-control"
						value="{{ old('no_wa') }}" placeholder="08xxxxxxxxxx" maxlength="20" required>
					<div class="form-text">Dipakai untuk semua pesan, termasuk kabar hasil verifikasi.</div>
				</div>
			</div>

			<h2 class="mn-section-title"><i data-lucide="briefcase" aria-hidden="true"></i> Data usaha</h2>
			<div class="mn-grid">
				<div class="mn-field mn-span">
					<label class="form-label" for="nama_usaha">Nama usaha</label>
					<input type="text" id="nama_usaha" name="nama_usaha" class="form-control"
						value="{{ old('nama_usaha') }}" placeholder="Contoh: Kedai Kopi Makmur" maxlength="150" required>
				</div>

				<div class="mn-field mn-span">
					<label class="form-label" for="nib">NIB</label>
					<input type="text" id="nib" name="nib" class="form-control" inputmode="numeric"
						value="{{ old('nib') }}" pattern="[0-9]{13}" maxlength="13">
					<div class="form-text">Nomor Induk Berusaha, 13 angka. Boleh dikosongkan.</div>
				</div>

				<div class="mn-field mn-span">
					<label class="form-label" for="alamat">Alamat usaha</label>
					<textarea id="alamat" name="alamat" rows="2" class="form-control"
						placeholder="Jl. Raya Utama No. 123" maxlength="500" required>{{ old('alamat') }}</textarea>
				</div>
			</div>

			<div class="mn-field">
				<span class="form-label" style="display: block;">Jenis produk</span>
				<div class="mn-choices">
					@foreach(\App\Models\RumpunUsaha::pilihan() as $r)
					<label class="mn-choice" for="rumpun_{{ $r->kode }}">
						<input type="radio" name="rumpun" id="rumpun_{{ $r->kode }}" value="{{ $r->kode }}"
							data-tanya-produksi="{{ $r->tanyaProduksi() ? 1 : 0 }}"
							data-tanya-persediaan="{{ $r->tanyaPersediaan() ? 1 : 0 }}"
							@checked(old('rumpun') === $r->kode) @if($loop->first) required @endif>
						<span>{{ $r->nama }}@if($r->deskripsi)<small class="d-block text-muted fw-normal">{{ $r->deskripsi }}</small>@endif</span>
					</label>
					@endforeach
				</div>
			</div>

			<div class="mn-field">
				<label class="form-label" for="jenis_usaha_id">Kategori usaha</label>
				<select id="jenis_usaha_id" name="jenis_usaha_id" class="form-select" required>
					<option value="">-- Pilih kategori usaha --</option>
					@foreach($jenisUsaha as $j)
						<option value="{{ $j->id }}" data-untuk="{{ $j->rumpun_bawaan }}"
							@selected(old('jenis_usaha_id') == $j->id)>{{ $j->nama }}</option>
					@endforeach
				</select>
				<div class="form-text">Pilih jenis produk lebih dulu.</div>
			</div>

			{{-- Asked when the chosen type has produksi = tanya --}}
			<div id="kotakBarang" class="mn-field" hidden>
				<span class="form-label" style="display: block;">Apakah usaha Anda mengolah bahan menjadi produk?</span>
				<div class="mn-choices">
					<label class="mn-choice" for="olahYa">
						<input type="radio" name="mengolah_bahan" id="olahYa" value="1" @checked(old('mengolah_bahan') === '1')>
						<span>Ya</span>
					</label>
					<label class="mn-choice" for="olahTidak">
						<input type="radio" name="mengolah_bahan" id="olahTidak" value="0" @checked(old('mengolah_bahan') === '0')>
						<span>Tidak</span>
					</label>
				</div>
			</div>

			{{-- Asked when the chosen type has persediaan = tanya --}}
			<div id="kotakJasa" class="mn-field" hidden>
				<span class="form-label" style="display: block;">Apakah usaha Anda memiliki persediaan barang?</span>
				<div class="mn-choices">
					<label class="mn-choice" for="stokYa">
						<input type="radio" name="punya_persediaan" id="stokYa" value="1" @checked(old('punya_persediaan') === '1')>
						<span>Ya, ada</span>
					</label>
					<label class="mn-choice" for="stokTidak">
						<input type="radio" name="punya_persediaan" id="stokTidak" value="0" @checked(old('punya_persediaan') === '0')>
						<span>Tidak ada</span>
					</label>
				</div>
			</div>

			<div class="mn-actions">
				<button type="button" id="btnLanjut" class="mn-submit">Lanjut ke kuesioner</button>
			</div>
		</div>

		{{-- ============ LANGKAH 2: KUESIONER ============ --}}
		<div id="langkah2" @unless($bukaLangkah2) hidden @endunless>
			<h2 class="mn-section-title"><i data-lucide="clipboard-list" aria-hidden="true"></i> Langkah 2 dari 2: Kuesioner</h2>

			@foreach($indikator as $ind)
				<fieldset class="mn-question">
					<legend>{{ $ind->urutan }}. {{ $ind->pertanyaan }}</legend>
					<div class="mn-choices mn-choices-column">
						@foreach($ind->pilihan as $p)
							<label class="mn-choice" for="p{{ $p->id }}">
								<input type="radio" name="jawaban[{{ $ind->id }}]" id="p{{ $p->id }}" value="{{ $p->id }}"
									@checked((string) old('jawaban.' . $ind->id) === (string) $p->id)
									@if($loop->first) required @endif>
								<span>
									{{ $p->teks }}
									@if($p->contoh)
										<small>{{ $p->contoh }}</small>
									@endif
								</span>
							</label>
						@endforeach
					</div>
				</fieldset>
			@endforeach

			<label class="mn-choice" for="persetujuan_data_pribadi">
				<input type="checkbox" id="persetujuan_data_pribadi"
					name="persetujuan_data_pribadi" value="1" @checked(old('persetujuan_data_pribadi')) required>
				<span>Saya setuju data saya diproses oleh Admin KADIN untuk keperluan pendaftaran dan pembinaan UMKM.</span>
			</label>

			<div class="mn-actions">
				<button type="submit" id="btnKirim" class="mn-submit">Kirim pendaftaran</button>
				<button type="button" id="btnKembali" class="mn-secondary">Kembali ke data</button>
			</div>
		</div>
	</form>

	<p class="mn-below">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</main>
@endsection

@push('scripts')
	<script src="{{ asset('js/filter-kategori.js') }}"></script>
	<script src="{{ asset('js/register.js') }}"></script>
	{{-- Section icons, same library and version as the admin and UMKM layouts. --}}
	<script src="{{ asset('vendor/lucide/0.469.0/lucide.min.js') }}"></script>
	<script>window.lucide && window.lucide.createIcons();</script>
@endpush
