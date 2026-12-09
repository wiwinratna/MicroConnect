<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\FeatureAccess;
use App\Helpers\KatalogLaporan;
use App\Http\Controllers\Controller;
use App\Models\UmkmLevel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admin mengatur laporan yang tersedia per level (FR-18, Tabel 3.9).
 * Disimpan di umkm_level.fitur (konfigurasi v1.0 dipakai ulang); hanya kunci
 * laporan dalam KatalogLaporan yang diubah, fitur lain tidak tersentuh.
 */
class LaporanLevelController extends Controller
{
    public function index()
    {
        return view('admin.laporan-level.index', [
            'levels'  => UmkmLevel::orderBy('urutan')->get(),
            'laporan' => KatalogLaporan::DAFTAR,
        ]);
    }

    public function update(Request $request)
    {
        $levels = UmkmLevel::orderBy('urutan')->get();

        $request->validate([
            'status'      => ['nullable', 'array'],
            'status.*'    => ['nullable', 'array'],
            'status.*.*'  => ['string', Rule::in(['tampil', 'lainnya', 'tidak'])],
            'matriks'     => ['nullable', 'array'],
            'matriks.*'   => ['nullable', 'array'],
            'matriks.*.*' => ['string', Rule::in(array_keys(KatalogLaporan::DAFTAR))],
            'lainnya'     => ['nullable', 'array'],
            'lainnya.*'   => ['nullable', 'array'],
            'lainnya.*.*' => ['string', Rule::in(array_keys(KatalogLaporan::DAFTAR))],
        ], [
            'lainnya.*.*.in' => 'Laporan yang dipilih tidak dikenal.',
            'matriks.*.*.in' => 'Laporan yang dipilih tidak dikenal.',
        ]);

        // The settings page sends one choice per report and level ("status"); it is turned
        // into the available list (matriks) and the "Laporan lainnya" list (lainnya).
        if ($request->has('status')) {
            $matriks = $lainnya = [];
            foreach ((array) $request->input('status', []) as $levelId => $pilihan) {
                foreach ((array) $pilihan as $kode => $nilai) {
                    if (!isset(KatalogLaporan::DAFTAR[$kode]) || $nilai === 'tidak') {
                        continue;
                    }
                    $matriks[$levelId][] = $kode;
                    if ($nilai === 'lainnya') {
                        $lainnya[$levelId][] = $kode;
                    }
                }
            }
            $request->merge(['matriks' => $matriks, 'lainnya' => $lainnya]);
        }

        DB::transaction(function () use ($levels, $request) {
            foreach ($levels as $level) {
                $lama = (array) ($level->fitur ?? []);

                // Kolom kosong: mulai dari konfigurasi v1.0 agar fitur non-laporan tidak hilang.
                if ($lama === []) {
                    $lama = FeatureAccess::forLevel((int) preg_replace('/\D/', '', $level->kode));
                }

                $baru = KatalogLaporan::terapkan(
                    $lama,
                    (array) $request->input("matriks.{$level->id}", []),
                    (array) $request->input("lainnya.{$level->id}", [])
                );

                if ($this->samaIsi($lama, $baru)) {
                    continue;
                }

                $level->update(['fitur' => $baru]);

                DB::table('log_audit')->insert([
                    'pengguna_id' => $request->user()->id,
                    'aksi'        => 'laporan_level.ubah',
                    'entitas'     => 'umkm_level',
                    'entitas_id'  => $level->id,
                    'data_lama'   => json_encode($this->bagianLaporan($lama)),
                    'data_baru'   => json_encode($this->bagianLaporan($baru)),
                    'waktu'       => now(),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        });

        return redirect()->route('admin.laporan-level.index')->with('success', 'Pengaturan laporan per level disimpan.');
    }

    /** Report keys and "Laporan lainnya" markers of a feature list, for the audit log. */
    private function bagianLaporan(array $fitur): array
    {
        return array_values(array_filter(
            $fitur,
            fn ($k) => in_array($k, KatalogLaporan::semuaKunci(), true) || str_starts_with($k, FeatureAccess::AWALAN_LAINNYA)
        ));
    }

    private function samaIsi(array $a, array $b): bool
    {
        sort($a);
        sort($b);

        return $a === $b;
    }
}
