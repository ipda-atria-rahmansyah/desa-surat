/**
 * Validasi frontend form Tambah/Edit Warga.
 *
 * Modul ini melengkapi validasi backend dengan pesan Bootstrap, normalisasi
 * karakter angka, fokus error pertama, dan pencegahan klik ganda.
 */

const dashOnlyPattern = /^[\s\-–—−]+$/u;

/**
 * Menentukan apakah nilai hanya kosong, spasi, atau tanda strip.
 *
 * @param {string} value Nilai field.
 * @returns {boolean} True jika nilai tidak boleh disimpan.
 */
function isBlankOrDashOnly(value) {
    return value.trim() === '' || dashOnlyPattern.test(value);
}

/**
 * Menampilkan error Bootstrap pada field.
 *
 * @param {HTMLElement} field Field yang invalid.
 * @param {string} message Pesan validasi.
 * @returns {void}
 */
function showFieldError(field, message) {
    field.classList.add('is-invalid');
    field.setAttribute('aria-invalid', 'true');

    let feedback = field.parentElement?.querySelector('.invalid-feedback');
    if (!feedback) {
        feedback = document.createElement('div');
        feedback.className = 'invalid-feedback';
        field.parentElement?.append(feedback);
    }

    feedback.textContent = message;
}

/**
 * Menghapus status error frontend dari field yang sudah benar.
 *
 * @param {HTMLElement} field Field yang valid.
 * @returns {void}
 */
function clearFieldError(field) {
    field.classList.remove('is-invalid');
    field.removeAttribute('aria-invalid');
}

/**
 * Mendaftarkan validasi interaktif pada form warga.
 *
 * @param {HTMLFormElement} form Form tambah/edit warga.
 * @returns {void}
 */
function initializeWargaForm(form) {
    const fields = [...form.querySelectorAll('input[name], select[name], textarea[name]')];
    const submit = form.querySelector('[data-submit-warga]');

    fields.forEach((field) => {
        field.addEventListener('input', () => {
            if (field.name === 'nik' || field.name === 'no_kk' || field.name === 'rt' || field.name === 'rw') {
                field.value = field.value.replace(/\D/g, '').slice(0, Number(field.maxLength) || 16);
            }

            if (field.value.trim() !== '' && !isBlankOrDashOnly(field.value)) {
                clearFieldError(field);
            }
        });

        field.addEventListener('blur', () => {
            if (field.required && (field.value.trim() === '' || isBlankOrDashOnly(field.value))) {
                showFieldError(field, `${field.labels?.[0]?.textContent.replace('*', '').trim() || 'Field'} wajib diisi.`);
            }
        });
    });

    form.addEventListener('submit', (event) => {
        let firstInvalid = null;

        fields.forEach((field) => {
            if (!field.required) {
                return;
            }

            const invalid = field.tagName === 'SELECT'
                ? field.value === ''
                : isBlankOrDashOnly(field.value);

            if (invalid) {
                const label = field.labels?.[0]?.textContent.replace('*', '').trim() || 'Field';
                showFieldError(field, `${label} wajib diisi.`);
                firstInvalid ??= field;
            }
        });

        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
            return;
        }

        if (submit) {
            submit.disabled = true;
            submit.querySelector('[data-submit-label]').textContent = 'Menyimpan...';
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-warga-form]');
    if (form) {
        initializeWargaForm(form);
    }
});