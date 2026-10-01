/**
 * Website Security Scanner — interaksi UI
 */
import './bootstrap';

// ============================================================
// 1. Intip password (show/hide toggle)
// ============================================================
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle-password]');
    if (!btn) return;

    const input = document.querySelector(btn.dataset.togglePassword);
    if (!input) return;

    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';

    const eyeOpen = btn.querySelector('.eye-open');
    const eyeClosed = btn.querySelector('.eye-closed');
    if (eyeOpen && eyeClosed) {
        eyeOpen.classList.toggle('hidden', show);
        eyeClosed.classList.toggle('hidden', !show);
    }
    input.focus({ preventScroll: true });
});

// ============================================================
// 2. Sidebar mobile (buka/tutup)
// ============================================================
const sidebar = () => document.getElementById('sidebar');
const overlay = () => document.getElementById('sidebar-overlay');

function openSidebar() {
    sidebar()?.classList.remove('-translate-x-full');
    overlay()?.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    sidebar()?.classList.add('-translate-x-full');
    overlay()?.classList.add('hidden');
    document.body.style.overflow = '';
}

document.addEventListener('click', (e) => {
    if (e.target.closest('[data-sidebar-open]')) openSidebar();
    if (e.target.closest('[data-sidebar-close]') || e.target === overlay()) closeSidebar();
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeSidebar();
});

// ============================================================
// 3. Captcha refresh (klik gambar / tombol reload)
// ============================================================
function refreshCaptcha() {
    const img = document.getElementById('captcha-image');
    if (!img) return;
    img.style.opacity = '0.4';
    img.src = `${img.src.split('?')[0]}?t=${Date.now()}`;
    img.onload = () => { img.style.opacity = '1'; };
}
document.addEventListener('click', (e) => {
    if (e.target.closest('#captcha-refresh') || e.target.closest('#captcha-reload')) {
        e.preventDefault();
        refreshCaptcha();
    }
});

// ============================================================
// 4. Auto-reload saat ada scan berjalan (tiap 5 detik)
// ============================================================
const runningScan = document.querySelector('[data-scan-running]');
if (runningScan) {
    setTimeout(() => window.location.reload(), 5000);
}

// ============================================================
// 5. Register Service Worker (PWA)
// ============================================================
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker
            .register('/sw.js')
            .catch((err) => console.info('SW registration skipped:', err.message));
    });
}

// ============================================================
// 6. Konfirmasi submit form berbahaya
// ============================================================
document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
    }
});
