{{-- After-login guidance, in order: 1) offer to change the initial password (may be skipped,
     then an arrow points at the menu for later), 2) remind to complete the Profil UMKM. --}}
@if(session('saran_ganti_sandi') || session('ingatkan_profil'))
<script>
(async function () {
	@if(session('saran_ganti_sandi'))
	{
		const hasil = await Swal.fire({
			icon: 'info',
			title: 'Ganti password awal?',
			showCancelButton: true,
			confirmButtonText: 'Ganti sekarang',
			cancelButtonText: 'Lewati',
			reverseButtons: true
		});

		if (hasil.isConfirmed) {
			window.location.href = @json(route('password.change'));
			return;
		}

		mnTunjuk('.js-ganti-password', 'Ganti password di sini');
		return;
	}
	@endif

	@if(session('ingatkan_profil'))
	{
		const hasil = await Swal.fire({
			icon: 'question',
			title: 'Lengkapi Profil UMKM',
			showCancelButton: true,
			confirmButtonText: 'Buka Profil UMKM',
			cancelButtonText: 'Nanti saja',
			reverseButtons: true
		});

		if (hasil.isConfirmed) {
			window.location.href = @json(route('umkm.profile'));
		}
	}
	@endif
})();
</script>
@endif
