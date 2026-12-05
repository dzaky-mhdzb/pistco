/*
|--------------------------------------------------------------------------
| Konfirmasi + anti double-submit untuk semua form
|--------------------------------------------------------------------------
| Form yang butuh konfirmasi cukup diberi atribut:
|   <form data-confirm="Yakin?" data-confirm-ok="Ya" data-confirm-tone="danger">
|
| Kenapa tidak pakai window.confirm()? Banyak browser dalam aplikasi
| (WhatsApp, Instagram, webview) memblokir dialog bawaan sehingga confirm()
| langsung bernilai false dan tombol terasa "tidak bisa dipencet".
| Dialog di bawah ini dibuat sendiri dengan elemen <dialog>, jadi selalu tampil.
*/

import { initAnimations } from './animations';
import { initCart } from './cart';

initAnimations();
initCart();

let confirmDialog = null;

function buildConfirmDialog() {
    const dialog = document.createElement('dialog');
    dialog.className =
        'm-auto w-[calc(100%-2rem)] max-w-sm rounded-3xl border-2 border-ink bg-cream-50 p-0 text-ink shadow-pop-lg backdrop:bg-ink/60 backdrop:backdrop-blur-sm';
    dialog.innerHTML = `
        <form method="dialog" class="p-6 text-center">
            <div class="mx-auto grid size-14 -rotate-6 place-items-center rounded-2xl border-2 border-ink bg-brand-300 text-2xl shadow-pop-sm" aria-hidden="true">🤔</div>
            <p data-role="message" class="mt-4 font-display text-xl font-extrabold leading-snug"></p>
            <div class="mt-6 grid grid-cols-2 gap-2">
                <button value="cancel" class="btn bg-white text-ink">Batal</button>
                <button value="ok" data-role="ok" class="btn bg-brand-700 text-white">Ya</button>
            </div>
        </form>`;
    document.body.appendChild(dialog);
    return dialog;
}

/** Tampilkan dialog konfirmasi; hasilnya Promise<boolean>. */
function askConfirm(message, { okText = 'Ya', tone = 'primary' } = {}) {
    // Browser yang sangat lama tanpa <dialog>: lanjutkan saja daripada tombol macet.
    if (typeof HTMLDialogElement !== 'function') return Promise.resolve(true);

    confirmDialog ??= buildConfirmDialog();
    confirmDialog.querySelector('[data-role="message"]').textContent = message; // textContent = aman dari XSS
    const ok = confirmDialog.querySelector('[data-role="ok"]');
    ok.textContent = okText;
    ok.className = 'btn ' + (tone === 'danger' ? 'bg-red-600 text-white' : 'bg-brand-700 text-white');

    return new Promise((resolve) => {
        confirmDialog.returnValue = '';
        confirmDialog.addEventListener('close', () => resolve(confirmDialog.returnValue === 'ok'), { once: true });
        confirmDialog.showModal();
        ok.focus();
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.method.toLowerCase() === 'get' || form.method.toLowerCase() === 'dialog') return;

    // 1) Konfirmasi dulu jika form memintanya.
    if (form.dataset.confirm && form.dataset.confirmed !== '1') {
        event.preventDefault();
        const submitter = event.submitter;
        askConfirm(form.dataset.confirm, { okText: form.dataset.confirmOk, tone: form.dataset.confirmTone }).then((yes) => {
            if (!yes) return;
            form.dataset.confirmed = '1';
            form.requestSubmit(submitter && form.contains(submitter) ? submitter : undefined);
        });
        return;
    }

    if (event.defaultPrevented) return;

    // 2) Cegah form terkirim dua kali (misalnya tombol diketuk berulang saat koneksi lambat).
    if (form.dataset.submitting === '1') {
        event.preventDefault();
        return;
    }
    form.dataset.submitting = '1';

    // Kunci tombol setelah event selesai diproses supaya nilai tombol tetap ikut terkirim.
    setTimeout(() => {
        form.querySelectorAll('button[type="submit"], button:not([type])').forEach((btn) => {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
        });
    }, 0);
});

// Halaman yang dibuka ulang dari cache "back/forward" → buka kunci form lagi.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    document.querySelectorAll('form[data-submitting], form[data-confirmed]').forEach((form) => {
        delete form.dataset.submitting;
        delete form.dataset.confirmed;
        form.querySelectorAll('button').forEach((btn) => {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
        });
    });
});
