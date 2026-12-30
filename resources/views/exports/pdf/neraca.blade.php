@extends('exports.pdf.layout')

@section('content')
@php
    $angka = fn ($n) => $n < 0 ? '(' . format_angka(abs($n)) . ')' : format_angka($n);
    $kelompok = [
        'Aset Lancar' => $asetLancar,
        'Aset Tidak Lancar' => $asetTidakLancar,
    ];
    $kelompokUtang = [
        'Utang Jangka Pendek' => $utangPendek,
        'Utang Jangka Panjang' => $utangPanjang,
    ];
@endphp

@unless($seimbang)
    <p style="color:#b45309;">Neraca belum seimbang: selisih {{ $angka($selisih) }}.</p>
@endunless

<table style="width: 80%; margin: 0 auto;">
    <thead><tr><th colspan="2">ASET</th></tr></thead>
    <tbody>
        @foreach($kelompok as $judul => $akun)
            <tr><td colspan="2" class="text-bold">{{ $judul }}</td></tr>
            @forelse($akun as $a)
                <tr><td style="padding-left:20px;">{{ $a['kode'] }} - {{ $a['nama'] }} {{ \App\Services\CalkService::rujukan($calk ?? null, $a['kode']) }}</td><td class="text-right">{{ $angka($a['saldo']) }}</td></tr>
            @empty
                <tr><td colspan="2" style="padding-left:20px; color:#777;">Tidak ada saldo</td></tr>
            @endforelse
        @endforeach
        <tr><td class="text-bold bg-light">TOTAL ASET</td><td class="text-right text-bold bg-light">{{ $angka($totalAset) }}</td></tr>
    </tbody>
</table>

<table style="width: 80%; margin: 0 auto;">
    <thead><tr><th colspan="2">UTANG DAN MODAL</th></tr></thead>
    <tbody>
        @foreach($kelompokUtang as $judul => $akun)
            <tr><td colspan="2" class="text-bold">{{ $judul }}</td></tr>
            @forelse($akun as $a)
                <tr><td style="padding-left:20px;">{{ $a['kode'] }} - {{ $a['nama'] }} {{ \App\Services\CalkService::rujukan($calk ?? null, $a['kode']) }}</td><td class="text-right">{{ $angka($a['saldo']) }}</td></tr>
            @empty
                <tr><td colspan="2" style="padding-left:20px; color:#777;">Tidak ada saldo</td></tr>
            @endforelse
        @endforeach
        <tr><td class="text-bold">Total Utang @if(!$utangPendek && !$utangPanjang){{ \App\Services\CalkService::rujukan($calk ?? null, 'utang') }}@endif</td><td class="text-right text-bold">{{ $angka($totalUtang) }}</td></tr>
        <tr><td colspan="2" class="text-bold">Modal {{ \App\Services\CalkService::rujukan($calk ?? null, 'modal') }}</td></tr>
        <tr><td style="padding-left:20px;">Modal pemilik (setoran dikurangi prive)</td><td class="text-right">{{ $angka($modalPemilik) }}</td></tr>
        <tr><td style="padding-left:20px;">{{ $labaDitahan >= 0 ? 'Laba ditahan' : 'Rugi ditahan' }}</td><td class="text-right">{{ $angka($labaDitahan) }}</td></tr>
        <tr><td class="text-bold">Total Modal</td><td class="text-right text-bold">{{ $angka($totalModal) }}</td></tr>
        <tr><td class="text-bold bg-light">TOTAL UTANG DAN MODAL</td><td class="text-right text-bold bg-light">{{ $angka($totalUtangModal) }}</td></tr>
    </tbody>
</table>
@endsection
