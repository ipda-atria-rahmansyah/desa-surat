/**
 * Mengelola modal export Data Warga, preview count, dan download XLSX.
 * Filter dikirim ke server dan tidak disimpan ke storage browser.
 */
const initWargaExport = () => {
    const modal = document.querySelector('[data-warga-export]');
    const form = modal?.querySelector('[data-warga-export-form]');
    if (!modal || !form) return;

    const count = modal.querySelector('[data-warga-export-count]');
    const error = modal.querySelector('[data-warga-export-error]');
    const start = form.querySelector('[data-warga-export-start]');
    const end = form.querySelector('[data-warga-export-end]');
    const status = form.querySelectorAll('[data-warga-export-status]');
    const submit = form.querySelector('[data-warga-export-submit]');
    const spinner = form.querySelector('[data-warga-export-spinner]');
    let controller;

    const params = () => new URLSearchParams(new FormData(form));
    const selectedStatus = () => form.querySelector('[data-warga-export-status]:checked');

    /** @returns {void} Menghapus pesan error modal. */
    const clearError = () => {
        error.classList.add('d-none');
        error.textContent = '';
        [start, end].forEach((field) => field.classList.remove('is-invalid'));
    };

    /** @returns {boolean} Menentukan apakah rentang tanggal valid. */
    const validate = () => {
        clearError();
        if (start.value && end.value && start.value > end.value) {
            end.classList.add('is-invalid');
            error.textContent = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
            error.classList.remove('d-none');
            return false;
        }
        return true;
    };

    /** @returns {Promise<void>} Mengambil jumlah data dari endpoint terautentikasi. */
    const loadCount = async () => {
        if (!validate()) return;
        controller?.abort();
        controller = new AbortController();
        count.textContent = 'Memuat...';
        try {
            const response = await fetch(`${modal.dataset.countUrl}?${params()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error();
            count.textContent = new Intl.NumberFormat('id-ID').format((await response.json()).count);
        } catch (exception) {
            if (exception.name !== 'AbortError') count.textContent = 'Tidak tersedia';
        }
    };

    modal.addEventListener('shown.bs.modal', loadCount);
    [start, end, ...status].forEach((field) => field.addEventListener('change', loadCount));
    modal.querySelectorAll('[data-period]').forEach((button) => button.addEventListener('click', () => {
        const today = new Date();
        const format = (date) => date.toISOString().slice(0, 10);
        if (button.dataset.period === 'all') {
            start.value = '';
            end.value = '';
        } else if (button.dataset.period === '7days') {
            const from = new Date(today);
            from.setDate(today.getDate() - 6);
            start.value = format(from);
            end.value = format(today);
        } else {
            start.value = format(new Date(today.getFullYear(), today.getMonth(), 1));
            end.value = format(today);
        }
        loadCount();
    }));
    form.addEventListener('submit', (event) => {
        if (!validate()) {
            event.preventDefault();
            return;
        }
        submit.disabled = true;
        spinner.classList.remove('d-none');
        form.action = `${modal.dataset.exportUrl}?${params()}`;
    });
};

document.addEventListener('DOMContentLoaded', initWargaExport);

export default initWargaExport;