<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Services\Notifikasi\TemplatPesan;
use Illuminate\Http\Request;

/**
 * Kotak Notifikasi untuk Admin, two boxes (owner 2026-12-24):
 * - masuk    : what UMKM and applicants did; opening it marks the rows shown as read,
 * - terkirim : semua notifikasi (WhatsApp simulasi dan salinan aplikasi),
 *   termasuk yang ditujukan ke calon UMKM yang belum punya akun. Dipakai untuk demo driver simulasi.
 */
class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        // A filter only exists in the sent box, so using one means that box.
        if ($request->kotak !== 'terkirim' && !$request->hasAny(['jenis', 'saluran', 'status'])) {
            $masuk = Notifikasi::untukKadin()->latest('id')->paginate(20)->withQueryString();

            return view('admin.notifikasi.masuk', ['notifikasi' => $masuk, 'baru' => Notifikasi::tandaiDibaca($masuk->items())]);
        }

        $jenisValid = array_keys(TemplatPesan::TEMPLAT);

        $query = Notifikasi::with('umkm')->where('untuk', 'umkm')->latest('id');

        if (in_array($request->jenis, $jenisValid, true)) {
            $query->where('jenis', $request->jenis);
        }
        if (in_array($request->saluran, ['whatsapp', 'aplikasi'], true)) {
            $query->where('saluran', $request->saluran);
        }
        if (in_array($request->status, ['antri', 'terkirim', 'gagal'], true)) {
            $query->where('status', $request->status);
        }

        return view('admin.notifikasi.index', [
            'notifikasi' => $query->paginate(20)->withQueryString(),
            'jenisList'  => $jenisValid,
        ]);
    }
}
