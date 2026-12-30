{{-- One group of balance sheet accounts: $judul, $akun (list of [kode, nama, saldo]). --}}
<tr><td colspan="2" class="fw-semibold pt-3">{{ $judul }}</td></tr>
@forelse($akun as $a)
    <tr>
        <td class="ps-4">{{ $a['kode'] }} &middot; {{ $a['nama'] }} <span class="text-muted fw-normal">{{ \App\Services\CalkService::rujukan($calk ?? null, $a['kode']) }}</span></td>
        <td class="text-end">{{ $a['saldo'] < 0 ? '(' . rupiah(abs($a['saldo'])) . ')' : rupiah($a['saldo']) }}</td>
    </tr>
@empty
    <tr><td class="ps-4 text-muted" colspan="2">Tidak ada saldo</td></tr>
@endforelse
