<?php

namespace Tests\Feature;

use App\Models\IuranBulanan;
use App\Models\IuranPeriode;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\IuranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Dues notices over WhatsApp (2026-12-10): a notice when a bill is generated, and a reminder
 * that Admin sends by hand to unpaid bills (bulk button or the per-row wa.me link).
 */
class NotifikasiIuranTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-26 10:00:00');
        $this->siapkanK3();
    }

    private function umkm(string $nama, ?string $wa = '081211110000'): User
    {
        return $this->buatUmkm(['nama_usaha' => $nama, 'no_whatsapp' => $wa], 'L1');
    }

    private function buatPeriodeLewatAdmin(User $admin)
    {
        return $this->sebagai($admin)->post(route('admin.iuran-periode.store'), [
            'periode' => '2026-11', 'nominal_default' => 50000, 'jatuh_tempo' => '2026-11-30',
        ]);
    }

    private function isi(string $jenis, string $saluran, int $umkmId): ?string
    {
        return Notifikasi::where('jenis', $jenis)->where('saluran', $saluran)->where('umkm_id', $umkmId)->value('isi');
    }

    public function test_new_period_sends_bill_notice_by_whatsapp_and_app_copy(): void
    {
        $u = $this->umkm('Toko Iuran');

        $this->buatPeriodeLewatAdmin($this->buatAdminK3())->assertSessionHas('success');

        $wa = $this->isi('iuran_terbit', 'whatsapp', $u->umkm->id);
        $this->assertStringContainsString('Tagihan iuran MINNECT bulan November 2026 sudah terbit.', $wa);
        $this->assertStringContainsString('Nama usaha: Toko Iuran', $wa);
        $this->assertStringContainsString('Nominal: ' . rupiah(50000), $wa);
        $this->assertStringContainsString('Jatuh tempo: 30 November 2026', $wa);
        $this->assertStringContainsString(route('login'), $wa);
        $this->assertNotNull($this->isi('iuran_terbit', 'aplikasi', $u->umkm->id));
    }

    public function test_umkm_without_whatsapp_number_still_gets_app_copy(): void
    {
        $u = $this->umkm('Toko Tanpa WA', null);

        $this->buatPeriodeLewatAdmin($this->buatAdminK3());

        $this->assertNull($this->isi('iuran_terbit', 'whatsapp', $u->umkm->id));
        $this->assertNotNull($this->isi('iuran_terbit', 'aplikasi', $u->umkm->id));
    }

    public function test_only_newly_generated_bills_send_a_notice(): void
    {
        $lama = $this->umkm('Toko Lama');
        app(IuranService::class)->getOrCreate($lama->umkm->id, '2026-11'); // lazy bill on page open: silent
        $this->assertSame(0, Notifikasi::count());

        $baru = $this->umkm('Toko Baru');
        app(IuranService::class)->generateMonthly('2026-11'); // monthly schedule without a master period
        app(IuranService::class)->generateMonthly('2026-11'); // run twice: nothing new

        $this->assertNull($this->isi('iuran_terbit', 'aplikasi', $lama->umkm->id));
        $this->assertSame(1, Notifikasi::where('jenis', 'iuran_terbit')->where('saluran', 'aplikasi')->where('umkm_id', $baru->umkm->id)->count());
    }

    public function test_reminder_goes_only_to_unpaid_bills_and_says_when_overdue(): void
    {
        $admin = $this->buatAdminK3();
        $belum = $this->umkm('Toko Belum');
        $lunas = $this->umkm('Toko Lunas');
        $this->buatPeriodeLewatAdmin($admin);
        IuranBulanan::where('umkm_id', $lunas->umkm->id)->first()->markLunas();
        $periode = IuranPeriode::firstOrFail();

        $this->travelTo('2026-12-02 09:00:00');
        $this->sebagai($admin)->post(route('admin.iuran-periode.pengingat', $periode->id))
            ->assertSessionHas('success', 'Pengingat iuran dikirim ke 1 UMKM yang belum bayar.');

        $wa = $this->isi('iuran_pengingat', 'whatsapp', $belum->umkm->id);
        $this->assertStringContainsString('Pengingat iuran MINNECT bulan November 2026.', $wa);
        $this->assertStringContainsString('Status: sudah lewat jatuh tempo', $wa);
        $this->assertNull($this->isi('iuran_pengingat', 'aplikasi', $lunas->umkm->id));
    }

    public function test_reminder_before_due_date_has_no_overdue_line(): void
    {
        $admin = $this->buatAdminK3();
        $u = $this->umkm('Toko Tepat');
        $this->buatPeriodeLewatAdmin($admin);

        $this->sebagai($admin)->post(route('admin.iuran-periode.pengingat', IuranPeriode::firstOrFail()->id));

        $this->assertStringNotContainsString('lewat jatuh tempo', $this->isi('iuran_pengingat', 'whatsapp', $u->umkm->id));
    }

    public function test_reminder_when_everything_is_paid_sends_nothing(): void
    {
        $admin = $this->buatAdminK3();
        $u = $this->umkm('Toko Rajin');
        $this->buatPeriodeLewatAdmin($admin);
        IuranBulanan::where('umkm_id', $u->umkm->id)->first()->markLunas();

        $this->sebagai($admin)->post(route('admin.iuran-periode.pengingat', IuranPeriode::firstOrFail()->id))
            ->assertSessionHas('warning');

        $this->assertSame(0, Notifikasi::where('jenis', 'iuran_pengingat')->count());
    }

    public function test_monitoring_page_offers_bulk_button_and_wa_link_only_for_unpaid_rows(): void
    {
        $admin = $this->buatAdminK3();
        $this->umkm('Toko Belum', '0812 1111 0000');
        $lunas = $this->umkm('Toko Lunas', '081299990000');
        $this->buatPeriodeLewatAdmin($admin);
        IuranBulanan::where('umkm_id', $lunas->umkm->id)->first()->markLunas();

        $this->sebagai($admin)->get(route('admin.iuran-periode.show', IuranPeriode::firstOrFail()->id))
            ->assertOk()
            ->assertSee('Kirim Pengingat ke yang Belum Bayar')
            ->assertSee('https://wa.me/6281211110000?text=' . rawurlencode('Pengingat iuran MINNECT bulan November 2026.'), false)
            ->assertDontSee('https://wa.me/6281299990000', false);
    }

    public function test_inboxes_label_dues_notices(): void
    {
        $admin = $this->buatAdminK3();
        $u = $this->umkm('Toko Iuran');
        $this->buatPeriodeLewatAdmin($admin);

        $this->sebagai($u)->get(route('umkm.notifikasi.index'))->assertOk()->assertSee('Tagihan Iuran Terbit');
        $this->sebagai($admin)->get(route('admin.notifikasi.index', ['jenis' => 'iuran_terbit']))
            ->assertOk()->assertSee('Tagihan Iuran Terbit')->assertSee('Toko Iuran');
    }

    public function test_umkm_cannot_send_reminders(): void
    {
        $u = $this->umkm('Toko Iuran');
        $this->buatPeriodeLewatAdmin($this->buatAdminK3());

        $this->sebagai($u)->post(route('admin.iuran-periode.pengingat', IuranPeriode::firstOrFail()->id))
            ->assertRedirect(route('admin.login'));
        $this->assertSame(0, Notifikasi::where('jenis', 'iuran_pengingat')->count());
    }
}
