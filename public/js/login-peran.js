// Login page role tab: swaps the UMKM / admin look in place, without reloading.
// The tab is only a label; the server sends the user where their account belongs.
(function () {
  var root = document.querySelector('[data-peran]');
  if (!root) return;

  var tabs = root.querySelectorAll('[data-peran-tab]');
  var input = root.querySelector('[data-peran-input]');

  function pilih(peran, ubahUrl) {
    root.setAttribute('data-peran', peran);
    if (input) input.value = peran;

    tabs.forEach(function (tab) {
      tab.setAttribute('aria-selected', tab.getAttribute('data-peran-tab') === peran ? 'true' : 'false');
    });

    root.querySelectorAll('[data-placeholder-' + peran + ']').forEach(function (el) {
      el.setAttribute('placeholder', el.getAttribute('data-placeholder-' + peran));
    });

    var judul = root.getAttribute('data-judul-' + peran);
    if (judul) document.title = judul;

    // Keep the address in step so a refresh or a shared link opens the same tab.
    if (ubahUrl && window.history && history.replaceState) {
      var url = new URL(window.location.href);
      if (peran === 'admin') url.searchParams.set('peran', 'admin');
      else url.searchParams.delete('peran');
      history.replaceState(null, '', url);
    }
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function (e) {
      e.preventDefault();
      pilih(tab.getAttribute('data-peran-tab'), true);
      var email = document.getElementById('email');
      if (email) email.focus();
    });

    // Arrow keys move between the two tabs, as a tab list should.
    tab.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault();
      var lain = tab.getAttribute('data-peran-tab') === 'admin' ? 'umkm' : 'admin';
      pilih(lain, true);
      root.querySelector('[data-peran-tab="' + lain + '"]').focus();
    });
  });
})();
