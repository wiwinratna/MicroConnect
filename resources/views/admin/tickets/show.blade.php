@extends('layouts.admin')

@section('title', 'Kelola Tiket: ' . $ticket->kode_ticket)

@section('content')
<div>
    <div class="container-fluid p-0">
        <div class="kepala-tabel mb-3">
            <div>
                <h1 class="h3 mb-1"><strong>{{ $ticket->kode_ticket }}</strong></h1>
                <p class="text-muted mb-0">UMKM: <strong>{{ $ticket->umkm->nama_usaha ?? '-' }}</strong></p>
                <p class="text-muted mb-0">Kategori: {{ $ticket->kategori }} | Judul: {{ $ticket->judul }}</p>
            </div>
            <a href="{{ route('admin.tickets.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header kepala-tabel">
                        <h2 class="card-title">Riwayat Konsultasi</h2>
                    <form action="{{ route('admin.tickets.status', $ticket->id) }}" method="POST" class="saring">
                        @csrf
                        @method('PATCH')
                        <label class="mb-0" for="status">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="Open" {{ $ticket->status === 'Open' ? 'selected' : '' }}>Menunggu</option>
                            <option value="In Progress" {{ $ticket->status === 'In Progress' ? 'selected' : '' }}>Diproses</option>
                            <option value="Resolved" {{ $ticket->status === 'Resolved' ? 'selected' : '' }}>Selesai</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </form>
                    </div>
                    <div class="card-body" style="background-color: var(--mn-bg-body);">
                        
                        @foreach($ticket->messages as $msg)
                            @php
                                $isAdmin = $msg->user->user_group === 'admin';
                            @endphp
                            
                            <div class="d-flex mb-4 {{ $isAdmin ? 'justify-content-end' : 'justify-content-start' }}">
                                <div class="card border mb-0 shadow-sm" style="max-width: 75%; border-radius: 12px; {{ $isAdmin ? 'background-color: #dcf8c6; border-color: #c4e5ac;' : 'background-color: var(--mn-surface); border-color: var(--mn-border-color);' }}">
                                    <div class="card-header py-2 px-3 border-bottom-0 bg-transparent">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-bold mb-0 text-dark">
                                                @if($isAdmin)
                                                    <i class="align-middle text-success" data-feather="shield"></i> Anda (KADIN)
                                                @else
                                                    <i class="align-middle text-primary" data-feather="user"></i> {{ $ticket->umkm->nama_usaha ?? 'UMKM' }}
                                                @endif
                                            </span>
                                            <small class="text-muted ms-3" style="font-size: 0.8rem;">
                                                {{ \Carbon\Carbon::parse($msg->created_at)->translatedFormat('j M Y, H.i') }}
                                            </small>
                                        </div>
                                    </div>
                                    <div class="card-body py-2 px-3">
                                        <p class="mb-0 text-dark" style="white-space: pre-wrap;">{{ $msg->message }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                    </div>

                    @if($ticket->status !== 'Resolved')
                    <div class="card-footer bg-white border-top">
                        <form action="{{ route('admin.tickets.reply', $ticket->id) }}" method="POST">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label" for="message">Balasan</label>
                                <textarea name="message" id="message" class="form-control" rows="3" placeholder="Tulis jawaban" required></textarea>
                            </div>
                            <div class="text-end">
                                <button type="submit" class="btn btn-primary"><i class="align-middle" data-feather="send"></i> Balas & tandai Diproses</button>
                            </div>
                        </form>
                    </div>
                    @else
                    <div class="card-footer bg-light text-center py-4 border-top">
                        <span class="text-muted fw-bold"><i class="align-middle text-success" data-feather="check-circle"></i> Tiket ini sudah selesai.</span>
                        <br>
                        <small class="text-muted">Ubah status di atas untuk membuka lagi.</small>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
