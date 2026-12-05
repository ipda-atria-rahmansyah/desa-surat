<div class="table-responsive">
    <table class="table app-warga-table align-middle mb-0">
        <thead>
            <tr>
                <th>No</th>
                <th>NIK</th>
                <th>Nama Lengkap</th>
                <th>Alamat</th>
                <th class="text-center">Status</th>
                <th class="text-center">Aksi</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($warga as $item)
                <tr>
                    <td>{{ $warga->firstItem() + $loop->index }}</td>
                    <td>{{ $item->nik }}</td>
                    <td>
                        <div class="fw-semibold">{{ $item->nama_lengkap }}</div>
                    </td>
                    <td>{{ $item->alamat ?: '-' }}</td>

                    <td class="text-center">

                        <form method="POST"
                            action="{{ route('warga.toggle-status', $item->id_warga) }}">
                            @csrf
                            @method('PATCH')

                            <div class="form-check form-switch d-inline-flex align-items-center gap-2">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="status-warga-{{ $item->id_warga }}"
                                    {{ $item->is_active ? 'checked' : '' }}
                                    onchange="
                                        if (!confirm('Yakin ingin {{ $item->is_active ? 'menonaktifkan' : 'mengaktifkan' }} warga {{ addslashes($item->nama_lengkap) }}?')) {
                                            this.checked = !this.checked;
                                            return;
                                        }
                                        this.form.requestSubmit();
                                    "
                                    aria-label="Ubah status {{ $item->nama_lengkap }}"
                                >

                                <label class="form-check-label"
                                    for="status-warga-{{ $item->id_warga }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </label>
                            </div>
                        </form>

                    </td>

                    <td>
                        <div class="d-flex justify-content-center gap-2">
                            <a href="{{ route('warga.show', $item->id_warga) }}"
                               class="btn app-warga-action app-warga-action--view"
                               aria-label="Lihat {{ $item->nama_lengkap }}"
                               title="Detail">
                                <i class="bi bi-eye-fill"></i>
                            </a>

                            <a href="{{ route('warga.edit', $item->id_warga) }}"
                               class="btn app-warga-action app-warga-action--edit"
                               aria-label="Ubah {{ $item->nama_lengkap }}"
                               title="Edit">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">
                        Data warga tidak ditemukan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="app-warga-footer d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <span>
        Menampilkan {{ $warga->firstItem() ?? 0 }}–{{ $warga->lastItem() ?? 0 }}
        dari {{ $warga->total() }} data
    </span>

    {{ $warga->onEachSide(1)->links('pagination::bootstrap-5') }}
</div>
