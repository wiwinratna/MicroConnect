<?php

namespace Database\Seeders\Demo;

use App\Http\Controllers\BahanBakuController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\Umkm\BebanController;
use App\Http\Controllers\Umkm\JurnalController;
use App\Http\Controllers\Umkm\PiutangController;
use App\Models\BahanBaku;
use App\Models\Pelanggan;
use App\Models\Produk;
use App\Models\Umkm;
use App\Services\PenjualanService;
use App\Services\ProdukStokService;
use App\Services\ProduksiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Mengisi transaksi contoh lewat controller dan service aplikasi, sehingga stok dan
 * jurnalnya sama dengan input manual. Jam dibuat berurutan agar kode transaksi unik.
 */
class PembuatTransaksi
{
    private int $detik = 0;

    /** @param int $jam jam transaksi; pakai jam lain bila kode berbasis waktu bisa bentrok */
    public function __construct(private int $jam = 8)
    {
    }

    /** @param Carbon[] $bulan awal tiap bulan, urut dari yang terlama */
    public function isi(Umkm $umkm, array $data, array $bulan, Carbon $hariIni): void
    {
        auth()->setUser($umkm->user);

        $awal = $bulan[0];
        $this->pada($awal);
        $this->panggil(JurnalController::class, 'store', [
            'tanggal'    => $awal->toDateString(),
            'keterangan' => 'Setoran modal awal',
            'kode_akun'  => ['111', '311'],
            'debit'      => [$data['modal'], 0],
            'kredit'     => [0, $data['modal']],
        ]);

        $bahan  = $this->buatBahan($umkm, $data['bahan']);
        $produk = $this->buatProduk($umkm, $data['produk'], $bahan);
        $dagang = $data['dagang'] ?? [];
        $produk += $this->buatDagang($umkm, $dagang, $awal);

        foreach ($bulan as $i => $b) {
            $tanggal = fn (int $hari) => $b->copy()->day($hari)->min($hariIni);

            if ($data['bahan']) {
                $this->pada($tanggal(3));
                $this->panggil(PembelianController::class, 'store', [
                    'tanggal'    => $tanggal(3)->toDateString(),
                    'supplier'   => 'Pemasok Contoh',
                    'bahan_id'   => array_values($bahan),
                    'qty'        => array_column($data['bahan'], 3),
                    'harga_beli' => array_column($data['bahan'], 2),
                ]);
            }

            // Goods bought ready-made are restocked through Produk > Stok (Dr 115 / Cr 111).
            foreach ($dagang as $nama => [, , $harga, $beli]) {
                $this->pada($tanggal(3));
                app(ProdukStokService::class)->tambah($umkm, Produk::findOrFail($produk[$nama]), 'beli',
                    $tanggal(3)->toDateString(), $beli, $harga, 'Pemasok Contoh');
            }

            // Producing UMKM (2026-11-29) make their goods first; sales then use finished goods.
            if ($umkm->pakaiProduksi()) {
                $this->produksi($umkm, $data, $produk, $tanggal(3), $i === array_key_last($bulan));
            }

            foreach ($data['jual'] as [$hari, $nama, $jumlah]) {
                $this->jual($umkm, $this->item($produk, $nama, $jumlah), $tanggal($hari));
            }

            if (isset($data['kredit']) && $i === array_key_last($bulan)) {
                $this->jualKredit($umkm, $data['kredit'], $produk, $tanggal(20));
            }

            foreach ($data['beban'] as [$kode, $keterangan, $nominal]) {
                $this->pada($tanggal(25));
                $this->panggil(BebanController::class, 'store', [
                    'tanggal' => $tanggal(25)->toDateString(), 'kode_beban' => $kode,
                    'nominal' => $nominal, 'keterangan' => $keterangan,
                ]);
            }
        }
    }

    /** @return array<string,int> nama => id */
    private function buatBahan(Umkm $umkm, array $daftar): array
    {
        $hasil = [];

        foreach ($daftar as $nama => [$satuan, $stokAwal, $harga]) {
            $this->detik++;
            // Kode bawaan aplikasi diambil dari baris terbaru; jam di sini mundur, jadi
            // pada database yang sudah berisi data kodenya bisa bentrok. Pakai kode terbesar.
            $nomor = (int) substr((string) BahanBaku::max('kode_bahan'), -5) + 1;
            $this->panggil(BahanBakuController::class, 'store', [
                'kode_bahan' => 'BB' . str_pad((string) $nomor, 5, '0', STR_PAD_LEFT),
                'nama_bahan' => $nama, 'satuan' => $satuan,
                'stok_awal'  => $stokAwal, 'harga_unit_awal' => $harga,
            ]);
            $hasil[$nama] = BahanBaku::where('umkm_id', $umkm->id)->where('nama_bahan', $nama)->firstOrFail()->id;
            Carbon::setTestNow(Carbon::now()->addSecond());
        }

        return $hasil;
    }

    /** @return array<string,int> nama => id */
    private function buatProduk(Umkm $umkm, array $daftar, array $bahan): array
    {
        $hasil = [];

        foreach ($daftar as $nama => [$harga, $komposisi, $satuan]) {
            $this->panggil(ProdukController::class, 'store', [
                'nama_produk'   => $nama,
                'satuan_produk' => $satuan,
                'harga_jual'    => $harga,
                'bahan_id'    => array_map(fn ($n) => $bahan[$n], array_keys($komposisi)),
                'qty'         => array_values($komposisi),
            ]);
            $hasil[$nama] = Produk::where('umkm_id', $umkm->id)->where('nama_produk', $nama)->firstOrFail()->id;
        }

        return $hasil;
    }

    /**
     * Goods bought ready-made: product with origin "dibeli" plus its opening stock
     * (Dr 115 / Cr 311), the same as Produk > Stok > Stok awal.
     *
     * @return array<string,int> nama => id
     */
    private function buatDagang(Umkm $umkm, array $daftar, Carbon $awal): array
    {
        $hasil = [];

        foreach ($daftar as $nama => [$satuan, $stokAwal, $harga, , $hargaJual]) {
            $this->panggil(ProdukController::class, 'store', [
                'nama_produk' => $nama, 'satuan_produk' => $satuan,
                'harga_jual'  => $hargaJual, 'asal' => 'dibeli',
            ]);
            $p = Produk::where('umkm_id', $umkm->id)->where('nama_produk', $nama)->firstOrFail();
            app(ProdukStokService::class)->tambah($umkm, $p, 'stok_awal', $awal->toDateString(), $stokAwal, $harga);
            $hasil[$nama] = $p->id;
        }

        return $hasil;
    }

    /** Sale lines for one product name, or several names sold together (part + service). */
    private function item(array $produk, string|array $nama, int $jumlah): array
    {
        return array_map(fn ($n) => ['produk_id' => $produk[$n], 'qty' => $jumlah], (array) $nama);
    }

    /** One production per month for everything sold that month (cash and credit). */
    private function produksi(Umkm $umkm, array $data, array $produk, Carbon $tanggal, bool $adaKredit): void
    {
        $jumlah = [];
        foreach ($data['jual'] as [, $nama, $qty]) {
            foreach ((array) $nama as $n) {
                $jumlah[$n] = ($jumlah[$n] ?? 0) + $qty;
            }
        }
        if ($adaKredit && isset($data['kredit'])) {
            foreach ((array) $data['kredit']['produk'] as $n) {
                $jumlah[$n] = ($jumlah[$n] ?? 0) + $data['kredit']['jumlah'];
            }
        }

        $this->pada($tanggal);
        app(ProduksiService::class)->catat(
            $umkm,
            $tanggal->toDateString(),
            array_map(fn ($nama) => ['produk_id' => $produk[$nama], 'qty' => $jumlah[$nama]], array_keys($jumlah)),
            0,
            'Produksi contoh'
        );
    }

    private function jual(Umkm $umkm, array $items, Carbon $tanggal): void
    {
        $this->pada($tanggal);
        app(PenjualanService::class)->prosesTransaksi($umkm, $items, $tanggal->toDateString(), 'tunai');
    }

    private function jualKredit(Umkm $umkm, array $kredit, array $produk, Carbon $tanggal): void
    {
        $this->pada($tanggal);
        $this->panggil(PiutangController::class, 'storePelanggan', ['nama_pelanggan' => $kredit['pelanggan']]);
        $pelanggan = Pelanggan::where('umkm_id', $umkm->id)->where('nama_pelanggan', $kredit['pelanggan'])->firstOrFail();

        app(PenjualanService::class)->prosesTransaksi(
            $umkm,
            $this->item($produk, $kredit['produk'], $kredit['jumlah']),
            $tanggal->toDateString(), 'piutang', $pelanggan->id,
            $tanggal->copy()->addDays(14)->toDateString(), $kredit['pelanggan']
        );
    }

    /** Setel jam aplikasi ke tanggal transaksi, maju satu detik tiap transaksi. */
    private function pada(Carbon $tanggal): void
    {
        Carbon::setTestNow($tanggal->copy()->setTime($this->jam, 0)->addSeconds(++$this->detik));
    }

    private function panggil(string $controller, string $aksi, array $data): void
    {
        $request = Request::create('/demo', 'POST', $data);
        app()->instance('request', $request);

        $respons = app($controller)->{$aksi}($request);

        // Controller mengembalikan back()->withErrors() bila gagal; jangan dilewatkan diam-diam.
        $galat = method_exists($respons, 'getSession') ? $respons->getSession()?->get('errors') : null;
        if ($galat) {
            throw new RuntimeException("{$controller}@{$aksi}: " . $galat->first());
        }
    }
}
