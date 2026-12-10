<?php

namespace Database\Seeders\Demo;

use App\Http\Controllers\PembelianController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\Umkm\BebanController;
use App\Http\Controllers\Umkm\PiutangController;
use App\Models\BahanBaku;
use App\Models\Pelanggan;
use App\Models\Piutang;
use App\Models\Produk;
use App\Models\Umkm;
use App\Models\User;
use App\Services\PenjualanService;
use App\Services\ProduksiService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Adds 30 transactions plus customers (and a few products) to each of the six dummy UMKM,
 * through the app's own controllers and services so stock and journals match manual input.
 * Not in DatabaseSeeder. Skips a UMKM whose new customers already exist, so rerunning is safe.
 *
 * Run: php artisan db:seed --class="Database\Seeders\Demo\TambahTransaksiSeeder"
 * Sale codes are PJ-<date><hour><minute><second>; pick a free hour with DEMO_JAM (default 11).
 */
class TambahTransaksiSeeder extends Seeder
{
    private const TAHUN = 2026;

    private int $jam;
    private int $detik = 0;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data dummy tidak boleh diisi di lingkungan produksi.');
        }

        // Dummy notifications and receivable emails must not leave the machine.
        config(['mail.default' => 'array', 'minect.notif_driver' => 'simulasi']);
        $this->jam = (int) (getenv('DEMO_JAM') ?: 11);

        $tanpaProteksi = Model::isUnguarded();
        Model::reguard();

        try {
            foreach (DataTambahTransaksi::semua() as $email => $data) {
                $this->satuUmkm($email, $data);
            }
        } finally {
            Carbon::setTestNow();
            auth()->forgetUser();
            Model::unguard($tanpaProteksi);
        }
    }

    private function satuUmkm(string $email, array $data): void
    {
        $umkm = User::where('email', $email)->first()?->umkm;
        if (!$umkm) {
            $this->command?->warn("Dilewati (akun tidak ada): {$email}");
            return;
        }
        if (Pelanggan::where('umkm_id', $umkm->id)->where('nama_pelanggan', $data['pelanggan'][0])->exists()) {
            $this->command?->warn("Dilewati (sudah pernah ditambah): {$umkm->nama_usaha}");
            return;
        }

        $tx = $data['tx'];
        if (count($tx) !== 30) {
            throw new RuntimeException("{$umkm->nama_usaha}: jumlah transaksi " . count($tx) . ', harus 30.');
        }
        usort($tx, fn ($a, $b) => strcmp($a[1], $b[1])); // stable: same-day rows keep their order

        DB::transaction(function () use ($umkm, $data, $tx) {
            auth()->setUser($umkm->user);
            $this->pada('10-01');

            foreach ($data['pelanggan'] as $nama) {
                $this->panggil(PiutangController::class, 'storePelanggan', [
                    'nama_pelanggan' => $nama, 'alamat' => 'Bengkalis',
                ]);
            }
            foreach ($data['produkBaru'] as [$nama, $satuan, $harga, $asal]) {
                $this->panggil(ProdukController::class, 'store', [
                    'nama_produk' => $nama, 'satuan_produk' => $satuan, 'harga_jual' => $harga, 'asal' => $asal,
                ]);
            }

            $kredit = [];
            foreach ($tx as $baris) {
                $this->pada($baris[1]);
                $tanggal = $this->tanggal($baris[1]);
                match ($baris[0]) {
                    'beli'     => $this->beli($umkm, $tanggal, $baris[2], $baris[3]),
                    'produksi' => app(ProduksiService::class)->catat($umkm, $tanggal, $this->item($umkm, $baris[2]), $baris[3], 'Produksi rutin'),
                    'jual'     => app(PenjualanService::class)->prosesTransaksi($umkm, $this->item($umkm, $baris[2]), $tanggal, 'tunai', null, null, $baris[3]),
                    'kredit'   => $kredit[] = $this->jualKredit($umkm, $tanggal, $baris[2], $baris[3]),
                    'bayar'    => $this->bayar($kredit[$baris[2]], $tanggal, $baris[3]),
                    'beban'    => $this->panggil(BebanController::class, 'store', [
                        'tanggal' => $tanggal, 'kode_beban' => $baris[2], 'keterangan' => $baris[3], 'nominal' => $baris[4],
                    ]),
                };
            }
        });

        Carbon::setTestNow();
        $this->command?->info("Ditambah 30 transaksi: {$umkm->nama_usaha}");
    }

    private function beli(Umkm $umkm, string $tanggal, array $isi, string $pemasok): void
    {
        $data = ['tanggal' => $tanggal, 'supplier' => $pemasok, 'nomor_nota' => 'NOTA-' . str_replace('-', '', $tanggal),
            'bahan_id' => [], 'produk_id' => [], 'qty' => [], 'harga_beli' => []];

        foreach ($isi['b'] ?? [] as $nama => [$qty, $harga]) {
            $data['bahan_id'][] = BahanBaku::where('umkm_id', $umkm->id)->where('nama_bahan', $nama)->firstOrFail()->id;
            $data['produk_id'][] = null;
            $data['qty'][] = $qty;
            $data['harga_beli'][] = $harga;
        }
        foreach ($isi['p'] ?? [] as $nama => [$qty, $harga]) {
            $data['bahan_id'][] = null;
            $data['produk_id'][] = $this->produkId($umkm, $nama);
            $data['qty'][] = $qty;
            $data['harga_beli'][] = $harga;
        }

        $this->panggil(PembelianController::class, 'store', $data);
    }

    private function jualKredit(Umkm $umkm, string $tanggal, array $isi, string $namaPelanggan): Piutang
    {
        $pelanggan = Pelanggan::where('umkm_id', $umkm->id)->where('nama_pelanggan', $namaPelanggan)->firstOrFail();
        $jatuhTempo = Carbon::parse($tanggal)->addDays(14)->toDateString();
        app(PenjualanService::class)->prosesTransaksi(
            $umkm, $this->item($umkm, $isi), $tanggal, 'piutang', $pelanggan->id, $jatuhTempo, $namaPelanggan
        );

        return Piutang::where('umkm_id', $umkm->id)->orderByDesc('id')->firstOrFail();
    }

    /** Pays a receivable through the app's payment action; null amount pays it off. */
    private function bayar(Piutang $piutang, string $tanggal, ?int $jumlah): void
    {
        $piutang->refresh();
        $data = ['tanggal_bayar' => $tanggal, 'jumlah_bayar' => $jumlah ?? (float) $piutang->sisa,
            'metode_bayar' => 'Tunai', 'catatan' => $jumlah ? 'Cicilan pertama' : 'Pelunasan'];
        if ($jumlah) {
            $data['jatuh_tempo_baru'] = Carbon::parse($tanggal)->addDays(14)->toDateString();
        }

        $this->kirim(fn (Request $r) => app(PiutangController::class)->bayar($r, $piutang), $data, 'PiutangController@bayar');
    }

    private function item(Umkm $umkm, array $isi): array
    {
        $hasil = [];
        foreach ($isi as $nama => $qty) {
            $hasil[] = ['produk_id' => $this->produkId($umkm, $nama), 'qty' => $qty];
        }

        return $hasil;
    }

    private function produkId(Umkm $umkm, string $nama): int
    {
        return Produk::where('umkm_id', $umkm->id)->where('nama_produk', $nama)->firstOrFail()->id;
    }

    private function tanggal(string $bulanHari): string
    {
        return self::TAHUN . '-' . $bulanHari;
    }

    /** App clock on the transaction date, one second later each time, so time-based codes stay unique. */
    private function pada(string $bulanHari): void
    {
        Carbon::setTestNow(Carbon::parse($this->tanggal($bulanHari))->setTime($this->jam, 0)->addSeconds(++$this->detik));
    }

    private function panggil(string $controller, string $aksi, array $data): void
    {
        $this->kirim(fn (Request $r) => app($controller)->{$aksi}($r), $data, "{$controller}@{$aksi}");
    }

    private function kirim(callable $aksi, array $data, string $nama): void
    {
        $request = Request::create('/demo', 'POST', $data);
        app()->instance('request', $request);

        $respons = $aksi($request);

        // Controllers answer back()->withErrors() on failure; never let that pass silently.
        $galat = method_exists($respons, 'getSession') ? $respons->getSession()?->get('errors') : null;
        if ($galat) {
            throw new RuntimeException("{$nama}: " . $galat->first());
        }
    }
}
