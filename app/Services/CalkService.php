<?php

namespace App\Services;

use App\Helpers\ModulAccess;
use App\Models\CatatanLaporan;
use App\Models\RumpunUsaha;
use App\Models\Umkm;
use Carbon\Carbon;

/**
 * Notes to the financial statements (Catatan atas Laporan Keuangan, FR-41) for Level 3:
 * general data, accounting policies and one numbered note per item. All amounts come from
 * NeracaService and LabaModalService, so they always equal Neraca and Laba Rugi.
 */
class CalkService
{
    private const METODE = [
        'AVERAGE' => 'rata-rata (Average)',
        'FIFO'    => 'masuk pertama keluar pertama (FIFO)',
        'LIFO'    => 'masuk terakhir keluar pertama (LIFO)',
    ];

    public function __construct(private CalkRincianService $rincian)
    {
    }

    /**
     * @param array $neraca   result of NeracaService::hitung() at the end of the month
     * @param array $labaRugi result of LabaModalService::labaRugi() for the month
     */
    public function susun(Umkm $umkm, string $bulan, array $neraca, array $labaRugi): array
    {
        $pos = $this->pos($umkm, $neraca, $labaRugi);

        return [
            'tanggal'    => $neraca['tanggal'],
            'umum'       => $this->umum($umkm),
            'pernyataan' => 'Laporan keuangan ini disusun dari transaksi yang dicatat di MINNECT dengan mengacu pada SAK EMKM.',
            'kebijakan'  => $this->kebijakan($umkm, $neraca),
            'pos'        => $pos,
            'nomorCatatan' => count($pos) + 3,
            'seimbang'   => $neraca['seimbang'],
            'catatan'    => CatatanLaporan::where('umkm_id', $umkm->id)->where('bulan', $bulan)->value('isi'),
        ];
    }

    /** @return array<string, string> label => value */
    private function umum(Umkm $umkm): array
    {
        return array_filter([
            'Nama usaha'     => $umkm->nama_usaha,
            'Nama pemilik'   => $umkm->user?->name,
            'Jenis usaha'    => $umkm->rumpun ? RumpunUsaha::where('kode', $umkm->rumpun)->value('nama') : null,
            'Kategori usaha' => $umkm->jenis_usaha,
            'NIB'            => $umkm->nib,
            'Alamat'         => $umkm->alamat,
        ]);
    }

    /** @return array<string, string> policy => explanation */
    private function kebijakan(Umkm $umkm, array $neraca): array
    {
        $kebijakan = [
            'Dasar penyusunan'      => 'Biaya historis dan dasar akrual, dalam mata uang Rupiah.',
            'Pendapatan dan beban'  => 'Dicatat pada tanggal transaksi, termasuk penjualan yang belum dibayar pelanggan.',
            'Piutang usaha'         => 'Disajikan sebesar sisa tagihan kepada pelanggan.',
        ];

        if ($this->punyaPersediaan($umkm, $neraca)) {
            $metode = self::METODE[strtoupper($umkm->inventory_method ?? 'AVERAGE')] ?? $umkm->inventory_method;
            $kebijakan['Persediaan'] = 'Dicatat secara ' . ($neraca['isPeriodik'] ? 'periodik' : 'perpetual')
                . " dan dinilai dengan metode {$metode}.";
        }

        $kebijakan['Aset tetap'] = ($neraca['asetTidakLancar'] ? '' : 'Belum ada aset tetap yang dicatat. ')
            . 'Penyusutan tidak dihitung otomatis.';

        return $kebijakan;
    }

    private function punyaPersediaan(Umkm $umkm, array $neraca): bool
    {
        return array_intersect(['114', '115'], array_column($neraca['asetLancar'], 'kode')) !== []
            || ModulAccess::boleh('kartu_stok', $umkm);
    }

    /**
     * One numbered note per item, after 1 (Umum) and 2 (Ikhtisar Kebijakan Akuntansi).
     *
     * @return array<string, array{nomor:int, judul:string, penjelasan:string, baris:list<array{nama:string, saldo:float}>, total:float}>
     */
    private function pos(Umkm $umkm, array $neraca, array $labaRugi): array
    {
        $tanggal = Carbon::parse($neraca['tanggal'])->translatedFormat('j F Y');
        $bulan = Carbon::parse($neraca['tanggal'])->translatedFormat('F Y');
        $akun = collect($neraca['asetLancar'])->merge($neraca['asetTidakLancar'])->groupBy(fn ($a) => self::kunciPos($a['kode']));
        $isi = fn (string $kunci) => $akun->get($kunci, collect())->values()->all();
        $jumlah = fn (string $kunci) => (float) $akun->get($kunci, collect())->sum('saldo');
        $utang = array_merge($neraca['utangPendek'], $neraca['utangPanjang']);

        $pos = [
            'kas' => ['Kas', "Uang usaha yang tersedia pada {$tanggal}.", $isi('kas'), $jumlah('kas')],
            'piutang' => ['Piutang Usaha', "Tagihan yang belum dibayar pelanggan pada {$tanggal}.",
                $this->rincian->piutang($umkm, $neraca['tanggal'], $jumlah('piutang')), $jumlah('piutang')],
        ];
        if ($this->punyaPersediaan($umkm, $neraca)) {
            $pos['persediaan'] = ['Persediaan', "Nilai barang yang masih ada pada {$tanggal}.",
                $this->rincian->persediaan($umkm, $neraca['tanggal'], $jumlah('persediaan')), $jumlah('persediaan')];
        }
        if ($isi('asetLain')) {
            $pos['asetLain'] = ['Aset Lain', "Aset selain kas, piutang, dan persediaan pada {$tanggal}.", $isi('asetLain'), $jumlah('asetLain')];
        }
        $pos['utang'] = ['Utang', $utang ? "Kewajiban usaha yang belum dibayar pada {$tanggal}." : "Tidak ada utang yang dicatat sampai {$tanggal}.",
            $utang, $neraca['totalUtang']];
        $pos['modal'] = ['Modal', 'Setoran pemilik setelah dikurangi prive, ditambah laba atau dikurangi rugi yang terkumpul.', [
            ['nama' => 'Modal pemilik', 'saldo' => $neraca['modalPemilik']],
            ['nama' => $neraca['labaDitahan'] >= 0 ? 'Laba ditahan' : 'Rugi ditahan', 'saldo' => $neraca['labaDitahan']],
        ], $neraca['totalModal']];
        $pos['pendapatan'] = ['Pendapatan', "Pendapatan usaha selama {$bulan}.", $this->rincian->pendapatan($labaRugi), $labaRugi['totalPendapatan']];
        if (isset($pos['persediaan']) || abs($labaRugi['totalHpp']) >= 0.5) {
            $pos['hpp'] = ['Harga Pokok Penjualan', "Biaya barang yang terjual selama {$bulan}.", $this->rincian->hpp($labaRugi), $labaRugi['totalHpp']];
        }
        $pos['beban'] = ['Beban', "Beban usaha selama {$bulan}.", $this->rincian->beban($labaRugi), $labaRugi['totalBeban']];

        $nomor = 3;

        return array_map(function ($p) use (&$nomor) {
            return ['nomor' => $nomor++, 'judul' => $p[0], 'penjelasan' => $p[1], 'baris' => $p[2], 'total' => (float) $p[3]];
        }, $pos);
    }

    /** The note an asset or liability account belongs to. */
    private static function kunciPos(string $kode): string
    {
        return match (true) {
            in_array($kode, ['111', '112'], true) => 'kas',
            $kode === '113' => 'piutang',
            in_array($kode, ['114', '115'], true) => 'persediaan',
            str_starts_with($kode, '2') => 'utang',
            default => 'asetLain',
        };
    }

    /** "(Catatan 4)" for an account code or note key; empty when the reader has no CaLK. */
    public static function rujukan(?array $calk, string $kodeAtauPos): string
    {
        $kunci = ctype_digit($kodeAtauPos) ? self::kunciPos($kodeAtauPos) : $kodeAtauPos;
        $nomor = $calk['pos'][$kunci]['nomor'] ?? null;

        return $nomor ? "(Catatan {$nomor})" : '';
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
