# SRS — MINECT v1.1 (Software Requirements Specification)

Sumber: `MASTER_PROMPT_MINECT_v1.1.md` (Bagian 3–9, 13) + audit kode v1.0 yang sudah diverifikasi pada K0. Rujukan produk: `docs/PRD.md`.

## 1. Pendahuluan
Dokumen ini menetapkan kebutuhan fungsional dan nonfungsional MINECT v1.1 sebagai penambahan atas v1.0. Jika dokumen ini berbeda dari master prompt, master prompt (bagian bernomor, lalu Bagian 13 Mode Tenggat) yang berlaku.

## 2. Stack (hasil audit v1.0, terverifikasi K0)
| Komponen | Nilai |
|---|---|
| Backend | PHP 8.2, Laravel 12 |
| Basis data | MySQL/MariaDB (XAMPP). `.env.example` masih bawaan SQLite; pakai `.env` lokal MySQL |
| Basis data uji | `minnect_test` (MySQL terpisah); `tests/TestCase.php` menghentikan tes bila koneksi bukan DB itu |
| Frontend | Blade + aset di `public/css/minect-theme`, Vite |
| Migrasi | Laravel migrations (`database/migrations`), dapat dibatalkan |
| Pengujian | PHPUnit 11 |
| Pustaka | barryvdh/laravel-dompdf, phpoffice/phpspreadsheet, midtrans/midtrans-php |
| Zona waktu | Asia/Jakarta, dibaca dari `TIMEZONE` di `.env`; uang `decimal(18,2)` |
| Konfigurasi v1.1 | `config/minect.php` (`INITIAL_PASSWORD`, `NOTIF_DRIVER`) |

## 3. Aturan bisnis
| ID | Aturan |
|---|---|
| BR-01 | Hanya Admin menetapkan level; sistem hanya merekomendasikan; tidak ada perubahan level otomatis |
| BR-02 | `level_akhir` ≠ `level_rekomendasi` → alasan wajib, terlihat oleh UMKM |
| BR-03 | Calon UMKM (pengajuan belum disetujui) tidak punya akun sehingga tidak melihat skor maupun level |
| BR-04 | Perubahan level tidak menghapus data historis |
| BR-05 | Hanya dua peran: `admin` dan `pelakuusaha` (nilai v1.0 dipertahankan). Admin dibuat lewat seeder; `/admin/register` sudah ditutup (K0) |
| BR-06 | Pengajuan `menunggu` hanya dibuat setelah data usaha dan kuesioner lengkap dikirim; tidak ada draf dan tidak ada akun sebelum disetujui |
| BR-07 | Login hanya untuk akun yang ada dan berstatus `aktif`. **Keputusan pemilik (2026-11-27):** pengenal login hanya email; pendaftaran tidak meminta username. Sebelum disetujui, percobaan masuk memakai email pendaftar menampilkan pesan masih menunggu verifikasi |
| BR-08 | Kata sandi awal seragam dari `INITIAL_PASSWORD`; selalu ter-hash. **Keputusan pemilik (setelah K3):** mengganti kata sandi awal tidak wajib (pilihan pemilik akun, lewat menu Profil). Aturan wajib ganti saat login pertama tetap tersedia dan dihidupkan dengan `FORCE_CHANGE_INITIAL_PASSWORD=true` di `.env` |
| BR-09 | Batas skor level dan skor pilihan disimpan di basis data, bukan hardcode |
| BR-10 | Indikator dan jenis usaha yang dipakai hanya boleh dinonaktifkan |
| BR-11 | Pilihan yang ditandai Admin `di_luar_batas_mikro`: `perlu_keputusan_admin = true`; tidak ditolak otomatis. Data awal tidak memuat pilihan bertanda ini. **Keputusan pemilik (2026-12-09):** fokus usaha mikro dulu (arahan dosen pembimbing), pilihan d omzet (> Rp2 miliar) dan modal (> Rp1 miliar) dihapus sesuai Tabel 3.6 buku (migrasi `2026_12_09_000002`; pilihan yang pernah dipilih tetap disimpan). **Keputusan pemilik (2026-12-17):** pilihan d tenaga kerja (> 4 orang) juga dihapus, sehingga setiap indikator memiliki tiga pilihan (migrasi `2026_12_17_000001`) |
| BR-12 | Skor total = jumlah skor semua pertanyaan aktif (data awal empat pertanyaan); semua wajib dijawab; skor dari tabel `pilihan_jawaban`. **Keputusan pemilik (2026-11-27):** Admin boleh mengubah pertanyaan, skor, dan batas level; batas level harus bersambung dan mencakup seluruh rentang skor |
| BR-13 | `users` dan `umkm` dibuat hanya saat Admin menyetujui pengajuan, dalam satu transaksi bersama pengisian level dan notifikasi |
| BR-14 | UMKM lama tetap `aktif` dengan level sekarang; migrasi tidak boleh menyembunyikan fitur yang mereka pakai |
| BR-15 | Iuran bulanan mengikuti level seperti v1.0; logika Midtrans tidak diubah. **Keputusan pemilik (2026-11-28):** sesuai ketentuan KADIN, iuran semua level rata Rp50.000 per bulan (migrasi `2026_11_28_000004`, dapat dibatalkan); tagihan yang sudah terbit tidak diubah |
| BR-16 | **Keputusan pemilik (2026-12-10, arahan pembimbing lapangan):** pendampingan setelah penilaian ulang hanya **ditawarkan**. Sistem menghitung tingkat kebutuhan dengan aturan berpoin (bukan AI), Admin boleh mengubah opsi yang ditawarkan, dan UMKM memilih sendiri (semua, sebagian, atau tidak sama sekali) satu kali. Pendampingan tidak memengaruhi level (BR-01) |

## 4. Penilaian kesiapan dan jenis usaha

Istilah (keputusan pemilik 2026-11-26): **Jenis usaha** = `barang` atau `jasa`; **Kategori usaha** = bidang usaha (Pertanian, Jasa boga, dst.). Nama kolom dan tabel tidak diubah: jenis usaha disimpan di kolom `rumpun`, kategori usaha di tabel `jenis_usaha` (`rumpun_bawaan` = jenis tempat kategori muncul; `ditentukan_umkm` = keduanya). Kata "rumpun" di dokumen ini berarti jenis usaha.
### 4.1 Kuesioner (Tabel 3.6; teks persis seperti seeder `IndikatorSeeder`)
| P | Indikator | Pilihan (skor) |
|---|---|---|
| 1 | Omzet tahunan | a ≤ Rp500 jt (1); b > 500 jt s.d. 1,2 M (2); c > 1,2 M s.d. 2 M (3) |
| 2 | Modal usaha (tanpa tanah/bangunan) | a ≤ Rp100 jt (1); b > 100 s.d. 500 jt (2); c > 500 jt s.d. 1 M (3) |
| 3 | Tenaga kerja | a 1 orang (1); b 2–3 (2); c 4 (3) |
| 4 | Kebiasaan pencatatan | a tidak mencatat / mingguan-bulanan (1); b harian (2); c setiap transaksi (3); contoh tiap pilihan ditampilkan di formulir |

Pilihan d untuk omzet dan modal dihapus pada 2026-12-09, dan untuk tenaga kerja pada 2026-12-17 (fokus mikro; sama dengan Tabel 3.6 buku). Level (tabel `umkm_level`): Level 1 - Dasar 4–6, Level 2 - Berkembang 7–9, Level 3 - Lanjut 10–12. **Keputusan pemilik (2026-12-09):** nama Level 3 tetap "Lanjut" seperti di basis data.

### 4.2 Jenis usaha dan kategori usaha (Tabel 3.7)
**Keputusan pemilik (2026-11-28):** jenis usaha disimpan sebagai data di tabel `rumpun_usaha` (`kode`, `nama`, `deskripsi`, `persediaan`, `produksi`, `urutan`, `aktif`) sehingga Admin dapat menambah jenis baru lewat menu Manajemen Modul (FR-29). Data awal tetap hanya **barang** (persediaan `selalu`, produksi `tanya`) dan **jasa** (persediaan `tanya`, produksi `tidak`); Manufaktur tidak ditambahkan sekarang. Hanya dua jenis usaha pada data awal: **barang** dan **jasa**, dipilih langsung oleh UMKM, lalu kategori usaha dipilih dari daftar yang sesuai. Data awal: Pertanian, Peternakan, Perikanan dan kelautan, Jasa boga, Perdagangan barang → barang; Jasa perorangan → jasa; Usaha kreatif → keduanya. Admin dapat menambah dan mengubah kategori (FR-16). Kategori hanya keterangan; fitur disaring dari jenis usaha. `umkm.rumpun` terisi untuk UMKM baru; UMKM lama boleh kosong sampai Admin melengkapinya (FR-27).

Pemetaan teks `jenis_usaha` lama (migrasi `2026_11_25_000007`): Kuliner, Makanan & Minuman → Jasa boga (barang); Perdagangan → Perdagangan barang (barang); Fashion & Tekstil → Usaha kreatif (barang); Manufaktur → barang tanpa `jenis_usaha_id`; Jasa → Jasa perorangan (jasa). `memiliki_persediaan` dan `melakukan_produksi` UMKM lama dibiarkan kosong.

### 4.3 Aturan modul (Tabel 3.8)
| Modul | Barang | Jasa |
|---|---|---|
| `bahan_baku` | jika_melakukan_produksi | jika_memiliki_persediaan |
| `kartu_stok`, `metode_persediaan` | selalu | jika_memiliki_persediaan |
| `produksi` | jika_melakukan_produksi | tidak_ditampilkan |
| `produk` | selalu, label "Produk" | selalu, label "Daftar Layanan Jasa" |
| `pembelian` | selalu | selalu |
| `penjualan`, `beban`, `laporan` | sesuai_level | sesuai_level |

Berbasis data (`aturan_modul`), bukan if-else. Menyembunyikan fitur tidak menghapus data; akses diblokir juga di server (rute dan aksi). **Aturan untuk UMKM lama berlaku hanya setelah `rumpun` dan flag yang relevan terisi; selama ada yang kosong, tidak ada fitur yang disembunyikan (BR-14).** Metode persediaan v1.0 (FIFO, LIFO, Average) tidak diubah. **Keputusan pemilik (2026-11-29):** Produksi diaktifkan untuk semua UMKM yang mengolah bahan (`melakukan_produksi` = ya), semua level (FR-33). UMKM lama dengan flag kosong tetap memakai cara lama (bahan berkurang saat penjualan).

### 4.4 Laporan per level (Tabel 3.9, dari konfigurasi v1.0 `FeatureAccess`; disetujui)
| Laporan | Dasar | Berkembang | Lanjut |
|---|:-:|:-:|:-:|
| Jurnal Umum, Laporan Pembelian, Laporan Penjualan | ✓ | ✓ | ✓ |
| Buku Besar, Laba Rugi, Kartu Stok, Piutang | | ✓ | ✓ |
| Perubahan Modal, Arus Kas | | | ✓ |
| Neraca / Laporan Posisi Keuangan (`neraca`, ditambahkan 2026-12-11) | | | ✓ |
| Catatan atas Laporan Keuangan (`calk`, ditambahkan 2026-12-30) | | | ✓ |
| Ringkasan Uang Masuk & Keluar (`ringkasan_kas`, ditambahkan 2026-11-28) | ✓ | ✓ | ✓ |

**Keputusan pemilik (2026-11-28):** level Dasar cukup melihat ringkasan uang masuk, uang keluar, dan laba/rugi. Halaman Laporan membuka Ringkasan lebih dulu; Jurnal Umum, Laporan Pembelian, dan Laporan Penjualan tetap tersedia untuk Dasar tetapi disimpan di bagian "Laporan lainnya" yang baru terbuka bila diklik. Penempatan ini disimpan di `umkm_level.fitur` sebagai penanda `lainnya:<kode laporan>` dan dapat diubah Admin di layar Laporan per Level (FR-18, FR-30). UMKM tetap hanya menginput transaksi (penjualan, pembelian, beban); laporan dibuat otomatis. **Keputusan pemilik (2026-12-10):** tab laporan berupa tulisan biasa; Rekap Mutasi Stok dan Kartu Stok digabung di menu "Persediaan Barang", dan laporan bertanda `lainnya:` tampil di menu "Lainnya". Untuk Berkembang dan Lanjut, Laporan Pembelian, Laporan Penjualan, dan Laporan Piutang dipindah ke "Lainnya" (migrasi `2026_12_10_000001_move_transaction_reports_to_lainnya`, dapat dibatalkan).

Konfigurasi v1.0 dipakai ulang; tabel `laporan_keuangan` dan `level_laporan` tidak dibuat.

## 5. Model data dan pemetaan ke v1.0
Konvensi v1.0 dipakai; perubahan lewat migrasi yang dapat dibatalkan.

| Master prompt | v1.0 | Status v1.1 (terpasang K0) |
|---|---|---|
| `pengguna` | `users` (`name`, `email`, `user_group`, `must_change_password`) | Ditambah `username`, `no_wa` (unik, boleh null) |
| `level` | `umkm_level` | Ditambah `urutan`, `skor_min`, `skor_max`; nama L2 menjadi "Level 2 - Berkembang" |
| `umkm` | `umkm` | Ditambah `jenis_usaha_id`, `rumpun`, `memiliki_persediaan`, `melakukan_produksi`, `persetujuan_data_pribadi`, `tanggal_persetujuan`, `tanggal_aktivasi` (semua boleh null) |
| `produk` | `produk` | Ditambah `satuan` (boleh null; migrasi `2026_11_26_000002`), karena formulir v1.0 memintanya tetapi tidak tersimpan |
| `notifikasi` | `notifikasi_log` (`umkm_id` wajib) | Tabel baru `notifikasi`; `notifikasi_log` tetap untuk piutang/iuran |
| Baru | — | `jenis_usaha`, `modul`, `aturan_modul`, `indikator`, `pilihan_jawaban`, `pengajuan_pendaftaran`, `periode_penilaian`, `penilaian_level`, `detail_penilaian`, `log_audit` |

Constraint unik: `users.username`, `users.no_wa`; `detail_penilaian(penilaian_id, indikator_id)`; `penilaian_level(umkm_id, periode_id)`; satu pengajuan `menunggu` per `no_wa`, `username`, dan `email` (kolom virtual `*_menunggu`). Snapshot skor dan teks pilihan di `detail_penilaian`. Penyimpangan: `tanggal_persetujuan` dan `tanggal_pengajuan` pada pengajuan boleh null; `pengajuan_pendaftaran` punya kolom `email`. Migrasi 2026-11-27 menambah `pengajuan_pendaftaran.nib` (boleh null), disalin ke `umkm.nib` saat disetujui. Migrasi 2026-11-27 juga membuat `pengajuan_pendaftaran.username` boleh null karena tidak lagi diisi. K4b menambah `penilaian_level.data_sistem` (JSON, boleh null): angka pembukuan yang direkam saat penilaian ulang dikirim, agar Admin bisa melihat apakah UMKM mengubah pilihan dari saran sistem. Migrasi 2026-11-28: tabel baru `rumpun_usaha`; kolom enum `umkm.rumpun`, `pengajuan_pendaftaran.rumpun`, `aturan_modul.rumpun`, dan `jenis_usaha.rumpun_bawaan` menjadi string (rollback ditolak bila masih ada jenis selain barang/jasa yang dipakai); `umkm.profil_dikonfirmasi_pada` (boleh null, UMKM lama diisi waktu migrasi) dan isi `umkm_level.fitur` ditambah `ringkasan_kas` serta penanda `lainnya:*` untuk Dasar.

## 6. Alur dan status
Status pengajuan: `menunggu` → (Admin setujui) `disetujui` atau (Admin tolak) `ditolak`. Status UMKM (v1.0): `aktif` / `nonaktif`. Calon UMKM tidak punya akun sampai disetujui; yang ditolak boleh mengajukan lagi.
- **Alur A (onboarding):** formulir tanpa login → pengiriman akhir membuat pengajuan, penilaian awal, dan detail dalam satu transaksi → notifikasi diterima → Admin setujui / setujui level berbeda (alasan wajib) / tolak (alasan wajib) → akun dibuat dalam satu transaksi dengan `must_change_password = true`.
- **Alur B (penilaian ulang):** Admin buka periode → UMKM isi sekali per periode → sistem beri arah naik/tetap/turun → Admin tetapkan level akhir → `umkm.level_id` diperbarui, riwayat disimpan, notifikasi hasil. Terpasang (K4b): periode berlaku bila status `dibuka` dan hari ini di antara tanggal mulai dan selesai, dan hanya satu periode boleh dibuka sekaligus. Formulir terisi otomatis dan semuanya dapat diubah UMKM: omzet (total pendapatan akun 4xx 12 bulan terakhir) dan modal (saldo akun modal 3xx ditambah laba bersih kumulatif) dari pembukuan, sedangkan tenaga kerja dan kebiasaan pencatatan dari jawaban penilaian terakhir. Angka sistem dicocokkan ke pilihan lewat rentang `nilai_min`/`nilai_max`; data kurang dari 12 bulan dipakai apa adanya (tidak diproyeksikan) dengan keterangan jumlah hari. Skor tetap dari pilihan yang dipilih UMKM (BR-12). Penilaian yang sudah dikirim tetap bisa ditinjau setelah periode ditutup. **Keputusan pemilik (2026-11-28):** selama periode berlaku, UMKM aktif yang belum mengisi diarahkan ke formulir penilaian ulang setiap membuka menu lain (middleware `wajib.penilaian`; tetap bisa membuka Hasil Penilaian, Notifikasi, ganti kata sandi, dan keluar). UMKM yang penilaian terakhirnya bertanggal sama atau setelah tanggal mulai periode (mis. baru disetujui) tidak diminta lagi. Periode tetap dibuka manual oleh Admin; dashboard Admin mengingatkan bila sejak Januari (`BULAN_PENGINGAT_PENILAIAN`) belum ada periode tahun berjalan.

## 7. Kebutuhan fungsional dan kriteria uji
| ID | Kebutuhan | Kriteria uji | Prioritas |
|---|---|---|---|
| FR-01 | Registrasi mandiri tanpa kata sandi dan tanpa login (nama pemilik, email, no WA, data usaha termasuk NIB opsional (13 angka), persetujuan data pribadi) sebagai bagian formulir yang dikirim bersama kuesioner | Kolom wajib kosong / no WA, username, atau email sudah dipakai akun atau pengajuan `menunggu` / persetujuan tidak dicentang → ditolak dengan pesan. Belum ada data tersimpan sebelum pengiriman akhir | WAJIB |
| FR-02 | Pilih jenis usaha (barang/jasa), lalu kategori usaha yang sesuai; pertanyaan produksi (barang) atau persediaan (jasa) | Tanpa jenis ditolak; kategori yang tidak sesuai jenis ditolak; dropdown hanya menampilkan kategori sesuai jenis; barang → `memiliki_persediaan` true; jasa sesuai jawaban | WAJIB |
| FR-03 | Kuesioner pilihan ganda dari pertanyaan aktif (data awal 4 pertanyaan) | Ada yang belum dijawab → ditolak; satu pilihan per pertanyaan; contoh P4 tampil | WAJIB |
| FR-04 | Hitung skor, total, level rekomendasi dari tabel | Semua a → 4 Dasar; a,a,a,c → 6 Dasar; a,a,b,c → 7 Berkembang; c,b,b,b → 9 Berkembang; c,c,b,b → 10 Lanjut; semua c → 12 Lanjut; pilihan bertanda `di_luar_batas_mikro` = `perlu_keputusan_admin`; ubah tabel mengubah hasil tanpa ubah kode | WAJIB |
| FR-05 | Saat dikirim: satu transaksi membuat pengajuan `menunggu`, penilaian, detail; tanpa akun/login; layar konfirmasi tanpa skor/level | Klik ganda → satu pengajuan; gagal di tengah → tidak ada data setengah jadi; layar tanpa skor/level | WAJIB |
| FR-06 | Notifikasi registrasi diterima | Tercatat; WA gagal → notifikasi aplikasi tetap ada | WAJIB |
| FR-07 | Login hanya akun yang ada dan `aktif` | Akun `nonaktif` ditolak dengan pesan; email/no WA yang masih pengajuan tidak bisa login | WAJIB |
| FR-08 | Admin melihat pengajuan `menunggu` | Hanya status itu tampil | WAJIB |
| FR-09 | Admin melihat detail usaha, jawaban, skor, total, rekomendasi | Sesuai data | WAJIB |
| FR-10 | Keputusan: setujui / level berbeda (alasan wajib) / tolak (alasan wajib) | Tanpa alasan ditolak; tersimpan level akhir, alasan, admin, tanggal | WAJIB |
| FR-11 | Persetujuan membuat `users` dan `umkm` dalam satu transaksi, kata sandi awal dari `INITIAL_PASSWORD` | Bawaan: login pertama langsung masuk ke dashboard dan muncul pop up saran ganti kata sandi yang boleh dilewati (setelah dilewati, pengguna diberi tahu bahwa penggantian ada di menu Profil UMKM, bagian Ubah password); pop up hanya muncul bila akun masih memakai kata sandi awal. Jika `FORCE_CHANGE_INITIAL_PASSWORD=true`: login pertama diarahkan ke ganti kata sandi dan fitur lain terkunci. Setujui dua kali → satu akun; tanpa masa kedaluwarsa | WAJIB |
| FR-12 | Notifikasi akun aktif atau penolakan | Isi sesuai keputusan FR-10 | WAJIB |
| FR-13 | Ganti kata sandi | Lama salah / konfirmasi beda → ditolak; berhasil → ter-hash, flag false | WAJIB |
| FR-14 | UMKM melihat skor per indikator, total, rekomendasi, level akhir, alasan | Alasan tampil hanya jika level akhir ≠ rekomendasi | WAJIB |
| FR-15 | Admin kelola indikator, pilihan jawaban, skor, dan batas skor level | Nonaktif tidak muncul di kuesioner baru; riwayat utuh; pertanyaan baru tersimpan nonaktif; aktivasi/penonaktifan ditolak bila batas level tidak mencakup rentang skor; yang pernah dijawab tidak bisa dihapus; nama indikator omzet dan modal terkunci; perubahan tercatat di `log_audit` | WAJIB |
| FR-16 | Admin kelola kategori usaha dan jenisnya (barang, jasa, atau keduanya) | Nama kosong/duplikat ditolak; tidak ada hapus, hanya nonaktifkan; jenis tidak bisa diubah bila membuat UMKM atau pengajuan `menunggu` tidak sesuai | WAJIB |
| FR-17 | Admin atur aturan modul per rumpun | Perubahan memengaruhi menu UMKM; satu aturan per modul per rumpun | WAJIB |
| FR-18 | Admin atur laporan per level (layar sederhana) | Memengaruhi daftar laporan FR-20 | WAJIB |
| FR-19 | Tampilkan dan batasi fitur v1.0 sesuai `aturan_modul` | Jasa tanpa persediaan: bahan baku, kartu stok, metode persediaan tidak tampil dan URL ditolak; jasa dengan persediaan tampil; barang tanpa produksi: produksi tidak tampil; label Produk / Daftar Layanan Jasa; data lama utuh; UMKM lama dengan rumpun/flag kosong tidak disembunyikan apa pun | WAJIB |
| FR-20 | Laporan sesuai level (Tabel 3.9) | Level Dasar hanya laporan yang dipetakan untuk Dasar | WAJIB |
| FR-21 | Admin buka periode penilaian ulang; notifikasi ke UMKM aktif | Hanya UMKM `aktif` dinotifikasi | PENTING |
| FR-22 | UMKM isi penilaian ulang | Hanya saat `dibuka`; sekali per periode | PENTING |
| FR-23 | Hitung rekomendasi dan arah naik/tetap/turun | Label sesuai perbandingan; level tidak berubah otomatis | PENTING |
| FR-24 | Admin tinjau dan tetapkan level akhir (alasan wajib jika beda), catat pembinaan. **Keputusan pemilik (2026-12-09):** tindak lanjut pembinaan tampil di Hasil Penilaian UMKM dan ditambahkan di akhir notifikasi `hasil_penilaian` (aplikasi dan WhatsApp) bila diisi (penampung `{tindak_lanjut}`); catatan peninjauan tetap hanya untuk Admin (`TindakLanjutPembinaanTest`) | Level baru berlaku setelah Admin menyimpan | PENTING |
| FR-25 | Perbarui level, simpan riwayat, notifikasi hasil | Riwayat dan transaksi lama tetap saat level turun | PENTING |
| FR-26 | Log audit | Minimal keputusan level: siapa, level lama/baru, alasan, kapan | TUNDA (sebagian) |
| FR-27 | Admin melengkapi jenis usaha, kategori, persediaan, produksi UMKM lama lewat halaman edit UMKM | Setelah diisi, aturan modul berlaku; sebelum diisi, tidak ada fitur disembunyikan; kategori harus sesuai jenis | WAJIB |
| FR-29 | Admin kelola jenis usaha (Manajemen Modul): tambah, ubah, nonaktifkan; atur cara mengisi persediaan dan produksi (`selalu`/`tanya`/`tidak`); jenis baru menyalin aturan modul dari jenis yang dipilih | Nama kosong/duplikat ditolak; tidak ada hapus; jenis terakhir yang aktif tidak bisa dinonaktifkan; jenis nonaktif tidak bisa dipilih di formulir baru; pertanyaan lanjutan di formulir mengikuti pengaturan jenis; tercatat di `log_audit` (`JenisUsahaDinamisTest`) | WAJIB |
| FR-30 | Ringkasan Uang Masuk & Keluar: total uang masuk dan keluar (akun Kas 111), sisa kas awal/akhir, laba/rugi (`LabaModalService`), rincian per sumber, kalimat sederhana untung/rugi | Tampil pertama di halaman Laporan semua level; untuk Dasar laporan lain ada di "Laporan lainnya"; Admin dapat memindahkan laporan ke/dari "Laporan lainnya" (`LaporanLevelTest`) | WAJIB |
| FR-31 | Wajib isi penilaian ulang selama periode berlaku; pengingat Admin membuka periode tahunan | Menu lain dialihkan sampai penilaian dikirim; tanpa periode berlaku tidak ada pengalihan; level tidak berubah otomatis (`WajibPenilaianUlangTest`) | PENTING |
| FR-32 | Setelah login: pop up saran ganti kata sandi, lalu pengingat melengkapi Profil UMKM sampai formulir profil disimpan sekali; penjelasan singkat metode persediaan (periodik, perpetual, Average, FIFO, LIFO) hanya bila modul persediaan berlaku | `PengingatProfilTest`, `SaranGantiSandiTest` | PENTING |
| FR-33 | Produksi: bahan baku keluar sesuai resep (dinilai FIFO/LIFO/Average), produk jadi masuk dengan harga pokok = nilai bahan + biaya lain (upah, gas, listrik; dibagi menurut nilai bahan); penjualan UMKM yang memproduksi mengurangi stok produk jadi dan ditolak bila stok kurang; jurnal produksi Dr 115 Persediaan Produk Jadi, Cr 114 Persediaan Bahan, Cr 111 Kas (sama untuk periodik dan perpetual); HPP perpetual Cr 115; Laba Rugi periodik memasukkan persediaan produk jadi dan biaya produksi lain; pembatalan hanya bila hasilnya belum terjual | Bahan kurang → ditolak tanpa data tersimpan; produk tanpa resep tidak bisa diproduksi; UMKM yang tidak mengolah bahan tetap memakai resep saat penjualan (`ProduksiTest`) | WAJIB |
| FR-34 | Asal produk (`produk.asal`): `dibuat` (ada resep; lewat Produksi bila usaha mengolah bahan, selain itu bahan berkurang saat penjualan), `dibeli` (dibeli jadi untuk dijual lagi), `layanan` (tanpa stok). Stok produk `dibeli` bertambah lewat Transaksi → Pembelian; stok awal produk (Dr 115, Cr 311) dicatat lewat Produk → Tambah stok. **Keputusan pemilik (2026-12-09):** satu form Pembelian untuk bahan baku dan produk jadi; satu nota boleh berisi keduanya. Baris produk menambah stok produk dan dijurnal Dr Persediaan Produk Jadi 115 (pada metode perpetual maupun periodik), baris bahan Dr 114 (perpetual) atau 510 (periodik), Cr Kas 111 sebesar total nota; kolom `pembelian_detail.produk_id` (migrasi `2026_12_09_000001_add_produk_id_to_pembelian_detail`). Pembelian dikunci (tidak bisa diubah/dihapus) setelah barangnya terpakai atau terjual. Pembelian produk lama lewat Tambah stok (`pembelian_produk`) tetap sah dan tetap tampil di riwayat, laporan, kartu stok, dan laba rugi. Penjualan produk `dibeli` mengurangi stok produk jadi (HPP Cr 115) dan ditolak bila stok kurang. Laba Rugi periodik memasukkan pembelian/stok awal produk jadi. **Keputusan pemilik (2026-12-09):** pilihan asal mengikuti profil usaha dari pendaftaran: `dibuat` bila mengolah bahan, `dibeli` bila memiliki persediaan, `layanan` bila jenis usahanya tidak selalu memiliki persediaan (jasa). Jadi barang tanpa pengolahan hanya `dibeli`; barang yang mengolah boleh campur `dibuat` + `dibeli`; jasa dengan persediaan `layanan` + `dibeli`; jasa murni hanya `layanan`. Profil belum lengkap menampilkan semua pilihan (BR-14). Bila hanya satu pilihan, kartu asal tidak ditampilkan dan asal terisi otomatis | Pembelian produk lewat form Pembelian menambah stok dan jurnal 115/111, nota campuran memisah 114 dan 115, baris bahan ditolak bila usaha tanpa modul bahan (`PembelianProdukTest`); produk `dibuat` tanpa resep ditolak; asal di luar profil usaha ditolak, kecuali asal lama produk yang sudah ada (`AsalProdukProfilTest`); resep diabaikan untuk `dibeli`; asal tidak bisa diganti selama masih ada stok; pembatalan penambahan stok hanya bila barangnya belum terjual (`ProdukCampurTest`) | WAJIB |
| FR-35 | Kartu stok per barang (keputusan pemilik 2026-12-09, praktik PSAK 14): satu kartu untuk tiap bahan baku dan tiap produk yang memakai stok produk (`dibeli`, atau `dibuat` lewat Produksi); layanan tidak punya kartu. Halaman Kartu Stok memilih Bahan baku / Produk (usaha tanpa bahan langsung ke Produk) dengan saldo awal bulan, masuk, keluar, saldo berjalan, nilai, dan lapisan harga sesuai metode. Ekspor kartu stok (PDF/Excel), rekap stok (PDF/Excel), dan tab Stok di Laporan mencakup bahan dan produk dengan kolom Jenis. Hanya tampilan; jurnal tidak berubah | Kartu produk menampilkan saldo awal dan mutasi bulan; layanan dan produk usaha lain tidak punya kartu (ekspor 404); kartu bahan tetap jalan; ekspor PDF/Excel dan rekap mencakup produk (`KartuStokProdukTest`) | WAJIB |
| FR-36 | Rekomendasi pendampingan saat UMKM mengirim penilaian ulang (`RekomendasiPendampinganService`, disimpan di `penilaian_level.tingkat_pendampingan` dan `rincian_pendampingan`). Poin: level turun 1 tingkat +2, turun 2 tingkat +4; pilihan omzet turun kelompok +2; omzet pembukuan turun > 30% dibanding penilaian lalu +1; stagnan (level tetap dan skor tidak naik) +1; stagnan juga pada penilaian ulang sebelumnya +1. Level naik = tidak perlu. Total 0 tidak perlu, 1–2 ringan, 3–4 sedang, ≥ 5 berat. Opsi utama dicentang mulai dari `tingkat_minimal`-nya; opsi tambahan (literasi keuangan, literasi teknologi) ikut dicentang bila tingkat bukan "tidak perlu", tanpa dihitung poin | Halaman tinjau Admin menampilkan tingkat, rincian poin, dan opsi tercentang; penilaian yang dikirim sebelum fitur ini dihitung saat dibuka (`RekomendasiPendampinganTest`) | PENTING |
| FR-37 | Admin menawarkan pendampingan bersama penetapan level (tabel `penilaian_pendampingan`, sumber `sistem`/`admin`); notifikasi `hasil_penilaian` menyebut periode penilaian (nama dan tanggal) dan daftar pendampingan yang ditawarkan beserta alamat masuk; halaman tinjau yang sudah selesai punya tombol **Kirim hasil lewat WA** (wa.me, dari WhatsApp Admin) dengan pesan yang sama (keputusan pemilik 2026-12-10). UMKM menjawab di Hasil Penilaian: **Ikuti yang dipilih** atau **Tidak perlu**, sekali saja; konsultasi lewat tiket | Opsi nonaktif ditolak; jawaban kedua ditolak; UMKM lain tidak bisa menjawab (404); "ikuti" tanpa centang ditolak (`AlurPendampinganTest`) | PENTING |
| FR-38 | Menu Admin **Pendampingan**: **satu baris per UMKM per periode penilaian** (keputusan pemilik 2026-12-10) dengan tab Diminta, Menunggu jawaban, Selesai (semua opsi yang diminta sudah selesai), Tidak ikut; saring per opsi; halaman **Detail** berisi rincian poin, status tiap opsi, dan tombol tandai selesai per opsi | Hanya status diminta yang bisa diselesaikan; angka di menu = jumlah UMKM yang masih punya permintaan; detail hanya untuk penilaian yang punya tawaran (`PendampinganAdminTest`) | PENTING |
| FR-39 | Admin kelola opsi pendampingan (`opsi_pendampingan`): tambah, ubah, nonaktifkan; tidak ada hapus. Data awal: promosi media sosial, caption (ringan), poster dan konten visual, live jualan (sedang), kemasan (berat), literasi keuangan dan literasi teknologi (opsional) | Opsi utama wajib punya tingkat minimal; opsi tambahan tanpa tingkat | PENTING |
| FR-40 | Neraca (Laporan Posisi Keuangan) untuk Level 3 per akhir bulan yang dipilih (`NeracaService`, tab Neraca, ekspor PDF `export_neraca`). Aset = saldo akun `1xx` (`11x` lancar, sisanya tidak lancar); utang = saldo akun `2xx` (`21x` jangka pendek, sisanya jangka panjang); modal = modal akhir dari `LabaModalService` (modal pemilik ditambah laba ditahan), sehingga sama dengan Laporan Perubahan Modal. Pencatatan periodik: persediaan `114`/`115` diambil dari kartu stok. Bila aset tidak sama dengan utang + modal, tampil peringatan beserta selisihnya (keputusan pemilik 2026-12-11; buku Tabel 3.6, SAK EMKM; migrasi data `2026_12_11_000001_add_neraca_to_level_fitur`, dapat dibatalkan) | Seimbang untuk periodik dan perpetual; total modal = modal akhir Perubahan Modal; Level 2 tidak melihat tab dan ekspor ditolak (`NeracaTest`) | PENTING |
| FR-41 | Catatan atas Laporan Keuangan (CaLK) untuk Level 3 per bulan (`CalkService`, tab CaLK, ekspor PDF `export_calk`). Isi: (1) data umum usaha; (2) kebijakan akuntansi, termasuk pernyataan "mengacu pada SAK EMKM", biaya historis dan dasar akrual, serta metode persediaan yang dipakai UMKM; (3) satu nomor catatan untuk tiap pos (kas, piutang per pelanggan, persediaan per barang, aset lain bila ada, utang, modal, pendapatan, harga pokok penjualan, beban), paling banyak 10 baris per pos dan sisanya digabung; pos yang tidak dipakai usaha dilewati dan nomor menyesuaikan; nomor catatan ikut tampil di Neraca dan Laba Rugi; (4) catatan tambahan yang diisi UMKM, paling banyak 2.000 huruf, satu per bulan (tabel `catatan_laporan`). Admin hanya membaca. Angka diambil dari `NeracaService` dan `LabaModalService`, rinciannya dari `CalkRincianService`; selisih dengan pembukuan ditulis sebagai baris tersendiri (keputusan pemilik 2026-12-30; migrasi `2026_12_30_000001_create_catatan_laporan_table` dan `2026_12_30_000002_add_calk_to_level_fitur`, dapat dibatalkan) | Total sama dengan Neraca dan Laba Rugi; catatan tersimpan per bulan; Level 2 tidak melihat tab, ekspor dan simpan ditolak (`CalkTest`) | PENTING |
| FR-28 | Rute pendaftaran Admin publik ditutup | Akses tamu ke `/admin/register` → 404, tidak membuat akun. **Selesai K0 (2 tes lulus)** | WAJIB |

## 8. Notifikasi
`NotificationService` satu antarmuka, dua driver via `NOTIF_DRIVER`: **simulasi** (default; tulis ke tabel `notifikasi` dan log) dan **gateway WhatsApp** (diisi nanti; kunci hanya dari `.env`). Tidak memblokir proses utama. Templat pesan: `registrasi_diterima`, `akun_aktif`, `pengajuan_ditolak`, `periode_dibuka`, `hasil_penilaian` (teks pada master prompt Bagian 8). v1.0 sudah punya `WhatsAppService` (Fonnte) dan `notifikasi_log`; keduanya **tidak dipakai** v1.1 dan tidak diubah. Terpasang (K4a): `NotificationService` dengan driver simulasi (bawaan). **Keputusan pemilik (2026-11-28):** driver WhatsApp memakai Fonnte (`NOTIF_DRIVER=whatsapp`, `FONNTE_TOKEN` di `.env`); token kosong atau penolakan Fonnte dicatat `gagal` beserta alasannya tanpa menghambat proses. Isi pesan `registrasi_diterima` berupa ucapan terima kasih dan janji kabar setelah aktif; `akun_aktif` memuat alamat login, email, dan kata sandi awal. Tiap kejadian menulis dua baris di tabel `notifikasi` (whatsapp dan salinan aplikasi), dicatat dalam transaksi keputusan dan dikirim setelah respons; tanpa pengulangan kirim. Pesan WhatsApp `akun_aktif` memuat kata sandi awal sesuai templat, sedangkan salinan aplikasinya tidak. Kotak Notifikasi: Admin melihat semua, UMKM hanya salinan aplikasinya.

**Keputusan pemilik (2026-12-10, arahan pembimbing lapangan):** WhatsApp hanya untuk **pemberitahuan** satu arah (pendaftaran diterima/ditolak, akun aktif, periode penilaian, hasil penilaian dan tawaran pendampingan, serta iuran), bukan untuk obrolan. Konsultasi dan pertanyaan lanjutan lewat menu tiket di aplikasi. Cek status pendaftaran cukup berupa pop-up di halaman cek status. Pemberitahuan iuran (migrasi `2026_12_10_000003_add_iuran_types_to_notifikasi`): `iuran_terbit` dikirim otomatis untuk setiap tagihan baru dari Iuran Periode atau jadwal bulanan (tagihan yang dibuat saat UMKM membuka halaman iuran tidak memicu pesan); `iuran_pengingat` dikirim manual oleh Admin dari halaman monitoring periode, hanya ke tagihan `belum_bayar`/`pending`, dengan baris "sudah lewat jatuh tempo" bila lewat; tombol WA per baris (wa.me) untuk mengirim dari WhatsApp Admin. **Batasan kirim massal:** pengiriman ke banyak nomor sekaligus (pengingat iuran, pesan otomatis) hanya keluar ke WhatsApp bila gateway Fonnte aktif (`NOTIF_DRIVER=whatsapp` dan token terisi); dalam mode simulasi pesan hanya tercatat di Kotak Notifikasi. Tombol wa.me membuka satu percakapan per klik karena WhatsApp tidak menyediakan tautan untuk banyak nomor. Saat demo dipakai mode simulasi dan tombol WA per baris. Pengingat otomatis terjadwal dan pesan "iuran lunas" tidak dibuat (keputusan pemilik 2026-12-10: tanpa cron saat demo XAMPP) (`NotifikasiIuranTest`).

**Keputusan pemilik (2026-12-24):** pemberitahuan berjalan dua arah di dalam aplikasi (migrasi `2026_12_24_000001_add_inbox_fields_to_notifikasi`). KADIN menerima: pengajuan baru, penilaian ulang masuk, jawaban pendampingan, tiket masuk, dan iuran dibayar. UMKM juga menerima: balasan tiket, pendampingan selesai, dan iuran dibayar. Lonceng menampilkan jumlah yang belum dibaca; tanda baca di sisi KADIN dipakai bersama oleh semua akun admin. Pemberitahuan ini hanya di aplikasi, tidak dikirim lewat WhatsApp.

## 9. Temuan audit (terverifikasi K0) dan statusnya
- `/admin/register` terbuka → **sudah ditutup (K0)**.
- `/register` langsung membuat akun dan memilih level → **diganti pendaftaran pengajuan (K1)**. `UmkmLevelController` dan rute `/umkm/pilih-level` (UMKM memilih level sendiri) → **dihapus (K2)**; level hanya ditetapkan Admin.
- `loginUmkm` hanya memeriksa `user_group`; akun `nonaktif` masih bisa login → **diperbaiki (K1, FR-07)**.
- `updatePassword` belum meminta kata sandi lama → **diperbaiki (K2, FR-13)**; kata sandi baru juga harus berbeda dari yang lama.
- `umkm.feature` hanya dipasang pada ekspor, kartu stok, jurnal, COA, piutang; bahan baku, produk, pembelian, produksi, penjualan, beban, kasir belum → **diperbaiki (K3)** dengan middleware `umkm.modul` (aturan rumpun + level). Panel isi laporan di halaman Laporan sebelumnya tetap dirender untuk level yang tidak berhak → **diperbaiki (K3, FR-20)**. Fitur per level kini dibaca dari `umkm_level.fitur` di DB (FR-18).
- `ProduksiController::store` dinonaktifkan untuk MVP; menu produksi tidak ada di sidebar tetapi URL masih terbuka → dicatat, dibahas di K3.
- `UmkmLevelSeeder` kini memakai `updateOrCreate` (sebelumnya `truncate`, berisiko untuk `level_id` UMKM lama).
- `UserSeeder` berisi kata sandi dummy di kode; dipertahankan untuk pengembangan lokal.
- Berkas `a` dan `db_kadin` ter-track; dibiarkan.
- Zona waktu aplikasi kini WIB; data lama v1.0 tersimpan dalam UTC sehingga jam lama tampil 7 jam lebih awal.

## 10. Kebutuhan nonfungsional
- Kata sandi ter-hash; akses berbasis peran di server (uji dengan URL langsung).
- Validasi di server; pesan kesalahan berbahasa Indonesia.
- Transaksi basis data untuk registrasi + pengajuan, keputusan Admin, dan penilaian ulang; aksi ulang bersifat idempoten.
- Data pribadi diproses setelah persetujuan; rahasia hanya di `.env` (`INITIAL_PASSWORD`, `NOTIF_DRIVER`, `TIMEZONE`).
- Terbaca di komputer dan ponsel; formulir dan tabel sederhana; gaya v1.0.
- Kegagalan WA tidak menghambat proses.

## 11. Urutan pengerjaan
K0 (selesai) → K1 FR-01–05, 07 → K2 FR-08–14 → K3 FR-17–20, 27 → K4 FR-06, 12, 21–25 → K5 uji ujung ke ujung dan data demo (termasuk 3 UMKM contoh dan 1 pengajuan `menunggu`). Satu langkah per sesi; rencana dulu, kode setelah disetujui; tidak ada commit oleh agen.

### 11.1 Data demo (K5)
Seeder `Database\Seeders\Demo\DemoSeeder` (tidak masuk `DatabaseSeeder`, aman dijalankan ulang, ditolak di lingkungan produksi): Keripik Contoh Melati (barang, produksi, Lanjut), Bengkel Contoh Jaya (jasa, persediaan, Berkembang), Pangkas Contoh Rapi (jasa, tanpa persediaan, Dasar), masing-masing dengan transaksi tiga bulan, serta pengajuan `menunggu` Tenun Contoh Lestari. Email `@contoh.test`, kata sandi dari `INITIAL_PASSWORD`.

```
php artisan migrate --seed
php artisan db:seed --class="Database\Seeders\Demo\DemoSeeder"
```

### 11.2 Temuan uji ujung ke ujung (K5, 2026-11-26)
Sudah diperbaiki:
- Halaman Laporan error 500 (`Class "Carbon" not found`) pada lima partial `umkm/laporan/partials/` (muncul sejak K3).
- Kode akun jurnal otomatis disamakan dengan COA bawaan: piutang `113`, HPP perpetual `501`, persediaan bahan `114` (keputusan pemilik), saldo awal bahan ke Modal Pemilik `311`. Baris jurnal lama di basis data tidak diubah.

Diperbaiki kemudian (2026-11-26, disetujui pemilik):
- Iuran bulanan mengikuti `umkm_level.iuran_bulanan` (dahulu Rp0 / 20.000 / 30.000; sejak 2026-11-28 Rp50.000 untuk semua level, BR-15). Level beriuran Rp0 tidak ditagih. Nominal periode (atau `IURAN_DEFAULT`) hanya untuk UMKM tanpa level. Tagihan yang sudah ada tidak diubah.
- Halaman daftar dan tambah Produksi dialihkan ke dashboard (fitur nonaktif, MVP).
- Menu samping di layar kecil tidak lagi memotong konten dan dapat dibuka lewat tombol menu.

### 11.3 Aturan Laba Rugi dan Perubahan Modal (disetujui pemilik, 2026-11-26)
Dihitung di satu tempat, `App\Services\LabaModalService`, dipakai halaman Laporan, ekspor PDF, dan isian modal penilaian ulang.
- Pendapatan `4xx`. Beban operasional `503`-`508` dan `6xx`. HPP: akun `5xx` selainnya (`501`, `502`, `510`).
- HPP periodik = persediaan awal + pembelian (`510`) + saldo awal bahan yang dicatat pada periode itu + Beban Bahan Baku (`502`) - persediaan akhir.
- Modal akhir = modal awal + setoran modal + laba bersih - prive (`312`). Modal awal = akun `3xx` sebelum periode + laba/rugi terkumpul.
- Neraca (2026-12-11) memakai modal akhir yang sama (`modalPer`) dan, untuk periodik, nilai persediaan dari kartu stok (`persediaanPer`), sehingga aset = utang + modal.
- Dashboard Admin masih menghitung sendiri dari jurnal; untuk UMKM periodik angkanya dapat berbeda dari halaman Laporan.

### 11.4 Admin menambah UMKM dan mengubah level (keputusan pemilik, 2026-11-26)
- **Tambah UMKM oleh Admin:** wajib jenis usaha, kategori yang sesuai, pertanyaan persediaan/produksi, kuesioner, nama usaha, dan persetujuan data pribadi. Level bawaan mengikuti rekomendasi; berbeda dari rekomendasi wajib beralasan. Penilaian `awal` tersimpan, tercatat di `log_audit` (`umkm.buat`), notifikasi `akun_aktif`. Akun memakai `INITIAL_PASSWORD`; wajib ganti hanya bila `FORCE_CHANGE_INITIAL_PASSWORD=true`.
- **Ubah level di Detail UMKM:** alasan wajib, level harus berbeda, tercatat di `log_audit` (`umkm.ubah_level`), dan UMKM diberi tahu (templat `hasil_penilaian`). Tidak membuat baris penilaian baru, jadi halaman Hasil Penilaian tetap menampilkan penilaian terakhir.

### 11.5 Tampilan HPP produk dan kata sandi (keputusan pemilik, 2026-11-26)
- Daftar Produk menampilkan estimasi HPP = resep x harga beli terakhir tiap bahan (sama dengan tombol estimasi, tanpa overhead). Tanpa resep atau ada bahan yang belum pernah dibeli: "Belum ada". Kolom Stok produk dihapus karena produksi nonaktif.
- Kotak Notifikasi Admin menyamarkan kata sandi awal; isi pesan yang tersimpan tidak diubah.

### 11.6 Cek keamanan terarah (2026-11-26)
Diperbaiki dan diuji (`KeamananTest`):
1. ID bahan (pembelian, resep) dan pelanggan (penjualan kredit) hanya diterima bila milik UMKM yang login.
2. Login dibatasi 5 percobaan per menit per email dan alamat, 20 per menit per alamat.
3. Ekstensi logo ditentukan dari isi berkas.
4. Ganti kata sandi lewat Profil wajib kata sandi lama (FR-13).

7. Status akun UMKM diperiksa di setiap permintaan (middleware `akun.aktif`, `AkunNonaktifTest`); akun nonaktif langsung dikeluarkan, termasuk sesi "Ingat saya" (BR-07).

Sebelum dipasang daring: ganti kata sandi Admin bawaan `UserSeeder` dan setel `APP_DEBUG=false`. Dependensi belum diperiksa.

## 12. Keputusan yang sudah diambil (K0)
Pengenal login tetap email; nama level L2 "Berkembang"; batas skor 4–6 / 7–9 / 10–12; pilihan d omzet dan modal dipakai; bahan baku rumpun barang = `jika_melakukan_produksi`; produksi tetap nonaktif (MVP) dan tetap level Lanjutan; Tabel 3.9 = konfigurasi v1.0; kata sandi awal dari `INITIAL_PASSWORD`; hanya rumpun barang dan jasa; UMKM lama tidak disembunyikan fitur sampai rumpun dan flag terisi. K4: omzet dan modal pada penilaian ulang terisi otomatis dari pembukuan (omzet = pendapatan akun 4xx 12 bulan; modal = modal akhir per hari penilaian), angka apa adanya bila data kurang dari 12 bulan; angka sistem direkam di `data_sistem`; salinan aplikasi `akun_aktif` tanpa kata sandi; driver WhatsApp berupa kerangka; UMKM tanpa nomor WhatsApp tetap mendapat salinan aplikasi.

2026-11-28: jenis usaha menjadi data (data awal barang/jasa), Ringkasan Kas sebagai laporan utama Dasar dengan laporan lain di "Laporan lainnya", driver WhatsApp Fonnte, wajib isi penilaian ulang selama periode berlaku (periode dibuka manual), pengingat profil setelah login, notifikasi kecil (toast) seragam di Admin dan UMKM, dan tombol "Aa" untuk memperbesar huruf.

2026-11-29: tampilan modern Navy & Soft Blue (`public/css/minect-theme/modern.css`, `auth-modern.css`), logo MINECT lama digambar ulang sebagai SVG tajam (`partials/logo.blade.php`, favicon `logo-icon.svg`), kotak cari menu di bilah atas, dan dashboard UMKM baru (salam, omzet/pengeluaran/jumlah transaksi dengan tren terhadap periode sebelumnya, kartu level, grafik aktivitas omzet vs pengeluaran, Informasi Penting) lewat `DashboardUmkmService`.

2026-11-29: Produksi diaktifkan (FR-33), migrasi `2026_11_29_000001_enable_produksi` (kolom `produksi.nilai_bahan`, `produksi.biaya_lain`, fitur `produksi` untuk semua level); keputusan K0 "produksi tetap nonaktif (MVP) dan tetap level Lanjutan" tidak berlaku lagi. Aturan jurnal produksi untuk metode periodik sebaiknya dikonfirmasi ke dosen akuntansi. Migrasi `2026_11_29_000002_add_asal_to_produk` menambah asal produk (FR-34); produk lama dengan resep menjadi `dibuat`, sisanya `layanan`; pembelian produk jadi hanya tunai (utang usaha belum ada).

2026-12-30: **Batasan sistem — aset tetap dan penyusutan.** CaLK (FR-41) melengkapi tiga komponen minimum SAK EMKM pada Level 3, tetapi MINNECT belum menghitung penyusutan aset tetap. Karena itu laporan ditulis "mengacu pada SAK EMKM", bukan "sesuai SAK EMKM".

2026-12-09: **Batasan sistem — hasil panen sendiri tidak didukung** (keputusan pemilik, pilihan 1). Stok produk hanya bertambah lewat pembelian, produksi, atau stok awal (barang yang sudah ada sebelum memakai MINECT); tidak ada jalur untuk barang hasil kebun/panen usaha sendiri karena kasusnya jarang. Bila hasil panen berasal dari kebun pribadi pemilik yang dibawa ke usaha, dapat dicatat sebagai "Stok awal" dengan nilai per unit (Dr Persediaan Produk Jadi 115 / Cr Modal Pemilik 311, setoran modal berupa barang). Pengembangan berikutnya: jalur "Hasil panen" yang mencatat persediaan sebesar biaya bertani yang sudah dikeluarkan (Dr 115 / Cr akun biaya bertani, sesuai SAK EMKM), setelah akun dikonfirmasi ke dosen akuntansi.

Ditutup 2026-12-09: nama level L3 tetap "Lanjut" (keputusan pemilik), dipakai di basis data, aplikasi, dan dokumen.

2026-12-10 (bimbingan pembimbing lapangan): fitur **pendampingan setelah penilaian ulang** (BR-16, FR-36 s.d. FR-39; migrasi `2026_12_10_000002_create_pendampingan_tables`). **Batasan sistem — manufaktur:** jenis usaha manufaktur tidak ditambahkan sebagai jenis tersendiri karena data UMKM mikro binaan sebagian besar barang dan jasa; usaha yang mengolah bahan dicatat sebagai Barang dengan pilihan "mengolah bahan" (Produksi). Manufaktur menjadi pengembangan berikutnya bila waktu tersisa. **Label:** pilihan barang/jasa kembali bernama **"Jenis usaha"** di tampilan dan pesan validasi (sempat menjadi "Jenis produk" sejak 2026-12-03); "Kategori usaha" tetap. Nama kolom dan tabel (`rumpun`, `rumpun_usaha`) tidak berubah.
