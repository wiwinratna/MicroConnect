@extends('exports.pdf.layout')

@section('content')
<table>
    <thead class="table-light">
        <tr>
            <th>No.</th>
            <th>Tanggal</th>
            <th>No. Referensi</th>
            <th>Kode akun</th>
            <th>Nama akun</th>
            <th>Keterangan</th>
            <th class="text-right">Debit</th>
            <th class="text-right">Kredit</th>
        </tr>
    </thead>
    <tbody>
        @php 
            $tDebit = 0; $tKredit = 0; 
        @endphp
        {{-- Debit lines first, credit lines indented, date once per entry --}}
        @forelse(\App\Helpers\JurnalTampilan::baris($jurnal) as $b)
            @php 
                $j = $b['j'];
                $tDebit += $j->debit; 
                $tKredit += $j->kredit; 
            @endphp
            <tr>
                <td>{{ $b['awal'] ? $b['no'] : '' }}</td>
                <td>{{ $b['awal'] ? \Carbon\Carbon::parse($j->tanggal)->translatedFormat('j M Y') : '' }}</td>
                <td>{{ $b['awal'] ? $j->ref_tipe : '' }}</td>
                <td>{{ $j->kode_akun }}</td>
                <td style="{{ $b['kredit'] ? 'padding-left: 24px;' : '' }}">{{ $j->nama_akun }}</td>
                <td>{{ $b['awal'] ? $j->keterangan : '' }}</td>
                <td  class="text-right text-end fw-medium">{{ format_angka($j->debit) }}</td>
                <td  class="text-right text-end fw-medium">{{ format_angka($j->kredit) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center">Tidak ada data transaksi.</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="6" class="text-right">Total</th>
            <th class="text-right">{{ format_angka($tDebit) }}</th>
            <th class="text-right">{{ format_angka($tKredit) }}</th>
        </tr>
    </tfoot>
</table>
@endsection
