// Moon/sun button in the top bar: switch between light and dark mode, remembered per browser.
// The attribute is first set by an inline script in <head> so the page never flashes white.
(function () {
    const KUNCI = 'mn-tema';
    const akar = document.documentElement;

    document.querySelectorAll('.js-tema').forEach(function (tombol) {
        const segarkan = function () {
            const gelap = akar.dataset.tema === 'gelap';
            tombol.setAttribute('aria-pressed', gelap ? 'true' : 'false');
            tombol.title = gelap ? 'Mode terang' : 'Mode gelap';
        };

        tombol.addEventListener('click', function () {
            const gelap = akar.dataset.tema !== 'gelap';
            if (gelap) { akar.dataset.tema = 'gelap'; } else { delete akar.dataset.tema; }
            try { localStorage.setItem(KUNCI, gelap ? 'gelap' : 'terang'); } catch (e) { /* storage blocked */ }
            segarkan();
            document.dispatchEvent(new CustomEvent('mn:tema', { detail: { gelap: gelap } }));
        });

        segarkan();
    });
})();

// (i) hints (partials/info.blade.php): a tap shows the text without ticking the option the hint sits in.
document.addEventListener('click', function (e) {
    const info = e.target.closest('.mn-info');
    if (info) { e.preventDefault(); info.focus(); }
});
