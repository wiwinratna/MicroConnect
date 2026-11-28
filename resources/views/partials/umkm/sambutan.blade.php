{{-- After-login guidance, in order: 1) offer to change the initial password (may be skipped,
     then explain where to change it later), 2) remind to complete the Profil UMKM. --}}
@if(session('saran_ganti_sandi') || session('ingatkan_profil'))
<script>
(async function () {
	@if(session('saran_ganti_sandi'))
	{
		const hasil = await Swal.fire({
			icon: 'info',
			title: 'Ganti kata sandi?',
			html: 'Akun Anda masih memakai kata sandi awal. Sebaiknya diganti agar lebih aman, tetapi Anda boleh melewatinya.',
			showCancelButton: true,
			confirmButtonText: 'Ganti sekarang',
			cancelButtonText: 'Lewati',
			reverseButtons: true
		});

		if (hasil.isConfirmed) {
			window.location.href = @json(route('password.change'));
			return;
		}

		await Swal.fire({
			icon: 'info',
			title: 'Tidak apa-apa',
			html: 'Kalau nanti ingin mengganti kata sandi, buka menu <b>Profil UMKM</b> di sidebar kiri, lalu isi bagian <b>Ubah password</b>.',
			confirmButtonText: 'Mengerti'
		});
	}
	@endif

	@if(session('ingatkan_profil'))
	{
		const hasil = await Swal.fire({
			icon: 'question',
			title: 'Lengkapi Profil UMKM',
			html: 'Sebelum mulai mencatat, periksa dan lengkapi data usaha Anda di menu <b>Profil UMKM</b>, '
				+ 'termasuk cara mencatat persediaan bila usaha Anda punya stok barang. Penjelasan singkat tersedia di halaman itu.',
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
