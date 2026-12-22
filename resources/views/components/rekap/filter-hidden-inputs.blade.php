{{--
    Hidden input bersama untuk form GET pada halaman Rekapitulasi Surat.
    Dipakai oleh form tahun dan detail agar filter aktif tidak hilang ketika
    pengguna mengganti filter lain.
    Variabel: tidak ada; nilai dibaca dari query string halaman.
--}}
@props(['except' => []])
@foreach (['kategori', 'periode', 'persentase', 'tanggal_mulai', 'tanggal_selesai', 'tahun'] as $filter)
    @unless (in_array($filter, $except, true))
        <input type="hidden" name="{{ $filter }}" value="{{ request($filter, in_array($filter, ['kategori', 'periode', 'persentase'] , true) ? ($filter === 'kategori' ? 'semua' : 'semua') : '') }}">
    @endunless
@endforeach