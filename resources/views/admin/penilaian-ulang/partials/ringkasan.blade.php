{{-- Who and when, the recommendation, then every answer in one table. In the bookkeeping column the
     figure has its own line and the remark the next one. --}}
<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="row">
      <div class="col-lg-6">
        <div class="pn-baris"><span>Nama UMKM</span><b>: {{ $penilaian->umkm?->nama_usaha }}</b></div>
        <div class="pn-baris"><span>Periode</span><b>: {{ ucfirst($penilaian->periode?->nama ?? '') }}</b></div>
        <div class="pn-baris"><span>Tanggal dikirim</span><b>: {{ $penilaian->tanggal_penilaian?->translatedFormat('j M Y') }}</b></div>
      </div>
      <div class="col-lg-6">
        <div class="pn-baris"><span>Level saat ini</span><b>: {{ $levelSaatIni?->nama_level ?? '-' }}</b></div>
        <div class="pn-baris"><span>Rekomendasi sistem</span><b>: {{ $penilaian->levelRekomendasi?->nama_level }}</b></div>
        <div class="pn-baris"><span>Perubahan</span><b>: {{ ucfirst($penilaian->arah_rekomendasi) }}</b></div>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm mt-3">
  <div class="card-body">
    <h2 class="h5 mb-3">Jawaban UMKM</h2>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr><th class="kol-no">No.</th><th>Pertanyaan</th><th>Jawaban sebelumnya</th><th>Jawaban sekarang</th><th>Catatan di sistem</th><th class="text-end">Skor</th></tr>
        </thead>
        <tbody>
          @foreach($penilaian->detail as $d)
            @php $buku = $pembukuan->get($d->indikator_id); @endphp
            <tr>
              <td class="kol-no">{{ $loop->iteration }}</td>
              <td>{{ $d->indikator?->nama }}</td>
              <td>{{ $sebelumnyaPerIndikator->get($d->indikator_id)?->teks_pilihan ?? '-' }}</td>
              <td>
                {{ $d->teks_pilihan }}
                @if(in_array($d->pilihan_id, $luarBatas, true))
                  <div class="small text-danger">Di luar batas mikro</div>
                @endif
              </td>
              <td>
                @if($buku && $buku['nilai'] !== null)
                  <div>{{ rupiah($buku['nilai']) }}</div>
                  @if($buku['diubah'])
                    <div class="small text-danger">Tidak sesuai jawaban, saran sistem: {{ $buku['disarankan'] }}</div>
                  @elseif($buku['disarankan'])
                    <div class="small text-success">Sesuai jawaban</div>
                  @endif
                @else
                  -
                @endif
              </td>
              <td class="text-end">{{ $d->skor }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr class="fw-bold"><td colspan="5">Total skor</td><td class="text-end">{{ $penilaian->total_skor }}</td></tr>
        </tfoot>
      </table>
    </div>

    @if($pembukuan->whereNotNull('nilai')->isNotEmpty())
      <p class="text-muted small mt-2 mb-0">Catatan di sistem dihitung dari {{ $penilaian->data_sistem['hari_data'] ?? 0 }} hari pembukuan.</p>
    @endif
  </div>
</div>
