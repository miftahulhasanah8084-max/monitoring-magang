/* Deteksi gerakan tangan untuk efek kamera absen (MediaPipe Hand Landmarker, hingga 3 orang) */
(function () {
    const MODEL = 'https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task';
    const CDN = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14';
    const MAKS_ORANG = 3;

    let landmarker = null;
    let siap = false;
    let memuat = false;
    let rafId = null;
    let videoEl = null;
    let canvasEl = null;
    let ctx = null;
    let badgeWrap = null;
    let statusEl = null;

    let slot = {};      // key -> { nama, intensitas, partikel, anchor }
    let kandidat = {};  // key -> { nama, frames, miss, anchor }

    const LABEL = {
        hujan: ['👎', 'Efek hujan'],
        love: ['🫶', 'Efek hati'],
        dj: ['🤘', 'Efek DJ club']
    };

    function jarak(a, b) { return Math.hypot(a.x - b.x, a.y - b.y); }

    function jariTerbuka(lm, tip, pip, mcp) {
        return jarak(lm[tip], lm[mcp]) > jarak(lm[pip], lm[mcp]) * 1.22;
    }

    // 👎 jempol ke bawah, empat jari mengepal
    function deteksiJempolBawah(lm) {
        const tertutup = [8, 12, 16, 20].every(function (tip, i) {
            return !jariTerbuka(lm, tip, [6, 10, 14, 18][i], [5, 9, 13, 17][i]);
        });
        const jempolLurus = jarak(lm[4], lm[2]) > jarak(lm[3], lm[2]) * 1.15;
        const mengarahBawah = lm[4].y > lm[9].y + 0.02;
        return tertutup && jempolLurus && mengarahBawah;
    }

    // 🤘 telunjuk + kelingking berdiri, tengah + manis tekuk
    function deteksiRock(lm) {
        return jariTerbuka(lm, 8, 6, 5)
            && jariTerbuka(lm, 20, 18, 17)
            && !jariTerbuka(lm, 12, 10, 9)
            && !jariTerbuka(lm, 16, 14, 13);
    }

    // 🫶 dua tangan satu orang membentuk lingkaran hati
    function deteksiLove(a, b) {
        if (jarak(a[0], b[0]) > 0.55) return false; // pergelangan harus berdekatan (satu orang)
        const tJempol = jarak(a[4], b[4]);
        const tTelunjuk = jarak(a[8], b[8]);
        const bertemu = Math.min(tJempol, tTelunjuk) < 0.17;
        const jempolDiBawah = ((a[4].y + b[4].y) / 2) > ((a[8].y + b[8].y) / 2) + 0.02;
        const duaTangan = Math.abs(a[0].x - b[0].x) > 0.05;
        return bertemu && jempolDiBawah && duaTangan;
    }

    // Kumpulkan reaksi dari semua tangan, maksimal MAKS_ORANG orang
    function deteksiSemua(landmarks) {
        const hasil = [];
        const terpakai = new Set();
        let pasanganTerbaik = null;

        for (let i = 0; i < landmarks.length - 1; i++) {
            for (let j = i + 1; j < landmarks.length; j++) {
                if (!deteksiLove(landmarks[i], landmarks[j])) continue;
                const skor = Math.min(jarak(landmarks[i][4], landmarks[j][4]), jarak(landmarks[i][8], landmarks[j][8]));
                if (!pasanganTerbaik || skor < pasanganTerbaik.skor) {
                    pasanganTerbaik = { i: i, j: j, skor: skor, a: landmarks[i], b: landmarks[j] };
                }
            }
        }

        if (pasanganTerbaik) {
            const p = pasanganTerbaik;
            terpakai.add(p.i);
            terpakai.add(p.j);
            hasil.push({
                key: 'p' + p.i + '-' + p.j,
                nama: 'love',
                x: (1 - ((p.a[4].x + p.b[4].x + p.a[8].x + p.b[8].x) / 4)) * canvasEl.width,
                y: ((p.a[4].y + p.b[4].y + p.a[8].y + p.b[8].y) / 4) * canvasEl.height
            });
        }

        for (let i = 0; i < landmarks.length; i++) {
            if (terpakai.has(i)) continue;
            if (deteksiJempolBawah(landmarks[i])) {
                hasil.push({ key: 't' + i, nama: 'hujan' });
            } else if (deteksiRock(landmarks[i])) {
                hasil.push({ key: 't' + i, nama: 'dj' });
            }
        }

        return hasil.slice(0, MAKS_ORANG);
    }

    function perbaruiBadges() {
        if (!badgeWrap) return;
        badgeWrap.innerHTML = '';
        Object.keys(slot).forEach(function (key) {
            const info = LABEL[slot[key].nama];
            if (!info) return;
            const el = document.createElement('div');
            el.className = 'reaksi-badge';
            const ikon = document.createElement('span');
            ikon.className = 'reaksi-ikon';
            ikon.textContent = info[0];
            const teks = document.createElement('span');
            teks.className = 'reaksi-teks';
            teks.textContent = info[1];
            el.appendChild(ikon);
            el.appendChild(teks);
            badgeWrap.appendChild(el);
        });
    }

    function setStatus(teks) { if (statusEl) statusEl.textContent = teks; }

    function ukurKanvas() {
        const w = canvasEl.clientWidth, h = canvasEl.clientHeight;
        if (w && h && (canvasEl.width !== w || canvasEl.height !== h)) {
            canvasEl.width = w;
            canvasEl.height = h;
        }
    }

    function prosesDeteksi(daftar) {
        const ditemukan = new Set();

        daftar.forEach(function (d) {
            ditemukan.add(d.key);
            const k = kandidat[d.key] || { nama: d.nama, frames: 0, miss: 0, anchor: null };
            if (k.nama === d.nama) k.frames++;
            else { k.nama = d.nama; k.frames = 1; }
            if (d.x != null) k.anchor = { x: d.x, y: d.y };
            k.miss = 0;
            kandidat[d.key] = k;

            if (k.frames >= 3 && (!slot[d.key] || slot[d.key].nama !== d.nama)) {
                slot[d.key] = {
                    nama: d.nama,
                    intensitas: 0,
                    partikel: [],
                    anchor: k.anchor
                };
                perbaruiBadges();
            }
            if (slot[d.key] && d.nama === 'love' && d.x != null) {
                slot[d.key].anchor = { x: d.x, y: d.y };
            }
        });

        Object.keys(kandidat).forEach(function (key) {
            if (ditemukan.has(key)) return;
            kandidat[key].miss = (kandidat[key].miss || 0) + 1;
            if (kandidat[key].miss >= 4) {
                delete kandidat[key];
                delete slot[key];
                perbaruiBadges();
            }
        });

        const keys = Object.keys(slot);
        if (keys.length > MAKS_ORANG) {
            keys.slice(0, keys.length - MAKS_ORANG).forEach(function (k) {
                delete slot[k];
                delete kandidat[k];
            });
            perbaruiBadges();
        }
    }

    function gambarHati(x, y, ukuran, warna, alpha) {
        ctx.save();
        ctx.translate(x, y);
        ctx.globalAlpha = alpha;
        ctx.fillStyle = warna;
        ctx.beginPath();
        const s = ukuran;
        ctx.moveTo(0, s * 0.35);
        ctx.bezierCurveTo(-s * 1.15, -s * 0.35, -s * 0.6, -s * 1.2, 0, -s * 0.55);
        ctx.bezierCurveTo(s * 0.6, -s * 1.2, s * 1.15, -s * 0.35, 0, s * 0.35);
        ctx.fill();
        ctx.restore();
    }

    const BATAS_PARTIKEL = 380;

    function tambahPartikel(s, t) {
        const w = canvasEl.width, h = canvasEl.height;
        if (s.partikel.length > BATAS_PARTIKEL) return;
        if (s.nama === 'hujan') {
            // Badai deras: 14 tetes per frame + percikan + kilat
            for (let i = 0; i < 14; i++) {
                s.partikel.push({
                    tipe: 'tetes', x: Math.random() * (w + 140) - 70, y: -30 - Math.random() * 120,
                    vx: -2.4 - Math.random() * 1.6, vy: 12 + Math.random() * 11,
                    panjang: 22 + Math.random() * 30, alpha: 0.5 + Math.random() * 0.5,
                    tebal: 1.4 + Math.random() * 1.8
                });
            }
            if (Math.random() < 0.7) {
                s.partikel.push({ tipe: 'ripple', x: Math.random() * w, y: h - 6 - Math.random() * 20, r: 3, alpha: 0.8 });
            }
            if (Math.random() < 0.35) {
                s.partikel.push({ tipe: 'percik', x: Math.random() * w, y: h - 14,
                    vx: (Math.random() - 0.5) * 5, vy: -3 - Math.random() * 4,
                    ukuran: 1.5 + Math.random() * 2, warna: '#d8f3ff', alpha: 0.9, ayunan: 0 });
            }
            // Kilat badai sesekali
            if (Math.random() < 0.025 && !s.kilat) {
                const kx = w * (0.15 + Math.random() * 0.7);
                const titik = [{ x: kx, y: -10 }];
                let cx = kx, cy = -10;
                while (cy < h * 0.65) {
                    cx += (Math.random() - 0.5) * 55;
                    cy += 24 + Math.random() * 32;
                    titik.push({ x: cx, y: cy });
                }
                s.kilat = { titik: titik, sisa: 6 };
            }
        } else if (s.nama === 'love') {
            // Ledakan hati dari lingkaran tangan + kilau bintang
            const x0 = s.anchor ? s.anchor.x : w / 2;
            const y0 = s.anchor ? s.anchor.y : h / 2;
            const warna = ['#ff2d6f', '#ff4d8d', '#ff7eb3', '#ffd1e3', '#ff0055'][Math.floor(Math.random() * 5)];
            for (let i = 0; i < 4; i++) {
                s.partikel.push({
                    tipe: 'hati', x: x0 + (Math.random() - 0.5) * 70, y: y0 + (Math.random() - 0.5) * 40,
                    vx: (Math.random() - 0.5) * 4.5, vy: -2.4 - Math.random() * 3.4,
                    ukuran: 12 + Math.random() * 20, warna: warna,
                    ayunan: Math.random() * Math.PI * 2, alpha: 1
                });
            }
            if (Math.random() < 0.8) {
                const sudut = Math.random() * Math.PI * 2;
                const laju = 2 + Math.random() * 6;
                s.partikel.push({
                    tipe: 'percik', x: x0, y: y0, vx: Math.cos(sudut) * laju, vy: Math.sin(sudut) * laju,
                    ukuran: 2 + Math.random() * 3, warna: '#fff0f6', alpha: 1, ayunan: t
                });
            }
        } else if (s.nama === 'dj' && Math.random() < 0.9) {
            // Konfeti klub meledak tiap ketukan
            const warna = ['#ff2d95', '#00e5ff', '#ffe600', '#a855f7', '#22ff88', '#ffffff'];
            for (let i = 0; i < 5; i++) {
                s.partikel.push({
                    tipe: 'percik', x: Math.random() * w, y: -10,
                    vx: (Math.random() - 0.5) * 4, vy: 2 + Math.random() * 5,
                    ukuran: 3 + Math.random() * 4, warna: warna[Math.floor(Math.random() * warna.length)],
                    alpha: 1, ayunan: Math.random() * Math.PI * 2
                });
            }
        }
    }

    function gambarHujan(s, alpha, jumlah) {
        const w = canvasEl.width, h = canvasEl.height;
        const gelap = Math.min(0.62, (0.42 * alpha) / Math.sqrt(jumlah));
        ctx.fillStyle = 'rgba(6, 18, 52, ' + gelap + ')';
        ctx.fillRect(0, 0, w, h);

        // Kilat menyambar + flash layar
        if (s.kilat) {
            const k = s.kilat;
            ctx.save();
            ctx.globalCompositeOperation = 'lighter';
            ctx.globalAlpha = (k.sisa / 6) * alpha;
            ctx.fillStyle = 'rgba(200, 230, 255, 0.45)';
            ctx.fillRect(0, 0, w, h);
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 4;
            ctx.shadowColor = '#a8ddff';
            ctx.shadowBlur = 22;
            ctx.beginPath();
            k.titik.forEach(function (p, i) { i ? ctx.lineTo(p.x, p.y) : ctx.moveTo(p.x, p.y); });
            ctx.stroke();
            ctx.lineWidth = 1.5;
            ctx.strokeStyle = '#dff4ff';
            ctx.beginPath();
            k.titik.forEach(function (p, i) { i ? ctx.lineTo(p.x + 8, p.y) : ctx.moveTo(p.x + 8, p.y); });
            ctx.stroke();
            ctx.restore();
            k.sisa--;
            if (k.sisa <= 0) s.kilat = null;
        }

        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        ctx.lineCap = 'round';
        s.partikel.forEach(function (p) {
            if (p.tipe === 'tetes') {
                ctx.strokeStyle = 'rgba(180, 228, 255, ' + (p.alpha * alpha) + ')';
                ctx.lineWidth = p.tebal || 1.6;
                ctx.beginPath();
                ctx.moveTo(p.x, p.y);
                ctx.lineTo(p.x + p.vx * 2.5, p.y + p.panjang);
                ctx.stroke();
            } else if (p.tipe === 'ripple') {
                ctx.strokeStyle = 'rgba(200, 240, 255, ' + (p.alpha * alpha) + ')';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.ellipse(p.x, p.y, p.r, p.r * 0.28, 0, 0, Math.PI * 2);
                ctx.stroke();
            } else if (p.tipe === 'percik') {
                ctx.fillStyle = 'rgba(220, 246, 255, ' + (p.alpha * alpha) + ')';
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.ukuran, 0, Math.PI * 2);
                ctx.fill();
            }
        });
        ctx.restore();
    }

    function gambarHatiEfek(s, alpha, t) {
        const x = s.anchor ? s.anchor.x : canvasEl.width / 2;
        const y = s.anchor ? s.anchor.y : canvasEl.height / 2;
        const denyut = 1 + 0.25 * Math.sin(t * 10);

        // Vignette pink menyala + cincin hati meledak dari lingkaran tangan
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        const grd = ctx.createRadialGradient(x, y, 4, x, y, 150 * denyut);
        grd.addColorStop(0, 'rgba(255, 45, 111, ' + (0.7 * alpha) + ')');
        grd.addColorStop(0.5, 'rgba(255, 77, 141, ' + (0.28 * alpha) + ')');
        grd.addColorStop(1, 'rgba(255, 77, 141, 0)');
        ctx.fillStyle = grd;
        ctx.beginPath();
        ctx.arc(x, y, 150 * denyut, 0, Math.PI * 2);
        ctx.fill();

        const cincin = (t * 2.4) % 1;
        ctx.globalAlpha = (1 - cincin) * alpha;
        ctx.strokeStyle = '#ff4d8d';
        ctx.lineWidth = 4 * (1 - cincin) + 1;
        ctx.shadowColor = '#ff2d6f';
        ctx.shadowBlur = 18;
        ctx.beginPath();
        ctx.arc(x, y, 25 + cincin * 130, 0, Math.PI * 2);
        ctx.stroke();
        ctx.restore();

        // Hati raksasa berdenyut di tengah
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        ctx.shadowColor = '#ff2d6f';
        ctx.shadowBlur = 26;
        gambarHati(x, y, 34 * denyut, '#ff2d6f', 0.8 * alpha);
        gambarHati(x, y, 20 * denyut, '#ffd1e3', 0.9 * alpha);
        ctx.restore();

        s.partikel.forEach(function (p) {
            if (p.tipe === 'percik') {
                ctx.save();
                ctx.globalCompositeOperation = 'lighter';
                ctx.globalAlpha = p.alpha * alpha;
                ctx.fillStyle = p.warna;
                ctx.shadowColor = p.warna;
                ctx.shadowBlur = 10;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.ukuran, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            } else {
                gambarHati(p.x, p.y, p.ukuran, p.warna, p.alpha * alpha);
            }
        });
    }

    function rgba(hex, a) {
        const n = parseInt(hex.slice(1), 16);
        return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + a + ')';
    }

    function gambarDJ(alpha, t, indeks, jumlahDJ) {
        const w = canvasEl.width, h = canvasEl.height;
        const warna = ['#ff2d95', '#00e5ff', '#a855f7', '#ffe600', '#22ff88', '#ff5e3a', '#3b82f6', '#f472b6'];
        const bpm = 2.8;
        const ketukan = (t * bpm) % 1;
        const denyut = Math.pow(1 - ketukan, 2.2);
        const pergantian = Math.floor(t * bpm / 2) + indeks * 2;
        const panjang = Math.hypot(w, h) * 1.6;
        const a = Math.min(1, alpha / Math.sqrt(jumlahDJ) * 1.25);

        ctx.save();
        ctx.globalCompositeOperation = 'lighter';

        // Cahaya latar yang berubah warna mengikuti beat
        const latar = ctx.createRadialGradient(w / 2, h * 0.3, 10, w / 2, h * 0.3, panjang * 0.7);
        latar.addColorStop(0, rgba(warna[pergantian % warna.length], 0.62));
        latar.addColorStop(0.55, rgba(warna[(pergantian + 2) % warna.length], 0.28));
        latar.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.globalAlpha = a * (0.5 + denyut * 0.45);
        ctx.fillStyle = latar;
        ctx.fillRect(0, 0, w, h);

        // 12 lampu sorot panggung yang menyapu bolak-balik
        const jumlahLampu = 12;
        for (let i = 0; i < jumlahLampu; i++) {
            const sx = w * ((i + 0.5) / jumlahLampu);
            const sy = -14;
            const arah = Math.PI / 2 + Math.sin(t * (2.1 + i * 0.37) + i * 1.4 + indeks) * 1.05;
            const lebar = 0.09 + 0.05 * denyut;
            const c = warna[(i + pergantian) % warna.length];

            const kerucut = ctx.createRadialGradient(sx, sy, 4, sx, sy, panjang);
            kerucut.addColorStop(0, rgba(c, 0.95));
            kerucut.addColorStop(0.35, rgba(c, 0.42));
            kerucut.addColorStop(0.75, rgba(c, 0.12));
            kerucut.addColorStop(1, rgba(c, 0));
            ctx.globalAlpha = a * (0.7 + denyut * 0.3);
            ctx.fillStyle = kerucut;
            ctx.beginPath();
            ctx.moveTo(sx, sy);
            ctx.arc(sx, sy, panjang, arah - lebar, arah + lebar);
            ctx.closePath();
            ctx.fill();

            ctx.globalAlpha = a * (0.35 + denyut * 0.45);
            ctx.fillStyle = 'rgba(255,255,255,0.35)';
            ctx.beginPath();
            ctx.moveTo(sx, sy);
            ctx.arc(sx, sy, panjang, arah - 0.014, arah + 0.014);
            ctx.closePath();
            ctx.fill();

            const kepala = ctx.createRadialGradient(sx, 4, 1, sx, 4, 24);
            kepala.addColorStop(0, '#ffffff');
            kepala.addColorStop(0.35, c);
            kepala.addColorStop(1, rgba(c, 0));
            ctx.globalAlpha = a;
            ctx.fillStyle = kepala;
            ctx.beginPath();
            ctx.arc(sx, 4, 24, 0, Math.PI * 2);
            ctx.fill();
        }

        // 28 laser menyapu cepat
        ctx.lineCap = 'round';
        for (let i = 0; i < 28; i++) {
            const kiri = i % 2 === 0;
            const sx = kiri ? 0 : w;
            const sy = h * (0.06 + (i % 7) * 0.09);
            const sudut = (kiri ? 0 : Math.PI) + Math.sin(t * (3.4 + i * 0.19) + i + indeks) * 1.15;
            const c = warna[(i + pergantian + 3) % warna.length];
            ctx.globalAlpha = a * (0.5 + denyut * 0.5);
            ctx.strokeStyle = rgba(c, 1);
            ctx.lineWidth = 2.2 + denyut * 2.2;
            ctx.shadowColor = c;
            ctx.shadowBlur = 10;
            ctx.beginPath();
            ctx.moveTo(sx, sy);
            ctx.lineTo(sx + Math.cos(sudut) * panjang, sy + Math.sin(sudut) * panjang);
            ctx.stroke();
        }
        ctx.shadowBlur = 0;

        // Bola disko + percikan bintang
        const bx = w / 2, by = 24, br = 16;
        ctx.globalAlpha = a * 0.9;
        const bola = ctx.createRadialGradient(bx, by, 2, bx, by, br);
        bola.addColorStop(0, '#ffffff');
        bola.addColorStop(0.6, '#cbd5e1');
        bola.addColorStop(1, '#475569');
        ctx.fillStyle = bola;
        ctx.beginPath();
        ctx.arc(bx, by, br, 0, Math.PI * 2);
        ctx.fill();
        for (let i = 0; i < 28; i++) {
            const sudut = (i / 28) * Math.PI * 2 + t * 1.4;
            const jarakBintang = br + ((i * 37) % 100) / 100 * Math.min(w, h) * 0.45;
            const px = bx + Math.cos(sudut) * jarakBintang;
            const py = by + Math.sin(sudut) * jarakBintang * 0.7 + ((i * 19) % 40);
            const kedip = 0.25 + 0.75 * Math.abs(Math.sin(t * 7 + i * 1.9));
            ctx.globalAlpha = a * kedip * 0.85;
            ctx.fillStyle = warna[(i + pergantian) % warna.length];
            ctx.beginPath();
            ctx.arc(px, py, 1.5 + kedip * 3, 0, Math.PI * 2);
            ctx.fill();
        }

        // Strobe brutal tiap ketukan kuat + bingkai menyala warna-warni
        if (denyut > 0.62) {
            ctx.globalAlpha = Math.min(0.85, a * (denyut - 0.62) * 3.2);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, w, h);
        }
        ctx.globalAlpha = a * (0.55 + denyut * 0.45);
        ctx.strokeStyle = warna[pergantian % warna.length];
        ctx.lineWidth = 8 + denyut * 10;
        ctx.shadowColor = ctx.strokeStyle;
        ctx.shadowBlur = 24;
        ctx.strokeRect(0, 0, w, h);
        ctx.shadowBlur = 0;

        // Equalizer tebal berglow setinggi 40% layar
        ctx.globalAlpha = a;
        const jumlahBar = 32;
        const lebarBar = w / jumlahBar;
        for (let i = 0; i < jumlahBar; i++) {
            const tinggi = (18 + Math.abs(Math.sin(t * 9 + i * 0.65)) * h * 0.38) * (0.75 + denyut * 0.6);
            const c = warna[(i + pergantian) % warna.length];
            ctx.fillStyle = rgba(c, 0.95);
            ctx.fillRect(i * lebarBar + 1, h - tinggi, lebarBar - 2, tinggi);
            ctx.fillStyle = 'rgba(255,255,255,0.75)';
            ctx.fillRect(i * lebarBar + 1, h - tinggi, lebarBar - 2, 4);
        }
        ctx.restore();
    }

    function gambar(t) {
        ukurKanvas();
        ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);
        const keys = Object.keys(slot);
        const jumlahHujan = keys.filter(function (k) { return slot[k].nama === 'hujan'; }).length;
        const jumlahDJ = keys.filter(function (k) { return slot[k].nama === 'dj'; }).length;

        keys.forEach(function (key, indeks) {
            const s = slot[key];
            s.intensitas += (1 - s.intensitas) * 0.16;
            tambahPartikel(s);
            if (s.nama === 'hujan') gambarHujan(s, s.intensitas, jumlahHujan);
            else if (s.nama === 'love') gambarHatiEfek(s, s.intensitas, t);
            else if (s.nama === 'dj') gambarDJ(s.intensitas, t, indeks, jumlahDJ);

            s.partikel = s.partikel.filter(function (p) {
                if (p.tipe === 'tetes') {
                    p.x += p.vx; p.y += p.vy;
                    return p.y < canvasEl.height + 30;
                }
                if (p.tipe === 'ripple') {
                    p.r += 1.4; p.alpha -= 0.035;
                    return p.alpha > 0;
                }
                p.x += p.vx + Math.sin(t * 5 + p.ayunan) * 0.8;
                p.y += p.vy;
                p.alpha -= p.tipe === 'percik' ? 0.022 : 0.011;
                return p.alpha > 0 && p.y > -40 && p.y < canvasEl.height + 40;
            });
        });
    }

    function loop() {
        if (!videoEl || videoEl.paused || videoEl.readyState < 2) {
            rafId = requestAnimationFrame(loop);
            return;
        }
        const t = performance.now() / 1000;
        if (siap && landmarker) {
            try {
                const hasil = landmarker.detectForVideo(videoEl, performance.now());
                prosesDeteksi(deteksiSemua(hasil.landmarks || []));
            } catch (e) { /* abaikan frame error */ }
        }
        gambar(t);
        rafId = requestAnimationFrame(loop);
    }

    async function muatModel() {
        if (siap || memuat) return siap;
        memuat = true;
        setStatus('Memuat deteksi gerakan tangan…');
        try {
            const mp = await import(CDN + '/vision_bundle.mjs');
            const vision = await mp.FilesetResolver.forVisionTasks(CDN + '/wasm');
            const opsi = {
                baseOptions: { modelAssetPath: MODEL, delegate: 'GPU' },
                runningMode: 'VIDEO', numHands: 6,
                minHandDetectionConfidence: 0.5, minHandPresenceConfidence: 0.5, minTrackingConfidence: 0.5
            };
            try {
                landmarker = await mp.HandLandmarker.createFromOptions(vision, opsi);
            } catch (gpuErr) {
                opsi.baseOptions = { modelAssetPath: MODEL, delegate: 'CPU' };
                landmarker = await mp.HandLandmarker.createFromOptions(vision, opsi);
            }
            siap = true;
            setStatus('Deteksi aktif (maks. 3 orang): 👎 hujan · 🫶 hati · 🤘 DJ');
            return true;
        } catch (e) {
            console.warn('AbsenReaksi gagal memuat model:', e);
            setStatus('Deteksi gerakan tidak tersedia (butuh internet untuk memuat model).');
            return false;
        } finally {
            memuat = false;
        }
    }

    window.AbsenReaksi = {
        mulai: async function (video, canvas, badges, status) {
            videoEl = video; canvasEl = canvas; badgeWrap = badges; statusEl = status;
            if (canvasEl) { ctx = canvasEl.getContext('2d'); ukurKanvas(); }
            if (rafId) cancelAnimationFrame(rafId);
            rafId = requestAnimationFrame(loop);
            await muatModel();
        },
        hentikan: function () {
            if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
            slot = {}; kandidat = {};
            if (ctx && canvasEl) ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);
            perbaruiBadges();
        }
    };
})();
