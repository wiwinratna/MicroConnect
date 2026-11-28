<?php

namespace App\Services\Notifikasi;

use App\Models\Notifikasi;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * WhatsApp gateway driver using Fonnte (owner decision 2026-11-28).
 * Active when NOTIF_DRIVER=whatsapp. The token comes only from .env (FONNTE_TOKEN).
 * Any failure throws, so NotificationService marks the row 'gagal' with the reason;
 * the in-app copy is always kept and the main process is never blocked.
 * WhatsAppService v1.0 (piutang/iuran reminders) is left unchanged.
 */
class WhatsappDriver implements NotifikasiDriver
{
    public function kirim(Notifikasi $notifikasi): void
    {
        $token = (string) config('minect.fonnte.token');

        if ($token === '') {
            throw new RuntimeException('Token Fonnte belum diisi (FONNTE_TOKEN di .env).');
        }

        $respon = Http::asForm()
            ->withHeaders(['Authorization' => $token])
            ->timeout((int) config('minect.fonnte.timeout', 10))
            ->post((string) config('minect.fonnte.url'), [
                'target'      => $notifikasi->no_tujuan,
                'message'     => $notifikasi->isi,
                'countryCode' => '62',
            ]);

        if (!$respon->successful()) {
            throw new RuntimeException('Fonnte menolak permintaan (HTTP ' . $respon->status() . ').');
        }

        // Fonnte answers HTTP 200 with {"status": false, "reason": "..."} on failure.
        if ($respon->json('status') !== true) {
            throw new RuntimeException('Fonnte gagal mengirim: ' . ($respon->json('reason') ?: 'alasan tidak diketahui') . '.');
        }
    }
}
