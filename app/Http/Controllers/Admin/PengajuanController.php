<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengajuanPendaftaran;
use App\Models\UmkmLevel;
use App\Services\Notifikasi\TautanWhatsapp;
use App\Services\PersetujuanPengajuanService;
use DomainException;
use Illuminate\Http\Request;

/**
 * Verifikasi Admin atas pengajuan pendaftaran (FR-08 s.d. FR-10).
 * Hanya Admin yang menetapkan level (BR-01); sistem hanya merekomendasikan.
 */
class PengajuanController extends Controller
{
    public function __construct(private PersetujuanPengajuanService $layanan) {}

    /** FR-08: hanya pengajuan berstatus menunggu. */
    public function index()
    {
        $pengajuan = PengajuanPendaftaran::with(['jenisUsaha', 'penilaian.levelRekomendasi'])
            ->where('status', 'menunggu')
            ->orderBy('tanggal_pengajuan')
            ->get();

        $ditolakSebelumnya = PengajuanPendaftaran::jumlahDitolakSebelumnya($pengajuan);

        return view('admin.pengajuan.index', compact('pengajuan', 'ditolakSebelumnya'));
    }

    /** Decided submissions (approved or rejected), filterable by status, text, and decision date. */
    public function riwayat(Request $request)
    {
        $filter = $request->validate([
            'status' => ['nullable', 'in:disetujui,ditolak'],
            'cari'   => ['nullable', 'string', 'max:100'],
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], ['sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);

        $cari = trim((string) ($filter['cari'] ?? ''));

        $pengajuan = PengajuanPendaftaran::with(['verifikator:id,name', 'penilaian.levelAkhir'])
            ->whereIn('status', ['disetujui', 'ditolak'])
            ->when($filter['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filter['dari'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_verifikasi', '>=', $d))
            ->when($filter['sampai'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_verifikasi', '<=', $d))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('nama_usaha', 'like', "%{$cari}%")
                ->orWhere('nama_pemilik', 'like', "%{$cari}%")
                ->orWhere('email', 'like', "%{$cari}%")
                ->orWhere('nib', 'like', "%{$cari}%")))
            ->orderByDesc('tanggal_verifikasi')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $jumlah = PengajuanPendaftaran::selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');

        return view('admin.pengajuan.riwayat', compact('pengajuan', 'jumlah', 'filter'));
    }

    /** FR-09: data usaha, jawaban, skor per indikator, total, dan rekomendasi. */
    public function show($id)
    {
        $pengajuan = PengajuanPendaftaran::with([
            'jenisUsaha', 'penilaian.levelRekomendasi', 'penilaian.levelAkhir', 'penilaian.detail.indikator',
            'verifikator:id,name',
        ])->findOrFail($id);

        return view('admin.pengajuan.show', [
            'pengajuan' => $pengajuan,
            'riwayat'   => $pengajuan->riwayatDataSama(),
            'whatsapp'  => TautanWhatsapp::untukPengajuan($pengajuan),
            'levels'    => UmkmLevel::orderBy('urutan')->get(),
        ]);
    }

    /** FR-10: setujui sesuai rekomendasi, atau setujui dengan level berbeda (alasan wajib). */
    public function setujui(Request $request, $id)
    {
        $data = $request->validate([
            'level_akhir_id' => ['required', 'exists:umkm_level,id'],
            'alasan'         => ['nullable', 'string', 'max:1000'],
        ], [
            'level_akhir_id.required' => 'Pilih level akhir.',
            'level_akhir_id.exists'   => 'Level yang dipilih tidak tersedia.',
            'alasan.max'              => 'Alasan terlalu panjang (maksimal 1000 karakter).',
        ]);

        try {
            $umkm = $this->layanan->setujui((int) $id, (int) $data['level_akhir_id'], $data['alasan'] ?? null, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', e($e->getMessage()));
        }

        // Back to the detail page, where the Admin can send the WhatsApp message right away.
        return redirect()->route('admin.pengajuan.show', $id)
            ->with('success', e('Pengajuan disetujui. Akun ' . $umkm->user->email . ' aktif dengan level ' . $umkm->level->nama_level . '. Kabari pemilik lewat tombol WhatsApp.'));
    }

    /** FR-10: tolak dengan alasan wajib. */
    public function tolak(Request $request, $id)
    {
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.max'      => 'Alasan terlalu panjang (maksimal 1000 karakter).',
        ]);

        try {
            $this->layanan->tolak((int) $id, $data['alasan_penolakan'], $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', e($e->getMessage()));
        }

        return redirect()->route('admin.pengajuan.show', $id)
            ->with('success', 'Pengajuan ditolak. Kabari pendaftar lewat tombol WhatsApp.');
    }
}
