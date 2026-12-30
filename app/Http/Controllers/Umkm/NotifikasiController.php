<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;

/**
 * Kotak Notifikasi untuk UMKM: hanya salinan aplikasi miliknya sendiri.
 * Opening the page marks the rows shown as read.
 */
class NotifikasiController extends Controller
{
    public function index()
    {
        // umkm_id 0 matches nothing: an account without UMKM data sees an empty box.
        $notifikasi = Notifikasi::untukUmkm(auth()->user()->umkm?->id ?? 0)->latest('id')->paginate(15);
        $baru = Notifikasi::tandaiDibaca($notifikasi->items());

        return view('umkm.notifikasi.index', compact('notifikasi', 'baru'));
    }
}
