<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MINNECT | Micro Connect - KADIN Bengkalis</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/logo-icon.svg') }}" />
    <link href="{{ asset('vendor/fonts/plus-jakarta-sans.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/fonts/nunito-logo.css') }}" rel="stylesheet">
    <link href="{{ asset('css/minect-theme/theme.css') }}" rel="stylesheet">
    <link href="{{ asset('css/minect-theme/glass.css') }}" rel="stylesheet">
    <link href="{{ asset('css/minect-theme/dark.css') }}" rel="stylesheet">
    <link href="{{ asset('css/landing.css') }}" rel="stylesheet">
    <link href="{{ asset('css/landing-bento.css') }}" rel="stylesheet">
    @include('partials.tema-awal')
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar" id="navbar">
        <div class="container nav-inner">
            <a class="nav-brand" href="#home">@include('partials.logo', ['tinggi' => '40px'])</a>
            <button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu" aria-expanded="false" aria-controls="navLinks">
                <i data-lucide="menu"></i>
            </button>
            <div class="nav-links" id="navLinks">
                <a href="#about" class="nav-link">Tentang</a>
                <a href="#fitur" class="nav-link">Fitur</a>
                <a href="#level" class="nav-link">Level Usaha</a>
                <a href="#workflow" class="nav-link">Alur Kerja</a>
                @include('partials.tombol-tema')
                <a href="{{ route('login') }}" class="btn btn-outline">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary">Daftar UMKM</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero mn-grain" id="home">
        <div class="container hero-inner">
            <div class="reveal">
                <span class="badge">UMKM Binaan KADIN Bengkalis</span>
                <h1 class="hero-title">Pencatatan keuangan sesuai <span class="text-primary">level dan jenis usaha</span> Anda</h1>
                <p class="hero-desc">Daftar, jawab empat pertanyaan singkat, lalu catat usaha dengan menu dan laporan yang sesuai kebutuhan.</p>
                <div class="hero-actions">
                    <a href="{{ route('register') }}" class="btn btn-primary">Daftar UMKM</a>
                    <a href="{{ route('login') }}" class="btn btn-outline">Masuk</a>
                </div>
                <p class="hero-status">Sudah mendaftar? <a href="{{ route('register.status') }}">Cek status pendaftaran</a></p>
            </div>
            <div class="hero-video reveal delay-1">
                <div class="video-container">
                    <video id="heroVideo" autoplay loop muted playsinline src="{{ asset('assets/video/promo-hero.mp4') }}?v=2"></video>
                    <button type="button" id="muteToggle" class="mute-toggle" aria-label="Suara video">
                        <span id="iconMuted"><i data-lucide="volume-x"></i></span>
                        <span id="iconUnmuted" hidden><i data-lucide="volume-2"></i></span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- About Section -->
    <section class="bg-alt" id="about">
        <div class="container about-grid">
            <div class="reveal">
                <div class="preview-frame about-preview">
                    <div class="preview-bar"><span></span><span></span><span></span></div>
                    <img src="{{ asset('assets/img/dashboard-preview.jpg') }}?v=3" alt="Tampilan dashboard UMKM di MINNECT dengan data contoh" loading="lazy">
                </div>
                <div class="info-card audience">
                    <h3>Dirancang Khusus Untuk:</h3>
                    <div class="audience-row">
                        <div class="icon-box"><i data-lucide="users"></i></div>
                        <div><strong>KADIN Bengkalis</strong><small>Meninjau pendaftaran, menetapkan level, dan mendampingi</small></div>
                    </div>
                    <div class="audience-row">
                        <div class="icon-box"><i data-lucide="briefcase"></i></div>
                        <div><strong>UMKM Binaan</strong><small>Mencatat usaha dan melihat laporannya sendiri</small></div>
                    </div>
                </div>
            </div>
            <div class="about-text reveal delay-1">
                <span class="badge">Tentang MINNECT</span>
                <h2>Latar Belakang Sistem</h2>
                <p>MINNECT menghubungkan KADIN Bengkalis dengan UMKM binaan. UMKM mencatat usahanya, dan KADIN memantau perkembangannya.</p>
                <p>Setiap UMKM punya kesiapan dan jenis usaha yang berbeda. Karena itu, menu dan laporan di MINNECT menyesuaikan level serta usaha barang atau jasa.</p>
            </div>
        </div>
    </section>

    <!-- Problems Section -->
    <section id="masalah">
        <div class="container">
            <div class="reveal">
                <h2 class="section-title">Masalah yang Dijawab</h2>
                <p class="section-subtitle">Kebutuhan UMKM dan KADIN Bengkalis yang menjadi dasar pengembangan MINNECT.</p>
            </div>
            <div class="card-grid card-grid-3">
                @foreach([
                    ['clock', 'Laporan Tidak Rutin', 'UMKM kesulitan menyusun dan menyampaikan laporan usaha secara berkala.'],
                    ['layers', 'Data Tersebar', 'Catatan keuangan dan stok tersimpan di berbagai tempat dan mudah hilang.'],
                    ['eye-off', 'Sulit Dipantau', 'KADIN kesulitan melihat perkembangan semua UMKM binaan dalam satu tempat.'],
                    ['gauge', 'Level Belum Terukur', 'Level UMKM ditentukan tanpa kuesioner dan ukuran yang jelas.'],
                    ['shuffle', 'Menu Belum Sesuai Usaha', 'Usaha jasa tetap melihat menu stok yang tidak dibutuhkan.'],
                    ['life-buoy', 'Pendampingan Belum Terarah', 'Belum ada data UMKM yang perlu didampingi dan bidang yang dibutuhkan.'],
                ] as [$ikon, $judul, $isi])
                    <div class="info-card reveal">
                        <div class="icon-box warn"><i data-lucide="{{ $ikon }}"></i></div>
                        <h3>{{ $judul }}</h3>
                        <p>{{ $isi }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Solution Section -->
    <section style="padding-top: 0;">
        <div class="container">
            <div class="solution-box reveal">
                <h2>Satu Sistem untuk UMKM dan KADIN</h2>
                <p>Pendaftaran, pencatatan transaksi, laporan, penilaian level, dan pendampingan berjalan di satu tempat.</p>
            </div>
        </div>
    </section>

    <!-- Features Section: bento grid -->
    @include('partials.landing.fitur-bento')

    <!-- Level Section -->
    @include('partials.landing.level-usaha')

    <!-- Workflow Section -->
    <section class="bg-alt" id="workflow">
        <div class="container">
            <h2 class="section-title reveal">Alur Kerja</h2>
            <p class="section-subtitle reveal">Dari pendaftaran sampai pendampingan.</p>
            <ol class="workflow reveal delay-1">
                @foreach([
                    ['Daftar', 'Isi data pemilik dan usaha secara mandiri.'],
                    ['Jawab Kuesioner', 'Omzet, modal, tenaga kerja, dan kebiasaan mencatat.'],
                    ['Verifikasi KADIN', 'Admin memeriksa data dan menetapkan level.'],
                    ['Catat Transaksi', 'Laporan keuangan tersusun otomatis sesuai level.'],
                    ['Penilaian Ulang', 'Level ditinjau kembali, lalu ditawarkan pendampingan bila perlu.'],
                ] as [$judul, $isi])
                    <li>
                        <div class="step-number">{{ $loop->iteration }}</div>
                        <h4>{{ $judul }}</h4>
                        <p>{{ $isi }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <!-- Benefits Section -->
    <section id="manfaat">
        <div class="container">
            <div class="reveal">
                <h2 class="section-title">Manfaat</h2>
                <p class="section-subtitle">Yang didapat UMKM binaan dan KADIN Bengkalis.</p>
            </div>
            <div class="benefits-grid">
                <div class="info-card reveal">
                    <h3><i data-lucide="award" class="text-primary"></i> Bagi UMKM Binaan</h3>
                    <ul class="benefit-list">
                        <li><i data-lucide="circle-check"></i> <span><strong>Laporan Lebih Mudah:</strong> Cukup catat transaksi, laporan tersusun otomatis.</span></li>
                        <li><i data-lucide="circle-check"></i> <span><strong>Menu Sesuai Usaha:</strong> Usaha barang dan jasa melihat menu yang dibutuhkan saja.</span></li>
                        <li><i data-lucide="circle-check"></i> <span><strong>Pendampingan Sesuai Pilihan:</strong> Pilih bidang yang diinginkan, misalnya promosi atau kemasan.</span></li>
                    </ul>
                </div>
                <div class="info-card reveal delay-1">
                    <h3><i data-lucide="shield" class="text-primary"></i> Bagi KADIN Bengkalis</h3>
                    <ul class="benefit-list">
                        <li><i data-lucide="circle-check"></i> <span><strong>Level Lebih Terukur:</strong> Rekomendasi level dihitung dari empat indikator, lalu ditetapkan Admin.</span></li>
                        <li><i data-lucide="circle-check"></i> <span><strong>Pemantauan di Satu Tempat:</strong> Omzet, laba, dan aktivitas UMKM terlihat di dashboard.</span></li>
                        <li><i data-lucide="circle-check"></i> <span><strong>Pendampingan Terarah:</strong> UMKM yang membutuhkan bidang yang sama dapat didampingi bersama.</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Preview / Screenshot Section -->
    <section class="bg-alt" id="preview">
        <div class="container center reveal">
            <h2 class="section-title">Tampilan untuk KADIN</h2>
            <p class="section-subtitle">Daftar UMKM yang meminta pendampingan, dapat disaring menurut bidangnya.</p>
            <div class="preview-frame preview-wide">
                <div class="preview-bar"><span></span><span></span><span></span></div>
                <img src="{{ asset('assets/img/admin-preview.jpg') }}?v=3" alt="Menu Pendampingan Admin KADIN di MINNECT dengan data contoh" loading="lazy">
            </div>
        </div>
    </section>

    <!-- Closing Section -->
    <section class="closing">
        <div class="container reveal">
            <h2>Mulai catat usaha Anda di MINNECT</h2>
            <p>Pendaftaran dilakukan sendiri. Akun aktif setelah disetujui Admin KADIN Bengkalis.</p>
            <a href="{{ route('register') }}" class="btn btn-invert">Daftar UMKM <i data-lucide="arrow-right"></i></a>
        </div>
    </section>

    <div class="footer-bottom">
        &copy; {{ date('Y') }} MINNECT, sistem pencatatan keuangan UMKM binaan KADIN Bengkalis.
    </div>

    <script src="{{ asset('vendor/lucide/0.469.0/lucide.min.js') }}"></script>
    <script src="{{ asset('js/landing.js') }}"></script>
    <script src="{{ asset('js/tema.js') }}"></script>
</body>
</html>
