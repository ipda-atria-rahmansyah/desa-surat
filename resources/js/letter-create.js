/**
 * Mengelola state progresif halaman Buat Surat langkah 1–3.
 * Semua request tetap memakai endpoint dan payload yang disediakan backend.
 */
const initLetterCreate = () => {
    const root = document.querySelector('[data-letter-create]');
    if (!root || root.dataset.initialized === 'true') return;

    root.dataset.initialized = 'true';
    const categoryButtons = [...root.querySelectorAll('[data-category-id]')];
    const typeSelect = root.querySelector('#letter-type');
    const nikInput = root.querySelector('#resident-nik');
    const searchButton = root.querySelector('[data-search-resident]');
    const continueButton = root.querySelector('[data-continue-letter]');
    const message = root.querySelector('[data-search-message]');
    const residentCard = root.querySelector('[data-resident-card]');
    let category = '';
    let letterType = '';
    let resident = null;
    let searching = false;

    const setStep = (active) => {
        root.querySelectorAll('[data-step]').forEach((step) => {
            const number = Number(step.dataset.step);
            const status = number < active ? 'done' : number === active ? 'active' : 'pending';
            step.classList.remove('done', 'active', 'pending');
            step.classList.add(status);
            step.dataset.stepStatus = status;
            step.querySelector('[data-step-status-text]').textContent = status === 'done' ? 'selesai' : status === 'active' ? 'sedang berjalan' : 'belum';
        });
        root.querySelectorAll('[data-step-line]').forEach((line) => {
            const [, end] = line.dataset.stepLine.split('-').map(Number);
            line.classList.toggle('done', end <= active);
        });
    };

    const updateControls = () => {
        typeSelect.disabled = !category;
        nikInput.disabled = !letterType;
        searchButton.disabled = !letterType || searching;
        continueButton.disabled = !(letterType && resident && resident.nik === nikInput.value.trim());
        setStep(resident ? 3 : letterType ? 3 : category ? 2 : 1);
    };

    const showMessage = (text, visible = true) => {
        message.textContent = text;
        message.classList.toggle('d-none', !visible);
    };

    categoryButtons.forEach((button) => button.addEventListener('click', async () => {
        category = button.dataset.categoryId;
        categoryButtons.forEach((item) => {
            const selected = item === button;
            item.classList.toggle('selected', selected);
            item.setAttribute('aria-pressed', String(selected));
        });
        typeSelect.innerHTML = '<option value="">Memuat jenis surat...</option>';
        typeSelect.disabled = true;
        letterType = '';
        resident = null;
        residentCard.classList.add('d-none');
        updateControls();
        try {
            const url = root.dataset.jenisUrl.replace('__ID__', category);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Gagal mengambil jenis surat.');
            typeSelect.innerHTML = '<option value="">Pilih jenis surat</option>';
            result.data.forEach((type) => typeSelect.add(new Option(type.nama_jenis, type.id_jenis_surat)));
        } catch (error) {
            typeSelect.innerHTML = '<option value="">Jenis surat tidak tersedia</option>';
            showMessage(error.message, true);
        }
        updateControls();
    }));

    typeSelect.addEventListener('change', () => {
        letterType = typeSelect.value;
        resident = null;
        residentCard.classList.add('d-none');
        updateControls();
    });
    nikInput.addEventListener('input', () => {
        nikInput.value = nikInput.value.replace(/\D/g, '').slice(0, 16);
        resident = null;
        residentCard.classList.add('d-none');
        updateControls();
    });
    searchButton.addEventListener('click', async () => {
        const nik = nikInput.value.trim();
        if (!/^\d{16}$/.test(nik) || searching) return showMessage('NIK harus terdiri dari 16 digit angka.');
        searching = true;
        updateControls();
        try {
            const response = await fetch(`${root.dataset.lookupUrl}?nik=${encodeURIComponent(nik)}`, { headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok) throw new Error(result.errors?.nik?.[0] || result.message || 'Gagal mencari data warga.');
            resident = result.data;
            root.querySelectorAll('[data-resident-field]').forEach((field) => { field.textContent = resident[field.dataset.residentField] || '-'; });
            residentCard.classList.remove('d-none');
            showMessage('Data warga berhasil ditemukan.');
        } catch (error) {
            resident = null;
            residentCard.classList.add('d-none');
            showMessage(error.message || 'Terjadi kesalahan saat mencari warga.');
        } finally { searching = false; updateControls(); }
    });
    continueButton.addEventListener('click', () => {
        if (continueButton.disabled) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/buat-surat/langkah-4';
        Object.entries({ _token: document.querySelector('meta[name="csrf-token"]')?.content, kategori_surat_id: category, jenis_surat_id: letterType, warga_id: resident.id_warga }).forEach(([name, value]) => {
            const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = value; form.appendChild(input);
        });
        document.body.appendChild(form); form.submit();
    });
    updateControls();
};

document.addEventListener('DOMContentLoaded', initLetterCreate);
window.addEventListener('pageshow', initLetterCreate);