{{--
    Badge status surat pada tabel dashboard.
    Dipakai oleh dashboard; menerima $status string dari database dengan nilai
    draft, selesai, atau dibatalkan.
--}}
@props(['status'])

@php
    /**
     * Memusatkan label dan warna status surat agar seluruh tabel memakai
     * konvensi Bootstrap yang sama tanpa mengubah nilai status di database.
     */
    $statusMeta = match ($status) {
        'selesai' => ['label' => 'Selesai', 'class' => 'bg-success-subtle text-success-emphasis'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-danger-subtle text-danger-emphasis'],
        'draft' => ['label' => 'Diproses', 'class' => 'bg-warning-subtle text-warning-emphasis'],
        'CREATE' => ['label' => 'Dibuat', 'class' => 'bg-success-subtle text-success-emphasis'],
        'UPDATE' => ['label' => 'Diubah', 'class' => 'bg-info-subtle text-info-emphasis'],
        'DELETE' => ['label' => 'Dihapus', 'class' => 'bg-danger-subtle text-danger-emphasis'],
        'LOGIN' => ['label' => 'Masuk', 'class' => 'bg-primary-subtle text-primary-emphasis'],
        'LOGOUT' => ['label' => 'Keluar', 'class' => 'bg-secondary-subtle text-secondary-emphasis'],
        default => ['label' => ucfirst((string) $status), 'class' => 'bg-secondary-subtle text-secondary-emphasis'],
    };
@endphp

<span class="badge rounded-pill {{ $statusMeta['class'] }}">{{ $statusMeta['label'] }}</span>