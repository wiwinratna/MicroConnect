{{-- Mentoring offer from KADIN (FR-37): the UMKM chooses all, some, or none, once (BR-16). --}}
@php
  $tawaran = $n->pendampingan;
@endphp

@if($tawaran->isNotEmpty())
  <div class="border rounded p-3 mt-3" id="pendampingan-{{ $n->id }}">
    <h6 class="mb-1"><i data-lucide="hand-helping" class="me-1"></i>Tawaran pendampingan dari KADIN</h6>

    @if($n->respon_pendampingan_pada === null)
      <p class="small text-muted mb-2">
        Berdasarkan hasil penilaian ini, KADIN menawarkan pendampingan berikut. Centang yang ingin Anda ikuti,
        lalu tekan <strong>Ikuti yang dipilih</strong>. Pilihan hanya bisa dikirim sekali.
      </p>

      <form method="POST" action="{{ route('umkm.penilaian.pendampingan', $n->id) }}" class="form-pendampingan">
        @csrf
        @foreach($tawaran as $t)
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" name="pilih[]" value="{{ $t->opsi_id }}"
                   id="pilih-{{ $n->id }}-{{ $t->opsi_id }}" @checked($t->opsi?->kelompok === 'inti')>
            <label class="form-check-label small" for="pilih-{{ $n->id }}-{{ $t->opsi_id }}">
              <strong>{{ $t->opsi?->nama }}</strong>
              @if($t->opsi?->kelompok === 'opsional')<span class="badge bg-light text-muted border ms-1">opsional</span>@endif
              @if($t->opsi?->deskripsi)<span class="d-block text-muted">{{ $t->opsi->deskripsi }}</span>@endif
            </label>
          </div>
        @endforeach

        <div class="d-flex flex-wrap gap-2 mt-2">
          <button type="submit" name="aksi" value="ikuti" class="btn btn-primary btn-sm">Ikuti yang dipilih</button>
          <button type="submit" name="aksi" value="tolak" class="btn btn-outline-secondary btn-sm">Tidak perlu</button>
        </div>
      </form>
    @else
      <p class="small text-muted mb-2">Jawaban Anda dikirim {{ $n->respon_pendampingan_pada->format('d/m/Y H:i') }}.</p>
      <ul class="list-unstyled small mb-2">
        @foreach($tawaran as $t)
          <li class="mb-1">
            {{ $t->opsi?->nama }}
            @if($t->status === 'selesai')
              <span class="badge bg-success">Selesai</span>
            @elseif($t->status === 'dipilih')
              <span class="badge bg-primary">Diikuti</span>
            @else
              <span class="badge bg-light text-muted border">Tidak diikuti</span>
            @endif
          </li>
        @endforeach
      </ul>
    @endif

    <p class="small mb-0">
      Ada pertanyaan soal pendampingan? <a href="{{ route('umkm.tickets.index') }}">Tanya lewat tiket</a>.
    </p>
  </div>
@endif
