{{--
    Komponen stepper alur pembuatan surat.
    Dipakai pada halaman Buat Surat langkah 1–5.
    Props: $current (int|null), langkah aktif server-side; nilai 0/null berarti
    semua langkah masih pending untuk halaman awal yang menunggu isian pengguna.
--}}
@props(['current' => 0])

<div class="app-stepper mb-4" aria-label="Tahapan pembuatan surat">
    @foreach ([['Pilih Kategori', 1], ['Pilih Jenis Surat', 2], ['Cari Warga', 3], ['Isi Data Surat', 4], ['Selesai', 5]] as $index => $item)
        @php($status = $item[1] < $current ? 'done' : ($item[1] === $current ? 'active' : 'pending'))
        <div class="app-step {{ $status }}" data-step="{{ $item[1] }}" data-step-status="{{ $status }}">
            <div class="app-step-top">
                @if ($index > 0)
                    <span class="app-step-line {{ $item[1] <= $current ? 'done' : '' }}" data-step-line="{{ $item[1] - 1 }}-{{ $item[1] }}"></span>
                @endif
                <span class="app-step-circle" data-step-circle="{{ $item[1] }}">
                    @if ($status === 'done')
                        <i class="bi bi-check-lg"></i>
                    @else
                        {{ $item[1] }}
                    @endif
                </span>
                @if ($index < 4)
                    <span class="app-step-line {{ $item[1] < $current ? 'done' : '' }}" data-step-line="{{ $item[1] }}-{{ $item[1] + 1 }}"></span>
                @endif
            </div>
            <span class="app-step-label {{ $item[1] === $current ? '' : 'd-none d-md-block' }}">{{ $item[0] }}
                <span class="visually-hidden" data-step-status-text>
                    {{ $status === 'done' ? 'selesai' : ($status === 'active' ? 'sedang berjalan' : 'belum') }}
                </span>
            </span>
        </div>
    @endforeach
</div>
