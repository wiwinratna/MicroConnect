{{-- The four figures of a dashboard in one panel: label, figure, one short note.
     $angka: list of ['label', 'nilai', 'ket', 'url', optional 'kelas']. --}}
<div class="angka-grid">
    @foreach($angka as $a)
        <div class="angka-sel kartu-klik">
            <div class="angka-label">{{ $a['label'] }}</div>
            <div class="angka-nilai {{ $a['kelas'] ?? '' }}">{{ $a['nilai'] }}</div>
            <div class="angka-ket">{{ $a['ket'] }}</div>
            <a href="{{ $a['url'] }}" class="stretched-link"><span class="visually-hidden">Lihat rincian {{ $a['label'] }}</span></a>
        </div>
    @endforeach
</div>
