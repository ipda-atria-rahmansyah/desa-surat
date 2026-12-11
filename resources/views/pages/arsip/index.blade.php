@extends('layouts.app')

{{--
    Halaman daftar arsip surat.
    Dipakai oleh route arsip.index dan menerima $surat sebagai paginator
    App\Models\Surat dengan relasi warga dan jenisSurat yang sudah dimuat.
    Tombol aksi dibuat nonaktif karena route lihat, unduh, dan cetak belum ada.
--}}

@section('content')
<div class="app-arsip-page">
    <div class="mb-3">
        <h1 class="app-page-title fw-bold mb-1">Arsip Surat</h1>
        <p class="app-description mb-0">Lihat dan kelola arsip surat yang telah dibuat.</p>
    </div>

    <form class="row g-2 align-items-end mb-3" method="get" action="{{ route('arsip.index') }}" novalidate>
        <div class="col-12 col-lg-6">
            <label class="visually-hidden" for="arsip-search">Pencarian arsip</label>
            <div class="input-group app-arsip-search">
                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input id="arsip-search" class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nomor surat, nama warga, atau jenis surat..." autocomplete="off">
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <label class="visually-hidden" for="tanggal-mulai">Tanggal mulai</label>
            <div class="input-group app-arsip-date">
                <span class="input-group-text"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                <input id="tanggal-mulai" class="form-control" type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}" aria-label="Tanggal mulai">
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <label class="visually-hidden" for="tanggal-selesai">Tanggal selesai</label>
            <div class="input-group app-arsip-date">
                <span class="input-group-text"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                <input id="tanggal-selesai" class="form-control" type="date" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}" aria-label="Tanggal selesai">
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <label class="visually-hidden" for="arsip-status">Status surat</label>
            <select id="arsip-status" class="form-select app-arsip-date" name="status" aria-label="Status surat">
                <option value="">Semua Status</option>
                <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                <option value="dibatalkan" @selected(request('status') === 'dibatalkan')>Dibatalkan</option>
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <button class="btn btn-primary app-arsip-filter app-touch-target w-100" type="submit">
                <i class="bi bi-funnel-fill me-1" aria-hidden="true"></i>Filter
            </button>
        </div>

        <div class="col-6 col-lg-2">
            <a href="{{ route('arsip.index') }}"
            class="btn btn-outline-secondary app-touch-target w-100">
                <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>
                Reset
            </a>
        </div>
    </form>

    @if ($errors->any())
        <div class="alert alert-danger app-arsip-alert" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="card app-card app-arsip-card">
        <div class="table-responsive">
            <table class="table app-table app-arsip-table align-middle">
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
                        <tr>
                            <td>{{ $surat->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $item->nomor_surat }}</td>
                            <td>{{ $item->tanggal_surat?->translatedFormat('d M Y') }}</td>
                            <td>{{ $item->warga?->nama_lengkap }}</td>
                            <td>{{ $item->jenisSurat?->nama_jenis }}</td>
                            <td class="text-center">
                                @if ($item->status === 'selesai')
                                    <span class="badge bg-success">Selesai</span>
                                @elseif ($item->status === 'draft')
                                    <span class="badge bg-warning text-dark">Draft</span>
                                @elseif ($item->status === 'dibatalkan')
                                    <span class="badge bg-danger">Dibatalkan</span>

                                    @if ($item->pembatalan?->new_values['alasan'])
                                        <div class="mt-2">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="tooltip"
                                                data-bs-placement="top"
                                                title="{{ $item->pembatalan->new_values['alasan'] }}"
                                            >
                                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                                Alasan
                                            </button>
                                        </div>
                                    @endif
                                @else
                                    <span class="badge bg-secondary">{{ ucfirst($item->status) }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="app-arsip-actions">
                                    {{-- Tombol Lihat dan Unduh PDF --}}
                                    @if ($item->status === 'dibatalkan')
                                        <button
                                            class="btn app-arsip-action app-arsip-action--view"
                                            type="button"
                                            disabled
                                            title="Surat sudah dibatalkan"
                                        >
                                            <i class="bi bi-eye-fill" aria-hidden="true"></i>
                                        </button>

                                        <button
                                            class="btn app-arsip-action app-arsip-action--download"
                                            type="button"
                                            disabled
                                            title="Surat sudah dibatalkan"
                                        >
                                            <i class="bi bi-download" aria-hidden="true"></i>
                                        </button>
                                    @elseif ($item->file_hasil && $item->file_hash)
                                        <a
                                            href="{{ route('surat.pdf', $item->id_surat) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn app-arsip-action app-arsip-action--view"
                                            aria-label="Lihat surat"
                                            title="Lihat surat"
                                        >
                                            <i class="bi bi-eye-fill" aria-hidden="true"></i>
                                        </a>

                                        <a
                                            href="{{ route('surat.download', $item->id_surat) }}"
                                            class="btn app-arsip-action app-arsip-action--download"
                                            aria-label="Unduh surat"
                                            title="Unduh surat"
                                        >
                                            <i class="bi bi-download" aria-hidden="true"></i>
                                        </a>
                                    @else
                                        <button
                                            class="btn app-arsip-action app-arsip-action--view"
                                            type="button"
                                            disabled
                                            title="PDF belum tersedia"
                                        >
                                            <i class="bi bi-eye-fill" aria-hidden="true"></i>
                                        </button>

                                        <button
                                            class="btn app-arsip-action app-arsip-action--download"
                                            type="button"
                                            disabled
                                            title="PDF belum tersedia"
                                        >
                                            <i class="bi bi-download" aria-hidden="true"></i>
                                        </button>
                                    @endif

                                    {{-- Tombol Batalkan Surat --}}
                                    @if (
                                        $item->status !== 'dibatalkan' &&
                                        (
                                            auth()->user()->role === 'admin' ||
                                            (int) $item->user_id === (int) auth()->id()
                                        )
                                    )
                                        <a
                                            href="{{ route('surat.result', $item->id_surat) }}"
                                            class="btn app-arsip-action app-arsip-action--cancel"
                                            aria-label="Batalkan surat"
                                            title="Batalkan surat"
                                        >
                                            <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                                        </a>
                                    @else
                                        <button
                                            class="btn app-arsip-action app-arsip-action--cancel"
                                            type="button"
                                            disabled
                                            title="{{ $item->status === 'dibatalkan' ? 'Surat sudah dibatalkan' : 'Tidak memiliki akses membatalkan surat' }}"
                                        >
                                            <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                                        </button>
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
        <div class="app-arsip-footer d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <span class="text-muted">Menampilkan {{ $surat->firstItem() ?? 0 }} - {{ $surat->lastItem() ?? 0 }} dari {{ $surat->total() }} data</span>
            {{ $surat->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection