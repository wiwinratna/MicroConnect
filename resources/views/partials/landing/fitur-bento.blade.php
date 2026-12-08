{{-- Landing features as a bento grid: one large tile for the core feature,
     glass tiles over a coloured, lightly grained background. Styles: css/landing-bento.css --}}
<section class="fitur-bento mn-grain" id="fitur">
    <div class="container">
        <div class="center reveal">
            <span class="badge">Modul Sistem</span>
            <h2 class="section-title">Fitur Utama</h2>
            <p class="section-subtitle">Semua yang dibutuhkan UMKM untuk mencatat dan melapor.</p>
        </div>

        <div class="bento">
            <article class="bento-tile kaca bento-utama reveal">
                <div class="icon-box"><i data-lucide="file-spreadsheet"></i></div>
                <h3>Transaksi jadi Laporan Keuangan</h3>
                <p>Catat jual, beli, dan beban sekali. Jurnal dan laporan tersusun otomatis.</p>

                <div class="bento-laporan" aria-hidden="true">
                    <div class="bento-laporan-judul">Laba Rugi <small>contoh</small></div>
                    <div><span>Penjualan</span><b>Rp 12.500.000</b></div>
                    <div><span>Harga pokok</span><b>(Rp 6.200.000)</b></div>
                    <div><span>Beban usaha</span><b>(Rp 2.300.000)</b></div>
                    <div class="is-total"><span>Laba bersih</span><b>Rp 4.000.000</b></div>
                </div>

                <ul class="bento-chip">
                    <li>Jurnal Umum</li><li>Buku Besar</li><li>Laba Rugi</li><li>Arus Kas</li><li>Perubahan Modal</li>
                </ul>
            </article>

            <article class="bento-tile kaca bento-lebar reveal delay-1">
                <div class="bento-baris">
                    <div>
                        <div class="icon-box"><i data-lucide="chart-column"></i></div>
                        <h3>Dashboard Ringkas</h3>
                        <p>Pemasukan, laba, dan sisa kas dalam satu layar.</p>
                    </div>
                    <div class="bento-grafik" aria-hidden="true">
                        <span style="--t:40%"></span><span style="--t:62%"></span><span style="--t:48%"></span>
                        <span style="--t:75%"></span><span style="--t:58%"></span><span style="--t:90%"></span>
                    </div>
                </div>
            </article>

            <article class="bento-tile kaca reveal delay-1">
                <div class="icon-box"><i data-lucide="box"></i></div>
                <h3>Persediaan</h3>
                <p>Stok berkurang sendiri saat terjual.</p>
            </article>

            <article class="bento-tile kaca reveal delay-2">
                <div class="icon-box"><i data-lucide="receipt"></i></div>
                <h3>Beban Usaha</h3>
                <p>Pengeluaran operasional tercatat per akun.</p>
            </article>

            <article class="bento-tile kaca reveal">
                <div class="icon-box"><i data-lucide="database"></i></div>
                <h3>Data UMKM</h3>
                <p>Profil, NIB, dan status anggota.</p>
            </article>

            <article class="bento-tile kaca bento-lebar reveal delay-1">
                <div class="icon-box"><i data-lucide="radar"></i></div>
                <h3>Pemantauan KADIN</h3>
                <p>Perkembangan semua UMKM binaan terlihat dari satu tempat.</p>
            </article>

            <article class="bento-tile kaca reveal delay-2">
                <div class="icon-box"><i data-lucide="award"></i></div>
                <h3>Level Usaha</h3>
                <p>Kuesioner menentukan level dan fitur yang sesuai.</p>
            </article>
        </div>
    </div>
</section>
