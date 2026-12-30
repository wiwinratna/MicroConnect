{{-- The three business levels and what each one opens. Score limits are left out on purpose:
     applicants never see scores before the Admin decides. Styles: css/landing.css --}}
<section id="level">
    <div class="container">
        <div class="reveal">
            <h2 class="section-title">Level Usaha</h2>
            <p class="section-subtitle">Laporan bertambah mengikuti kesiapan usaha. Level ditetapkan Admin KADIN.</p>
        </div>
        <div class="level-grid">
            @foreach([
                ['1', 'Dasar', 'Untuk usaha yang baru mulai mencatat.', ['Ringkasan Uang Masuk & Keluar', 'Laporan Pembelian', 'Laporan Penjualan', 'Jurnal Umum']],
                ['2', 'Berkembang', 'Semua laporan Level 1, ditambah:', ['Buku Besar', 'Laba Rugi', 'Kartu Stok, bila punya persediaan', 'Piutang Pelanggan']],
                ['3', 'Lanjut', 'Semua laporan Level 2, ditambah:', ['Perubahan Modal', 'Neraca', 'Arus Kas', 'Catatan atas Laporan Keuangan (CaLK)']],
            ] as [$nomor, $nama, $isi, $laporan])
                <article class="info-card level-card reveal">
                    <span class="badge">Level {{ $nomor }}</span>
                    <h3>{{ $nama }}</h3>
                    <p>{{ $isi }}</p>
                    <ul class="benefit-list">
                        @foreach($laporan as $l)
                            <li><i data-lucide="circle-check"></i> <span>{{ $l }}</span></li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </div>
</section>
