<?php

namespace App\Rules;

use App\Models\PengajuanPendaftaran;
use App\Models\Umkm;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * One NIB belongs to one business: reject a NIB already held by another UMKM
 * or by a submission still waiting for verification. An empty NIB is allowed
 * (many micro businesses have none), so NIB is a candidate key, not the PK.
 */
class NibBelumDipakai implements ValidationRule
{
    /** @param int|null $kecualiUmkmId the UMKM being edited, which may keep its own NIB */
    public function __construct(private ?int $kecualiUmkmId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $nib = trim((string) $value);

        if ($nib === '') {
            return;
        }

        if (self::dipakaiUmkm($nib, $this->kecualiUmkmId)) {
            $fail('NIB ini sudah terdaftar pada UMKM lain.');

            return;
        }

        if (PengajuanPendaftaran::where('status', 'menunggu')->where('nib', $nib)->exists()) {
            $fail('NIB ini sudah dipakai pendaftaran lain yang sedang menunggu verifikasi.');
        }
    }

    public static function dipakaiUmkm(string $nib, ?int $kecualiUmkmId = null): bool
    {
        return Umkm::where('nib', trim($nib))
            ->when($kecualiUmkmId, fn ($q, $id) => $q->whereKeyNot($id))
            ->exists();
    }
}
