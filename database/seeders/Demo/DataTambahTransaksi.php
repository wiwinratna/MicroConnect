<?php

namespace Database\Seeders\Demo;

/**
 * 30 extra transactions per dummy UMKM (owner request 2026-12-10), dated October to 10 December 2026.
 * Old data stays; every month buys/produces before it sells, so stock never goes below the old balance.
 * Dates are "mm-dd" in 2026. Rows:
 *   ['beli', date, ['b' => [bahan => [qty, harga]], 'p' => [produk => [qty, harga]]], supplier]
 *   ['produksi', date, [produk => qty], other costs paid in cash]
 *   ['jual', date, [produk => qty], buyer or null]          cash sale
 *   ['kredit', date, [produk => qty], customer]             credit sale (Level 2+ only)
 *   ['bayar', date, n-th credit sale of this UMKM (0-based), amount or null = pay off]
 *   ['beban', date, account 6xx, description, amount]
 */
final class DataTambahTransaksi
{
    public static function semua(): array
    {
        return [
            'keripikani@umkm.test' => [
                'pelanggan' => ['Warung Bu Siti', 'Kantin SD Negeri 2 Bengkalis', 'Toko Oleh-oleh Pak Long'],
                'produkBaru' => [],
                'tx' => [
                    ['beli', '10-02', ['b' => ['Pisang kepok' => [16, 8000], 'Minyak goreng' => [4, 18000], 'Plastik kemasan' => [40, 500]]], 'Pasar Terubuk'],
                    ['produksi', '10-03', ['Keripik Pisang Original' => 20, 'Keripik Pisang Coklat' => 10], 25000],
                    ['jual', '10-05', ['Keripik Pisang Original' => 5], null],
                    ['jual', '10-08', ['Keripik Pisang Coklat' => 3], 'Warung Bu Siti'],
                    ['jual', '10-12', ['Keripik Pisang Original' => 4, 'Keripik Pisang Coklat' => 2], null],
                    ['jual', '10-17', ['Keripik Pisang Original' => 5], 'Kantin SD Negeri 2 Bengkalis'],
                    ['beban', '10-20', '611', 'Air PDAM Oktober', 40000],
                    ['jual', '10-22', ['Keripik Pisang Coklat' => 3], null],
                    ['jual', '10-27', ['Keripik Pisang Original' => 4], null],
                    ['beban', '10-28', '615', 'Pulsa internet Oktober', 50000],
                    ['beli', '11-02', ['b' => ['Pisang kepok' => [16, 8000], 'Minyak goreng' => [4, 18000], 'Plastik kemasan' => [40, 500]]], 'Pasar Terubuk'],
                    ['produksi', '11-03', ['Keripik Pisang Original' => 20, 'Keripik Pisang Coklat' => 10], 25000],
                    ['jual', '11-06', ['Keripik Pisang Original' => 6], 'Toko Oleh-oleh Pak Long'],
                    ['jual', '11-10', ['Keripik Pisang Coklat' => 4], null],
                    ['beli', '11-14', ['b' => ['Pisang kepok' => [4, 8000], 'Plastik kemasan' => [10, 500]], 'p' => ['Keripik Ubi' => [12, 14000]]], 'UD Sumber Rezeki'],
                    ['produksi', '11-16', ['Keripik Pisang Original' => 6], 10000],
                    ['jual', '11-18', ['Keripik Pisang Original' => 8, 'Keripik Ubi' => 3], null],
                    ['beban', '11-20', '611', 'Air PDAM November', 40000],
                    ['jual', '11-21', ['Keripik Ubi' => 4], 'Warung Bu Siti'],
                    ['jual', '11-24', ['Keripik Pisang Original' => 6, 'Keripik Pisang Coklat' => 3], null],
                    ['beban', '11-25', '613', 'Upah pekerja harian', 300000],
                    ['jual', '11-28', ['Keripik Pisang Original' => 5], null],
                    ['beli', '12-01', ['b' => ['Pisang kepok' => [10, 8000], 'Minyak goreng' => [2, 18000], 'Plastik kemasan' => [20, 500]]], 'Pasar Terubuk'],
                    ['produksi', '12-02', ['Keripik Pisang Original' => 12, 'Keripik Pisang Coklat' => 6], 15000],
                    ['jual', '12-04', ['Keripik Pisang Original' => 6, 'Keripik Pisang Coklat' => 3], 'Toko Oleh-oleh Pak Long'],
                    ['beban', '12-05', '614', 'Ongkos antar pesanan', 30000],
                    ['jual', '12-06', ['Keripik Ubi' => 3], null],
                    ['jual', '12-08', ['Keripik Pisang Original' => 5], null],
                    ['beban', '12-08', '611', 'Air PDAM Desember', 40000],
                    ['jual', '12-09', ['Keripik Pisang Coklat' => 4], null],
                ],
            ],
            'pangkasbudi@umkm.test' => [
                'pelanggan' => ['Pak RT Simpang Tiga', 'Asrama Polisi Bengkalis', 'SD Muhammadiyah Bengkalis'],
                'produkBaru' => [['Cukur Jenggot', 'jasa', 10000, 'layanan']],
                'tx' => array_merge(
                    self::jualHarian(['10-03', '10-06', '10-09', '10-13', '10-17', '10-21', '10-25', '10-29',
                        '11-02', '11-05', '11-09', '11-12', '11-16', '11-20', '11-24', '11-28',
                        '12-01', '12-03', '12-05', '12-07', '12-08', '12-09'],
                        ['Pangkas Rambut Dewasa', 'Pangkas Rambut Anak', 'Cukur Jenggot'], [[6, 3, 2], [5, 4, 1], [7, 2, 3]]),
                    [
                        ['beban', '10-10', '615', 'Pulsa internet Oktober', 50000],
                        ['beban', '10-15', '611', 'Air PDAM Oktober', 30000],
                        ['beban', '10-27', '699', 'Perlengkapan cukur (pisau, bedak, handuk)', 75000],
                        ['beban', '11-10', '615', 'Pulsa internet November', 50000],
                        ['beban', '11-15', '611', 'Air PDAM November', 30000],
                        ['beban', '11-26', '699', 'Perlengkapan cukur (pisau, bedak)', 60000],
                        ['beban', '12-02', '611', 'Air PDAM Desember', 30000],
                        ['beban', '12-06', '699', 'Perlengkapan cukur (handuk, sisir)', 70000],
                    ]
                ),
            ],
            'sembakocitra@umkm.test' => [
                'pelanggan' => ['Warung Makan Pak Udin', 'Kantin Pasar Terubuk', 'Rumah Makan Selera Kita'],
                'produkBaru' => [['Telur ayam 1 kg', 'kg', 28000, 'dibeli'], ['Mie instan 1 dus', 'dus', 115000, 'dibeli']],
                'tx' => [
                    ['beli', '10-02', ['p' => ['Beras 5 kg' => [10, 70000], 'Minyak goreng 1 L' => [20, 17000], 'Gula pasir 1 kg' => [15, 16000], 'Telur ayam 1 kg' => [15, 25000]]], 'Agen Sembako Jaya'],
                    ['jual', '10-05', ['Beras 5 kg' => 3, 'Minyak goreng 1 L' => 5], null],
                    ['jual', '10-09', ['Gula pasir 1 kg' => 5, 'Telur ayam 1 kg' => 5], null],
                    ['jual', '10-14', ['Minyak goreng 1 L' => 6, 'Telur ayam 1 kg' => 4], 'Rumah Makan Selera Kita'],
                    ['beli', '10-16', ['p' => ['Mie instan 1 dus' => [5, 105000], 'Telur ayam 1 kg' => [10, 25000]]], 'Distributor Indah Pangan'],
                    ['jual', '10-19', ['Mie instan 1 dus' => 2, 'Beras 5 kg' => 2], null],
                    ['jual', '10-24', ['Gula pasir 1 kg' => 4, 'Telur ayam 1 kg' => 5], null],
                    ['kredit', '10-26', ['Beras 5 kg' => 3, 'Minyak goreng 1 L' => 5, 'Mie instan 1 dus' => 1], 'Warung Makan Pak Udin'],
                    ['beban', '10-30', '614', 'Ongkos angkut barang dari agen', 75000],
                    ['beli', '11-02', ['p' => ['Beras 5 kg' => [10, 70000], 'Minyak goreng 1 L' => [15, 17000], 'Gula pasir 1 kg' => [15, 16000]]], 'Agen Sembako Jaya'],
                    ['jual', '11-04', ['Beras 5 kg' => 4, 'Gula pasir 1 kg' => 5], null],
                    ['beli', '11-09', ['p' => ['Telur ayam 1 kg' => [20, 25500]]], 'Peternak Telur Pak Hasan'],
                    ['bayar', '11-10', 0, null],
                    ['jual', '11-11', ['Telur ayam 1 kg' => 8, 'Minyak goreng 1 L' => 5], null],
                    ['jual', '11-15', ['Minyak goreng 1 L' => 6, 'Gula pasir 1 kg' => 4], 'Rumah Makan Selera Kita'],
                    ['kredit', '11-18', ['Telur ayam 1 kg' => 6, 'Gula pasir 1 kg' => 5], 'Kantin Pasar Terubuk'],
                    ['beli', '11-20', ['p' => ['Mie instan 1 dus' => [6, 105000]]], 'Distributor Indah Pangan'],
                    ['jual', '11-23', ['Mie instan 1 dus' => 3, 'Beras 5 kg' => 3], null],
                    ['jual', '11-27', ['Telur ayam 1 kg' => 6, 'Minyak goreng 1 L' => 4], null],
                    ['beban', '11-29', '615', 'Pulsa internet November', 100000],
                    ['beli', '12-01', ['p' => ['Beras 5 kg' => [8, 71000], 'Gula pasir 1 kg' => [10, 16000], 'Minyak goreng 1 L' => [10, 17500]]], 'Agen Sembako Jaya'],
                    ['bayar', '12-01', 1, 100000],
                    ['jual', '12-02', ['Beras 5 kg' => 4, 'Minyak goreng 1 L' => 5], null],
                    ['beli', '12-03', ['p' => ['Telur ayam 1 kg' => [15, 26000]]], 'Peternak Telur Pak Hasan'],
                    ['jual', '12-04', ['Telur ayam 1 kg' => 7, 'Gula pasir 1 kg' => 4], null],
                    ['kredit', '12-05', ['Beras 5 kg' => 2, 'Telur ayam 1 kg' => 5], 'Warung Makan Pak Udin'],
                    ['beli', '12-06', ['p' => ['Mie instan 1 dus' => [4, 106000]]], 'Distributor Indah Pangan'],
                    ['jual', '12-07', ['Mie instan 1 dus' => 3, 'Gula pasir 1 kg' => 3], 'Rumah Makan Selera Kita'],
                    ['bayar', '12-09', 1, null],
                    ['jual', '12-09', ['Minyak goreng 1 L' => 4, 'Telur ayam 1 kg' => 4], null],
                ],
            ],
            'laundrydewi@umkm.test' => [
                'pelanggan' => ['Hotel Mawar Bengkalis', 'Klinik Sehat Sentosa', 'Kos Putri Melati'],
                'produkBaru' => [['Setrika Saja', 'kg', 4000, 'layanan']],
                'tx' => array_merge(
                    self::jualHarian(['10-04', '10-08', '10-12', '10-16', '10-20', '10-24',
                        '11-03', '11-07', '11-11', '11-15', '11-19', '11-23',
                        '12-01', '12-03', '12-04', '12-06', '12-08', '12-09'],
                        ['Cuci Setrika', 'Cuci Kering', 'Setrika Saja'], [[12, 8, 3], [15, 5, 4], [10, 10, 2]]),
                    [
                        ['kredit', '10-14', ['Cuci Setrika' => 40], 'Hotel Mawar Bengkalis'],
                        ['kredit', '11-13', ['Cuci Kering' => 30, 'Setrika Saja' => 10], 'Klinik Sehat Sentosa'],
                        ['kredit', '12-02', ['Cuci Setrika' => 35], 'Hotel Mawar Bengkalis'],
                        ['bayar', '10-28', 0, null],
                        ['bayar', '11-27', 1, 100000],
                        ['bayar', '12-05', 1, null],
                        ['beban', '10-18', '611', 'Air PDAM Oktober', 120000],
                        ['beban', '10-25', '614', 'Bensin antar-jemput cucian', 80000],
                        ['beban', '11-18', '611', 'Air PDAM November', 125000],
                        ['beban', '11-25', '616', 'Plastik kemasan cucian', 90000],
                        ['beban', '12-03', '611', 'Air PDAM Desember', 110000],
                        ['beban', '12-07', '615', 'Pulsa internet Desember', 100000],
                    ]
                ),
            ],
            'bolueka@umkm.test' => [
                'pelanggan' => ['Hotel Pantai Indah', 'Kantor Camat Bengkalis', 'Toko Kue Sari Rasa'],
                'produkBaru' => [],
                'tx' => [
                    ['beli', '10-02', ['b' => ['Tepung terigu' => [5, 13000], 'Telur' => [100, 2000], 'Gula pasir' => [4, 16000], 'Mentega' => [2, 40000], 'Kotak kue' => [20, 1500]]], 'Toko Bahan Kue Lestari'],
                    ['produksi', '10-03', ['Bolu Kemojo' => 8, 'Bolu Pandan' => 8], 50000],
                    ['jual', '10-06', ['Bolu Kemojo' => 3, 'Bolu Pandan' => 2], null],
                    ['jual', '10-10', ['Bolu Pandan' => 3], 'Toko Kue Sari Rasa'],
                    ['jual', '10-15', ['Bolu Kemojo' => 3], null],
                    ['beli', '10-20', ['b' => ['Telur' => [30, 2000], 'Gula pasir' => [1, 16000], 'Tepung terigu' => [1, 13000], 'Mentega' => [0.5, 40000], 'Kotak kue' => [10, 1500]]], 'Toko Bahan Kue Lestari'],
                    ['produksi', '10-21', ['Bolu Kemojo' => 4], 25000],
                    ['jual', '10-24', ['Bolu Kemojo' => 4, 'Bolu Pandan' => 2], null],
                    ['beban', '10-25', '611', 'Air PDAM Oktober', 60000],
                    ['kredit', '10-27', ['Bolu Kemojo' => 2], 'Kedai Kopi Pak Harun'],
                    ['beli', '11-02', ['b' => ['Tepung terigu' => [5, 13000], 'Telur' => [100, 2000], 'Gula pasir' => [4, 16000], 'Mentega' => [2, 40000], 'Kotak kue' => [20, 1500]]], 'Toko Bahan Kue Lestari'],
                    ['produksi', '11-03', ['Bolu Kemojo' => 8, 'Bolu Pandan' => 8], 50000],
                    ['jual', '11-05', ['Bolu Kemojo' => 3, 'Bolu Pandan' => 3], null],
                    ['jual', '11-09', ['Bolu Pandan' => 2], 'Toko Kue Sari Rasa'],
                    ['bayar', '11-10', 0, null],
                    ['beban', '11-12', '614', 'Ongkos antar pesanan', 50000],
                    ['jual', '11-14', ['Bolu Kemojo' => 2], null],
                    ['beli', '11-18', ['b' => ['Telur' => [40, 2100], 'Gula pasir' => [1, 16500], 'Kotak kue' => [10, 1500]]], 'Toko Bahan Kue Lestari'],
                    ['jual', '11-22', ['Bolu Pandan' => 2], null],
                    ['kredit', '11-25', ['Bolu Kemojo' => 3, 'Bolu Pandan' => 2], 'Hotel Pantai Indah'],
                    ['beban', '11-26', '616', 'Pita dan stiker kotak kue', 75000],
                    ['beli', '12-01', ['b' => ['Tepung terigu' => [4, 13500], 'Telur' => [80, 2100], 'Gula pasir' => [3, 16500], 'Mentega' => [1.5, 41000], 'Kotak kue' => [16, 1500]]], 'Toko Bahan Kue Lestari'],
                    ['produksi', '12-02', ['Bolu Kemojo' => 8, 'Bolu Pandan' => 8], 50000],
                    ['jual', '12-04', ['Bolu Kemojo' => 2, 'Bolu Pandan' => 2], null],
                    ['jual', '12-05', ['Bolu Pandan' => 2], 'Toko Kue Sari Rasa'],
                    ['beban', '12-05', '615', 'Pulsa internet Desember', 100000],
                    ['bayar', '12-06', 1, 115000],
                    ['jual', '12-07', ['Bolu Kemojo' => 3], null],
                    ['kredit', '12-08', ['Bolu Kemojo' => 2, 'Bolu Pandan' => 1], 'Kantor Camat Bengkalis'],
                    ['jual', '12-09', ['Bolu Kemojo' => 1, 'Bolu Pandan' => 3], null],
                ],
            ],
            'bengkelfajar@umkm.test' => [
                'pelanggan' => ['CV Antar Jemput Sekolah Ceria', 'Dinas Perhubungan Bengkalis', 'Bengkel Mitra Jaya'],
                'produkBaru' => [],
                'tx' => [
                    ['beli', '10-02', ['p' => ['Oli mesin' => [15, 45000], 'Busi' => [10, 20000]]], 'Toko Onderdil Sinar Motor'],
                    ['jual', '10-04', ['Oli mesin' => 3, 'Jasa Ganti Oli' => 3], null],
                    ['jual', '10-09', ['Busi' => 2, 'Jasa Ganti Busi' => 2], null],
                    ['jual', '10-13', ['Oli mesin' => 4, 'Jasa Ganti Oli' => 4], null],
                    ['beli', '10-18', ['p' => ['Kampas rem' => [8, 40000]]], 'Toko Onderdil Sinar Motor'],
                    ['jual', '10-20', ['Kampas rem' => 2, 'Jasa Ganti Kampas Rem' => 2], null],
                    ['beban', '10-22', '611', 'Air PDAM Oktober', 40000],
                    ['jual', '10-25', ['Oli mesin' => 3, 'Jasa Ganti Oli' => 3, 'Busi' => 2, 'Jasa Ganti Busi' => 2], null],
                    ['kredit', '10-28', ['Oli mesin' => 4, 'Jasa Ganti Oli' => 4], 'Pangkalan Ojek Simpang'],
                    ['beli', '11-02', ['p' => ['Oli mesin' => [15, 45000], 'Busi' => [8, 20000]]], 'Toko Onderdil Sinar Motor'],
                    ['jual', '11-04', ['Oli mesin' => 4, 'Jasa Ganti Oli' => 4], null],
                    ['jual', '11-08', ['Busi' => 3, 'Jasa Ganti Busi' => 3], null],
                    ['beban', '11-10', '614', 'Ongkos ambil suku cadang', 60000],
                    ['bayar', '11-12', 0, 150000],
                    ['jual', '11-14', ['Oli mesin' => 3, 'Jasa Ganti Oli' => 3, 'Kampas rem' => 1, 'Jasa Ganti Kampas Rem' => 1], null],
                    ['beli', '11-17', ['p' => ['Kampas rem' => [6, 40000]]], 'Toko Onderdil Sinar Motor'],
                    ['jual', '11-21', ['Kampas rem' => 2, 'Jasa Ganti Kampas Rem' => 2], null],
                    ['beban', '11-24', '699', 'Majun dan alat kebersihan', 45000],
                    ['jual', '11-26', ['Oli mesin' => 4, 'Jasa Ganti Oli' => 4], null],
                    ['kredit', '11-27', ['Oli mesin' => 3, 'Jasa Ganti Oli' => 3, 'Kampas rem' => 2, 'Jasa Ganti Kampas Rem' => 2], 'CV Antar Jemput Sekolah Ceria'],
                    ['bayar', '11-30', 0, null],
                    ['beli', '12-01', ['p' => ['Oli mesin' => [10, 46000], 'Busi' => [6, 20000]]], 'Toko Onderdil Sinar Motor'],
                    ['jual', '12-02', ['Oli mesin' => 3, 'Jasa Ganti Oli' => 3], null],
                    ['beli', '12-03', ['p' => ['Kampas rem' => [5, 41000]]], 'Toko Onderdil Sinar Motor'],
                    ['jual', '12-04', ['Busi' => 2, 'Jasa Ganti Busi' => 2, 'Kampas rem' => 1, 'Jasa Ganti Kampas Rem' => 1], null],
                    ['beban', '12-05', '615', 'Pulsa internet Desember', 100000],
                    ['jual', '12-06', ['Oli mesin' => 3, 'Jasa Ganti Oli' => 3], null],
                    ['bayar', '12-07', 1, null],
                    ['jual', '12-08', ['Oli mesin' => 2, 'Jasa Ganti Oli' => 2, 'Busi' => 2, 'Jasa Ganti Busi' => 2], null],
                    ['kredit', '12-09', ['Kampas rem' => 2, 'Jasa Ganti Kampas Rem' => 2, 'Oli mesin' => 1, 'Jasa Ganti Oli' => 1], 'Dinas Perhubungan Bengkalis'],
                ],
            ],
        ];
    }

    /** Cash sales of services on the given dates, cycling through quantity patterns. */
    private static function jualHarian(array $tanggal, array $layanan, array $pola): array
    {
        $hasil = [];
        foreach ($tanggal as $i => $t) {
            $qty = $pola[$i % count($pola)];
            $hasil[] = ['jual', $t, array_combine($layanan, $qty), null];
        }

        return $hasil;
    }
}
