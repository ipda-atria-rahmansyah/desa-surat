@extends('layouts.app')

{{--
    Halaman daftar arsip surat.
    Dipakai oleh route arsip.index dan menerima $surat sebagai paginator
    App\Models\Surat dengan relasi warga, jenisSurat, dan pembatalan.user.
--}}

@section('content')
    <div class="app-arsip-page">
        <div class="mb-3">
            <h1 class="app-page-title fw-bold mb-1">Arsip Surat</h1>
            <p class="app-description mb-0">Lihat dan kelola arsip surat yang telah dibuat.</p>
        </div>

        {{-- Form Filter (Total pas 12 kolom di layar lg: 4 + 2 + 2 + 2 + 1 + 1) --}}
        <form class="row g-2 align-items-end mb-3" method="get" action="{{ route('arsip.index') }}" novalidate>
            <div class="col-12 col-lg-4">
                <label class="visually-hidden" for="arsip-search">Pencarian arsip</label>
                <div class="input-group app-arsip-search">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input id="arsip-search" class="form-control" type="search" name="q" value="{{ request('q') }}"
                        placeholder="Cari nomor, warga, atau jenis..." autocomplete="off">
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="visually-hidden" for="tanggal-mulai">Tanggal mulai</label>
                <div class="input-group app-arsip-date">
                    <span class="input-group-text"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                    <input id="tanggal-mulai" class="form-control" type="date" name="tanggal_mulai"
                        value="{{ request('tanggal_mulai') }}" aria-label="Tanggal mulai">
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="visually-hidden" for="tanggal-selesai">Tanggal selesai</label>
                <div class="input-group app-arsip-date">
                    <span class="input-group-text"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                    <input id="tanggal-selesai" class="form-control" type="date" name="tanggal_selesai"
                        value="{{ request('tanggal_selesai') }}" aria-label="Tanggal selesai">
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-2">
                <label class="visually-hidden" for="arsip-status">Status surat</label>
                <select id="arsip-status" class="form-select app-arsip-date" name="status" aria-label="Status surat">
                    <option value="">Semua Status</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                    <option value="dibatalkan" @selected(request('status') === 'dibatalkan')>Dibatalkan</option>
                </select>
            </div>
            <div class="col-6 col-lg-1">
                <a href="{{ route('arsip.index') }}" class="btn btn-outline-secondary app-touch-target w-100"
                    title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    <span class="d-lg-none ms-1">Reset</span>
                </a>
            </div>
            <div class="col-6 col-lg-1">
                <button class="btn btn-primary app-arsip-filter app-touch-target w-100" type="submit"
                    title="Terapkan Filter">
                    <i class="bi bi-funnel-fill" aria-hidden="true"></i>
                    <span class=" ms-1">Filter</span>
                </button>
            </div>
        </form>

        @if ($errors->any())
            <div class="alert alert-danger app-arsip-alert" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="card app-card app-arsip-card">
            <div class="table-responsive">
                <table class="table app-table app-arsip-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Nomor Surat</th>
                            <th scope="col">Tanggal Surat</th>
                            <th scope="col">Nama Warga</th>
                            <th scope="col">Jenis Surat</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($surat as $item)
                            @php
                                $alasanBatal = data_get($item->pembatalan, 'new_values.alasan');
                                $pembatalanPada = data_get($item->pembatalan, 'created_at');
                                $pembatalanOleh = data_get($item->pembatalan, 'user.name');
                                $isDibatalkan = $item->status === 'dibatalkan';
                                $hasFile = !empty($item->file_hasil) && !empty($item->file_hash);
                                $canCancel =
                                    !$isDibatalkan &&
                                    (auth()->user()?->role === 'admin' || (int) $item->user_id === (int) auth()->id());
                            @endphp
                            <tr>
                                <td>{{ $surat->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $item->nomor_surat ?? '-' }}</td>
                                <td>{{ $item->tanggal_surat?->translatedFormat('d M Y') ?? '-' }}</td>
                                <td>{{ $item->warga?->nama_lengkap ?? '-' }}</td>
                                <td>{{ $item->jenisSurat?->nama_jenis ?? '-' }}</td>
                                <td class="text-center">
                                    <x-status-badge :status="$item->status" />
                                    @if ($isDibatalkan && $alasanBatal)
                                        <div class="mt-2">
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#lihatAlasanBatalModal"
                                                data-cancellation-number="{{ $item->nomor_surat ?: '-' }}"
                                                data-cancellation-resident="{{ $item->warga?->nama_lengkap ?: '-' }}"
                                                data-cancellation-reason="{{ $alasanBatal }}"
                                                data-cancellation-user="{{ $pembatalanOleh ?: 'Tidak diketahui' }}"
                                                data-cancellation-date="{{ $pembatalanPada?->format('d-m-Y H:i') ?: 'Tidak diketahui' }}">
                                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                                Alasan
                                            </button>
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @php
                                        $canViewOrDownload = !$isDibatalkan && $hasFile;
                                        $disabledFileReason = $isDibatalkan
                                            ? 'Surat sudah dibatalkan'
                                            : 'PDF belum tersedia';
                                        $disabledCancelReason = $isDibatalkan
                                            ? 'Surat sudah dibatalkan'
                                            : 'Tidak memiliki akses membatalkan surat';
                                    @endphp

                                    <div class="app-arsip-actions d-inline-flex align-items-center gap-1">
                                        {{-- Tombol Lihat & Unduh PDF --}}
                                        @if ($canViewOrDownload)
                                            <a href="{{ route('surat.pdf', $item->id_surat) }}" target="_blank"
                                                rel="noopener noreferrer"
                                                class="btn btn-sm app-arsip-action app-arsip-action--view"
                                                data-bs-toggle="tooltip" aria-label="Lihat surat" title="Lihat surat">
                                                <i class="bi bi-eye-fill" aria-hidden="true"></i>
                                            </a>

                                            <a href="{{ route('surat.download', $item->id_surat) }}"
                                                class="btn btn-sm app-arsip-action app-arsip-action--download"
                                                data-bs-toggle="tooltip" aria-label="Unduh surat" title="Unduh surat">
                                                <i class="bi bi-download" aria-hidden="true"></i>
                                            </a>
                                        @else
                                            <span class="app-action-disabled-wrap" tabindex="0"
                                                data-bs-toggle="tooltip" title="{{ $disabledFileReason }}">
                                                <button class="btn btn-sm app-arsip-action app-arsip-action--view"
                                                    type="button" disabled aria-label="{{ $disabledFileReason }}">
                                                    <i class="bi bi-eye-fill" aria-hidden="true"></i>
                                                </button>
                                            </span>

                                            <span class="app-action-disabled-wrap" tabindex="0"
                                                data-bs-toggle="tooltip" title="{{ $disabledFileReason }}">
                                                <button class="btn btn-sm app-arsip-action app-arsip-action--download"
                                                    type="button" disabled aria-label="{{ $disabledFileReason }}">
                                                    <i class="bi bi-download" aria-hidden="true"></i>
                                                </button>
                                            </span>
                                        @endif

                                        {{-- Tombol Batalkan Surat --}}
                                        @if ($canCancel)
                                            <button type="button"
                                                class="btn btn-sm app-arsip-action app-arsip-action--cancel"
                                                data-bs-toggle="modal" data-bs-target="#batalkanSuratModal"
                                                data-cancel-url="{{ route('surat.cancel', $item->id_surat) }}"
                                                data-cancel-number="{{ $item->nomor_surat }}"
                                                data-cancel-resident="{{ $item->warga?->nama_lengkap ?: '-' }}"
                                                aria-label="Batalkan surat" title="Batalkan surat">
                                                <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                                            </button>
                                        @else
                                            <span class="app-action-disabled-wrap" tabindex="0"
                                                data-bs-toggle="tooltip" title="{{ $disabledCancelReason }}">
                                                <button class="btn btn-sm app-arsip-action app-arsip-action--cancel"
                                                    type="button" disabled aria-label="{{ $disabledCancelReason }}">
                                                    <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                                                </button>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted py-4" colspan="7">Belum ada arsip surat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div
                class="app-arsip-footer d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 p-3">
                <span class="text-muted">Menampilkan {{ $surat->firstItem() ?? 0 }} - {{ $surat->lastItem() ?? 0 }} dari
                    {{ $surat->total() }} data</span>
                {{ $surat->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        </div>

        {{-- Modal bersama untuk alasan pembatalan agar markup tidak digandakan per baris. --}}
        <div class="modal fade" id="batalkanSuratModal" tabindex="-1" aria-labelledby="batalkanSuratModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="batalkanSuratModalLabel">Batalkan Surat</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <form id="batalkanSuratForm" method="POST" novalidate data-cancel-form>
                        @csrf
                        <input type="hidden" name="source" value="arsip">
                        @foreach (request()->only(['q', 'tanggal_mulai', 'tanggal_selesai', 'status', 'page']) as $filterName => $filterValue)
                            @if ($filterValue !== null && $filterValue !== '')
                                <input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
                            @endif
                        @endforeach
                        <div class="modal-body">
                            <div class="alert alert-warning d-flex gap-2" role="alert">
                                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                <span>Pembatalan bersifat permanen. Nomor surat tidak akan dipakai kembali.</span>
                            </div>
                            <dl class="row mb-3">
                                <dt class="col-5">Nomor Surat</dt>
                                <dd class="col-7" data-cancel-number>-</dd>
                                <dt class="col-5">Nama Warga</dt>
                                <dd class="col-7" data-cancel-resident>-</dd>
                            </dl>
                            <label class="form-label" for="alasan-batal">Alasan Pembatalan <span class="text-danger">*</span></label>
                            <textarea id="alasan-batal" name="alasan" class="form-control @if ($errors->batalSurat->has('alasan')) is-invalid @endif"
                                rows="4" minlength="10" maxlength="500" required data-cancel-reason-input>{{ old('alasan') }}</textarea>
                            <div class="form-text">Minimal 10 dan maksimal 500 karakter.</div>
                            @if ($errors->batalSurat->has('alasan'))
                                <div class="invalid-feedback d-block">{{ $errors->batalSurat->first('alasan') }}</div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger" data-cancel-submit>
                                <i class="bi bi-x-circle-fill me-1" aria-hidden="true"></i>
                                <span data-cancel-submit-label>Batalkan Surat</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal read-only untuk melihat alasan yang tersimpan pada audit pembatalan. --}}
        <div class="modal fade" id="lihatAlasanBatalModal" tabindex="-1" aria-labelledby="lihatAlasanBatalModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="lihatAlasanBatalModalLabel">Alasan Pembatalan</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <dl class="row mb-3">
                            <dt class="col-5">Nomor Surat</dt>
                            <dd class="col-7" data-view-cancellation-number>-</dd>
                            <dt class="col-5">Nama Warga</dt>
                            <dd class="col-7" data-view-cancellation-resident>-</dd>
                        </dl>
                        <div class="mb-3">
                            <div class="fw-semibold mb-1">Alasan Pembatalan</div>
                            <p class="mb-0" data-view-cancellation-reason>-</p>
                        </div>
                        <dl class="row mb-0 small text-body-secondary">
                            <dt class="col-5">Dibatalkan oleh</dt>
                            <dd class="col-7" data-view-cancellation-user>-</dd>
                            <dt class="col-5">Waktu pembatalan</dt>
                            <dd class="col-7" data-view-cancellation-date>-</dd>
                        </dl>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
            tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));

            const cancelModal = document.getElementById('batalkanSuratModal');
            const cancelForm = document.querySelector('[data-cancel-form]');
            const cancelReasonInput = document.querySelector('[data-cancel-reason-input]');

            cancelModal?.addEventListener('show.bs.modal', function(event) {
                const trigger = event.relatedTarget;
                const number = trigger?.dataset.cancelNumber || '-';
                const resident = trigger?.dataset.cancelResident || '-';

                cancelModal.querySelector('[data-cancel-number]').textContent = number;
                cancelModal.querySelector('[data-cancel-resident]').textContent = resident;
                cancelForm.action = trigger?.dataset.cancelUrl || '';
            });

            cancelModal?.addEventListener('shown.bs.modal', function() {
                cancelReasonInput?.focus();
            });

            cancelForm?.addEventListener('submit', function(event) {
                if (!cancelForm.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                    cancelForm.classList.add('was-validated');
                    cancelReasonInput?.focus();
                    return;
                }

                const submitButton = cancelForm.querySelector('[data-cancel-submit]');
                const submitLabel = cancelForm.querySelector('[data-cancel-submit-label]');
                if (submitButton) submitButton.disabled = true;
                if (submitLabel) submitLabel.textContent = 'Menyimpan...';
            });

            const failedCancellation = @json($errors->batalSurat->has('alasan'));
            if (failedCancellation && cancelModal) {
                bootstrap.Modal.getOrCreateInstance(cancelModal).show();
            }

            document.getElementById('lihatAlasanBatalModal')?.addEventListener('show.bs.modal', function(event) {
                const trigger = event.relatedTarget;
                this.querySelector('[data-view-cancellation-number]').textContent = trigger?.dataset.cancellationNumber || '-';
                this.querySelector('[data-view-cancellation-resident]').textContent = trigger?.dataset.cancellationResident || '-';
                this.querySelector('[data-view-cancellation-reason]').textContent = trigger?.dataset.cancellationReason || '-';
                this.querySelector('[data-view-cancellation-user]').textContent = trigger?.dataset.cancellationUser || '-';
                this.querySelector('[data-view-cancellation-date]').textContent = trigger?.dataset.cancellationDate || '-';
            });
        });
    </script>
@endpush
