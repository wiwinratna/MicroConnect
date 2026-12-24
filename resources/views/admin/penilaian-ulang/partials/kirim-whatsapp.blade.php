{{-- Admin sends the result (period, level, mentoring offer) from their own WhatsApp (wa.me). --}}
@php $whatsapp = \App\Services\Notifikasi\TautanWhatsapp::untukHasilPenilaian($penilaian); @endphp

@if($whatsapp)
  <div class="card border-0 shadow-sm mt-3" id="kirim-hasil-whatsapp">
    <div class="card-body d-flex flex-wrap gap-3 align-items-start justify-content-between">
      <div class="flex-grow-1" style="min-width: 260px; max-width: 760px;">
        <h2 class="h5 mb-1">Kabari UMKM lewat WhatsApp</h2>
        <p class="text-muted small mb-1">Ke {{ $whatsapp['nomor'] }}. Pesan bisa diubah sebelum dikirim.</p>
        <details>
          <summary class="small">Lihat isi pesan</summary>
          <div class="border rounded p-2 mt-2 small bg-light" style="white-space: pre-line;">{{ $whatsapp['isi'] }}</div>
        </details>
      </div>
      <a href="{{ $whatsapp['url'] }}" target="_blank" rel="noopener" class="btn btn-success text-nowrap">
        <i data-lucide="message-circle" class="align-middle me-1"></i>Kirim hasil lewat WA
      </a>
    </div>
  </div>
@endif
