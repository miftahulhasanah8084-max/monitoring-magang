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

    function gambarDJ(alpha, t) {
        const w = canvasEl.width, h = canvasEl.height;
        const warna = ['#ff2d95', '#00e5ff', '#ffd400', '#a855f7', '#22ff88'];
        const ketukan = (t * 2.1) % (Math.PI * 2);
        const denyut = 0.65 + 0.35 * Math.abs(Math.sin(ketukan));

        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        ctx.globalAlpha = alpha;

        // Pancaran lampu club dari sudut atas
        const sumber = [[w * 0.08, -20], [w * 0.5, -30], [w * 0.92, -20]];
        sumber.forEach(function (s, i) {
            const sudut = Math.sin(t * (1.2 + i * 0.35) + i * 2) * 0.55 - Math.PI / 2;
            const lebar = 0.22 + 0.08 * denyut;
            const panjang = Math.max(w, h) * 1.3;
            const grd = ctx.createRadialGradient(s[0], s[1], 5, s[0], s[1], panjang);
            const c = warna[(i + Math.floor(t * 1.5)) % warna.length];
            grd.addColorStop(0, c);
            grd.addColorStop(1, 'rgba(0,0,0,0)');
            ctx.fillStyle = grd;
            ctx.beginPath();
            ctx.moveTo(s[0], s[1]);
            ctx.arc(s[0], s[1], panjang, sudut - lebar, sudut + lebar);
            ctx.closePath();
            ctx.fill();
        });

        // Lampu disko berdenyut
        for (let i = 0; i < 18; i++) {
            const bx = ((i * 97) % 100) / 100 * w;
            const by = ((i * 53) % 80) / 100 * h;
            const kedip = 0.25 + 0.75 * Math.abs(Math.sin(t * 5 + i * 1.7));
            ctx.fillStyle = warna[i % warna.length];
            ctx.globalAlpha = alpha * kedip * 0.7;
            ctx.beginPath();
            ctx.arc(bx, by, 1.5 + kedip * 2, 0, Math.PI * 2);
            ctx.fill();
        }

        // Equalizer di bawah
        ctx.globalAlpha = alpha * 0.85;
        const jumlahBar = 20;
        const lebarBar = w / jumlahBar;
        for (let i = 0; i < jumlahBar; i++) {
            const tinggi = (12 + Math.abs(Math.sin(t * 6 + i * 0.7)) * 46) * denyut;
            ctx.fillStyle = warna[i % warna.length];
            ctx.fillRect(i * lebarBar + 2, h - tinggi, lebarBar - 4, tinggi);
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
