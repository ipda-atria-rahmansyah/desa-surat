/**
 * Mengatur modal pembatalan dan modal alasan pada halaman Arsip Surat.
 * URL pembatalan dan detail berasal dari atribut data yang dirender server.
 */
document.addEventListener('DOMContentLoaded', () => {
    const cancelModal = document.getElementById('batalkanSuratModal');
    const cancelForm = document.querySelector('[data-cancel-form]');
    const reasonInput = document.querySelector('[data-cancel-reason-input]');
    const cancellationModal = document.getElementById('lihatAlasanBatalModal');
    let detailRequest;

    cancelModal?.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        if (!trigger) return;

        cancelForm?.setAttribute('action', trigger.dataset.cancelUrl || '');
        cancelForm?.querySelector('[data-cancel-id]')?.setAttribute('value', trigger.dataset.suratId || '');
        cancelModal.querySelector('[data-cancel-number]')?.replaceChildren(
            document.createTextNode(trigger.dataset.cancelNumber || '-'),
        );
        cancelModal.querySelector('[data-cancel-resident]')?.replaceChildren(
            document.createTextNode(trigger.dataset.cancelResident || '-'),
        );
        if (reasonInput) reasonInput.value = '';
    });

    cancelForm?.addEventListener('submit', (event) => {
        if (!cancelForm.getAttribute('action')) {
            event.preventDefault();
            cancelModal.querySelector('[data-cancel-error]')?.replaceChildren(
                document.createTextNode('Surat yang akan dibatalkan belum dipilih.'),
            );
            return;
        }
        if (!cancelForm.checkValidity()) {
            event.preventDefault();
            cancelForm.classList.add('was-validated');
            reasonInput?.focus();
            return;
        }
        cancelForm.querySelector('[data-cancel-submit]')?.setAttribute('disabled', 'disabled');
        const label = cancelForm.querySelector('[data-cancel-submit-label]');
        if (label) label.textContent = 'Menyimpan...';
    });

    if (window.arsipCancellationValidationFailed) {
        const id = String(window.arsipCancellationId || '');
        const trigger = [...document.querySelectorAll('[data-surat-id]')]
            .find((element) => element.dataset.suratId === id);
        if (trigger) {
            cancelForm?.setAttribute('action', trigger.dataset.cancelUrl || '');
            cancelForm?.querySelector('[data-cancel-id]')?.setAttribute('value', id);
            cancelModal.querySelector('[data-cancel-number]')?.replaceChildren(
                document.createTextNode(trigger.dataset.cancelNumber || '-'),
            );
            cancelModal.querySelector('[data-cancel-resident]')?.replaceChildren(
                document.createTextNode(trigger.dataset.cancelResident || '-'),
            );
            bootstrap.Modal.getOrCreateInstance(cancelModal).show();
        }
    }


    cancellationModal?.addEventListener('show.bs.modal', async (event) => {
        const trigger = event.relatedTarget;
        const body = cancellationModal.querySelector('.modal-body');

        if (!trigger?.dataset.cancellationUrl || !body) return;

        const set = (selector, value) => {
            cancellationModal.querySelector(selector)?.replaceChildren(
                document.createTextNode(value || '-'),
            );
        };

        detailRequest?.abort();
        detailRequest = new AbortController();

        const currentRequest = detailRequest;

        // Kosongkan data lama tanpa menghapus struktur modal.
        body.querySelectorAll(
            '[data-view-cancellation-number], ' +
            '[data-view-cancellation-resident], ' +
            '[data-view-cancellation-reason], ' +
            '[data-view-cancellation-user], ' +
            '[data-view-cancellation-date]'
        ).forEach((element) => {
            element.textContent = '-';
        });

        // Tampilkan spinner tanpa menghapus isi modal.
        const spinner = document.createElement('div');
        spinner.className = 'text-center mb-3';
        spinner.setAttribute('data-cancellation-spinner', '');

        const spinnerIcon = document.createElement('div');
        spinnerIcon.className = 'spinner-border spinner-border-sm';
        spinnerIcon.setAttribute('role', 'status');

        spinner.appendChild(spinnerIcon);
        body.prepend(spinner);

        try {
            const response = await fetch(trigger.dataset.cancellationUrl, {
                headers: { Accept: 'application/json' },
                signal: currentRequest.signal,
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Data pembatalan belum tersedia.'
                );
            }

            if (currentRequest !== detailRequest) return;

            set('[data-view-cancellation-number]', result.data.nomor_surat);
            set('[data-view-cancellation-resident]', result.data.nama_warga);
            set('[data-view-cancellation-reason]', result.data.alasan);
            set('[data-view-cancellation-user]', result.data.dibatalkan_oleh);
            set('[data-view-cancellation-date]', result.data.waktu_pembatalan);

        } catch (error) {
            if (error.name !== 'AbortError' && currentRequest === detailRequest) {
                const errorMessage = document.createElement('div');
                errorMessage.className = 'alert alert-danger py-2';
                errorMessage.textContent =
                    error.message || 'Gagal mengambil data pembatalan.';

                body.prepend(errorMessage);
            }
        } finally {
            spinner.remove();
        }
    });

    cancellationModal?.addEventListener('hidden.bs.modal', () => {
        detailRequest?.abort();
    });
});
