@extends('exports.pdf.layout')

@section('content')
@forelse($bukuBesar as $kode => $akunBuku)
    <div style="margin-bottom: 25px;">
        <table class="mb-2 table table-hover table-borderless align-middle">
            <tr>
                <td style="border:none; padding:0;"><strong>Nama akun:</strong> {{ $kode }} - {{ $akunBuku['nama_akun'] }}</td>
                <td style="border:none; padding:0;" class="text-right"><strong>Posisi normal:</strong> {{ $akunBuku['posisi'] }}</td>
            </tr>
        </table>
        
        <table>
            <thead class="table-light">
                <tr>
                    <th width="5%">No.</th>
                    <th width="15%">Tanggal</th>
                    <th width="35%">Keterangan</th>
                    <th class="text-right" width="15%">Debit (Rp)</th>
                    <th class="text-right" width="15%">Kredit (Rp)</th>
                    <th class="text-right" width="20%">Saldo berjalan</th>
                </tr>
            </thead>
            <tbody>
                @php $saldoRunning = 0; @endphp
                @foreach($akunBuku['items'] as $j)
                    @php
                        if ($akunBuku['posisi'] === 'Debit') {
                            $saldoRunning += ($j->debit - $j->kredit);
                        } else {
                            $saldoRunning += ($j->kredit - $j->debit);
                        }
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('j M Y') }}</td>
                        <td>{{ $j->keterangan }}</td>
                        <td  class="text-right text-end fw-medium">{{ format_angka($j->debit) }}</td>
                        <td  class="text-right text-end fw-medium">{{ format_angka($j->kredit) }}</td>
                        <td  class="text-right text-end fw-medium">{{ format_angka($saldoRunning) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-right">Total akun {{ $kode }}</th>
                    <th class="text-right">{{ format_angka($akunBuku['total_debit']) }}</th>
                    <th class="text-right">{{ format_angka($akunBuku['total_kredit']) }}</th>
                    <th class="text-right">{{ format_angka($akunBuku['saldo_akhir']) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
@empty
    <p class="text-center">Tidak ada data transaksi di periode ini.</p>
@endforelse
@endsection
