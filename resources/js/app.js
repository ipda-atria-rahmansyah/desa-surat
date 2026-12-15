import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import 'bootstrap';

/**
 * Mengatur tombol tampil/sembunyi password pada form tambah pengguna.
 * Interaksi ini hanya mengubah tipe input di browser dan tidak menyimpan password.
 */
document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const icon = button.querySelector('i');

        if (!input || !icon) {
            return;
        }

        const isVisible = input.type === 'text';
        input.type = isVisible ? 'password' : 'text';
        icon.classList.toggle('bi-eye-slash-fill', isVisible);
        icon.classList.toggle('bi-eye-fill', !isVisible);
        button.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
    });
});
import Alpine from 'alpinejs';
import './warga-search';
import './warga-export';
import './arsip';

const sidebarStorageKey = 'desa-surat.sidebar-mini';

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('appSidebar');
    const sidebarToggle = document.querySelector('[data-app-sidebar-toggle]');

    if (!sidebar || !sidebarToggle) return;

    const desktopQuery = window.matchMedia('(min-width: 992px)');
    const tooltipElements = [...sidebar.querySelectorAll('[data-bs-toggle="tooltip"]')];
    const tooltips = new Map();

    /**
     * Mengaktifkan atau menonaktifkan tooltip menu sesuai mode sidebar.
     * Tooltip hanya diperlukan pada rail mini agar label menu tetap dapat ditemukan.
     *
     * @param {boolean} mini Menentukan apakah sidebar sedang dalam mode mini.
     * @returns {void}
     */
    const updateTooltips = (mini) => {
        tooltipElements.forEach((element) => {
            const existing = tooltips.get(element);
            if (existing) existing.dispose();
            if (mini) tooltips.set(element, bootstrap.Tooltip.getOrCreateInstance(element, { trigger: 'hover focus' }));
        });
    };

    /**
     * Menerapkan state sidebar desktop tanpa memengaruhi offcanvas mobile.
     *
     * @param {boolean} mini Mode rail ikon jika bernilai true.
     * @param {boolean} initial Menonaktifkan transisi ketika state awal dibaca.
     * @returns {void}
     */
    const setSidebarState = (mini, initial = false) => {
        document.body.classList.toggle('app-sidebar-mini', mini && desktopQuery.matches);
        document.body.classList.toggle('app-sidebar-state-initializing', initial);
        sidebarToggle.setAttribute('aria-expanded', String(!mini || !desktopQuery.matches));
        sidebarToggle.setAttribute('aria-label', mini ? 'Perlebar sidebar' : 'Perkecil sidebar');
        updateTooltips(mini && desktopQuery.matches);
    };

    let savedMini = false;
    try {
        savedMini = localStorage.getItem(sidebarStorageKey) === 'true';
    } catch {
        savedMini = false;
    }

    setSidebarState(savedMini, true);
    requestAnimationFrame(() => document.body.classList.remove('app-sidebar-state-initializing'));

    sidebarToggle.addEventListener('click', () => {
        const mini = !document.body.classList.contains('app-sidebar-mini');
        setSidebarState(mini);
        try {
            localStorage.setItem(sidebarStorageKey, String(mini));
        } catch {
            // State visual tetap berjalan meskipun storage diblokir browser.
        }
    });

    sidebar.querySelector('[data-bs-target="#settingsSubmenu"]')?.addEventListener('click', () => {
        if (!desktopQuery.matches || !document.body.classList.contains('app-sidebar-mini')) return;
        setSidebarState(false);
        try {
            localStorage.setItem(sidebarStorageKey, 'false');
        } catch {
            // Tidak mengganggu pembukaan submenu jika storage tidak tersedia.
        }
        bootstrap.Collapse.getOrCreateInstance(document.getElementById('settingsSubmenu')).show();
    });

    desktopQuery.addEventListener('change', () => setSidebarState(desktopQuery.matches ? savedMini : false));
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelector('.app-login-toggle')?.addEventListener('click', (event) => {
        const button = event.currentTarget;
        const passwordInput = button.closest('.input-group')?.querySelector('input[name="password"]');
        const icon = button.querySelector('i');

        if (!passwordInput || !icon) return;

        const isVisible = passwordInput.type === 'text';
        passwordInput.type = isVisible ? 'password' : 'text';
        button.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
        button.setAttribute('aria-pressed', String(!isVisible));
        icon.classList.toggle('bi-eye-slash-fill', isVisible);
        icon.classList.toggle('bi-eye-fill', !isVisible);
    });
});



window.letterForm = () => ({
    category: null,
    letterType: '',
    letterTypes: [],
    isLoadingTypes: false,

    nik: '',
    resident: null,
    searchMessage: '',
    isSearching: false,

    get canContinue() {
        return Boolean(
            this.category &&
            this.letterType &&
            this.resident &&
            this.resident.nik === this.nik
        );
    },

    goToStepFour() {
        if (!this.canContinue) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/buat-surat/langkah-4';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        if (!csrfToken) {
            console.error('Token CSRF tidak ditemukan.');
            return;
        }

        const fields = {
            _token: csrfToken,
            kategori_surat_id: this.category,
            jenis_surat_id: this.letterType,
            warga_id: this.resident.id_warga,
        };

        Object.entries(fields).forEach(([name, value]) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
    },

    async selectCategory(categoryId) {
        this.category = categoryId;
        this.letterType = '';
        this.letterTypes = [];
        this.resident = null;

        await this.loadLetterTypes();
    },

    async loadLetterTypes() {
        if (!this.category) {
            this.letterTypes = [];
            return;
        }

        this.isLoadingTypes = true;

        try {
            const templateUrl = document.querySelector('[data-jenis-url]')?.dataset.jenisUrl;

            if (!templateUrl) {
                throw new Error('URL jenis surat tidak ditemukan.');
            }

            const url = templateUrl.replace('__ID__', this.category);

            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                },
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Gagal mengambil jenis surat.');
            }

            this.letterTypes = result.data;
        } catch (error) {
            this.letterTypes = [];
            console.error('Gagal memuat jenis surat:', error);
        } finally {
            this.isLoadingTypes = false;
        }
    },

    async searchNik() {
        this.nik = this.nik.trim();
        this.resident = null;
        this.searchMessage = '';

        if (!/^\d{16}$/.test(this.nik)) {
            this.searchMessage = 'NIK harus terdiri dari 16 digit angka.';
            return;
        }

        if (this.isSearching) return;

        this.isSearching = true;

        try {
            const lookupUrl = document.querySelector('[data-lookup-url]')?.dataset.lookupUrl;

            if (!lookupUrl) {
                throw new Error('URL pencarian warga tidak ditemukan.');
            }

            const response = await fetch(
                `${lookupUrl}?nik=${encodeURIComponent(this.nik)}`,
                {
                    headers: {
                        Accept: 'application/json',
                    },
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    result.errors?.nik?.[0] ||
                    result.message ||
                    'Gagal mencari data warga.'
                );
            }

            this.resident = result.data;
            this.searchMessage = 'Data warga berhasil ditemukan.';
        } catch (error) {
            this.resident = null;
            this.searchMessage = error.message || 'Terjadi kesalahan saat mencari warga.';
        } finally {
            this.isSearching = false;
        }
    },
});
window.Alpine = Alpine;
Alpine.start();
