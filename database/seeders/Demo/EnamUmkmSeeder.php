<?php

namespace Database\Seeders\Demo;

use App\Models\UmkmLevel;
use App\Models\User;
use App\Services\PersetujuanPengajuanService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Six dummy UMKM (3 levels x barang/jasa) with 3 months of transactions, made through the
 * app's own flow: registration form, admin approval at the chosen level, then purchases,
 * production, sales and expenses. Not in DatabaseSeeder. Safe to rerun: existing ones are skipped.
 *
 * Run: php artisan db:seed --class="Database\Seeders\Demo\EnamUmkmSeeder"
 */
class EnamUmkmSeeder extends DemoSeeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data dummy tidak boleh diisi di lingkungan produksi.');
        }

        $admin = User::where('user_group', 'admin')->orderBy('id')->first()
            ?? throw new RuntimeException('Belum ada akun Admin. Jalankan DatabaseSeeder dulu.');

        // Dummy notifications must not leave the machine.
        config(['mail.default' => 'array', 'minect.notif_driver' => 'simulasi']);

        $hariIni = Carbon::now()->startOfDay();
        $bulan = array_map(fn ($n) => $hariIni->copy()->startOfMonth()->subMonthsNoOverflow($n), [2, 1, 0]);
        // One builder for all six: its second counter keeps time-based codes unique across UMKM.
        // Hour 9 so codes do not collide with older demo data made at hour 8. When re-seeding
        // some of the six later, pick a free hour: DEMO_JAM=10 php artisan db:seed --class=...
        $transaksi = new PembuatTransaksi((int) (getenv('DEMO_JAM') ?: 9));

        $tanpaProteksi = Model::isUnguarded();
        Model::reguard();

        try {
            foreach (DataEnamUmkm::semua() as $data) {
                if ($this->sudahAda($data['daftar'])) {
                    $this->command?->warn('Dilewati (sudah ada): ' . $data['daftar']['form']['email']);
                    continue;
                }

                DB::transaction(function () use ($data, $admin, $bulan, $hariIni, $transaksi) {
                    Carbon::setTestNow($bulan[0]->copy()->setTime(7, 0));
                    $pengajuan = $this->daftarkan($data['daftar']);

                    // Level by code (L1-L3), not by id: ids differ between databases.
                    $levelId = UmkmLevel::where('kode', 'L' . $data['level'])->firstOrFail()->id;
                    $rekomendasi = (int) $pengajuan->penilaian->level_rekomendasi_id;
                    $alasan = $rekomendasi === $levelId ? null : 'Data dummy latihan: level ditetapkan sesuai kombinasi.';

                    $umkm = app(PersetujuanPengajuanService::class)
                        ->setujui($pengajuan->id, $levelId, $alasan, $admin);

                    $transaksi->isi($umkm, $data, $bulan, $hariIni);
                });

                $this->command?->info('Dibuat: ' . $data['daftar']['form']['nama_usaha']);
                Carbon::setTestNow();
            }
        } finally {
            Carbon::setTestNow();
            auth()->forgetUser();
            Model::unguard($tanpaProteksi);
        }
    }
}
