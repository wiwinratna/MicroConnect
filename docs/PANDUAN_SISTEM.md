# Panduan Sistem MINECT v1.1

Panduan ini menjelaskan isi sistem MINECT (Micro Connect), untuk siapa saja fiturnya, alur kerjanya, dan cara memakainya langkah demi langkah. Ditulis dalam bahasa Indonesia atas permintaan pemilik proyek, untuk bahan Tugas Akhir dan pegangan pengguna.

Keadaan per 28 November 2026.

---

## 1. Gambaran singkat

MINECT adalah aplikasi web pembukuan sederhana untuk UMKM mikro binaan KADIN Bengkalis. Ada dua peran:

| Peran | Siapa | Tugas utama |
|---|---|---|
| **Admin (KADIN)** | Petugas KADIN | Memverifikasi pendaftaran, menetapkan level UMKM, membuka penilaian ulang, mengatur indikator penilaian, jenis usaha, modul, dan laporan per level |
| **UMKM (pelaku usaha)** | Pemilik usaha | Mencatat transaksi harian (penjualan, pembelian, beban), melihat laporan yang dibuat otomatis, mengisi penilaian ulang tiap tahun |

Dua gagasan utama sistem ini:

1. **Level UMKM (Tier 1).** Kuesioner menghasilkan skor dan rekomendasi level: Level 1 Dasar, Level 2 Berkembang, Level 3 Lanjut. Sistem hanya **merekomendasikan**; level akhir selalu ditetapkan Admin. Level menentukan laporan apa yang tersedia. Iuran bulanan sama untuk semua level: **Rp50.000** per bulan, sesuai ketentuan KADIN.
2. **Fitur menurut jenis usaha (Tier 2).** Jenis usaha (data awal: barang dan jasa) menentukan modul yang tampil, misalnya usaha jasa tanpa persediaan tidak melihat menu bahan dan kartu stok.

UMKM cukup **menginput transaksi**. Semua laporan (ringkasan kas, laba rugi, jurnal, dan lainnya) dibuat otomatis oleh sistem.

---

## 2. Alur besar

```
 Calon UMKM                    Sistem                         Admin KADIN
 ──────────                    ──────                         ───────────
 Isi data usaha  ─────────►  Simpan pengajuan "menunggu"
 + kuesioner                  Hitung skor & rekomendasi
                              Kirim WA "terima kasih" ───►  (muncul di menu Pengajuan)
 Coba login?  ◄── "Akun masih menunggu verifikasi"
                                                            Periksa data & jawaban
                                                            Setujui / ubah level (alasan) / tolak (alasan)
                              Buat akun (sandi awal 12345678)
 Terima WA "akun aktif" ◄──── + email & kata sandi
 Login pertama:
  1. Pop up ganti kata sandi (boleh Lewati)
  2. Pengingat lengkapi Profil UMKM
 Catat transaksi harian ────►  Laporan dibuat otomatis
                                                            Awal tahun: buka periode penilaian ulang
 Login saat periode dibuka:
  wajib isi kuesioner dulu ──►  Hitung arah naik/tetap/turun ─► Tinjau, tetapkan level, catat pembinaan
 Terima notifikasi hasil  ◄────────────────────────────────── 
```

---

## 3. Panduan UMKM

### 3.1 Mendaftar sendiri

1. Buka halaman **Daftar** (`/register`).
2. **Langkah 1 – Data usaha:** nama pemilik, email, nomor WhatsApp, nama usaha, NIB (boleh kosong, 13 angka), alamat. Kolom bertanda bintang merah (*) wajib diisi.
3. Pilih **Jenis usaha** (Barang atau Jasa; keterangan singkat tampil di bawah tiap pilihan), lalu **Kategori usaha** yang muncul sesuai jenisnya.
4. Jawab pertanyaan lanjutan yang muncul:
   - Usaha **barang**: "Apakah usaha Anda mengolah bahan menjadi produk?"
   - Usaha **jasa**: "Apakah usaha Anda memiliki persediaan barang?"
5. **Langkah 2 – Kuesioner:** jawab semua pertanyaan (omzet, modal, tenaga kerja, kebiasaan pencatatan, dan pertanyaan lain yang ditambahkan Admin). Centang persetujuan data pribadi, lalu kirim.
6. Layar konfirmasi muncul **tanpa** skor dan level (skor baru terlihat setelah akun disetujui).
7. Pesan WhatsApp otomatis masuk: ucapan terima kasih dan pemberitahuan bahwa akun sedang diverifikasi.

> Selama belum disetujui, mencoba login dengan email pendaftar akan memunculkan peringatan **"akun masih menunggu verifikasi"**.

### 3.2 Setelah akun aktif

1. Pesan WhatsApp kedua masuk: akun sudah aktif, alamat login, **email**, dan **kata sandi awal** (12345678, dari pengaturan `INITIAL_PASSWORD`).
2. Login di `/umkm/login` memakai **email** dan kata sandi.
3. **Pop up 1 – Ganti kata sandi?**
   - *Ganti sekarang* → langsung ke halaman ganti kata sandi.
   - *Lewati* → muncul penjelasan: kata sandi bisa diganti kapan saja di menu **Profil UMKM**, bagian **Ubah password**.
4. **Pop up 2 – Lengkapi Profil UMKM.** Tombol *Buka Profil UMKM* membawa ke halaman profil. Di dashboard juga ada kartu **"Langkah pertama: lengkapi Profil UMKM"** sampai profil disimpan sekali.

### 3.3 Mengisi Profil UMKM

Menu **Akun & Bantuan → Profil UMKM**:

- Data akun (nama, email) dan **Ubah password** (wajib mengisi kata sandi lama).
- Data usaha: nama usaha, NIB, telepon, alamat, nomor WhatsApp, logo, warna tema.
- **Cara Mencatat Persediaan Barang** (hanya muncul bila usaha punya persediaan). Ada dua pilihan, masing-masing dengan penjelasan singkat:

  **1. Kapan stok dihitung?**
  | Pilihan | Artinya |
  |---|---|
  | Periodik | Stok dihitung di akhir bulan (stock opname). Cocok untuk barang banyak dan kecil-kecil, mis. warung sembako |
  | Perpetual | Stok bertambah/berkurang otomatis setiap pembelian dan penjualan; stok selalu terlihat |

  **2. Bagaimana harga modal barang dihitung?**
  | Pilihan | Artinya |
  |---|---|
  | Rata-rata (Average) – *disarankan* | Harga modal = rata-rata semua pembelian. Paling mudah |
  | FIFO | Barang yang lebih dulu dibeli dianggap lebih dulu terjual. Cocok untuk barang yang bisa kedaluwarsa |
  | LIFO | Barang yang terakhir dibeli dianggap lebih dulu terjual. Jarang dipakai, tidak dianjurkan standar akuntansi Indonesia |

  Bila ragu, pakai **Periodik** dan **Rata-rata**; bisa diubah lagi nanti.

Klik **Simpan**. Notifikasi kecil "Profil berhasil diperbarui" muncul di pojok kanan atas, dan pengingat profil berhenti muncul.

### 3.3a Dashboard

Angka terpenting langsung terlihat di dashboard, tanpa perlu membuka menu Laporan:

- kalimat ringkas, misalnya "Pada periode ini usaha Anda untung Rp1.250.000";
- **Pemasukan**: uang yang masuk ke kas (beserta jumlah penjualan);
- **Pengeluaran**: pembelian dan beban yang dibayar dari kas;
- **Laba/Rugi**: pendapatan dikurangi semua biaya, angkanya sama dengan laporan Laba Rugi;
- **Sisa kas**: uang tunai yang tercatat pada akhir periode.

Tiap angka diberi panah naik/turun dibanding periode sebelumnya. Level UMKM tampil sebagai label di bawah salam. Di bawahnya ada grafik **Ringkasan Aktivitas** (pemasukan vs pengeluaran per hari) dan kotak **Informasi Penting**. Rentang tanggal bisa diganti di kanan atas.

### 3.4 Mencatat transaksi harian

Menu yang tampil menyesuaikan level dan jenis usaha.

| Menu | Kegunaan |
|---|---|
| Master Data → Bahan | Daftar bahan/barang dagangan (usaha yang mengolah bahan atau jasa yang punya stok) |
| Master Data → Produk / Daftar Layanan Jasa | Daftar barang jual atau layanan; namanya menjadi "Daftar Layanan Jasa" untuk usaha jasa. Setiap produk punya **asal**: dibuat sendiri, dibeli jadi, atau layanan (lihat 3.4b) |
| Master Data → Data Pelanggan | Pelanggan untuk penjualan kredit |
| Transaksi → Pembelian | Catat pembelian bahan/barang (uang keluar) |
| Transaksi → Produksi | Hanya untuk usaha yang mengolah bahan: catat hasil produksi, bahan berkurang sesuai resep dan stok produk jadi bertambah (lihat 3.4a) |
| Transaksi → Penjualan / Kas, Kasir | Catat penjualan (uang masuk) |
| Transaksi → Piutang Pelanggan | Penjualan belum lunas (Level 2 ke atas) |
| Keuangan → Beban Operasional | Catat pengeluaran: listrik, sewa, gaji, dan lain-lain (uang keluar) |
| Keuangan → Iuran Bulanan | Bayar iuran aplikasi Rp50.000 per bulan |

Setiap simpan, hapus, atau gagal akan memunculkan **notifikasi kecil** (hijau = berhasil, merah = gagal, kuning = peringatan). Bila ada isian yang salah, notifikasi merah menyebut kesalahan pertamanya.

### 3.4a Produksi (usaha yang mengolah bahan)

1. Pastikan setiap produk punya **resep bahan** (menu Produk), misalnya 1 bungkus keripik = 0,5 kg singkong + 0,15 liter minyak + 1 kemasan.
2. Buka **Transaksi → Produksi → Catat Produksi**. Pilih produk dan jumlah hasilnya; di kanan langsung terlihat bahan yang akan terpakai.
3. Isi **biaya lain** bila ada (upah, gas, listrik). Biaya ini dibayar tunai dan ikut menjadi harga pokok produk.
4. Simpan. Stok bahan berkurang, stok produk jadi bertambah, dan harga pokok per produk tercatat (nilai bahan sesuai metode FIFO/LIFO/Average ditambah biaya lain).
5. Saat produk dijual lewat Penjualan/Kasir, **stok produk jadi** yang berkurang. Kalau stok produk kurang, penjualan ditolak dengan pesan untuk mencatat produksi dulu.
6. Produksi yang salah bisa **dibatalkan** selama hasilnya belum terjual.

Jurnal otomatis: Persediaan Produk Jadi (115) di debit; Persediaan Bahan (114) dan Kas (biaya lain) di kredit. Daftar Produk menampilkan kolom **Stok**.

### 3.4b Produk campuran: dibuat sendiri, dibeli jadi, dan layanan

Satu usaha boleh menjual produk buatan sendiri sekaligus barang yang dibeli jadi. Saat menambah atau mengubah produk, pilih **Asal produk**:

| Asal | Stok bertambah lewat | Saat dijual |
|---|---|---|
| Dibuat sendiri / pakai bahan (ada resep) | Menu Produksi (usaha yang mengolah bahan) | Stok produk berkurang; usaha yang tidak mengolah bahan: bahan langsung berkurang sesuai resep |
| Dibeli jadi, lalu dijual lagi | Tombol **Stok** di daftar produk → **Tambah stok** | Stok produk berkurang |
| Layanan atau tanpa stok | Tidak memakai stok | Langsung terjual |

**Tambah stok** (halaman Stok produk):
- **Beli produk jadi (bayar tunai)**: isi jumlah dan harga beli per unit. Uang kas berkurang; jurnal Persediaan Produk Jadi (115) di debit, Kas di kredit.
- **Stok awal**: barang yang sudah ada sebelum memakai MINECT; jurnal Persediaan Produk Jadi (115) di debit, Modal Pemilik (311) di kredit. Produk buatan sendiri juga bisa diberi stok awal.
- Riwayat stok (produksi, pembelian, stok awal, penjualan) tampil di halaman yang sama. Penambahan yang salah bisa dibatalkan selama barangnya belum terjual.

Asal produk tidak bisa diganti selama masih ada stok produk itu.

### 3.5 Melihat laporan

Menu **Akuntansi & Laporan → Laporan Keuangan**. Pilih bulan, lalu **Terapkan**.

- Tab pertama selalu **Ringkasan Uang Masuk & Keluar**:
  - kalimat sederhana, mis. "Bulan ini usaha Anda untung Rp1.250.000";
  - kartu **Uang masuk**, **Uang keluar**, **Sisa uang (kas) akhir bulan**, **Laba/Rugi**;
  - daftar "Dari mana uang masuk?" dan "Untuk apa uang keluar?".
- Laporan per level (bawaan, dapat diubah Admin):

  | Laporan | Dasar | Berkembang | Lanjut |
  |---|:-:|:-:|:-:|
  | Ringkasan Uang Masuk & Keluar | ✓ (utama) | ✓ | ✓ |
  | Jurnal Umum | di menu "Lainnya" | ✓ | ✓ |
  | Laporan Pembelian, Laporan Penjualan | di menu "Lainnya" | di menu "Lainnya" | di menu "Lainnya" |
  | Buku Besar, Laba Rugi | | ✓ | ✓ |
  | Rekap Mutasi Stok, Kartu Stok | | di menu "Persediaan Barang" | di menu "Persediaan Barang" |
  | Laporan Piutang | | di menu "Lainnya" | di menu "Lainnya" |
  | Perubahan Modal, Neraca, Arus Kas, CaLK | | | ✓ |

- Tab laporan berupa tulisan biasa; laporan yang sedang dibuka diberi latar biru muda.
- **CaLK** (Catatan atas Laporan Keuangan) berisi data umum usaha, kebijakan akuntansi, penjelasan tiap pos (misalnya piutang per pelanggan dan persediaan per barang), dan **Catatan Tambahan** yang bisa diisi UMKM untuk tiap bulan. Nomor catatannya tertulis di Neraca dan Laba Rugi.
- **Persediaan Barang ▾** (hanya untuk usaha yang memakai persediaan) berisi Rekap Mutasi Stok dan tautan Kartu Stok.
- **Lainnya ▾** berisi laporan yang tidak perlu langsung tampil. Untuk **Level Dasar**: Jurnal Umum, Laporan Pembelian, Laporan Penjualan. Untuk **Berkembang** dan **Lanjut** (keputusan pemilik 2026-12-10): Laporan Pembelian, Laporan Penjualan, Laporan Piutang, supaya semua tab muat dalam satu baris. Isinya mengikuti pengaturan Admin di Laporan per Level.
- Tombol PDF/Excel tersedia pada laporan yang mendukung ekspor.

### 3.6 Penilaian ulang tahunan

- Saat Admin membuka periode penilaian ulang (awal tahun), UMKM mendapat notifikasi.
- Selama periode dibuka, **setiap kali membuka menu lain, UMKM diarahkan ke kuesioner** sampai kuesioner dikirim. Menu Hasil Penilaian, Notifikasi, ganti kata sandi, dan keluar tetap bisa dibuka.
- Jawaban terisi otomatis dan **boleh diubah**:
  - **omzet** = total penjualan 12 bulan terakhir dari pembukuan,
  - **modal** = modal menurut pembukuan,
  - tenaga kerja dan kebiasaan pencatatan dari jawaban terakhir.
- Setelah dikirim, level **tidak langsung berubah**. Admin meninjau dulu, lalu hasilnya dikirim lewat notifikasi dan bisa dilihat di **Hasil Penilaian** (skor tiap indikator, total, rekomendasi, level akhir, dan alasan bila berbeda).
- UMKM yang baru disetujui di tengah periode tidak diminta mengisi lagi.
- Bila levelnya turun atau stagnan, KADIN bisa menawarkan **pendampingan** (misalnya promosi media sosial, caption, poster, live jualan, kemasan, literasi keuangan, literasi teknologi). Pemberitahuan hasil penilaian (WhatsApp dan menu Notifikasi) menyebut periode penilaian dan daftar pendampingan yang ditawarkan. Tawaran dijawab di **Hasil Penilaian**: centang yang ingin diikuti lalu tekan **Ikuti yang dipilih**, atau tekan **Tidak perlu**. Jawaban hanya bisa dikirim sekali. Pertanyaan soal pendampingan diajukan lewat **tiket**.

### 3.7 Lain-lain

- **Notifikasi:** salinan pesan dari sistem (pendaftaran, akun aktif tanpa kata sandi, periode dibuka, hasil penilaian).
- **Pengaduan & Konsultasi:** tiket pertanyaan ke Admin.
- **Kotak "Cari fitur atau informasi"** di bilah atas: ketik nama menu (mis. "iuran"), lalu Enter untuk membuka halamannya. Tombol `/` langsung menaruh kursor di kotak cari.
- **Tombol "Aa"** di bilah atas: memperbesar huruf seluruh halaman; tekan lagi untuk mengembalikan. Pilihan diingat di peramban itu.

---

## 4. Panduan Admin KADIN

Login di `/admin/login`.

### 4.1 Dashboard

Ringkasan UMKM binaan. Sejak Januari, bila periode penilaian ulang tahun berjalan belum dibuka, muncul kotak kuning **"Periode penilaian ulang <tahun> belum dibuka"** dengan tombol **Buka Periode**.

### 4.2 Pendaftaran & Penilaian

| Menu | Kegunaan |
|---|---|
| **Pengajuan** | Daftar pendaftaran berstatus menunggu (angka merah = jumlah yang menunggu). Buka detail untuk melihat data usaha, jawaban, skor tiap indikator, total, dan rekomendasi level. Pilih: **Setujui** (level = rekomendasi), **setujui dengan level berbeda** (alasan wajib, terlihat oleh UMKM), atau **Tolak** (alasan wajib). Persetujuan membuat akun dan mengirim WA akun aktif |
| **Periode Penilaian** | Buka periode penilaian ulang (nama, tanggal mulai, tanggal selesai). Hanya satu periode boleh dibuka. Semua UMKM aktif mendapat notifikasi. Tutup periode bila sudah selesai |
| **Tinjau Penilaian** | Daftar penilaian ulang yang menunggu. Lihat jawaban, angka pembukuan sistem, arah **naik/tetap/turun**. Tetapkan level akhir (alasan wajib bila berbeda dari rekomendasi) dan isi **catatan / tindak lanjut pembinaan**, misalnya untuk UMKM yang levelnya tetap tetapi perlu dibina. Kartu **Rekomendasi pendampingan** menunjukkan tingkat kebutuhan (Tidak perlu, Ringan, Sedang, Berat) beserta rincian poinnya; opsi saran sistem sudah dicentang dan boleh diubah sebelum disimpan. Setelah disimpan, tombol **Kirim hasil lewat WA** membuka WhatsApp Anda dengan pesan hasil (periode, level, pendampingan) sudah terisi |
| **Pendampingan** | Satu baris untuk tiap UMKM pada satu periode penilaian (angka merah = jumlah UMKM yang masih meminta). Tab **Diminta**, **Menunggu jawaban**, **Selesai**, dan **Tidak ikut**. Saring per opsi untuk mengelompokkan UMKM dengan kebutuhan sama. Tombol **Detail** menampilkan rincian poin dan tiap opsi; tekan **Tandai selesai** setelah pendampingan dilakukan. Tab **Opsi Pendampingan** untuk menambah, mengubah, atau menonaktifkan opsi |
| **Indikator Penilaian** | Tambah atau ubah pertanyaan kuesioner, pilihan jawaban, dan **skor** tiap pilihan; atur **batas skor tiap level** (harus bersambung dan mencakup seluruh rentang skor). Pertanyaan baru tersimpan nonaktif sampai diaktifkan. Pertanyaan yang pernah dijawab tidak bisa dihapus, hanya dinonaktifkan |

### 4.3 Data UMKM

| Menu | Kegunaan |
|---|---|
| **Daftar UMKM** | Semua UMKM. **Tambah UMKM**: Admin bisa mendaftarkan UMKM sendiri (data usaha, jenis, kategori, kuesioner, level; berbeda dari rekomendasi wajib beralasan). Detail UMKM: ubah level (alasan wajib), lengkapi jenis usaha/persediaan/produksi UMKM lama, aktif/nonaktifkan akun, lihat laporan UMKM |
| **Kategori Usaha** | Tambah/ubah kategori (mis. Pertanian, Jasa boga) dan jenis usaha tempatnya muncul (satu jenis atau semua jenis). Tidak bisa dihapus, hanya dinonaktifkan |
| **Manajemen Modul** | Tiga tab, lihat 4.4 |

### 4.4 Manajemen Modul

**Tab Jenis Usaha**
- Data awal: **Barang** dan **Jasa**.
- Tiap jenis punya pengaturan **Data persediaan** dan **Data produksi**:
  - *Selalu ya* — otomatis dianggap punya (mis. usaha barang pasti punya persediaan);
  - *Ditanyakan ke UMKM* — muncul pertanyaan Ya/Tidak di formulir pendaftaran;
  - *Selalu tidak* — otomatis dianggap tidak punya.
- **Tambah jenis usaha** (mis. kelak Manufaktur): isi nama, keterangan, pengaturan persediaan/produksi, dan pilih jenis yang aturan modulnya disalin. Setelah itu sesuaikan di tab Aturan Modul, lalu tambahkan kategorinya di menu Kategori Usaha.
- Jenis usaha tidak bisa dihapus, hanya dinonaktifkan; minimal satu jenis harus aktif. UMKM yang sudah memakai jenis yang dinonaktifkan tidak berubah.

**Tab Aturan Modul**
- Satu kolom per jenis usaha. Untuk tiap modul (bahan baku, kartu stok, metode persediaan, produksi, produk, pembelian, penjualan, beban, laporan) pilih:
  *Selalu ditampilkan*, *Jika memiliki persediaan*, *Jika melakukan produksi*, *Tidak ditampilkan*, atau *Sesuai level*.
- **Label khusus** mengganti nama menu, mis. "Daftar Layanan Jasa" untuk produk usaha jasa.
- Menyembunyikan modul tidak menghapus data, dan alamat halamannya juga ditolak di server.

**Tab Laporan per Level**
- Untuk tiap laporan dan level: pilih **Tampil langsung**, **Di dalam menu** (masuk ke menu Laporan Keuangan, Laporan Transaksi, atau Persediaan Barang), atau **Tidak tersedia**.
- Perubahan langsung berlaku di halaman Laporan dan ekspor UMKM. Semua perubahan tercatat di log audit.

### 4.5 Keuangan dan komunikasi

| Menu | Kegunaan |
|---|---|
| Iuran Periode | Membuat tagihan iuran bulanan dan mengonfirmasi pembayaran. Setiap tagihan baru otomatis dikabarkan ke UMKM. Di halaman monitoring, tombol **Kirim pengingat ke yang belum bayar** mengingatkan semua UMKM yang belum lunas; tombol **WA** di tiap baris membuka WhatsApp Anda dengan teks pengingat terisi |
| Kotak Notifikasi | Semua pesan sistem beserta status kirim WhatsApp (terkirim/gagal dan alasannya). Kata sandi awal disamarkan |
| Ticketing UMKM | Menjawab pengaduan dan konsultasi UMKM |

---

## 5. Notifikasi WhatsApp

| Kejadian | Isi pesan (ringkas) |
|---|---|
| Pendaftaran terkirim | Terima kasih sudah mendaftar; sedang diverifikasi Admin KADIN; akan dikabari setelah aktif |
| Akun disetujui | Akun sudah aktif; alamat login; email; kata sandi awal; saran ganti kata sandi lewat Profil UMKM |
| Pengajuan ditolak | Alasan penolakan; boleh mendaftar ulang |
| Periode penilaian dibuka | Tanggal periode; silakan isi lewat menu Penilaian |
| Hasil penilaian | Periode penilaian, level akhir, alasan bila berbeda dari rekomendasi, tindak lanjut pembinaan, dan daftar pendampingan yang ditawarkan beserta alamat masuk untuk menjawabnya |
| Tagihan iuran terbit | Bulan, nominal, jatuh tempo, dan cara bayar di menu Iuran Bulanan. Dikirim otomatis saat tagihan dibuat (oleh Admin atau jadwal tanggal 1), tidak saat UMKM sekadar membuka halaman iuran |
| Pengingat iuran | Bulan, nominal, jatuh tempo (ditambah "sudah lewat jatuh tempo" bila lewat), cara bayar. Dikirim hanya saat Admin menekan tombol pengingat, dan hanya ke tagihan yang belum lunas |

WhatsApp hanya untuk pemberitahuan, bukan untuk obrolan. Konsultasi dan pertanyaan lanjutan lewat menu tiket.

Kirim ke banyak nomor sekaligus (misalnya tombol pengingat iuran) hanya keluar ke WhatsApp bila gateway Fonnte aktif. Tanpa gateway, Admin mengirim lewat tombol **WA** di tiap baris; satu klik membuka satu percakapan.

Setiap pesan juga disimpan sebagai salinan di menu Notifikasi aplikasi (salinan aplikasi tidak memuat kata sandi). Gagal kirim WhatsApp tidak pernah menghambat proses.

**Cara mengaktifkan pengiriman WhatsApp sungguhan (Fonnte):**

1. Daftar di Fonnte dan hubungkan nomor WhatsApp pengirim, lalu salin token dari dasbor Fonnte.
2. Di berkas `.env` isi:
   ```
   NOTIF_DRIVER=whatsapp
   FONNTE_TOKEN=<token dari Fonnte>
   ```
3. Jalankan `php artisan config:clear`.

Bila `NOTIF_DRIVER=simulasi` (bawaan), pesan hanya dicatat di menu Notifikasi dan tidak dikirim keluar.

---

## 6. Aturan bisnis penting

- Hanya Admin yang menetapkan level; sistem hanya merekomendasikan; level tidak pernah berubah otomatis.
- Level akhir berbeda dari rekomendasi → alasan wajib dan terlihat oleh UMKM.
- Akun dan data UMKM baru dibuat saat Admin menyetujui pengajuan.
- Login hanya untuk akun aktif, memakai email.
- Kata sandi awal seragam (`INITIAL_PASSWORD`, saat ini 12345678); mengganti tidak wajib. Aturan wajib ganti bisa dihidupkan dengan `FORCE_CHANGE_INITIAL_PASSWORD=true`.
- Skor dan batas level disimpan di basis data dan dapat diubah Admin.
- Indikator, kategori, dan jenis usaha yang sudah dipakai hanya bisa dinonaktifkan.
- Perubahan level tidak menghapus data transaksi lama.
- Pendampingan hanya ditawarkan: sistem menghitung tingkat kebutuhan dengan aturan berpoin, Admin boleh mengubah tawaran, UMKM memilih sendiri satu kali, dan level tidak terpengaruh.
- Iuran bulanan Rp50.000 untuk semua level (ketentuan KADIN); tagihan yang sudah terbit tidak berubah.

---

## 7. Untuk pengembang

| Hal | Keterangan |
|---|---|
| Teknologi | Laravel 12, PHP 8.2, MySQL (XAMPP), Bootstrap/AdminKit, SweetAlert2, Lucide |
| Dokumen | `docs/PRD.md`, `docs/SRS.md` (kebutuhan FR-01..FR-32, aturan BR-01..BR-15), `docs/AKUN_UJI.md` |
| Pengaturan `.env` | `INITIAL_PASSWORD`, `FORCE_CHANGE_INITIAL_PASSWORD`, `NOTIF_DRIVER`, `FONNTE_TOKEN`, `BULAN_PENGINGAT_PENILAIAN` (bawaan 1 = Januari) |
| Migrasi baru (28-11-2026) | `create_rumpun_usaha_table`, `add_ringkasan_kas_to_level_fitur`, `add_profil_dikonfirmasi_pada_to_umkm`, `set_flat_iuran_bulanan`; semuanya bisa di-*rollback* |
| Tes | `php artisan test` (basis data `minnect_test`) |
| Data demo | `php artisan db:seed --class="Database\Seeders\Demo\DemoSeeder"` dan `...\AkunUji\AkunUjiSeeder` |
