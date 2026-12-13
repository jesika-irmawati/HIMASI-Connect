import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const THEME_KEY = 'himasi-theme';
const root = document.documentElement;
const toggle = document.getElementById('themeToggle');

function currentTheme() {
    return root.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
}

function storedTheme() {
    try {
        return localStorage.getItem(THEME_KEY);
    } catch (error) {
        return null;
    }
}

function paintToggle(theme) {
    if (!toggle) {
        return;
    }

    const labels = {
        actionLight: toggle.dataset.actionLight || 'Aktifkan Light Mode',
        actionDark: toggle.dataset.actionDark || 'Aktifkan Dark Mode',
        textLight: toggle.dataset.textLight || 'Terang',
        textDark: toggle.dataset.textDark || 'Gelap',
    };
    const isDark = theme === 'dark';
    const label = isDark ? labels.actionLight : labels.actionDark;

    toggle.setAttribute('title', label);
    toggle.setAttribute('aria-label', label);

    const icon = toggle.querySelector('i');
    if (icon) {
        icon.classList.toggle('bi-moon', !isDark);
        icon.classList.toggle('bi-sun', isDark);
    }

    const text = toggle.querySelector('[data-theme-label]');
    if (text) {
        text.textContent = isDark ? labels.textLight : labels.textDark;
    }
}

paintToggle(currentTheme());

if (toggle) {
    toggle.addEventListener('click', () => {
        const next = currentTheme() === 'dark' ? 'light' : 'dark';

        root.setAttribute('data-bs-theme', next);

        try {
            localStorage.setItem(THEME_KEY, next);
        } catch (error) {
            // Preferensi tidak dapat disimpan; tema tetap diterapkan untuk sesi ini.
        }

        paintToggle(next);
    });
}

if (!storedTheme() && window.matchMedia) {
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const followSystem = (event) => {
        const next = event.matches ? 'dark' : 'light';
        root.setAttribute('data-bs-theme', next);
        paintToggle(next);
    };

    if (typeof media.addEventListener === 'function') {
        media.addEventListener('change', followSystem);
    } else if (typeof media.addListener === 'function') {
        media.addListener(followSystem);
    }
}
// Notifikasi sukses otomatis untuk seluruh halaman.
document.querySelectorAll(
    '.alert.alert-success, [data-auth-toast], [data-auto-dismiss]'
).forEach((toast) => {
    window.setTimeout(() => {
        toast.classList.add('auth-toast-hide');

        window.setTimeout(() => {
            toast.remove();
        }, 300);
    }, 4000);
});
