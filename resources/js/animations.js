/*
|--------------------------------------------------------------------------
| Animasi halaman PIST & CO
|--------------------------------------------------------------------------
| - Scroll reveal: elemen ber-[data-reveal] atau anak dari [data-reveal-group]
|   muncul (fade-up) saat masuk layar, bergiliran (stagger).
| - Count-up: angka di [data-countup] menghitung naik saat terlihat,
|   misalnya "99 porsi" → 0…99 porsi.
| - Header mendapat bayangan saat halaman di-scroll.
| Pada mode "kurangi animasi", CSS mengubah efek masuk menjadi fade saja.
*/

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const STAGGER_MS = 80;
const MAX_STAGGER = 6;

function setupReveal() {
    // Anak dari [data-reveal-group] otomatis ikut di-reveal bergiliran.
    document.querySelectorAll('[data-reveal-group]').forEach((group) => {
        [...group.children]
            .filter((el) => !['INPUT', 'SCRIPT', 'TEMPLATE'].includes(el.tagName))
            .forEach((el, i) => {
                el.setAttribute('data-reveal', '');
                el.style.setProperty('--reveal-delay', `${Math.min(i, MAX_STAGGER) * STAGGER_MS}ms`);
            });
    });

    // Pada mode "kurangi animasi", CSS mengganti efeknya menjadi fade saja.
    const targets = document.querySelectorAll('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
    );
    targets.forEach((el) => observer.observe(el));
}

function setupCountUp() {
    const els = document.querySelectorAll('[data-countup]');
    if (!els.length) return;

    const run = (el) => {
        // Ambil angka pertama di teks, pertahankan teks sebelum/sesudahnya.
        const match = el.textContent.match(/^(\D*)(\d[\d.]*)(.*)$/s);
        if (!match) return;
        const [, before, numText, after] = match;
        const target = parseInt(numText.replace(/\./g, ''), 10);
        if (!target) return;

        const duration = reduceMotion ? 500 : 900;
        const start = performance.now();
        const format = (n) => n.toLocaleString('id-ID');
        const tick = (now) => {
            const t = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            el.textContent = before + format(Math.round(target * eased)) + after;
            if (t < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };

    // Hitung naik bukan gerakan layar, jadi tetap aktif (hanya lebih cepat) di mode kurangi animasi.
    if (!('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            run(entry.target);
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.4 });
    els.forEach((el) => observer.observe(el));
}

function setupHeaderShadow() {
    const header = document.querySelector('[data-site-header]');
    if (!header) return;
    const update = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    update();
    window.addEventListener('scroll', update, { passive: true });
}

export function initAnimations() {
    setupReveal();
    setupCountUp();
    setupHeaderShadow();
    window.__pistRevealReady = true;
}
