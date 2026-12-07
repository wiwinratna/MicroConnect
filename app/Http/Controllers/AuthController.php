<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Umkm;
use App\Models\PengajuanPendaftaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // =========================
    // FORM LOGIN (one page, role tab)
    // =========================

    /**
     * One login page for admin and UMKM. The tab (?peran=admin) only picks the look;
     * where the user lands is decided by the account's user_group.
     */
    public function showLoginForm(Request $request)
    {
        $peran = old('peran', $request->query('peran')) === 'admin' ? 'admin' : 'umkm';

        return view('auth.login', ['peran' => $peran]);
    }

    // Old addresses stay valid (bookmarks, sent messages) and open the matching tab.
    public function redirectUmkmLogin()
    {
        session()->reflash();

        return redirect()->route('login');
    }

    public function redirectAdminLogin()
    {
        session()->reflash();

        return redirect()->route('login', ['peran' => 'admin']);
    }

    // =========================
    // LOGIN (admin and UMKM)
    // =========================
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ]);

        if (!Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            // Calon UMKM belum punya akun: beri tahu bahwa pendaftarannya masih menunggu.
            // The latest submission decides; the rejection reason itself is shown only on the
            // status page, which also needs the WhatsApp number.
            $statusTerakhir = PengajuanPendaftaran::where('email', strtolower(trim((string) $request->email)))
                ->latest('id')->value('status');

            return back()->withErrors([
                'email' => match ($statusTerakhir) {
                    'menunggu' => 'Pendaftaran Anda masih menunggu verifikasi Admin.',
                    'ditolak'  => 'Pendaftaran Anda belum disetujui. Lihat alasannya di halaman Cek status pendaftaran.',
                    default    => 'Email atau password salah.',
                },
            ])->onlyInput('email', 'peran');
        }

        $request->session()->regenerate();

        // The account decides the destination, whatever tab was chosen.
        $grup = auth()->user()->user_group;
        if ($grup === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($grup !== 'pelakuusaha') {
            return $this->tolakLogin($request, 'Akun ini tidak memiliki akses ke MINECT.');
        }

        // FR-07 / BR-07: hanya akun UMKM berstatus aktif yang boleh login.
        $umkm = auth()->user()->umkm;
        if ($umkm && $umkm->status !== 'aktif') {
            return $this->tolakLogin($request, 'Akun Anda sedang nonaktif. Hubungi Admin KADIN.');
        }

        // Jika user harus ganti password sementara
        if (auth()->user()->must_change_password) {
            return redirect()->route('password.change')
                ->with('warning', 'Anda harus mengganti password sementara terlebih dahulu.');
        }

        $tujuan = redirect()->route('umkm.dashboard');

        // Masih memakai kata sandi awal: tawarkan ganti lewat pop up (boleh dilewati).
        // Dicek sekali saat login supaya tidak ada pemeriksaan hash di setiap halaman.
        $sandiAwal = config('minect.initial_password');
        if (filled($sandiAwal) && Hash::check($sandiAwal, auth()->user()->password)) {
            $tujuan->with('saran_ganti_sandi', true);
        }

        // Profile not completed yet: remind after login (shown after the password pop up).
        if (auth()->user()->umkm?->profilPerluDilengkapi()) {
            $tujuan->with('ingatkan_profil', true);
        }

        return $tujuan;
    }

    /** Signs the user out again and returns to the login page with the reason. */
    private function tolakLogin(Request $request, string $pesan)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()->withErrors(['email' => $pesan])->onlyInput('email', 'peran');
    }

    // =========================
    // REGISTER UMKM -> lihat PendaftaranController (v1.1: pengajuan, bukan akun langsung)
    // =========================

    // =========================
    // LOGOUT
    // =========================
    public function logout(Request $request)
    {
        $role = auth()->check() ? auth()->user()->user_group : null;

        auth()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Back to the one login page, on the tab of the last role.
        return redirect()->route('login', $role === 'admin' ? ['peran' => 'admin'] : []);
    }

    // =========================
    // GANTI PASSWORD (WAJIB)
    // =========================

    /**
     * Form ganti password sementara.
     * Ditampilkan saat user dengan must_change_password=true login.
     */
    public function changePassword()
    {
        return view('auth.change-password');
    }

    /**
     * Proses ganti password sementara.
     */
    public function updatePassword(Request $request)
    {
        // FR-13: password lama wajib benar, konfirmasi harus cocok, dan password baru harus berbeda.
        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:6|confirmed|different:current_password',
        ], [
            'current_password.required'         => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama salah.',
            'password.required'                 => 'Password baru wajib diisi.',
            'password.confirmed'                => 'Konfirmasi password tidak cocok.',
            'password.min'                      => 'Password minimal 6 karakter.',
            'password.different'                => 'Password baru harus berbeda dari password lama.',
        ]);

        $user = auth()->user();
        $user->update([
            'password'             => Hash::make($request->password),
            'must_change_password' => false,
        ]);

        $tujuan = $user->user_group === 'admin' ? 'admin.dashboard' : 'umkm.dashboard';

        return redirect()->route($tujuan)
            ->with('success', 'Password berhasil diubah. Selamat menggunakan sistem!');
    }
}
