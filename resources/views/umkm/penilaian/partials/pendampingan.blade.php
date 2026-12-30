{{-- Mentoring offer from KADIN (FR-37): the UMKM chooses all, some, or none, once (BR-16). --}}
@if($n->pendampingan->isNotEmpty())
	<div class="card mb-3" id="pendampingan-{{ $n->id }}">
		<div class="card-body pn-kartu">
			@if($n->respon_pendampingan_pada === null)
				<p class="pn-judul mb-1">Tawaran Pendampingan dari KADIN</p>
				<p class="pn-lead">Pilih yang ingin diikuti. Hanya bisa dikirim sekali.</p>

				<form method="POST" action="{{ route('umkm.penilaian.pendampingan', $n->id) }}" class="form-pendampingan">
					@csrf
					<div class="pn-pilihan mb-3">
						@foreach($n->pendampingan as $t)
							<label class="pn-ubin" for="pilih-{{ $n->id }}-{{ $t->opsi_id }}">
								<input type="checkbox" name="pilih[]" value="{{ $t->opsi_id }}"
									id="pilih-{{ $n->id }}-{{ $t->opsi_id }}" @checked($t->opsi?->kelompok === 'inti')>
								<span>{{ $t->opsi?->nama }}@if($t->opsi?->deskripsi)<span class="d-block text-muted small">{{ $t->opsi->deskripsi }}</span>@endif</span>
							</label>
						@endforeach
					</div>
					<div class="pn-aksi">
						<button type="submit" name="aksi" value="tolak" class="btn btn-outline-secondary">Tidak Perlu</button>
						<button type="submit" name="aksi" value="ikuti" class="btn btn-primary">Ikuti yang Dipilih</button>
					</div>
				</form>
			@else
				<p class="pn-judul mb-2">Pendampingan</p>
				<dl class="mb-0">
					@foreach($n->pendampingan as $t)
						<div class="pn-baris">
							<dt>{{ $t->opsi?->nama }}</dt>
							<dd>: {{ ['selesai' => 'Selesai', 'dipilih' => 'Diikuti'][$t->status] ?? 'Tidak Diikuti' }}</dd>
						</div>
					@endforeach
				</dl>
			@endif
			<p class="small mt-3 mb-0"><a href="{{ route('umkm.tickets.index') }}">Tanya lewat Tiket</a></p>
		</div>
	</div>
@endif
