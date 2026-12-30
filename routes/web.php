<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UmkmProfileController;
use App\Http\Controllers\BahanBakuController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\UmkmAnggaranController;
use App\Http\Controllers\ProduksiController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\UmkmDashboardController;
use App\Http\Controllers\Umkm\LaporanKeuanganController;
use App\Http\Controllers\Umkm\CoaController;
use App\Http\Controllers\Umkm\PiutangController;
use App\Http\Controllers\Umkm\IuranController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UmkmController;
use App\Http\Controllers\Admin\IuranPeriodeController;
use App\Http\Controllers\MidtransWebhookController;

// ================== ROOT ==================
Route::get('/', function () {
    return view('landing');
})->name('landing');

// ================== GUEST ==================
Route::middleware('guest')->group(function () {
    // One login page for admin and UMKM; the account's user_group decides the dashboard.
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.process');

    // Old addresses keep working: GET opens the matching tab, POST logs in the same way.
    Route::get('/umkm/login', [AuthController::class, 'redirectUmkmLogin'])->name('umkm.login');
    Route::post('/umkm/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('umkm.login.process');
    Route::get('/admin/login', [AuthController::class, 'redirectAdminLogin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('admin.login.process');

    // Pendaftaran mandiri calon UMKM (v1.1): tanpa akun, dibatasi 10 kiriman/menit
    Route::get('/register', [\App\Http\Controllers\PendaftaranController::class, 'create'])->name('register');
    Route::post('/register', [\App\Http\Controllers\PendaftaranController::class, 'store'])
        ->middleware('throttle:10,1')->name('register.process');
    Route::get('/register/selesai', [\App\Http\Controllers\PendaftaranController::class, 'selesai'])->name('register.selesai');
    Route::get('/register/status', [\App\Http\Controllers\StatusPendaftaranController::class, 'create'])->name('register.status');
    Route::post('/register/status', [\App\Http\Controllers\StatusPendaftaranController::class, 'cek'])
        ->middleware('throttle:10,1')->name('register.status.cek');
});

// ================== LOGOUT ==================
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ================== GANTI PASSWORD (WAJIB) ==================
Route::middleware(['auth', 'akun.aktif'])->group(function () {
    Route::get('/ganti-password', [AuthController::class, 'changePassword'])->name('password.change');
    Route::post('/ganti-password', [AuthController::class, 'updatePassword'])->name('password.change.update');
});

// ================== MIDTRANS WEBHOOK ==================
// Tanpa auth — Midtrans mengirim POST langsung ke URL ini
// Daftarkan di Midtrans Dashboard → Settings → Payment Notification URL
Route::post('/midtrans/notification', [MidtransWebhookController::class, 'handle'])
    ->name('midtrans.notification');

// ================== ADMIN AREA ==================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'adminonly'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('umkm')->name('umkm.')->group(function () {
        Route::get('/', [UmkmController::class, 'index'])->name('index');
        Route::get('/create', [UmkmController::class, 'create'])->name('create');
        Route::post('/', [UmkmController::class, 'store'])->name('store');
        Route::get('/{id}', [UmkmController::class, 'show'])->name('show');
        Route::get('/{id}/laporan', [\App\Http\Controllers\Umkm\LaporanKeuanganController::class, 'adminView'])->name('laporan');
        Route::put('/{id}/level', [UmkmController::class, 'updateLevel'])->name('updateLevel');
        Route::put('/{id}/profil-usaha', [UmkmController::class, 'updateProfilUsaha'])->name('updateProfilUsaha');
        Route::post('/{id}/iuran', [UmkmController::class, 'konfirmasiIuran'])->name('konfirmasiIuran');
        Route::patch('/{id}/toggle-status', [UmkmController::class, 'toggleStatus'])->name('toggleStatus');
    });

    // ==================== PENGAJUAN PENDAFTARAN (v1.1) ====================
    Route::prefix('pengajuan')->name('pengajuan.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\PengajuanController::class, 'index'])->name('index');
        Route::get('/riwayat', [\App\Http\Controllers\Admin\PengajuanController::class, 'riwayat'])->name('riwayat');
        Route::get('/{id}', [\App\Http\Controllers\Admin\PengajuanController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/setujui', [\App\Http\Controllers\Admin\PengajuanController::class, 'setujui'])->name('setujui');
        Route::post('/{id}/tolak', [\App\Http\Controllers\Admin\PengajuanController::class, 'tolak'])->name('tolak');
    });

    // ==================== PENILAIAN ULANG (v1.1) ====================
    Route::get('/periode', [\App\Http\Controllers\Admin\PeriodeController::class, 'index'])->name('periode.index');
    Route::post('/periode', [\App\Http\Controllers\Admin\PeriodeController::class, 'store'])->name('periode.store');
    Route::post('/periode/{id}/tutup', [\App\Http\Controllers\Admin\PeriodeController::class, 'tutup'])->name('periode.tutup');
    Route::get('/penilaian-ulang', [\App\Http\Controllers\Admin\PenilaianUlangController::class, 'index'])->name('penilaian-ulang.index');
    Route::get('/penilaian-ulang/{id}', [\App\Http\Controllers\Admin\PenilaianUlangController::class, 'show'])->name('penilaian-ulang.show');
    Route::post('/penilaian-ulang/{id}/tetapkan', [\App\Http\Controllers\Admin\PenilaianUlangController::class, 'tetapkan'])->name('penilaian-ulang.tetapkan');

    // Pendampingan setelah penilaian ulang (FR-38, FR-39)
    Route::get('/pendampingan', [\App\Http\Controllers\Admin\PendampinganController::class, 'index'])->name('pendampingan.index');
    Route::patch('/pendampingan/{id}/selesai', [\App\Http\Controllers\Admin\PendampinganController::class, 'selesai'])->name('pendampingan.selesai');
    Route::get('/pendampingan/{id}', [\App\Http\Controllers\Admin\PendampinganController::class, 'show'])->whereNumber('id')->name('pendampingan.show');
    Route::get('/pendampingan/opsi', [\App\Http\Controllers\Admin\OpsiPendampinganController::class, 'index'])->name('pendampingan.opsi.index');
    Route::post('/pendampingan/opsi', [\App\Http\Controllers\Admin\OpsiPendampinganController::class, 'store'])->name('pendampingan.opsi.store');
    Route::put('/pendampingan/opsi/{id}', [\App\Http\Controllers\Admin\OpsiPendampinganController::class, 'update'])->name('pendampingan.opsi.update');
    Route::patch('/pendampingan/opsi/{id}/status', [\App\Http\Controllers\Admin\OpsiPendampinganController::class, 'ubahStatus'])->name('pendampingan.opsi.status');

    // ==================== KOTAK NOTIFIKASI (v1.1) ====================
    Route::get('/notifikasi', [\App\Http\Controllers\Admin\NotifikasiController::class, 'index'])->name('notifikasi.index');

    // ==================== KONFIGURASI MODUL & LAPORAN (v1.1) ====================
    Route::get('/kategori-usaha', [\App\Http\Controllers\Admin\KategoriUsahaController::class, 'index'])->name('kategori-usaha.index');
    Route::post('/kategori-usaha', [\App\Http\Controllers\Admin\KategoriUsahaController::class, 'store'])->name('kategori-usaha.store');
    Route::put('/kategori-usaha/{id}', [\App\Http\Controllers\Admin\KategoriUsahaController::class, 'update'])->name('kategori-usaha.update');
    Route::patch('/kategori-usaha/{id}/status', [\App\Http\Controllers\Admin\KategoriUsahaController::class, 'ubahStatus'])->name('kategori-usaha.status');
    // Module Management: business types (jenis usaha)
    Route::get('/jenis-usaha', [\App\Http\Controllers\Admin\RumpunUsahaController::class, 'index'])->name('jenis-usaha.index');
    Route::post('/jenis-usaha', [\App\Http\Controllers\Admin\RumpunUsahaController::class, 'store'])->name('jenis-usaha.store');
    Route::put('/jenis-usaha/{id}', [\App\Http\Controllers\Admin\RumpunUsahaController::class, 'update'])->name('jenis-usaha.update');
    Route::patch('/jenis-usaha/{id}/status', [\App\Http\Controllers\Admin\RumpunUsahaController::class, 'ubahStatus'])->name('jenis-usaha.status');
    Route::get('/aturan-modul', [\App\Http\Controllers\Admin\AturanModulController::class, 'index'])->name('aturan-modul.index');
    Route::put('/aturan-modul', [\App\Http\Controllers\Admin\AturanModulController::class, 'update'])->name('aturan-modul.update');
    // Indikator penilaian dan batas skor level (FR-15)
    Route::prefix('indikator')->name('indikator.')->controller(\App\Http\Controllers\Admin\IndikatorController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::put('/batas-level', 'simpanBatas')->name('batas');
        Route::get('/{id}/edit', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::patch('/{id}/status', 'ubahStatus')->name('status');
        Route::delete('/{id}', 'destroy')->name('destroy');
    });

    Route::get('/laporan-level', [\App\Http\Controllers\Admin\LaporanLevelController::class, 'index'])->name('laporan-level.index');
    Route::put('/laporan-level', [\App\Http\Controllers\Admin\LaporanLevelController::class, 'update'])->name('laporan-level.update');

    // ==================== IURAN PERIODE ====================
    Route::prefix('iuran-periode')->name('iuran-periode.')->group(function () {
        Route::get('/', [IuranPeriodeController::class, 'index'])->name('index');
        Route::get('/create', [IuranPeriodeController::class, 'create'])->name('create');
        Route::post('/', [IuranPeriodeController::class, 'store'])->name('store');
        Route::get('/{id}', [IuranPeriodeController::class, 'show'])->name('show');
        Route::post('/{periodeId}/konfirmasi/{iuranId}', [IuranPeriodeController::class, 'konfirmasiLunas'])->name('konfirmasi');
        Route::post('/{id}/pengingat', [IuranPeriodeController::class, 'pengingat'])->name('pengingat');
    });

    // Ticketing / Pengaduan UMKM
    Route::get('/tickets', [\App\Http\Controllers\Admin\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [\App\Http\Controllers\Admin\TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [\App\Http\Controllers\Admin\TicketController::class, 'reply'])->name('tickets.reply');
    Route::patch('/tickets/{ticket}/status', [\App\Http\Controllers\Admin\TicketController::class, 'updateStatus'])->name('tickets.status');
});


// ================== UMKM AREA ==================
Route::prefix('umkm')->name('umkm.')->middleware(['auth', 'pelakuusaha', 'akun.aktif', 'must_change_password', 'wajib.penilaian'])->group(function () {

    // Pilih Level ditutup di v1.1: level hanya ditetapkan Admin (BR-01).

    // Kotak Notifikasi (v1.1): salinan aplikasi milik UMKM sendiri
    Route::get('/notifikasi', [\App\Http\Controllers\Umkm\NotifikasiController::class, 'index'])->name('notifikasi.index');

    // Penilaian Ulang (FR-22): hanya saat periode berlaku, satu kali per periode
    Route::get('/penilaian-ulang', [\App\Http\Controllers\Umkm\PenilaianUlangController::class, 'index'])->name('penilaian-ulang.index');
    Route::post('/penilaian-ulang', [\App\Http\Controllers\Umkm\PenilaianUlangController::class, 'store'])->name('penilaian-ulang.store');

    // Hasil Penilaian (FR-14)
    Route::get('/penilaian', [\App\Http\Controllers\Umkm\PenilaianController::class, 'index'])->name('penilaian.index');
    Route::post('/penilaian/{id}/pendampingan', [\App\Http\Controllers\Umkm\PenilaianController::class, 'pendampingan'])->name('penilaian.pendampingan');

    // Dashboard
    Route::get('/dashboard', [UmkmDashboardController::class, 'index'])->name('dashboard');

    // Profil (termasuk konfigurasi recording_method & inventory_method)
    Route::get('/profile', [UmkmProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [UmkmProfileController::class, 'update'])->name('profile.update');

    // Bahan Baku — modul bahan_baku (aturan rumpun + level)
    Route::middleware('umkm.modul:bahan_baku')->group(function () {
    Route::get('/bahan-baku/search', [BahanBakuController::class, 'search'])->name('bahan.search');
    Route::get('/bahan-baku', [BahanBakuController::class, 'index'])->name('bahan.index');
    Route::get('/bahan-baku/create', [BahanBakuController::class, 'create'])->name('bahan.create');
    Route::post('/bahan-baku', [BahanBakuController::class, 'store'])->name('bahan.store');
    Route::get('/bahan-baku/{bahan}/edit', [BahanBakuController::class, 'edit'])->name('bahan.edit');
    Route::put('/bahan-baku/{bahan}', [BahanBakuController::class, 'update'])->name('bahan.update');
    Route::delete('/bahan-baku/{bahan}', [BahanBakuController::class, 'destroy'])->name('bahan.destroy');
    });

    // Produk — modul produk
    Route::middleware('umkm.modul:produk')->group(function () {
    Route::resource('/produk', ProdukController::class)->names('produk')->except(['show']);
    Route::post('/produk/{produk}/hitung-hpp', [ProdukController::class, 'hitungHpp'])->name('produk.hitungHpp');
    // Product stock page: add stock directly (bought ready / opening stock), 2026-11-29
    Route::get('/produk/{produk}/stok', [\App\Http\Controllers\ProdukStokController::class, 'index'])->name('produk.stok');
    Route::post('/produk/{produk}/stok', [\App\Http\Controllers\ProdukStokController::class, 'store'])->name('produk.stok.store');
    Route::delete('/produk/{produk}/stok/{mutasi}', [\App\Http\Controllers\ProdukStokController::class, 'destroy'])->name('produk.stok.destroy');
    });

    // Pembelian — modul pembelian
    Route::middleware('umkm.modul:pembelian')->group(function () {
    Route::get('/pembelian', [PembelianController::class, 'index'])->name('pembelian.index');
    Route::get('/pembelian/create', [PembelianController::class, 'create'])->name('pembelian.create');
    Route::post('/pembelian', [PembelianController::class, 'store'])->name('pembelian.store');
    Route::get('/pembelian/{id}/edit', [PembelianController::class, 'edit'])->name('pembelian.edit');
    Route::put('/pembelian/{id}', [PembelianController::class, 'update'])->name('pembelian.update');
    Route::delete('/pembelian/{id}', [PembelianController::class, 'destroy'])->name('pembelian.destroy');
    });


    // [NONAKTIF SEMENTARA] Anggaran Estimasi - dinonaktifkan per permintaan revisi
    // Route::get('/anggaran', [UmkmAnggaranController::class, 'index'])->name('anggaran.index');
    // Route::post('/anggaran', [UmkmAnggaranController::class, 'store'])->name('anggaran.store');


    // Produksi: module rule (processes materials); every level since 2026-11-29
    Route::middleware('umkm.modul:produksi')->group(function () {
    Route::get('/produksi', [ProduksiController::class, 'index'])->name('produksi.index');
    Route::get('/produksi/create', [ProduksiController::class, 'create'])->name('produksi.create');
    Route::post('/produksi', [ProduksiController::class, 'store'])->name('produksi.store');
    Route::delete('/produksi/{id}', [ProduksiController::class, 'destroy'])->name('produksi.destroy');
    });

    // Penjualan — modul penjualan
    Route::middleware('umkm.modul:penjualan')->group(function () {
    Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
    Route::get('/penjualan/create', [PenjualanController::class, 'create'])->name('penjualan.create');
    Route::post('/penjualan', [PenjualanController::class, 'store'])->name('penjualan.store');
    Route::get('/penjualan/{id}/edit', [PenjualanController::class, 'edit'])->name('penjualan.edit');
    Route::put('/penjualan/{id}', [PenjualanController::class, 'update'])->name('penjualan.update');
    Route::delete('/penjualan/{id}', [PenjualanController::class, 'destroy'])->name('penjualan.destroy');
    });

    // Mode Etalase (bagian dari modul penjualan)
    Route::prefix('etalase')->name('etalase.')->middleware('umkm.modul:penjualan')->group(function () {
        Route::get('/', [\App\Http\Controllers\Umkm\EtalaseController::class, 'index'])->name('index');
        Route::post('/checkout', [\App\Http\Controllers\Umkm\EtalaseController::class, 'checkout'])->name('checkout');
        Route::get('/nota/{id}', [\App\Http\Controllers\Umkm\EtalaseController::class, 'nota'])->name('nota');
    });
    // Ekspor (PDF/Excel) — dilindungi middleware feature level
    Route::prefix('export')->name('export.')->group(function () {
        // Level 1: jurnal umum, laporan pembelian, laporan penjualan
        Route::get('/jurnal-umum', [\App\Http\Controllers\Umkm\ExportController::class, 'jurnalUmum'])->name('jurnal_umum')->middleware('umkm.feature:export_jurnal_umum');
        Route::get('/laporan-pembelian', [\App\Http\Controllers\Umkm\ExportController::class, 'laporanPembelian'])->name('laporan_pembelian')->middleware('umkm.feature:export_laporan_pembelian');
        Route::get('/laporan-penjualan', [\App\Http\Controllers\Umkm\ExportController::class, 'laporanPenjualan'])->name('laporan_penjualan')->middleware('umkm.feature:export_laporan_penjualan');

        // Level 2: buku besar, laba rugi, kartu stok, rekap stok, piutang
        Route::get('/buku-besar', [\App\Http\Controllers\Umkm\ExportController::class, 'bukuBesar'])->name('buku_besar')->middleware('umkm.feature:export_buku_besar');
        Route::get('/laba-rugi', [\App\Http\Controllers\Umkm\ExportLabaModalController::class, 'labaRugi'])->name('laba_rugi')->middleware('umkm.feature:export_laba_rugi');
        Route::get('/rekap-stok', [\App\Http\Controllers\Umkm\ExportController::class, 'rekapStok'])->name('rekap_stok')->middleware(['umkm.feature:export_rekap_stok', 'umkm.modul:kartu_stok']);
        Route::get('/kartu-stok', [\App\Http\Controllers\Umkm\ExportController::class, 'kartuStokDetail'])->name('kartu_stok')->middleware(['umkm.feature:export_kartu_stok', 'umkm.modul:kartu_stok']);
        Route::get('/laporan-piutang', [\App\Http\Controllers\Umkm\ExportController::class, 'laporanPiutang'])->name('laporan_piutang')->middleware('umkm.feature:export_laporan_piutang');

        // Level 3: perubahan modal, neraca, arus kas, calk
        Route::get('/perubahan-modal', [\App\Http\Controllers\Umkm\ExportLabaModalController::class, 'perubahanModal'])->name('perubahan_modal')->middleware('umkm.feature:export_perubahan_modal');
        Route::get('/neraca', [\App\Http\Controllers\Umkm\ExportLabaModalController::class, 'neraca'])->name('neraca')->middleware('umkm.feature:export_neraca');
        Route::get('/arus-kas', [\App\Http\Controllers\Umkm\ExportController::class, 'arusKas'])->name('arus_kas')->middleware('umkm.feature:export_arus_kas');
        Route::get('/calk', [\App\Http\Controllers\Umkm\CalkController::class, 'pdf'])->name('calk')->middleware('umkm.feature:export_calk');
    });

    // Laporan (semua level bisa akses halaman laporan, tapi konten di-guard di view)
    Route::get('/laporan', [LaporanKeuanganController::class, 'index'])->name('laporan.index');
    Route::put('/laporan/calk', [\App\Http\Controllers\Umkm\CalkController::class, 'update'])->name('laporan.calk')->middleware('umkm.feature:calk');

    // Kartu Stok — Level 2+
    Route::get('/kartu-stok', [\App\Http\Controllers\Umkm\KartuStokController::class, 'index'])->name('laporan.kartu_stok')->middleware(['umkm.feature:kartu_stok', 'umkm.modul:kartu_stok']);

    // Beban Operasional — modul beban
    Route::middleware('umkm.modul:beban')->group(function () {
    Route::get('/beban', [\App\Http\Controllers\Umkm\BebanController::class, 'index'])->name('beban.index');
    Route::get('/beban/create', [\App\Http\Controllers\Umkm\BebanController::class, 'create'])->name('beban.create');
    Route::post('/beban', [\App\Http\Controllers\Umkm\BebanController::class, 'store'])->name('beban.store');
    });

    // Jurnal Umum — Level 1+
    Route::get('/jurnal', [\App\Http\Controllers\Umkm\JurnalController::class, 'index'])->name('jurnal.index')->middleware('umkm.feature:jurnal_umum');
    Route::get('/jurnal/create', [\App\Http\Controllers\Umkm\JurnalController::class, 'create'])->name('jurnal.create')->middleware('umkm.feature:jurnal_umum');
    Route::post('/jurnal', [\App\Http\Controllers\Umkm\JurnalController::class, 'store'])->name('jurnal.store')->middleware('umkm.feature:jurnal_umum');

    // COA — Level 3 only
    Route::resource('/coa', CoaController::class)->names('coa')->except(['show'])->middleware('umkm.feature:coa');
    Route::get('/coa/preview', [CoaController::class, 'preview'])->name('coa.preview')->middleware('umkm.feature:coa');

    // Ticketing / Pengaduan
    Route::get('/tickets', [\App\Http\Controllers\Umkm\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [\App\Http\Controllers\Umkm\TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [\App\Http\Controllers\Umkm\TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [\App\Http\Controllers\Umkm\TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [\App\Http\Controllers\Umkm\TicketController::class, 'reply'])->name('tickets.reply');

    // ==================== IURAN BULANAN ====================
    Route::get('/iuran', [IuranController::class, 'index'])->name('iuran.index');
    Route::post('/iuran/{id}/bayar', [IuranController::class, 'bayar'])->name('iuran.bayar');

    // ==================== MODE ETALASE / KASIR ====================
    Route::prefix('kasir')->name('etalase.')->group(function () {
        // Kasir = bagian dari modul penjualan; data pelanggan di bawah tidak dibatasi modul.
        Route::get('/', [\App\Http\Controllers\Umkm\EtalaseController::class, 'index'])->name('index')->middleware('umkm.modul:penjualan');
        Route::post('/checkout', [\App\Http\Controllers\Umkm\EtalaseController::class, 'checkout'])->name('checkout')->middleware('umkm.modul:penjualan');
        Route::get('/nota/{id}', [\App\Http\Controllers\Umkm\EtalaseController::class, 'nota'])->name('nota')->middleware('umkm.modul:penjualan');
        // Pelanggan
        Route::get('/pelanggan', [PiutangController::class, 'indexPelanggan'])->name('pelanggan.index');
        Route::get('/pelanggan/create', [PiutangController::class, 'createPelanggan'])->name('pelanggan.create');
        Route::post('/pelanggan', [PiutangController::class, 'storePelanggan'])->name('pelanggan.store');
        Route::get('/pelanggan/{pelanggan}/edit', [PiutangController::class, 'editPelanggan'])->name('pelanggan.edit');
        Route::put('/pelanggan/{pelanggan}', [PiutangController::class, 'updatePelanggan'])->name('pelanggan.update');
        Route::delete('/pelanggan/{pelanggan}', [PiutangController::class, 'destroyPelanggan'])->name('pelanggan.destroy');
    });

    // ==================== PIUTANG — Level 2+ ====================
    Route::prefix('piutang')->name('piutang.')->middleware('umkm.feature:piutang')->group(function () {
        Route::get('/', [PiutangController::class, 'index'])->name('index');
        Route::get('/create', [PiutangController::class, 'create'])->name('create');
        Route::post('/', [PiutangController::class, 'store'])->name('store');
        Route::get('/{piutang}', [PiutangController::class, 'show'])->name('show');
        Route::post('/{piutang}/bayar', [PiutangController::class, 'bayar'])->name('bayar');

        // Email Reminders
        Route::get('/{piutang}/email/preview', [\App\Http\Controllers\Umkm\PiutangEmailController::class, 'preview'])->name('email.preview');
        Route::post('/{piutang}/email/send', [\App\Http\Controllers\Umkm\PiutangEmailController::class, 'sendManual'])->name('email.send');
    });
});
