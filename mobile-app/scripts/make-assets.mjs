// Membuat gambar sumber ikon & splash (PNG) dari SVG, lalu dipakai oleh
// `npx capacitor-assets generate --android` untuk semua ukuran Android.
import sharp from 'sharp';
import { mkdirSync } from 'node:fs';

const INK = '#1c2819';
const DEEP_SAGE = '#4a6741';
const PISTACHIO = '#9dc08b';
const CREAM = '#faf8ec';

mkdirSync('assets', { recursive: true });

// Logo "P&C": kotak pistachio miring dengan bayangan "pop" (sama seperti logo situs).
const logo = (size, x, y) => {
    const s = size;
    return `
    <g transform="translate(${x} ${y}) rotate(-6 ${s / 2} ${s / 2})">
        <rect x="${s * 0.06}" y="${s * 0.06}" width="${s}" height="${s}" rx="${s * 0.24}" fill="${INK}"/>
        <rect x="0" y="0" width="${s}" height="${s}" rx="${s * 0.24}" fill="${PISTACHIO}" stroke="${INK}" stroke-width="${s * 0.045}"/>
        <text x="${s / 2}" y="${s * 0.62}" text-anchor="middle" font-family="Arial Black, Arial, Helvetica, sans-serif"
              font-weight="900" font-size="${s * 0.34}" fill="${INK}">P&amp;C</text>
    </g>`;
};

const svg = (w, h, body, bg) =>
    Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}">
        ${bg ? `<rect width="${w}" height="${h}" fill="${bg}"/>` : ''}${body}</svg>`);

// 1) Ikon lengkap (untuk Android lama): latar Deep Sage + logo.
await sharp(svg(1024, 1024, logo(600, 200, 190), DEEP_SAGE)).png().toFile('assets/icon-only.png');

// 2) Adaptive icon: foreground transparan (logo di zona aman 66% tengah) + background polos.
await sharp(svg(1024, 1024, logo(440, 280, 270))).png().toFile('assets/icon-foreground.png');
await sharp(svg(1024, 1024, '', DEEP_SAGE)).png().toFile('assets/icon-background.png');

// 3) Splash screen 2732x2732: logo + wordmark di tengah.
const splashBody = (fg, accent) => `
    ${logo(520, 1106, 900)}
    <text x="1366" y="1720" text-anchor="middle" font-family="Arial Black, Arial, Helvetica, sans-serif"
          font-weight="900" font-size="200" fill="${fg}">PIST<tspan fill="${accent}">&amp;</tspan>CO</text>
    <text x="1366" y="1840" text-anchor="middle" font-family="Arial, Helvetica, sans-serif"
          font-size="84" fill="${fg}" opacity="0.8">Pistachio everything</text>`;
await sharp(svg(2732, 2732, splashBody(CREAM, PISTACHIO), DEEP_SAGE)).png().toFile('assets/splash.png');
await sharp(svg(2732, 2732, splashBody(CREAM, PISTACHIO), INK)).png().toFile('assets/splash-dark.png');

console.log('Gambar sumber dibuat di folder assets/');
