@extends('exports.pdf.layout')

@section('content')
@php
    $angka = fn ($n) => $n < 0 ? '(' . format_angka(abs($n)) . ')' : format_angka($n);
@endphp

@unless($calk['seimbang'])
    <p style="color:#b45309;">Neraca bulan ini belum seimbang.</p>
@endunless

@foreach(['1. Umum' => $calk['umum'], '2. Ikhtisar Kebijakan Akuntansi' => $calk['kebijakan']] as $judul => $isi)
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

@foreach($calk['pos'] as $p)
    <div style="page-break-inside: avoid;">
        <p class="text-bold">{{ $p['nomor'] }}. {{ $p['judul'] }}</p>
        <p>{{ $p['penjelasan'] }}</p>
        @if($p['baris'] || $p['total'] != 0)
            <table>
                <tbody>
                    @foreach($p['baris'] as $b)
                        <tr><td>{{ $b['nama'] }}</td><td class="text-right" style="width:25%;">{{ $angka($b['saldo']) }}</td></tr>
                    @endforeach
                    <tr><td class="text-bold bg-light">Total {{ $p['judul'] }}</td><td class="text-right text-bold bg-light">{{ $angka($p['total']) }}</td></tr>
                </tbody>
            </table>
        @endif
    </div>
@endforeach

<p class="text-bold">{{ $calk['nomorCatatan'] }}. Catatan Tambahan</p>
<p>{!! nl2br(e($calk['catatan'] ?: 'Tidak ada catatan tambahan.')) !!}</p>
@endsection
