<?php

namespace Database\Seeders\Demo;

/**
 * Six dummy UMKM: every combination of 3 levels x 2 product types (barang/jasa).
 * Easy names: owners A-F, Level 1 = Ani/Budi, Level 2 = Citra/Dewi, Level 3 = Eka/Fajar.
 * Email convention for dummy accounts: UMKM `usahapemilik@umkm.test`, admin `nama@kadin.test`
 * (`.test` never belongs to anyone, so real email sending can't reach a stranger).
 * Shapes follow DataDemo: `bahan` nama => [satuan, stok awal, harga, beli per bulan],
 * `produk` nama => [harga jual, komposisi per unit, satuan], `jual` [hari, produk, jumlah].
 * `dagang` nama => [satuan, stok awal, harga beli, beli per bulan, harga jual] are goods bought
 * ready-made (Produk > Stok); `jual` may name several products sold together in one sale.
 * Owner decision 2026-12-09: the material module is only for businesses that process
 * materials, so trading and service businesses here use `dagang` or expenses instead.
 */
final class DataEnamUmkm
{
    public static function semua(): array
    {
        return [
            self::umkm(1, 1, 'Ani', 'Keripik Ani', 'keripikani', 'barang', 'Jasa boga', ['mengolah_bahan' => '1'], [
                'modal' => 5000000,
                'bahan' => [
                    'Pisang kepok'    => ['kg', 10, 8000, 40],
                    'Minyak goreng'   => ['liter', 5, 18000, 12],
                    'Plastik kemasan' => ['pcs', 30, 500, 100],
                ],
                'produk' => [
                    'Keripik Pisang Original' => [15000, ['Pisang kepok' => 0.5, 'Minyak goreng' => 0.1, 'Plastik kemasan' => 1], 'bungkus'],
                    'Keripik Pisang Coklat'   => [18000, ['Pisang kepok' => 0.5, 'Minyak goreng' => 0.1, 'Plastik kemasan' => 1], 'bungkus'],
                ],
                'jual'  => [[10, 'Keripik Pisang Original', 30], [20, 'Keripik Pisang Original', 25], [20, 'Keripik Pisang Coklat', 15]],
                'beban' => [['610', 'Listrik', 150000]],
            ]),
            self::umkm(2, 1, 'Budi', 'Pangkas Budi', 'pangkasbudi', 'jasa', 'Jasa perorangan', ['punya_persediaan' => '0'], [
                'modal'  => 2000000,
                'bahan'  => [],
                'produk' => [
                    'Pangkas Rambut Dewasa' => [25000, [], 'jasa'],
                    'Pangkas Rambut Anak'   => [15000, [], 'jasa'],
                ],
                'jual'  => [[10, 'Pangkas Rambut Dewasa', 40], [20, 'Pangkas Rambut Dewasa', 35], [20, 'Pangkas Rambut Anak', 20]],
                'beban' => [['612', 'Sewa tempat', 400000], ['610', 'Listrik', 100000]],
            ]),
            self::umkm(3, 2, 'Citra', 'Sembako Citra', 'sembakocitra', 'barang', 'Perdagangan barang', ['mengolah_bahan' => '0'], [
                'modal'  => 20000000,
                'bahan'  => [],
                'produk' => [],
                'dagang' => [
                    'Beras 5 kg'        => ['karung', 10, 70000, 40, 78000],
                    'Minyak goreng 1 L' => ['botol', 20, 17000, 60, 19000],
                    'Gula pasir 1 kg'   => ['kg', 20, 16000, 50, 18000],
                ],
                'jual'  => [
                    [10, 'Beras 5 kg', 15], [20, 'Beras 5 kg', 15],
                    [10, 'Minyak goreng 1 L', 25], [20, 'Minyak goreng 1 L', 25],
                    [10, 'Gula pasir 1 kg', 20], [20, 'Gula pasir 1 kg', 20],
                ],
                'beban' => [['612', 'Sewa toko', 800000], ['610', 'Listrik', 200000]],
            ]),
            self::umkm(4, 2, 'Dewi', 'Laundry Dewi', 'laundrydewi', 'jasa', 'Jasa perorangan', ['punya_persediaan' => '0'], [
                'modal'  => 6000000,
                'bahan'  => [],
                // Consumables (detergent, softener, bags) are used up in the service: monthly expense.
                'produk' => [
                    'Cuci Setrika' => [7000, [], 'kg'],
                    'Cuci Kering'  => [5000, [], 'kg'],
                ],
                'jual'  => [[10, 'Cuci Setrika', 150], [20, 'Cuci Setrika', 130], [20, 'Cuci Kering', 80]],
                'beban' => [
                    ['610', 'Listrik', 350000], ['613', 'Upah pekerja', 1200000],
                    ['699', 'Perlengkapan laundry (deterjen, pewangi, plastik)', 698000],
                ],
            ]),
            self::umkm(5, 3, 'Eka', 'Bolu Eka', 'bolueka', 'barang', 'Jasa boga', ['mengolah_bahan' => '1'], [
                'modal' => 15000000,
                'bahan' => [
                    'Tepung terigu' => ['kg', 5, 13000, 25],
                    'Telur'         => ['butir', 30, 2000, 500],
                    'Gula pasir'    => ['kg', 3, 16000, 22],
                    'Mentega'       => ['kg', 2, 40000, 9],
                    'Kotak kue'     => ['pcs', 10, 1500, 90],
                ],
                'produk' => [
                    'Bolu Kemojo' => [45000, ['Tepung terigu' => 0.25, 'Telur' => 6, 'Gula pasir' => 0.25, 'Mentega' => 0.1, 'Kotak kue' => 1], 'loyang'],
                    'Bolu Pandan' => [40000, ['Tepung terigu' => 0.25, 'Telur' => 5, 'Gula pasir' => 0.2, 'Mentega' => 0.1, 'Kotak kue' => 1], 'loyang'],
                ],
                'jual'   => [[10, 'Bolu Kemojo', 30], [20, 'Bolu Kemojo', 25], [20, 'Bolu Pandan', 20]],
                'beban'  => [['610', 'Listrik dan gas', 300000], ['613', 'Upah pekerja', 1500000]],
                'kredit' => ['pelanggan' => 'Kedai Kopi Pak Harun', 'produk' => 'Bolu Kemojo', 'jumlah' => 10],
            ]),
            self::umkm(6, 3, 'Fajar', 'Bengkel Fajar', 'bengkelfajar', 'jasa', 'Jasa perorangan', ['punya_persediaan' => '1'], [
                'modal'  => 10000000,
                'bahan'  => [],
                // Parts are sold to the customer (bought ready-made); the labour is a separate service.
                // Part + service keep the old service price: 55k+20k, 60k+30k, 25k+10k.
                'dagang' => [
                    'Oli mesin'  => ['botol', 5, 45000, 20, 55000],
                    'Kampas rem' => ['pcs', 4, 40000, 8, 60000],
                    'Busi'       => ['pcs', 4, 20000, 10, 25000],
                ],
                'produk' => [
                    'Jasa Ganti Oli'        => [20000, [], 'jasa'],
                    'Jasa Ganti Kampas Rem' => [30000, [], 'jasa'],
                    'Jasa Ganti Busi'       => [10000, [], 'jasa'],
                ],
                'jual'   => [
                    [10, ['Oli mesin', 'Jasa Ganti Oli'], 10], [20, ['Oli mesin', 'Jasa Ganti Oli'], 8],
                    [20, ['Kampas rem', 'Jasa Ganti Kampas Rem'], 6], [20, ['Busi', 'Jasa Ganti Busi'], 8],
                ],
                'beban'  => [['612', 'Sewa tempat', 600000], ['610', 'Listrik', 150000]],
                'kredit' => ['pelanggan' => 'Pangkalan Ojek Simpang', 'produk' => ['Oli mesin', 'Jasa Ganti Oli'], 'jumlah' => 5],
            ]),
        ];
    }

    private static function umkm(
        int $nomor, int $level, string $pemilik, string $usaha, string $email,
        string $jenis, string $kategori, array $lanjutan, array $transaksi
    ): array {
        return [
            'level'  => $level,
            'daftar' => [
                'form' => [
                    'nama_pemilik' => $pemilik,
                    'email'        => $email . '@umkm.test',
                    'no_wa'        => '0812700000' . str_pad((string) $nomor, 2, '0', STR_PAD_LEFT),
                    'nama_usaha'   => $usaha,
                    'alamat'       => "Jl. Pramuka No. {$nomor}, Bengkalis",
                    'rumpun'       => $jenis,
                    'persetujuan_data_pribadi' => '1',
                ] + $lanjutan,
                'kategori' => $kategori,
                'jawaban'  => str_repeat(chr(96 + $level), 12),
            ],
        ] + $transaksi;
    }
}
