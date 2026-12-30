{{-- Admin dashboard header, same layout as the UMKM one: greeting, month filter, four figures. --}}
@php
    $namaSapa = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
    $perLevel = $levelCounts->filter(fn ($total, $kode) => filled($kode))
        ->map(fn ($total, $kode) => label_level($kode) . ': ' . $total)->implode(', ');
    $angka = [
        ['label' => 'Total Omzet UMKM', 'nilai' => rupiah($totalOmzet), 'ket' => $periodeString, 'url' => '#daftar-pertumbuhan'],
        ['label' => 'UMKM Aktif', 'nilai' => format_angka($totalUmkmAktif), 'ket' => $perLevel ?: 'Belum ada level',
         'url' => route('admin.umkm.index', ['status' => 'aktif'])],
        ['label' => 'UMKM Tanpa Transaksi', 'nilai' => format_angka($umkmNolTrx), 'ket' => 'Belum mencatat pada periode ini', 'url' => '#perlu-pemantauan'],
        ['label' => 'Tiket Terbuka', 'nilai' => format_angka($openTickets), 'ket' => 'Menunggu balasan KADIN',
         'url' => route('admin.tickets.index', ['status' => 'Open'])],
    ];
@endphp
<section class="dash-atas">
    <div class="dash-head">
        <div>
            <h1 class="h3">Selamat Datang, {{ $namaSapa }}!<span class="visually-hidden mn-peran-kadin">Akun KADIN</span></h1>
            <p>
                @if($jumlahPantau)
                    <a href="#perlu-pemantauan">{{ format_angka($jumlahPantau) }} UMKM Perlu Dipantau</a>
                @else
                    Semua UMKM sehat pada periode ini.
                @endif
            </p>
        </div>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="saring">
            <div class="rentang">
            <i data-lucide="calendar-days"></i>
            @foreach(['start_month' => ['Bulan awal', $startMonth], 'end_month' => ['Bulan akhir', $endMonth]] as $namaBulan => [$labelBulan, $nilaiBulan])
                @if(!$loop->first)<span>Sampai</span>@endif
                <select name="{{ $namaBulan }}" class="form-select" aria-label="{{ $labelBulan }}" required>
                    @foreach($pilihanBulan as $kodeBulan => $namaTampil)
                        <option value="{{ $kodeBulan }}" @selected($kodeBulan === $nilaiBulan)>{{ $namaTampil }}</option>
                    @endforeach
                </select>
            @endforeach
            </div>
            @include('partials.aksi-saring', ['url' => route('admin.dashboard')])
        </form>
    </div>

    @include('partials.angka-dashboard')
</section>
