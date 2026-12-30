{{-- Bell with the number of unread notifications. $url: notification page, $jumlah: unread count. --}}
<a class="mn-icon-btn mn-lonceng" href="{{ $url }}" title="Notifikasi"
   aria-label="Notifikasi{{ $jumlah ? ', ' . $jumlah . ' belum dibaca' : '' }}">
    <i data-lucide="bell"></i>
    @if($jumlah)<span class="mn-lonceng-angka">{{ $jumlah > 99 ? '99+' : $jumlah }}</span>@endif
</a>
