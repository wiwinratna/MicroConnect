{{-- resources/views/layouts/umkm.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

	<title>@yield('title', 'Dashboard UMKM')</title>

	<link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/logo-icon.svg') }}" />

	<link href="{{ asset('css/app.css') }}" rel="stylesheet">
	<link href="{{ asset('vendor/fonts/plus-jakarta-sans.css') }}" rel="stylesheet">
	<link href="{{ asset('vendor/fonts/nunito-logo.css') }}" rel="stylesheet">
    <link href="{{ asset('css/custom-polish.css') }}" rel="stylesheet">
    <link href="{{ asset('css/minect-theme/main.css') }}" rel="stylesheet">


	<script>try { if (localStorage.getItem('mn-huruf-besar') === '1') document.documentElement.classList.add('mn-huruf-besar'); } catch (e) {}</script>
	@include('partials.tema-awal')
	@stack('styles')
</head>
<body class="mn-app">
	@php
		$umkmLevel = feature_level();
	@endphp
	<div class="wrapper">

		{{-- SIDEBAR UMKM --}}
		@include('partials.umkm.sidebar')

		<div class="main">

			{{-- NAVBAR UMKM --}}
			@include('partials.umkm.navbar')

			<main class="content">
				<div class="container-fluid p-0">
					@yield('content')
				</div>
			</main>

			{{-- FOOTER UMKM --}}
			@include('partials.umkm.footer')

		</div>
	</div>

	<script src="{{ asset('js/app.js') }}"></script>
	<script src="{{ asset('js/tanggal-id.js') }}"></script>
	<script src="{{ asset('js/tabel-rapi.js') }}"></script>
	<script src="{{ asset('vendor/lucide/0.469.0/lucide.min.js') }}"></script>
	<script src="{{ asset('js/layout.js') }}"></script>
	<script src="{{ asset('js/ukuran-huruf.js') }}"></script>
	<script src="{{ asset('js/tema.js') }}"></script>
	<script src="{{ asset('js/cari-menu.js') }}"></script>
	<script src="{{ asset('js/tunjuk.js') }}"></script>
	<script src="{{ asset('js/wajib.js') }}"></script>
	<script src="{{ asset('js/angka.js') }}"></script>
	<script src="{{ asset('vendor/sweetalert2/11.26.26/sweetalert2.all.min.js') }}"></script>
	@include('partials.toast')
	@include('partials.umkm.sambutan')
	<script>


		// Konfirmasi hapus global
		document.addEventListener('DOMContentLoaded', function() {
			const deleteButtons = document.querySelectorAll('.btn-delete, form[method="POST"] button.text-danger');
			deleteButtons.forEach(btn => {
				const form = btn.closest('form');
				if(form && form.querySelector('input[name="_method"][value="DELETE"]')) {
					btn.addEventListener('click', function(e) {
						e.preventDefault();
						Swal.fire({
							title: 'Kamu yakin?',
							text: "Tindakan ini tidak dapat dibatalkan!",
							icon: 'warning',
							showCancelButton: true,
							confirmButtonColor: 'var(--mn-danger-bg)',
							cancelButtonColor: '#5C6A80',
							confirmButtonText: 'Ya, Hapus!',
							cancelButtonText: 'Batal',
							customClass: {
								confirmButton: 'btn btn-danger text-danger border-danger fw-bold px-4 py-2 rounded-3',
								cancelButton: 'btn btn-outline-secondary fw-bold px-4 py-2 rounded-3 ms-2',
								popup: 'rounded-4'
							}
						}).then((result) => {
							if (result.isConfirmed) {
								form.submit();
							}
						});
					});
				}
			});
		});
	</script>
	@stack('scripts')
</body>
</html>
