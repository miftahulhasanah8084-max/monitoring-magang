/* Deteksi gerakan tangan untuk efek kamera absen (MediaPipe Hand Landmarker) */
(function () {
    const MODEL = 'https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task';
    const CDN = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14';

    let landmarker = null;
    let siap = false;
    let memuat = false;
    let rafId = null;
    let videoEl = null;
    let canvasEl = null;
    let ctx = null;
    let badgeEl = null;
    let statusEl = null;

    let efek = 'none';
    let kandidat = 'none';
    let frameKandidat = 0;
    let intensitas = 0;
    let partikel = [];
    let titikHati = null;
    let waktu = 0;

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

    // 🫶 dua tangan membentuk lingkaran hati (ujung jempol & telunjuk bertemu)
    function deteksiLove(a, b) {
        const tJempol = jarak(a[4], b[4]);
        const tTelunjuk = jarak(a[8], b[8]);
        const bertemu = Math.min(tJempol, tTelunjuk) < 0.17;
        const jempolDiBawah = ((a[4].y + b[4].y) / 2) > ((a[8].y + b[8].y) / 2) + 0.02;
        const duaTangan = Math.abs(a[0].x - b[0].x) > 0.05;
        return bertemu && jempolDiBawah && duaTangan;
    }

    function deteksi(landmarks) {
        if (landmarks.length >= 2) {
            for (let i = 0; i < landmarks.length - 1; i++) {
                for (let j = i + 1; j < landmarks.length; j++) {
                    if (deteksiLove(landmarks[i], landmarks[j])) {
                        const a = landmarks[i], b = landmarks[j];
                        return {
                            nama: 'love',
                            x: (1 - ((a[4].x + b[4].x + a[8].x + b[8].x) / 4)) * canvasEl.width,
                            y: ((a[4].y + b[4].y + a[8].y + b[8].y) / 4) * canvasEl.height
                        };
                    }
                }
            }
        }
        for (let i = 0; i < landmarks.length; i++) {
            if (deteksiJempolBawah(landmarks[i])) return { nama: 'hujan' };
            if (deteksiRock(landmarks[i])) return { nama: 'dj' };
        }
        return { nama: 'none' };
    }

    function perbaruiBadge(nama) {
        if (!badgeEl) return;
        if (LABEL[nama]) {
            badgeEl.hidden = false;
            badgeEl.querySelector('.reaksi-ikon').textContent = LABEL[nama][0];
            badgeEl.querySelector('.reaksi-teks').textContent = LABEL[nama][1];
        } else {
            badgeEl.hidden = true;
        }
    }

    function setStatus(teks) { if (statusEl) statusEl.textContent = teks; }

    function ukurKanvas() {
        const w = canvasEl.clientWidth, h = canvasEl.clientHeight;
        if (w && h && (canvasEl.width !== w || canvasEl.height !== h)) {
            canvasEl.width = w;
            canvasEl.height = h;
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

    function tambahPartikel(nama, hasil) {
        const w = canvasEl.width, h = canvasEl.height;
        if (nama === 'hujan') {
            for (let i = 0; i < 5; i++) {
                partikel.push({
                    tipe: 'tetes', x: Math.random() * (w + 80) - 40, y: -20 - Math.random() * 60,
                    vx: -1.1 - Math.random() * 0.7, vy: 7 + Math.random() * 6,
                    panjang: 12 + Math.random() * 14, alpha: 0.35 + Math.random() * 0.5
                });
            }
            if (Math.random() < 0.25) {
                partikel.push({ tipe: 'ripple', x: Math.random() * w, y: h - 8 - Math.random() * 14, r: 2, alpha: 0.5 });
            }
        } else if (nama === 'love') {
            const x0 = hasil && hasil.x != null ? hasil.x : w / 2;
            const y0 = hasil && hasil.y != null ? hasil.y : h * 0.5;
            titikHati = { x: x0, y: y0 };
            if (Math.random() < 0.65) {
                const warna = ['#ff4d8d', '#ff7eb3', '#ff2d6f', '#ffd1e3'][Math.floor(Math.random() * 4)];
                partikel.push({
                    tipe: 'hati', x: x0 + (Math.random() - 0.5) * 36, y: y0,
                    vx: (Math.random() - 0.5) * 1.2, vy: -1.6 - Math.random() * 1.8,
                    ukuran: 8 + Math.random() * 10, warna: warna,
                    ayunan: Math.random() * Math.PI * 2, alpha: 1
                });
            }
        }
    }

    function gambarHujan(alpha) {
        const w = canvasEl.width, h = canvasEl.height;
        ctx.fillStyle = 'rgba(12, 35, 92, ' + (0.22 * alpha) + ')';
        ctx.fillRect(0, 0, w, h);
        ctx.lineCap = 'round';
        partikel.forEach(function (p) {
            if (p.tipe === 'tetes') {
                ctx.strokeStyle = 'rgba(174, 220, 255, ' + (p.alpha * alpha) + ')';
                ctx.lineWidth = 1.6;
                ctx.beginPath();
                ctx.moveTo(p.x, p.y);
                ctx.lineTo(p.x + p.vx * 2, p.y + p.panjang);
                ctx.stroke();
            } else if (p.tipe === 'ripple') {
                ctx.strokeStyle = 'rgba(186, 230, 253, ' + (p.alpha * alpha) + ')';
                ctx.lineWidth = 1.3;
                ctx.beginPath();
                ctx.ellipse(p.x, p.y, p.r, p.r * 0.3, 0, 0, Math.PI * 2);
                ctx.stroke();
            }
        });
    }

    function gambarHatiEfek(alpha) {
        const h = canvasEl.height;
        if (titikHati) {
            ctx.save();
            ctx.globalAlpha = 0.4 * alpha;
            const grd = ctx.createRadialGradient(titikHati.x, titikHati.y, 4, titikHati.x, titikHati.y, 70);
            grd.addColorStop(0, 'rgba(255, 77, 141, 0.55)');
            grd.addColorStop(1, 'rgba(255, 77, 141, 0)');
            ctx.fillStyle = grd;
            ctx.beginPath();
            ctx.arc(titikHati.x, titikHati.y, 70, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }
        partikel.forEach(function (p) {
            gambarHati(p.x, p.y, p.ukuran, p.warna, p.alpha * alpha);
        });
    }

    function rgba(hex, a) {
        const n = parseInt(hex.slice(1), 16);
        return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + a + ')';
    }

    function gambarDJ(alpha, t) {
        const w = canvasEl.width, h = canvasEl.height;
        const warna = ['#ff2d95', '#00e5ff', '#a855f7', '#ffe600', '#22ff88', '#ff5e3a', '#3b82f6', '#f472b6'];
        const bpm = 2.3;
        const ketukan = (t * bpm) % 1;
        const denyut = Math.pow(1 - ketukan, 3); // pisisan tajam tiap ketukan
        const pergantian = Math.floor(t * bpm / 2);
        const panjang = Math.hypot(w, h) * 1.45;

        ctx.save();
        ctx.globalCompositeOperation = 'lighter';

        // Cahaya latar yang berubah warna mengikuti beat
        const latar = ctx.createRadialGradient(w / 2, h * 0.3, 10, w / 2, h * 0.3, panjang * 0.7);
        latar.addColorStop(0, rgba(warna[pergantian % warna.length], 0.45));
        latar.addColorStop(0.55, rgba(warna[(pergantian + 2) % warna.length], 0.18));
        latar.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.globalAlpha = alpha * (0.35 + denyut * 0.4);
        ctx.fillStyle = latar;
        ctx.fillRect(0, 0, w, h);

        // 8 lampu sorot panggung yang menyapu bolak-balik (bebas, banyak, warna-warni)
        const jumlahLampu = 8;
        for (let i = 0; i < jumlahLampu; i++) {
            const sx = w * ((i + 0.5) / jumlahLampu);
            const sy = -14;
            const arah = Math.PI / 2 + Math.sin(t * (1.5 + i * 0.31) + i * 1.4) * 0.85;
            const lebar = 0.075 + 0.035 * denyut;
            const c = warna[(i + pergantian) % warna.length];

            const kerucut = ctx.createRadialGradient(sx, sy, 4, sx, sy, panjang);
            kerucut.addColorStop(0, rgba(c, 0.95));
            kerucut.addColorStop(0.35, rgba(c, 0.42));
            kerucut.addColorStop(0.75, rgba(c, 0.12));
            kerucut.addColorStop(1, rgba(c, 0));
            ctx.globalAlpha = alpha * (0.55 + denyut * 0.35);
            ctx.fillStyle = kerucut;
            ctx.beginPath();
            ctx.moveTo(sx, sy);
            ctx.arc(sx, sy, panjang, arah - lebar, arah + lebar);
            ctx.closePath();
            ctx.fill();

            // Inti sorotan putih terang
            ctx.globalAlpha = alpha * (0.35 + denyut * 0.45);
            ctx.fillStyle = 'rgba(255,255,255,0.35)';
            ctx.beginPath();
            ctx.moveTo(sx, sy);
            ctx.arc(sx, sy, panjang, arah - 0.014, arah + 0.014);
            ctx.closePath();
            ctx.fill();

            // Kepala lampu menyala
            const kepala = ctx.createRadialGradient(sx, 4, 1, sx, 4, 24);
            kepala.addColorStop(0, '#ffffff');
            kepala.addColorStop(0.35, c);
            kepala.addColorStop(1, rgba(c, 0));
            ctx.globalAlpha = alpha;
            ctx.fillStyle = kepala;
            ctx.beginPath();
            ctx.arc(sx, 4, 24, 0, Math.PI * 2);
            ctx.fill();
        }

        // Laser menyapu cepat dari kiri & kanan
        ctx.lineCap = 'round';
        for (let i = 0; i < 16; i++) {
            const kiri = i % 2 === 0;
            const sx = kiri ? 0 : w;
            const sy = h * (0.12 + (i % 4) * 0.12);
            const sudut = (kiri ? 0 : Math.PI) + Math.sin(t * (2.6 + i * 0.17) + i) * 0.95;
            const c = warna[(i + pergantian + 3) % warna.length];
            ctx.globalAlpha = alpha * (0.35 + denyut * 0.5);
            ctx.strokeStyle = rgba(c, 0.9);
            ctx.lineWidth = 2 + denyut * 1.5;
            ctx.beginPath();
            ctx.moveTo(sx, sy);
            ctx.lineTo(sx + Math.cos(sudut) * panjang, sy + Math.sin(sudut) * panjang);
            ctx.stroke();
        }

        // Bola disko + percikan bintang berputar
        const bx = w / 2, by = 24, br = 16;
        ctx.globalAlpha = alpha * 0.9;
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
            const jarak = br + ((i * 37) % 100) / 100 * Math.min(w, h) * 0.45;
            const px = bx + Math.cos(sudut) * jarak;
            const py = by + Math.sin(sudut) * jarak * 0.7 + ((i * 19) % 40);
            const kedip = 0.25 + 0.75 * Math.abs(Math.sin(t * 7 + i * 1.9));
            ctx.globalAlpha = alpha * kedip * 0.85;
            ctx.fillStyle = warna[(i + pergantian) % warna.length];
            ctx.beginPath();
            ctx.arc(px, py, 1.5 + kedip * 3, 0, Math.PI * 2);
            ctx.fill();
        }

        // Strobe singkat tiap ketukan kuat
        if (denyut > 0.82) {
            ctx.globalAlpha = alpha * (denyut - 0.82) * 2.4;
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, w, h);
        }

        // Equalizer tebal berglow di dasar
        ctx.globalAlpha = alpha * 0.9;
        const jumlahBar = 24;
        const lebarBar = w / jumlahBar;
        for (let i = 0; i < jumlahBar; i++) {
            const tinggi = (14 + Math.abs(Math.sin(t * 7 + i * 0.65)) * h * 0.22) * (0.7 + denyut * 0.5);
            const c = warna[(i + pergantian) % warna.length];
            ctx.fillStyle = rgba(c, 0.85);
            ctx.fillRect(i * lebarBar + 2, h - tinggi, lebarBar - 4, tinggi);
            ctx.fillStyle = 'rgba(255,255,255,0.55)';
            ctx.fillRect(i * lebarBar + 2, h - tinggi, lebarBar - 4, 3);
        }
        ctx.restore();
    }

    function gambar(t) {
        ukurKanvas();
        ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);

        const target = efek === 'none' ? 0 : 1;
        intensitas += (target - intensitas) * 0.16;
        if (efek !== 'none') tambahPartikel(efek, titikHati && efek === 'love' ? { x: titikHati.x, y: titikHati.y } : null);

        if (efek === 'hujan') gambarHujan(intensitas);
        else if (efek === 'love') gambarHatiEfek(intensitas);
        else if (efek === 'dj') gambarDJ(intensitas, t);

        partikel = partikel.filter(function (p) {
            if (p.tipe === 'tetes') {
                p.x += p.vx; p.y += p.vy;
                return p.y < canvasEl.height + 20;
            }
            if (p.tipe === 'ripple') {
                p.r += 0.8; p.alpha -= 0.025;
                return p.alpha > 0;
            }
            p.x += p.vx + Math.sin(t * 4 + p.ayunan) * 0.5;
            p.y += p.vy;
            p.alpha -= 0.012;
            return p.alpha > 0 && p.y > -30;
        });

        if (efek === 'none' && intensitas < 0.02 && partikel.length === 0) {
            ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);
        }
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
                const d = deteksi(hasil.landmarks || []);
                if (d.nama === kandidat) {
                    frameKandidat++;
                } else {
                    kandidat = d.nama;
                    frameKandidat = 1;
                }
                if (frameKandidat >= 3 && d.nama !== efek) {
                    efek = d.nama;
                    partikel = [];
                    intensitas = 0;
                    if (efek !== 'love') titikHati = null;
                    perbaruiBadge(efek);
                }
                if (efek === 'love' && d.nama === 'love' && d.x != null) {
                    titikHati = { x: d.x, y: d.y };
                }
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
            try {
                landmarker = await mp.HandLandmarker.createFromOptions(vision, {
                    baseOptions: { modelAssetPath: MODEL, delegate: 'GPU' },
                    runningMode: 'VIDEO', numHands: 2,
                    minHandDetectionConfidence: 0.5, minHandPresenceConfidence: 0.5, minTrackingConfidence: 0.5
                });
            } catch (gpuErr) {
                landmarker = await mp.HandLandmarker.createFromOptions(vision, {
                    baseOptions: { modelAssetPath: MODEL, delegate: 'CPU' },
                    runningMode: 'VIDEO', numHands: 2,
                    minHandDetectionConfidence: 0.5, minHandPresenceConfidence: 0.5, minTrackingConfidence: 0.5
                });
            }
            siap = true;
            setStatus('Deteksi gerakan aktif: 👎 hujan · 🫶 hati · 🤘 DJ');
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
        mulai: async function (video, canvas, badge, status) {
            videoEl = video; canvasEl = canvas; badgeEl = badge; statusEl = status;
            if (canvasEl) { ctx = canvasEl.getContext('2d'); ukurKanvas(); }
            if (rafId) cancelAnimationFrame(rafId);
            rafId = requestAnimationFrame(loop);
            await muatModel();
        },
        hentikan: function () {
            if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
            efek = 'none'; kandidat = 'none'; frameKandidat = 0; intensitas = 0;
            partikel = []; titikHati = null;
            if (ctx && canvasEl) ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);
            perbaruiBadge('none');
        }
    };
})();
