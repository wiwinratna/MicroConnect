{{-- Received notifications, for KADIN and UMKM. $notifikasi: paginator, $baru: ids unread until now. --}}
<div class="card">
    <div class="table-responsive">
        <table class="tabel-aksi table align-middle mb-0">
            <thead>
                <tr><th class="kol-no">No.</th><th>Waktu</th><th>Notifikasi</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($notifikasi as $n)
                    @php
                        // First line in view; the rest of a longer message opens as its detail.
                        [$awal, $sisa] = array_pad(preg_split('/\R+/u', trim($n->isi), 2), 2, null);
                    @endphp
                    <tr>
                        <td class="kol-no">{{ $notifikasi->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap">{{ $n->created_at?->translatedFormat('j M Y, H.i') }}</td>
                        <td class="notif-isi">
                            <div class="fw-bold">{{ $n->label() }} @if(in_array($n->id, $baru, true))<span class="badge bg-danger ms-1">Baru</span>@endif</div>
                            <div>{{ $awal }}</div>
                            @if($sisa)
                                <details class="pn-label"><summary>Lihat Pesan Lengkap</summary>@include('partials.isi-pesan', ['isi' => $sisa])</details>
                            @endif
                        </td>
                        <td>@if($n->tautan())<a href="{{ $n->tautan() }}" class="btn btn-sm btn-outline-primary">Buka</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada notifikasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $notifikasi->links() }}</div>
