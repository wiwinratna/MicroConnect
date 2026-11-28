{{-- Small notifications (toasts) for success, failure, warning and info, shared by the
     Admin and UMKM layouts. Messages are shown as plain text (titleText), never as HTML. --}}
<script>
	const Toast = Swal.mixin({
		toast: true,
		position: 'top-end',
		showConfirmButton: false,
		showCloseButton: true,
		timer: 6000,
		timerProgressBar: true,
		background: '#fff',
		color: '#26364D',
		customClass: { popup: 'rounded-4 shadow-sm border border-light mn-toast' },
		didOpen: (toast) => {
			toast.addEventListener('mouseenter', Swal.stopTimer);
			toast.addEventListener('mouseleave', Swal.resumeTimer);
		}
	});

	(function () {
		const antrian = [];
		@foreach(['success' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'] as $kunci => $ikon)
			@if(session($kunci))
				antrian.push({ icon: @json($ikon), titleText: @json(strip_tags((string) session($kunci))) });
			@endif
		@endforeach
		@if($errors->any())
			antrian.push({
				icon: 'error',
				titleText: @json($errors->count() > 1 ? 'Ada ' . $errors->count() . ' isian yang perlu diperbaiki.' : 'Ada isian yang perlu diperbaiki.'),
				text: @json($errors->first()),
				timer: 9000
			});
		@endif

		// Show one after another so none is hidden behind the next.
		(async function () {
			for (const isi of antrian) { await Toast.fire(isi); }
		})();
	})();
</script>
