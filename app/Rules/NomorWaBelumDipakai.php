<?php

namespace App\Rules;

use App\Helpers\NomorWa;
use App\Models\PengajuanPendaftaran;
use App\Models\Umkm;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * One WhatsApp number belongs to one business account, as on the registration
 * form: reject a number already held by another account (users.no_wa), by a
 * v1.0 UMKM (umkm.no_whatsapp, free format) or by a submission still waiting
 * for verification. Expects the value normalised to 62xxxxxxxxxx; empty passes.
 */
class NomorWaBelumDipakai implements ValidationRule
{
    /** @param int|null $kecualiUserId the account being edited, which may keep its own number */
    public function __construct(private ?int $kecualiUserId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $nomor = NomorWa::normalisasi((string) $value);

        if ($nomor === '') {
            return;
        }

        if ($this->dipakaiAkun($nomor)) {
            $fail('Nomor WhatsApp ini sudah dipakai akun lain.');

            return;
        }

        if (PengajuanPendaftaran::where('status', 'menunggu')->where('no_wa', $nomor)->exists()) {
            $fail('Nomor WhatsApp ini sudah dipakai pendaftaran lain yang sedang menunggu verifikasi.');
        }
    }

    private function dipakaiAkun(string $nomor): bool
    {
        $kecuali = $this->kecualiUserId;

        if (User::where('no_wa', $nomor)->when($kecuali, fn ($q, $id) => $q->whereKeyNot($id))->exists()) {
            return true;
        }

        return Umkm::whereNotNull('no_whatsapp')
            ->when($kecuali, fn ($q, $id) => $q->where(
                fn ($w) => $w->whereNull('user_id')->orWhere('user_id', '!=', $id)
            ))
            ->pluck('no_whatsapp')
            ->contains(fn ($n) => NomorWa::normalisasi($n) === $nomor);
    }
}
