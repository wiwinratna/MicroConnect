<?php

namespace App\Http\Requests\Concerns;

use App\Models\Indikator;
use App\Models\JenisUsaha;
use App\Models\PilihanJawaban;
use App\Models\RumpunUsaha;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Aturan jenis produk, kategori, pertanyaan lanjutan, dan kuesioner (FR-02, FR-03).
 * Dipakai pendaftaran calon UMKM dan penambahan UMKM oleh Admin.
 */
trait PeriksaProfilUsaha
{
    protected function aturanProfilUsaha(): array
    {
        return [
            'rumpun'           => ['required', Rule::in(RumpunUsaha::kodeAktif())],
            'jenis_usaha_id'   => ['required', Rule::exists('jenis_usaha', 'id')->where('aktif', true)],
            'mengolah_bahan'   => ['nullable', Rule::in(['0', '1'])],
            'punya_persediaan' => ['nullable', Rule::in(['0', '1'])],

            'jawaban'                  => ['required', 'array'],
            'persetujuan_data_pribadi' => ['accepted'],
        ];
    }

    protected function pesanProfilUsaha(): array
    {
        return [
            'rumpun.in'             => 'Jenis produk yang dipilih tidak tersedia.',
            'jenis_usaha_id.exists' => 'Kategori usaha yang dipilih tidak tersedia.',
            'jawaban.required'      => 'Kuesioner belum diisi.',
        ];
    }

    protected function atributProfilUsaha(): array
    {
        return ['rumpun' => 'Jenis produk', 'jenis_usaha_id' => 'Kategori usaha'];
    }

    /** Pemeriksaan lintas kolom: kategori, pertanyaan lanjutan, dan kuesioner. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['rumpun', 'jenis_usaha_id'])) {
                return;
            }

            $this->periksaJenisUsaha($validator);
            $this->periksaKuesioner($validator);
        }];
    }

    private function periksaJenisUsaha(Validator $validator): void
    {
        $jenis = $this->input('rumpun');

        if (!JenisUsaha::find($this->input('jenis_usaha_id'))?->cocokDengan($jenis)) {
            $validator->errors()->add('jenis_usaha_id', 'Kategori usaha tidak sesuai dengan jenis produk yang dipilih.');
            return;
        }

        $rumpun = $this->rumpunTerpilih();

        if ($rumpun?->tanyaProduksi() && !in_array($this->input('mengolah_bahan'), ['0', '1'], true)) {
            $validator->errors()->add('mengolah_bahan', 'Jawab apakah usaha ini mengolah bahan menjadi produk.');
        }

        if ($rumpun?->tanyaPersediaan() && !in_array($this->input('punya_persediaan'), ['0', '1'], true)) {
            $validator->errors()->add('punya_persediaan', 'Jawab apakah usaha ini memiliki persediaan barang.');
        }
    }

    private function periksaKuesioner(Validator $validator): void
    {
        $jawaban = (array) $this->input('jawaban', []);

        foreach (Indikator::aktif()->orderBy('urutan')->get() as $indikator) {
            $pilihanId = $jawaban[$indikator->id] ?? null;

            $valid = $pilihanId
                && PilihanJawaban::where('id', $pilihanId)->where('indikator_id', $indikator->id)->exists();

            if (!$valid) {
                $validator->errors()->add(
                    "jawaban.{$indikator->id}",
                    "Pertanyaan {$indikator->urutan} belum dijawab."
                );
            }
        }
    }

    /**
     * [memiliki_persediaan, melakukan_produksi] from the chosen business type
     * (rumpun_usaha.persediaan / produksi) and the form answers. Seed data:
     * barang = inventory always yes, production asked; jasa = inventory asked,
     * production always no.
     *
     * @return array{0:bool,1:bool}
     */
    public function flagUsaha(): array
    {
        $rumpun = $this->rumpunTerpilih();

        return $rumpun
            ? $rumpun->flag($this->input('punya_persediaan'), $this->input('mengolah_bahan'))
            : [false, false];
    }

    private function rumpunTerpilih(): ?RumpunUsaha
    {
        return RumpunUsaha::where('kode', $this->input('rumpun'))->first();
    }
}
