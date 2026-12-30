<?php

namespace App\Services;

use App\Models\OpsiPendampingan;
use App\Models\PenilaianLevel;
use App\Models\PenilaianPendampingan;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Mentoring offers (BR-16): Admin offers options with the level decision, the UMKM answers
 * once (all, some, or none), and Admin marks a requested option done. Consultation itself
 * goes through tickets; WhatsApp only carries the notice.
 */
class PendampinganService
{
    public function __construct(private NotificationService $notif) {}

    /**
     * Save the options Admin offers. Call inside the level-decision transaction.
     *
     * @param int[] $opsiIds  options checked by Admin
     * @param int[] $sistemIds options the system recommended (to mark the source)
     */
    public function tawarkan(PenilaianLevel $penilaian, array $opsiIds, array $sistemIds): int
    {
        $opsiIds = array_values(array_unique(array_map('intval', $opsiIds)));
        $sah = OpsiPendampingan::where('aktif', true)->whereIn('id', $opsiIds)->pluck('id')->all();

        if (count($sah) !== count($opsiIds)) {
            throw new DomainException('Ada opsi pendampingan yang tidak tersedia.');
        }

        $sistemIds = array_map('intval', $sistemIds);

        foreach ($sah as $id) {
            PenilaianPendampingan::create([
                'penilaian_id' => $penilaian->id,
                'opsi_id'      => $id,
                'sumber'       => in_array((int) $id, $sistemIds, true) ? 'sistem' : 'admin',
                'status'       => 'ditawarkan',
            ]);
        }

        return count($sah);
    }

    /**
     * The UMKM answers the offer, once. $tolak = "Tidak perlu" (nothing chosen).
     *
     * @param int[] $dipilihIds
     */
    public function jawab(int $penilaianId, int $umkmId, array $dipilihIds, bool $tolak): PenilaianLevel
    {
        $penilaian = DB::transaction(function () use ($penilaianId, $umkmId, $dipilihIds, $tolak) {
            $penilaian = PenilaianLevel::whereKey($penilaianId)->where('umkm_id', $umkmId)
                ->lockForUpdate()->firstOrFail();

            if ($penilaian->status_peninjauan !== 'selesai') {
                throw new DomainException('Penilaian ini belum ditinjau Admin.');
            }

            if ($penilaian->respon_pendampingan_pada !== null) {
                throw new DomainException('Pilihan pendampingan sudah dikirim sebelumnya.');
            }

            $tawaran = $penilaian->pendampingan()->where('status', 'ditawarkan')->get();

            if ($tawaran->isEmpty()) {
                throw new DomainException('Tidak ada tawaran pendampingan pada penilaian ini.');
            }

            $dipilih = $tolak ? [] : array_values(array_intersect(
                array_map('intval', $dipilihIds),
                $tawaran->pluck('opsi_id')->map(fn ($id) => (int) $id)->all()
            ));

            if (!$tolak && $dipilih === []) {
                throw new DomainException('Pilih minimal satu pendampingan, atau tekan "Tidak perlu".');
            }

            foreach ($tawaran as $t) {
                $ya = in_array((int) $t->opsi_id, $dipilih, true);
                $t->update(['status' => $ya ? 'dipilih' : 'tidak_dipilih', 'dipilih_pada' => $ya ? now() : null]);
            }

            $penilaian->update(['respon_pendampingan_pada' => now()]);

            return $penilaian;
        });

        $jumlah = $penilaian->pendampingan()->where('status', 'dipilih')->count();
        $this->notif->kabariKadin('pendampingan_dijawab', $penilaian->umkm?->nama_usaha
            . ($jumlah ? " memilih {$jumlah} pendampingan." : ' tidak mengikuti pendampingan.'), $umkmId, null, $penilaian->id);

        return $penilaian;
    }

    /** Admin marks a requested option as done. */
    public function selesai(int $id, User $admin): PenilaianPendampingan
    {
        $baris = DB::transaction(function () use ($id, $admin) {
            $baris = PenilaianPendampingan::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($baris->status !== 'dipilih') {
                throw new DomainException('Hanya pendampingan yang diminta UMKM yang bisa ditandai selesai.');
            }

            $baris->update(['status' => 'selesai', 'selesai_pada' => now(), 'diselesaikan_oleh' => $admin->id]);

            return $baris;
        });

        if ($umkmId = $baris->penilaian?->umkm_id) {
            $this->notif->kabariUmkm('pendampingan_selesai', 'Pendampingan ' . $baris->opsi?->nama . ' sudah selesai.', $umkmId);
        }

        return $baris;
    }
}
