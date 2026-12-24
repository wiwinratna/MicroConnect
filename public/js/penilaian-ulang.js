// Reassessment form: lock the button after the browser check passes, so a double click sends once.
(function () {
	const form = document.getElementById('formPenilaianUlang');
	if (!form) { return; }

	form.addEventListener('submit', function () {
		const kirim = document.getElementById('btnKirim');
		kirim.disabled = true;
		kirim.textContent = 'Mengirim...';
	});
})();
