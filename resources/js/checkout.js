// Peta lokasi pengantaran + pratinjau ongkir di halaman checkout.
// Perhitungan di sini hanya pratinjau; server menghitung ulang (ShippingService).
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const form = document.getElementById('checkout');
if (form) initCheckout(form);

function initCheckout(form) {
    const d = form.dataset;
    const cfg = {
        lat: Number(d.tokoLat),
        lng: Number(d.tokoLng),
        nama: d.tokoNama,
        gratisKm: Number(d.gratisKm),
        perKm: Number(d.perKm),
        maxKm: Number(d.maxKm),
        subtotal: Number(d.subtotal),
    };

    const el = (id) => document.getElementById(id);
    const sectionAntar = el('section-antar');
    const latInput = el('latitude');
    const lngInput = el('longitude');
    const info = el('lokasi-info');
    const ongkirText = el('ongkir-text');
    const totalText = el('total-text');
    const submitBtn = el('btn-submit');

    const rupiah = (n) => 'Rp' + n.toLocaleString('id-ID');
    const km = (n) => n.toLocaleString('id-ID', { maximumFractionDigits: 2 });

    let map = null;
    let pin = null;
    let jarak = null;

    // Sama persis dengan ShippingService::distanceKm() di server.
    function haversine(lat, lng) {
        const R = 6371;
        const rad = (x) => (x * Math.PI) / 180;
        const dLat = rad(lat - cfg.lat);
        const dLng = rad(lng - cfg.lng);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(rad(cfg.lat)) * Math.cos(rad(lat)) * Math.sin(dLng / 2) ** 2;
        return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)) * 100) / 100;
    }

    // Sama persis dengan ShippingService::cost() di server.
    function ongkir(jarakKm) {
        if (jarakKm <= cfg.gratisKm) return 0;
        return Math.ceil(Math.round((jarakKm - cfg.gratisKm) * 100) / 100) * cfg.perKm;
    }

    const metode = () => form.querySelector('input[name="metode"]:checked')?.value;

    function render() {
        const antar = metode() === 'diantar';
        sectionAntar.hidden = !antar;
        if (antar) ensureMap();

        let biaya = 0;
        let diLuar = false;

        if (antar && jarak === null) {
            ongkirText.textContent = 'Pilih lokasi';
        } else if (antar && jarak > cfg.maxKm) {
            diLuar = true;
            ongkirText.textContent = 'Di luar jangkauan';
        } else if (antar) {
            biaya = ongkir(jarak);
            ongkirText.textContent = biaya === 0 ? 'Gratis' : rupiah(biaya);
        } else {
            ongkirText.textContent = 'Rp0';
        }

        totalText.textContent = rupiah(cfg.subtotal + biaya);
        submitBtn.disabled = diLuar;

        if (antar && jarak !== null) {
            info.className = 'rounded-xl px-3 py-2 text-sm ' + (diLuar ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-800');
            info.textContent = diLuar
                ? `Jarak ±${km(jarak)} km dari ${cfg.nama}, melebihi batas ${km(cfg.maxKm)} km. Silakan pilih "Ambil Sendiri".`
                : `Jarak ±${km(jarak)} km dari ${cfg.nama} — ${biaya === 0 ? 'gratis ongkir 🎉' : 'ongkir ' + rupiah(biaya)}`;
        }
    }

    function setLocation(lat, lng) {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        jarak = haversine(lat, lng);

        if (pin) {
            pin.setLatLng([lat, lng]);
        } else {
            pin = L.marker([lat, lng], {
                draggable: true,
                icon: L.divIcon({
                    className: '',
                    html: '<div class="text-3xl leading-none drop-shadow">📍</div>',
                    iconSize: [30, 30],
                    iconAnchor: [15, 28],
                }),
            }).addTo(map);
            pin.on('dragend', () => {
                const p = pin.getLatLng();
                setLocation(p.lat, p.lng);
            });
        }
        render();
    }

    function ensureMap() {
        if (map) {
            map.invalidateSize();
            return;
        }

        map = L.map('map', { scrollWheelZoom: false }).setView([cfg.lat, cfg.lng], 14);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);

        L.circle([cfg.lat, cfg.lng], {
            radius: cfg.maxKm * 1000, color: '#a8a29e', weight: 1, dashArray: '6 6', fill: false,
        }).addTo(map);
        L.circle([cfg.lat, cfg.lng], {
            radius: cfg.gratisKm * 1000, color: '#15803d', weight: 1.5, fillColor: '#22c55e', fillOpacity: 0.1,
        }).addTo(map).bindTooltip('Zona gratis ongkir');

        L.marker([cfg.lat, cfg.lng], {
            icon: L.divIcon({
                className: '',
                html: '<div class="grid size-8 place-items-center rounded-full bg-brand-700 text-base shadow ring-2 ring-white">🏫</div>',
                iconSize: [32, 32],
                iconAnchor: [16, 16],
            }),
        }).addTo(map).bindTooltip(cfg.nama);

        map.on('click', (e) => setLocation(e.latlng.lat, e.latlng.lng));

        // Pulihkan pin jika form dikembalikan karena error validasi.
        if (latInput.value && lngInput.value) {
            setLocation(Number(latInput.value), Number(lngInput.value));
            map.setView([Number(latInput.value), Number(lngInput.value)], 15);
        }
    }

    el('btn-lokasi').addEventListener('click', () => {
        if (!navigator.geolocation) {
            info.textContent = 'Browser kamu tidak mendukung GPS. Silakan ketuk lokasi di peta.';
            return;
        }
        info.textContent = 'Mencari lokasi kamu…';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                setLocation(pos.coords.latitude, pos.coords.longitude);
                map.setView([pos.coords.latitude, pos.coords.longitude], 16);
            },
            () => {
                info.className = 'rounded-xl bg-brand-50 px-3 py-2 text-sm text-brand-900';
                info.textContent = 'Lokasi tidak bisa diambil (izin ditolak atau GPS mati). Silakan ketuk lokasi di peta.';
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    });

    form.querySelectorAll('input[name="metode"]').forEach((r) => r.addEventListener('change', render));
    form.addEventListener('submit', () => {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Memproses…';
    });

    render();
}
