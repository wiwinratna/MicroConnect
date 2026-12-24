{{-- Recommendation first, then the answers in one table. The earlier answer has its own column
     ("Sama" when unchanged), and the bookkeeping figure sits next to the answer it belongs to. --}}
<div class="card border-0 shadow-sm">
  <div class="card-body">
    <p class="pn-sub">Rekomendasi sistem</p>
    <p class="mb-3">
      <span class="pn-level d-block">{{ $penilaian->levelRekomendasi?->nama_level }}</span>
      Level saat ini: {{ $levelSaatIni?->nama_level ?? '-' }}
      <span class="badge bg-{{ ['naik' => 'success', 'turun' => 'danger'][$penilaian->arah_rekomendasi] ?? 'secondary' }} ms-1">{{ ucfirst($penilaian->arah_rekomendasi) }}</span>
    </p>

    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr><th>Pertanyaan</th><th>Jawaban lalu</th><th>Jawaban sekarang</th><th>Pembukuan sistem</th><th class="text-end">Skor</th></tr>
        </thead>
        <tbody>
          @foreach($penilaian->detail as $d)
            @php
              $lalu = $sebelumnyaPerIndikator->get($d->indikator_id)?->teks_pilihan;
              $buku = $pembukuan->get($d->indikator_id);
            @endphp
            <tr>
              <td>{{ $d->indikator?->nama }}</td>
              <td class="text-muted">{{ $lalu === $d->teks_pilihan ? 'Sama' : ($lalu ?? '-') }}</td>
              <td>
                {{ $d->teks_pilihan }}
                @if(in_array($d->pilihan_id, $luarBatas, true))
                  <span class="badge bg-warning text-dark ms-1">Di luar batas mikro</span>
                @endif
              </td>
              <td>
                @if($buku && $buku['nilai'] !== null)
                  {{ rupiah($buku['nilai']) }}
                  @if($buku['diubah'])
                    <span class="d-block small text-danger">Tidak sesuai jawaban. Saran sistem: {{ $buku['disarankan'] }}</span>
                  @elseif($buku['disarankan'])
                    <span class="small text-success ms-1">Sesuai jawaban</span>
                  @endif
                @else
                  <span class="text-muted">-</span>
                @endif
              </td>
              <td class="text-end">{{ $d->skor }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr class="fw-bold"><td colspan="4">Total skor</td><td class="text-end">{{ $penilaian->total_skor }}</td></tr>
        </tfoot>
      </table>
    </div>

    @if($pembukuan->whereNotNull('nilai')->isNotEmpty())
      <p class="text-muted small mt-2 mb-0">
        Angka pembukuan berasal dari {{ $penilaian->data_sistem['hari_data'] ?? 0 }} hari data saat penilaian dikirim.
      </p>
    @endif
  </div>
</div>
