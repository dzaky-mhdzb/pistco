/*
|--------------------------------------------------------------------------
| Keranjang tanpa refresh halaman (AJAX)
|--------------------------------------------------------------------------
| Form ber-[data-cart-form] (tombol "+ Keranjang", "−", "+" di kartu menu)
| dikirim lewat fetch. Server (CartController::respond) membalas JSON berisi
| potongan HTML; kartu, badge, dan bar keranjang diperbarui di tempat dengan
| animasi: foto menu "terbang" ke ikon keranjang, angka memantul, toast muncul.
|
| Jika fetch gagal (jaringan putus, dll.), form dikirim biasa sebagai cadangan.
*/

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Jalankan ulang animasi CSS pada elemen (hapus kelas → reflow → pasang lagi). */
function replay(el, cls = 'animate-bump') {
    if (!el) return;
    el.classList.remove(cls);
    void el.offsetWidth;
    el.classList.add(cls);
}

/** Notifikasi kecil yang muncul lalu hilang sendiri. */
export function toast(message, tone = 'success') {
    const region = document.querySelector('[data-toast-region]');
    if (!region || !message) return;

    const el = document.createElement('div');
    el.setAttribute('role', tone === 'error' ? 'alert' : 'status');
    el.className =
        'pointer-events-auto flex animate-fade-down items-center gap-2 rounded-full border-2 border-ink px-4 py-2 text-sm font-bold shadow-pop-sm ' +
        (tone === 'error' ? 'bg-red-100 text-red-900' : 'bg-brand-200 text-ink');
    el.innerHTML = `<span aria-hidden="true">${tone === 'error' ? '⚠️' : '✅'}</span><span></span>`;
    el.lastElementChild.textContent = message; // textContent: aman dari XSS
    region.appendChild(el);

    // Maksimal 3 toast sekaligus.
    while (region.children.length > 3) region.firstElementChild.remove();

    setTimeout(() => {
        el.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'translateY(-10px)' }], {
            duration: 300,
            easing: 'ease-in',
            fill: 'forwards',
        }).finished.then(() => el.remove());
    }, 2200);
}

/** Animasi foto menu "terbang" dari kartu ke ikon keranjang di header. */
function flyToCart(card) {
    const icon = document.querySelector('[data-cart-icon]');
    const source = card?.querySelector('img, [aria-hidden="true"].grid');
    if (reduceMotion || !icon || !source || !document.body.animate) return Promise.resolve();

    const from = source.getBoundingClientRect();
    const to = icon.getBoundingClientRect();
    const size = 64;

    const ghost = document.createElement('div');
    ghost.setAttribute('aria-hidden', 'true');
    ghost.className = 'pointer-events-none fixed z-[1200] overflow-hidden rounded-full border-2 border-ink bg-brand-200 shadow-pop';
    Object.assign(ghost.style, {
        width: `${size}px`,
        height: `${size}px`,
        left: `${from.left + from.width / 2 - size / 2}px`,
        top: `${from.top + from.height / 2 - size / 2}px`,
    });
    if (source.tagName === 'IMG') {
        const img = source.cloneNode();
        img.className = 'size-full object-cover';
        ghost.appendChild(img);
    } else {
        ghost.innerHTML = '<span class="grid size-full place-items-center text-2xl">💚</span>';
    }
    document.body.appendChild(ghost);

    const dx = to.left + to.width / 2 - (from.left + from.width / 2);
    const dy = to.top + to.height / 2 - (from.top + from.height / 2);

    // Lintasan melengkung: naik dulu lalu menukik ke ikon keranjang.
    return ghost
        .animate(
            [
                { transform: 'translate(0, 0) scale(1) rotate(0deg)', opacity: 1 },
                { transform: `translate(${dx * 0.45}px, ${dy * 0.45 - 90}px) scale(0.8) rotate(-12deg)`, opacity: 1, offset: 0.45 },
                { transform: `translate(${dx}px, ${dy}px) scale(0.25) rotate(8deg)`, opacity: 0.6 },
            ],
            { duration: 700, easing: 'cubic-bezier(0.5, 0, 0.3, 1)' },
        )
        .finished.then(() => {
            ghost.remove();
            replay(icon, 'animate-bump');
        });
}

/** Ganti isi container dengan HTML dari server. */
function swap(container, html) {
    if (container) container.innerHTML = html;
}

/** Perbarui badge & bar: kalau sudah ada cukup ganti angkanya + memantul (tanpa animasi masuk ulang). */
function updateCount(containerSelector, html, count) {
    const container = document.querySelector(containerSelector);
    if (!container) return;

    const existing = container.querySelectorAll('[data-cart-count]');
    if (count > 0 && existing.length) {
        existing.forEach((el) => {
            el.textContent = count;
            replay(el);
        });
        return;
    }

    if (count === 0 && existing.length) {
        // Hilang dengan halus sebelum dihapus.
        const anims = [...container.children].map((child) =>
            child.animate([{ opacity: 1 }, { opacity: 0, transform: 'translateY(16px)' }], { duration: 250, fill: 'forwards' }).finished,
        );
        Promise.all(anims).then(() => swap(container, html));
        return;
    }

    swap(container, html);
}

function applyCart(data, card) {
    if (!card) return;
    const controls = card.querySelector('[data-cart-controls]');
    const hadStepper = !!controls?.querySelector('[data-cart-stepper]');
    const hasStepper = data.jumlah > 0;

    if (hadStepper && hasStepper) {
        // Hanya angka yang berubah: perbarui form & angka, lalu angka memantul.
        swap(controls, data.controls);
        replay(controls.querySelector('[data-cart-qty]'));
    } else {
        // Berganti antara "+ Keranjang" dan "− n +": muncul dengan efek pop.
        swap(controls, data.controls);
        replay(controls.firstElementChild, 'animate-pop-in');
    }

    card.dataset.inCart = hasStepper ? 'true' : 'false';
    swap(card.querySelector('[data-cart-sticker]'), data.sticker);

    updateCount('[data-cart-badge]', data.badge, data.count);
    updateCount('[data-cart-bar]', data.bar, data.count);
}

function setBusy(card, busy) {
    const controls = card?.querySelector('[data-cart-controls]');
    if (!controls) return;
    controls.style.opacity = busy ? '0.6' : '';
    controls.style.pointerEvents = busy ? 'none' : '';
}

export function initCart() {
    if (!window.fetch || !window.FormData) return;

    // Fase capture: jalan lebih dulu dari pengunci double-submit di app.js.
    document.addEventListener(
        'submit',
        async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-cart-form')) return;

            event.preventDefault();
            const card = form.closest('[data-menu-card]');
            if (card?.dataset.busy === '1') return;
            card && (card.dataset.busy = '1');
            setBusy(card, true);

            const isAdd = form.hasAttribute('data-cart-add');
            const flight = isAdd ? flyToCart(card) : Promise.resolve();

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });

                if (response.status === 419) {
                    // Sesi kedaluwarsa: muat ulang supaya token CSRF baru.
                    window.location.reload();
                    return;
                }

                const data = await response.json().catch(() => null);
                if (!response.ok || !data) {
                    const msg = data?.message || Object.values(data?.errors ?? {})[0]?.[0] || 'Gagal memperbarui keranjang, coba lagi.';
                    toast(msg, 'error');
                    return;
                }

                await flight; // tunggu animasi terbang selesai agar badge memantul tepat saat "mendarat"
                applyCart(data, card);
                if (data.message) toast(data.message);
            } catch {
                // Jaringan bermasalah: kirim form biasa sebagai cadangan.
                form.submit();
            } finally {
                setBusy(card, false);
                card && delete card.dataset.busy;
            }
        },
        true,
    );
}
