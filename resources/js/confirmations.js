/**
 * Menangani dialog konfirmasi aksi berisiko menggunakan SweetAlert2 Laravel.
 * Dipakai oleh form logout, hapus pengguna, dan hapus pejabat pada layout
 * aplikasi serta halaman Pengaturan Admin.
 */

/**
 * Menampilkan dialog sebelum form dikirim dan mencegah submit ganda.
 *
 * @param {SubmitEvent} event Event submit dari form yang meminta konfirmasi.
 * @returns {void}
 */
const handleConfirmationSubmit = (event) => {
    const form = event.currentTarget;

    if (form.dataset.confirmed === 'true') {
        return;
    }

    event.preventDefault();

    window.Swal.fire({
        title: form.dataset.confirmTitle || 'Konfirmasi tindakan',
        text: form.dataset.confirmText || 'Apakah Anda yakin melanjutkan tindakan ini?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: form.dataset.confirmButton || 'Ya, lanjutkan',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    }).then((result) => {
        if (!result.isConfirmed) {
            return;
        }

        form.dataset.confirmed = 'true';
        form.submit();
    });
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-confirm-submit]').forEach((form) => {
        form.addEventListener('submit', handleConfirmationSubmit);
    });
});