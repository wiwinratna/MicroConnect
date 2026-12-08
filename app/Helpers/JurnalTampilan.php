<?php

namespace App\Helpers;

use Illuminate\Support\Collection;

/**
 * Display order for the general journal, as written by hand in accounting:
 * each entry shows its debit lines first, then its credit lines (indented),
 * and the date only on the entry's first line. Display only: amounts are untouched.
 */
class JurnalTampilan
{
    /** Spaces that indent a credit account name in exports without styling (Excel). */
    public const INDEN_KREDIT = '      ';

    /**
     * @param iterable $jurnal  JurnalUmum rows, already in posting order
     * @return Collection<int, array{j: object, awal: bool, kredit: bool}>
     */
    public static function baris(iterable $jurnal): Collection
    {
        return collect($jurnal)
            ->groupBy(fn ($j) => implode('|', [(string) $j->tanggal, $j->ref_tipe, $j->ref_id, $j->keterangan]))
            ->flatMap(function (Collection $entri) {
                [$debit, $kredit] = $entri->partition(fn ($j) => (float) $j->debit > 0);

                return $debit->concat($kredit)->values()->map(fn ($j, $i) => [
                    'j'      => $j,
                    'awal'   => $i === 0,
                    'kredit' => (float) $j->debit <= 0 && (float) $j->kredit > 0,
                ]);
            })
            ->values();
    }

    /** Account name for plain-text exports: credit names get leading spaces. */
    public static function namaAkun(object $j): string
    {
        $kredit = (float) $j->debit <= 0 && (float) $j->kredit > 0;

        return ($kredit ? self::INDEN_KREDIT : '') . $j->nama_akun;
    }
}
