<?php

namespace App\Services;

use App\Helpers\ModulAccess;
use App\Models\CatatanLaporan;
use App\Models\RumpunUsaha;
use App\Models\Umkm;

/**
 * Notes to the financial statements (Catatan atas Laporan Keuangan, FR-41) for Level 3:
 * basis of preparation, accounting policies and account details. All amounts come from
 * NeracaService and LabaModalService, so they always equal Neraca and Laba Rugi.
 */
class CalkService
{
    private const METODE = [
        'AVERAGE' => 'rata-rata (Average)',
        'FIFO'    => 'masuk pertama keluar pertama (FIFO)',
        'LIFO'    => 'masuk terakhir keluar pertama (LIFO)',
    ];

    /**
     * @param array $neraca   result of NeracaService::hitung() at the end of the month
     * @param array $labaRugi result of LabaModalService::labaRugi() for the month
     */
    public function susun(Umkm $umkm, string $bulan, array $neraca, array $labaRugi): array
    {
        return [
            'tanggal'    => $neraca['tanggal'],
            'umum'       => $this->umum($umkm),
            'pernyataan' => 'Laporan keuangan ini disusun dari transaksi yang dicatat di MINNECT dengan mengacu pada SAK EMKM.',
            'kebijakan'  => $this->kebijakan($umkm, $neraca),
            'rincian'    => $this->rincian($neraca, $labaRugi),
            'seimbang'   => $neraca['seimbang'],
            'catatan'    => CatatanLaporan::where('umkm_id', $umkm->id)->where('bulan', $bulan)->value('isi'),
        ];
    }

    /** @return array<string, string> label => value */
    private function umum(Umkm $umkm): array
    {
        return array_filter([
            'Nama Usaha'     => $umkm->nama_usaha,
            'Nama Pemilik'   => $umkm->user?->name,
            'Jenis Usaha'    => $umkm->rumpun ? RumpunUsaha::where('kode', $umkm->rumpun)->value('nama') : null,
            'Kategori Usaha' => $umkm->jenis_usaha,
            'NIB'            => $umkm->nib,
            'Alamat'         => $umkm->alamat,
        ]);
    }

    /** @return array<string, string> policy => explanation */
    private function kebijakan(Umkm $umkm, array $neraca): array
    {
        $kebijakan = [
            'Dasar Penyusunan'      => 'Biaya historis dan dasar akrual, dalam mata uang Rupiah.',
            'Pendapatan dan Beban'  => 'Dicatat pada tanggal transaksi, termasuk penjualan yang belum dibayar pelanggan.',
            'Piutang Usaha'         => 'Disajikan sebesar sisa tagihan kepada pelanggan.',
        ];

        if ($this->punyaPersediaan($umkm, $neraca)) {
            $metode = self::METODE[strtoupper($umkm->inventory_method ?? 'AVERAGE')] ?? $umkm->inventory_method;
            $kebijakan['Persediaan'] = 'Dicatat secara ' . ($neraca['isPeriodik'] ? 'periodik' : 'perpetual')
                . " dan dinilai dengan metode {$metode}.";
        }

        $kebijakan['Aset Tetap'] = ($neraca['asetTidakLancar'] ? '' : 'Belum ada aset tetap yang dicatat. ')
            . 'Penyusutan tidak dihitung otomatis.';

        return $kebijakan;
    }

    private function punyaPersediaan(Umkm $umkm, array $neraca): bool
    {
        return array_intersect(['114', '115'], array_column($neraca['asetLancar'], 'kode')) !== []
            || ModulAccess::boleh('kartu_stok', $umkm);
    }

    /** @return list<array{judul:string, baris:list<array{nama:string, saldo:float}>, total:float}> */
    private function rincian(array $neraca, array $labaRugi): array
    {
        $pendapatan = $labaRugi['pendapatan']->sortBy('kode_akun')->groupBy('kode_akun')->map(fn ($g) => [
            'nama' => $g->first()->nama_akun, 'saldo' => (float) ($g->sum('kredit') - $g->sum('debit')),
        ])->values()->all();
        $beban = collect($labaRugi['bebanDetail'])
            ->map(fn ($b) => ['nama' => $b['nama'], 'saldo' => (float) $b['total']])->values()->all();

        $kelompok = [
            ['Aset', array_merge($neraca['asetLancar'], $neraca['asetTidakLancar']), $neraca['totalAset']],
            ['Utang', array_merge($neraca['utangPendek'], $neraca['utangPanjang']), $neraca['totalUtang']],
            ['Modal', [
                ['nama' => 'Modal pemilik (setoran dikurangi prive)', 'saldo' => $neraca['modalPemilik']],
                ['nama' => $neraca['labaDitahan'] >= 0 ? 'Laba ditahan' : 'Rugi ditahan', 'saldo' => $neraca['labaDitahan']],
            ], $neraca['totalModal']],
            ['Pendapatan', $pendapatan, $labaRugi['totalPendapatan']],
            ['Harga Pokok Penjualan', [], $labaRugi['totalHpp']],
            ['Beban', $beban, $labaRugi['totalBeban']],
        ];

        return array_map(fn ($k) => ['judul' => $k[0], 'baris' => $k[1], 'total' => (float) $k[2]], $kelompok);
    }

    /** Store the UMKM's own note for a month; an empty text removes it. */
    public function simpanCatatan(Umkm $umkm, string $bulan, ?string $isi): void
    {
        $kunci = ['umkm_id' => $umkm->id, 'bulan' => $bulan];

        if (trim((string) $isi) === '') {
            CatatanLaporan::where($kunci)->delete();

            return;
        }

        CatatanLaporan::updateOrCreate($kunci, ['isi' => trim($isi)]);
    }
}
