<?php

namespace App\Http\Controllers;

use App\Helpers\NomorWa;
use App\Models\PengajuanPendaftaran;
use Illuminate\Http\Request;

/**
 * Public registration status check. An applicant has no account before approval
 * (BR-03, BR-06), so they look up their latest submission with the email AND the
 * WhatsApp number they registered. Both must match, and only the status, dates,
 * and rejection reason are shown: never the score, the level, or other data.
 */
class StatusPendaftaranController extends Controller
{
    public function create()
    {
        return view('auth.status-pendaftaran');
    }

    public function cek(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'no_wa' => NomorWa::normalisasi($request->input('no_wa')),
        ]);

        $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'no_wa' => ['required', 'regex:/^62[0-9]{8,13}$/'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak benar.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex'    => 'Nomor WhatsApp tidak benar. Contoh: 081234567890.',
        ]);

        $pengajuan = PengajuanPendaftaran::where('email', $request->input('email'))
            ->where('no_wa', $request->input('no_wa'))
            ->latest('id')->first();

        if (!$pengajuan) {
            return back()->withInput()->withErrors([
                'email' => 'Tidak ada pendaftaran dengan email dan nomor WhatsApp tersebut. Periksa kembali, atau daftar baru.',
            ]);
        }

        return back()->withInput()->with('hasil', [
            'status'             => $pengajuan->status,
            'nama_usaha'         => $pengajuan->nama_usaha,
            'tanggal_pengajuan'  => $pengajuan->tanggal_pengajuan?->translatedFormat('j M Y'),
            'tanggal_verifikasi' => $pengajuan->tanggal_verifikasi?->translatedFormat('j M Y'),
            'alasan'             => $pengajuan->status === 'ditolak' ? $pengajuan->alasan_penolakan : null,
        ]);
    }
}
