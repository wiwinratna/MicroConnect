// "Aa" button in the top bar: switch between normal and larger text, remembered per browser.
(function () {
    const KUNCI = 'mn-huruf-besar';
    const akar = document.documentElement;

    document.querySelectorAll('.js-ukuran-huruf').forEach(function (tombol) {
        const segarkan = function () {
            const besar = akar.classList.contains(KUNCI);
            tombol.setAttribute('aria-pressed', besar ? 'true' : 'false');
            tombol.title = besar ? 'Kembalikan ukuran huruf' : 'Perbesar huruf';
        };

        tombol.addEventListener('click', function () {
            const besar = akar.classList.toggle(KUNCI);
            try { localStorage.setItem(KUNCI, besar ? '1' : '0'); } catch (e) { /* storage blocked */ }
            segarkan();
        });

        segarkan();
    });
})();
