@extends('exports.pdf.layout')

@section('content')
@php
    $angka = fn ($n) => $n < 0 ? '(' . format_angka(abs($n)) . ')' : format_angka($n);
@endphp

@unless($calk['seimbang'])
    <p style="color:#b45309;">Neraca bulan ini belum seimbang.</p>
@endunless

@foreach(['1. Umum' => $calk['umum'], '2. Kebijakan Akuntansi' => $calk['kebijakan']] as $judul => $isi)
    <p class="text-bold">{{ $judul }}</p>
    @if($loop->last)<p>{{ $calk['pernyataan'] }}</p>@endif
    <table>
        <tbody>
            @foreach($isi as $label => $nilai)
                <tr><td style="width:30%;">{{ $label }}</td><td>{{ $nilai }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endforeach

<p class="text-bold">3. Rincian Akun (Rp)</p>
<table>
    <tbody>
        @foreach($calk['rincian'] as $k)
            @if($k['baris'])
                <tr><td colspan="2" class="text-bold">{{ $k['judul'] }}</td></tr>
                @foreach($k['baris'] as $b)
                    <tr><td style="padding-left:20px;">{{ $b['nama'] }}</td><td class="text-right">{{ $angka($b['saldo']) }}</td></tr>
                @endforeach
            @endif
            <tr><td class="text-bold bg-light">Total {{ $k['judul'] }}</td><td class="text-right text-bold bg-light">{{ $angka($k['total']) }}</td></tr>
        @endforeach
    </tbody>
</table>

<p class="text-bold">4. Catatan Tambahan</p>
<p>{!! nl2br(e($calk['catatan'] ?: 'Tidak ada catatan tambahan.')) !!}</p>
@endsection
