<?php

namespace App\Http\Requests;

use App\Helpers\NomorWa;
use App\Http\Requests\Concerns\PeriksaProfilUsaha;
use App\Rules\NibBelumDipakai;
use App\Rules\NomorWaBelumDipakai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi formulir Admin "Daftarkan UMKM Baru". */
class AdminUmkmRequest extends FormRequest
{
    use PeriksaProfilUsaha;

    public function authorize(): bool
    {
        return true; // rute sudah dibatasi middleware Admin
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email'       => strtolower(trim((string) $this->input('email'))),
            'no_whatsapp' => NomorWa::normalisasi($this->input('no_whatsapp')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return $this->aturanProfilUsaha() + [
            'name'             => ['required', 'string', 'max:100'],
            // Same uniqueness as self-registration (PendaftaranRequest): an account or a waiting
            // submission may already hold the email, or approving that submission would fail later.
            'email'            => [
                'required', 'email', 'max:150',
                Rule::unique('users', 'email'),
                Rule::unique('pengajuan_pendaftaran', 'email')->where('status', 'menunggu'),
            ],
            'nama_usaha'       => ['required', 'string', 'max:150'],
            'nib'              => ['nullable', 'digits:13', new NibBelumDipakai()],
            'alamat'           => ['required', 'string', 'max:500'],
            'no_whatsapp'      => ['required', 'regex:/^62[0-9]{8,13}$/', new NomorWaBelumDipakai()],
            'level_id'         => ['nullable', 'exists:umkm_level,id'],
            'alasan'           => ['nullable', 'string', 'max:1000'],
            'recording_method' => ['nullable', 'in:periodik,perpetual'],
            'inventory_method' => ['nullable', 'in:FIFO,LIFO,Average'],
        ];
    }

    public function messages(): array
    {
        return $this->pesanProfilUsaha() + [
            'required'     => ':attribute wajib diisi.',
            'max'          => ':attribute terlalu panjang (maksimal :max karakter).',
            'accepted'     => 'Centang persetujuan pemilik atas pemrosesan data pribadi.',
            'email.email'  => 'Format email tidak benar.',
            'email.unique' => 'Email ini sudah dipakai akun yang ada atau pendaftaran yang sedang menunggu.',
            'no_whatsapp.regex' => 'Nomor WhatsApp tidak benar. Contoh: 081234567890.',
            'nib.digits'   => 'NIB harus berisi 13 angka. Kosongkan bila belum punya.',
        ];
    }

    public function attributes(): array
    {
        return $this->atributProfilUsaha() + [
            'name'       => 'Nama pemilik',
            'email'      => 'Email',
            'nama_usaha' => 'Nama usaha',
            'alamat'     => 'Alamat',
            'nib'        => 'NIB',
            'no_whatsapp' => 'Nomor WhatsApp',
        ];
    }
}
