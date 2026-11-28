// Top bar search: lists sidebar pages whose name matches what the user types.
// Enter opens the highlighted page, arrow keys move, Escape closes, "/" focuses the box.
(function () {
    const input = document.querySelector('.js-cari-menu');
    const daftar = document.getElementById('mnCariHasil');
    if (!input || !daftar) return;

    // Collect every sidebar link once: name, group, address.
    const halaman = Array.from(document.querySelectorAll('#sidebar a.sidebar-link')).map(function (a) {
        const grup = a.closest('.mn-group');
        return {
            nama: (a.querySelector('.mn-link-text') || a).textContent.trim(),
            grup: grup ? grup.querySelector('summary .mn-link-text').textContent.trim() : '',
            url: a.href,
        };
    });
    let pilih = 0;

    function tutup() {
        daftar.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    }

    function tampilkan() {
        const kata = input.value.trim().toLowerCase();
        if (kata === '') { tutup(); return; }

        const cocok = halaman.filter(function (h) {
            return (h.nama + ' ' + h.grup).toLowerCase().includes(kata);
        }).slice(0, 8);

        daftar.innerHTML = '';
        if (cocok.length === 0) {
            const li = document.createElement('li');
            li.className = 'mn-cari-kosong';
            li.textContent = 'Tidak ada menu yang cocok.';
            daftar.appendChild(li);
        }
        cocok.forEach(function (h, i) {
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = h.url;
            a.setAttribute('role', 'option');
            a.textContent = h.nama;
            if (h.grup) {
                const kecil = document.createElement('small');
                kecil.textContent = h.grup;
                a.appendChild(kecil);
            }
            if (i === 0) a.classList.add('aktif');
            li.appendChild(a);
            daftar.appendChild(li);
        });
        pilih = 0;
        daftar.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    function geser(arah) {
        const tautan = daftar.querySelectorAll('a');
        if (tautan.length === 0) return;
        tautan[pilih].classList.remove('aktif');
        pilih = (pilih + arah + tautan.length) % tautan.length;
        tautan[pilih].classList.add('aktif');
    }

    input.addEventListener('input', tampilkan);
    input.addEventListener('focus', tampilkan);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); geser(1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); geser(-1); }
        else if (e.key === 'Escape') { tutup(); input.blur(); }
        else if (e.key === 'Enter') {
            const aktif = daftar.querySelector('a.aktif');
            if (aktif) { e.preventDefault(); window.location.href = aktif.href; }
        }
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.mn-cari')) tutup();
    });
    document.addEventListener('keydown', function (e) {
        const mengetik = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) || document.activeElement.isContentEditable;
        if (e.key === '/' && !mengetik) { e.preventDefault(); input.focus(); }
    });
})();
