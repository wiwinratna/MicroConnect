{{-- Top bar search: finds a menu page by name (reads the sidebar links in the browser). --}}
<div class="mn-cari" role="search">
    <i data-lucide="search"></i>
    <input type="search" class="js-cari-menu" placeholder="Cari fitur atau informasi..." autocomplete="off"
           aria-label="Cari fitur" aria-controls="mnCariHasil" aria-expanded="false">
    <ul class="mn-cari-hasil" id="mnCariHasil" role="listbox" hidden></ul>
</div>
