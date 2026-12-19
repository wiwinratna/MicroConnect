// Two-step registration form. Needs filter-kategori.js to be loaded first.
(function () {
	const form = document.getElementById('formDaftar');
	const l1 = document.getElementById('langkah1'), l2 = document.getElementById('langkah2');
	const saringKategori = buatSaringKategori(document.getElementById('jenis_usaha_id'));
	const kotak = {
		barang: document.getElementById('kotakBarang'),
		jasa: document.getElementById('kotakJasa'),
	};

	// Tampilkan hanya kotak yang relevan; yang tersembunyi dinonaktifkan agar tidak ikut terkirim.
	function atur(box, tampil) {
		box.hidden = !tampil;
		box.querySelectorAll('input').forEach(function (el) {
			el.disabled = !tampil;
			el.required = tampil && el.type === 'radio' && el === box.querySelector('input');
		});
	}

	function segarkan() {
		const dipilih = form.querySelector('input[name="rumpun"]:checked');
		const jenis = dipilih ? dipilih.value : '';

		// Which follow-up questions to ask comes from the business type settings (data-tanya-*).
		saringKategori(jenis);
		atur(kotak.barang, !!dipilih && dipilih.dataset.tanyaProduksi === '1');
		atur(kotak.jasa, !!dipilih && dipilih.dataset.tanyaPersediaan === '1');
	}

	form.querySelectorAll('input[name="rumpun"]').forEach(function (r) { r.addEventListener('change', segarkan); });
	segarkan();

	// Nomor WhatsApp diperiksa dengan aturan yang sama seperti server (App\Helpers\NomorWa):
	// selain angka dibuang, awalan 0 atau 8 menjadi 62, lalu harus 62 diikuti 8-13 angka.
	const noWa = document.getElementById('no_wa');

	function periksaNoWa() {
		let angka = noWa.value.replace(/\D+/g, '');
		if (angka.startsWith('0')) { angka = '62' + angka.slice(1); }
		else if (angka.startsWith('8')) { angka = '62' + angka; }

		// Isian kosong ditangani oleh atribut "required".
		noWa.setCustomValidity(noWa.value === '' || /^62[0-9]{8,13}$/.test(angka)
			? '' : 'Nomor WhatsApp tidak benar. Contoh: 081234567890.');
	}

	noWa.addEventListener('input', periksaNoWa);
	periksaNoWa();

	// NIB is optional, but when filled it must be 13 digits (same message as the server).
	const nib = document.getElementById('nib');

	function periksaNib() {
		nib.setCustomValidity(nib.value === '' || /^[0-9]{13}$/.test(nib.value)
			? '' : 'NIB harus berisi 13 angka. Kosongkan bila belum punya.');
	}

	nib.addEventListener('input', periksaNib);
	periksaNib();

	function tampilkanLangkah(nomor) {
		l1.hidden = nomor !== 1;
		l2.hidden = nomor !== 2;
		[1, 2].forEach(function (n) {
			const tanda = document.getElementById('tanda' + n);
			if (n === nomor) { tanda.setAttribute('aria-current', 'step'); }
			else { tanda.removeAttribute('aria-current'); }
		});
		window.scrollTo(0, 0);
	}

	document.getElementById('btnLanjut').addEventListener('click', function () {
		const isian = l1.querySelectorAll('input, select, textarea');
		for (const el of isian) {
			if (!el.disabled && !el.reportValidity()) { return; }
		}
		tampilkanLangkah(2);
	});

	document.getElementById('btnKembali').addEventListener('click', function () {
		tampilkanLangkah(1);
	});

	// Cegah klik ganda: tombol dikunci setelah formulir lolos pemeriksaan browser.
	form.addEventListener('submit', function () {
		const t = document.getElementById('btnKirim');
		t.disabled = true; t.textContent = 'Mengirim...';
	});
})();
