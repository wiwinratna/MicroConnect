// Points an arrow with a short label at an element, instead of explaining its place in a sentence.
// mnTunjuk('.js-ganti-password', 'Ganti password di sini') opens the account menu when the target is in it.
(function () {
    // Started a moment later: the click that closes a pop-up would close the menu again.
    window.mnTunjuk = function (pemilih, teks) {
        setTimeout(function () { tunjuk(pemilih, teks); }, 300);
    };

    function tunjuk(pemilih, teks) {
        const sasaran = document.querySelector(pemilih);
        if (!sasaran) return;

        const menu = sasaran.closest('.dropdown');
        if (menu) bootstrap.Dropdown.getOrCreateInstance(menu.querySelector('[data-bs-toggle="dropdown"]')).show();

        const panah = document.createElement('div');
        panah.className = 'mn-tunjuk';
        panah.setAttribute('role', 'status');
        const label = document.createElement('span');
        label.textContent = teks;
        panah.appendChild(label);
        panah.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 44 28" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 14h36M28 3l12 11-12 11"/></svg>');
        document.body.appendChild(panah);
        sasaran.classList.add('mn-ditunjuk');

        const letakkan = function () {
            const kotak = sasaran.getBoundingClientRect();
            panah.style.top = (kotak.top + kotak.height / 2 - panah.offsetHeight / 2) + 'px';
            panah.style.left = Math.max(8, kotak.left - panah.offsetWidth - 6) + 'px';
        };
        const selesai = function () {
            panah.remove();
            sasaran.classList.remove('mn-ditunjuk');
            window.removeEventListener('resize', letakkan);
            document.removeEventListener('click', selesai);
        };
        // Wait for the menu to settle before measuring.
        setTimeout(function () {
            letakkan();
            window.addEventListener('resize', letakkan);
            document.addEventListener('click', selesai);
        }, 80);
    }
})();
