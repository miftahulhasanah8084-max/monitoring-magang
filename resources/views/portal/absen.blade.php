@extends('layouts.app')

@php
    $jam = function ($nilai) {
        return \App\Support\JadwalHariIni::jam($nilai);
    };
    $libur = $info['libur'];
    $jadwal = $siswa ? $info['jadwal'] : null;
    $sudahMasuk = $presensiHariIni && $presensiHariIni->jam_masuk;
    $sudahPulang = $presensiHariIni && $presensiHariIni->jam_pulang;
    $mode = $sudahPulang ? 'selesai' : ($sudahMasuk ? 'pulang' : ($libur ? 'libur' : ($jadwal ? 'masuk' : 'tidak_ada_jadwal')));
    $judulAbsen = $mode === 'selesai' ? 'Absen hari ini selesai' : ($mode === 'pulang' ? 'Absen pulang' : 'Absen masuk');
@endphp

@section('title', 'Absen Siswa')
@section('judul', 'Absen')
@section('subjudul', 'Ambil foto wajahmu, lalu tekan Kirim')

@section('isi')
    <style>
        .absen-layout { display: grid; grid-template-columns: 1.08fr .92fr; gap: 22px; align-items: start; }
        .absen-panel { padding: 24px 26px; }
        .absen-panel h3 { margin: 0; font-size: 19px; font-weight: 800; color: #0b2a6b; display: flex; align-items: center; gap: 10px; }
        .absen-panel h3 i { font-size: 23px; color: #1d438f; }
        .absen-panel .sub { margin: 6px 0 0; font-size: 13px; color: #64748b; }

        .kamera-stage { position: relative; margin-top: 18px; border-radius: 16px; overflow: hidden; background: #0b2a6b; aspect-ratio: 4 / 3; display: flex; align-items: center; justify-content: center; border: 2px solid #dbe6ff; }
        /* Kamera depan biasanya sudah di-mirror driver/browser: balik video, dan foto hasil tangkapan sudah dibalik di canvas */
        .kamera-stage video, .kamera-stage img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .kamera-stage video { transform: scaleX(-1); }
        .kamera-stage video[hidden], .kamera-stage img[hidden] { display: none; }
        .kamera-placeholder { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; color: #c7d6f2; text-align: center; padding: 20px; }
        .kamera-placeholder[hidden] { display: none; }
        .kamera-placeholder i { font-size: 48px; color: #89a5df; }
        .kamera-placeholder strong { font-size: 15px; color: #fff; }
        .kamera-placeholder span { font-size: 12.5px; }
        .kamera-bingkai { position: absolute; width: 52%; aspect-ratio: 1 / 1; max-height: 72%; border: 2px dashed rgba(255,255,255,.65); border-radius: 50%; pointer-events: none; box-shadow: 0 0 0 999px rgba(11,42,107,.12); }
        .kamera-label { position: absolute; top: 12px; left: 12px; padding: 5px 11px; border-radius: 20px; background: rgba(11,42,107,.78); color: #fff; font-size: 11.5px; font-weight: 700; display: flex; align-items: center; gap: 6px; }
        .kamera-label .titik { width: 7px; height: 7px; border-radius: 50%; background: #34d399; }
        .kamera-label.selesai .titik { background: #94a3b8; }
        #efekCanvas { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
        .reaksi-badges { position: absolute; bottom: 12px; left: 12px; display: flex; flex-direction: column; align-items: flex-start; gap: 6px; pointer-events: none; }
        .reaksi-badge { padding: 7px 12px; border-radius: 20px; background: rgba(11,42,107,.82); color: #fff; font-size: 12.5px; font-weight: 700; display: flex; align-items: center; gap: 7px; box-shadow: 0 6px 18px rgba(0,0,0,.2); animation: dropdownIn .2s ease; }
        .reaksi-badge[hidden] { display: none; }
        .reaksi-ikon { font-size: 18px; }
        .reaksi-status { margin: 8px 0 0; font-size: 12px; color: #64748b; display: flex; align-items: center; gap: 6px; }
        .reaksi-status i { color: #7c3aed; font-size: 16px; }

        .kamera-aksi { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; }
        .kamera-catatan { margin: 12px 0 0; font-size: 12.5px; color: #64748b; display: flex; align-items: center; gap: 7px; }
        .kamera-catatan i { color: #1d438f; font-size: 17px; }

        .info-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid #eef2f8; font-size: 14px; }
        .info-row:last-of-type { border-bottom: 0; }
        .info-row .lbl { color: #64748b; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .info-row .lbl i { font-size: 18px; color: #3b5bb0; }
        .info-row .val { font-weight: 800; color: #0b2a6b; text-align: right; }
        .waktu-besar { font-size: 40px; font-weight: 800; color: #0b2a6b; letter-spacing: .02em; margin: 4px 0 16px; }
        .info-divider { height: 1px; background: #e8edf7; margin: 16px 0; }
        .kirim-btn { width: 100%; justify-content: center; padding: 13px 18px; font-size: 15px; margin-top: 18px; }
        .kirim-btn i { font-size: 19px; }
        .absen-alert { display: none; margin-top: 14px; padding: 11px 13px; border-radius: 10px; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; font-size: 13px; line-height: 1.45; }
        .absen-alert.show { display: block; }
        .selesai-box { display: none; padding: 18px; border-radius: 14px; background: #ecfdf5; border: 1px solid #a7f3d0; text-align: center; margin-bottom: 6px; }
        .selesai-box.show { display: block; }
        .selesai-box .ico { width: 52px; height: 52px; margin: 0 auto 10px; border-radius: 50%; background: #d1fae5; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 28px; }
        .selesai-box h4 { margin: 0 0 4px; font-size: 17px; color: #065f46; }
        .selesai-box p { margin: 0; font-size: 13px; color: #047857; }
        .tercatat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 14px; }
        .tercatat-item { padding: 14px; border-radius: 12px; border: 1px solid #e8edf7; background: #fafcff; }
        .tercatat-item .lbl { font-size: 12px; font-weight: 700; color: #64748b; display: flex; align-items: center; gap: 6px; }
        .tercatat-item .jam { font-size: 26px; font-weight: 800; color: #0b2a6b; margin-top: 6px; }
        .catatan-jurnal { margin-top: 14px; font-size: 12.5px; color: #64748b; display: flex; align-items: center; gap: 8px; }
        .catatan-jurnal i { color: #1d438f; font-size: 17px; }
        .nonaktif-note { display: none; margin-top: 16px; padding: 14px; border-radius: 12px; background: #f4f6fb; color: #475569; font-size: 13.5px; line-height: 1.5; }
        .nonaktif-note.show { display: block; }
        @media (max-width: 900px) { .absen-layout { grid-template-columns: 1fr; } }
    </style>

    <div class="page-head">
        <div>
            <h2>Absen</h2>
            <p>Ambil foto wajahmu, lalu tekan Kirim</p>
        </div>
        <span class="date-pill"><i class="ti ti-calendar-event"></i> {{ $tanggalLabel }}</span>
    </div>

    <div class="absen-layout" id="absenApp" data-mode="{{ $mode }}">
        <div class="card absen-panel">
            <h3><i class="ti ti-camera"></i> <span id="judulKamera">{{ $judulAbsen }}</span></h3>
            <p class="sub" id="subKamera">Foto diambil langsung dari kamera</p>

            <div class="kamera-stage" id="kameraStage">
                <video id="kameraVideo" autoplay playsinline muted hidden></video>
                <img id="fotoPreview" alt="Pratinjau foto absen" hidden>
                <div class="kamera-placeholder" id="kameraPlaceholder">
                    <i class="ti ti-camera"></i>
                    <strong>Tampilan kamera</strong>
                    <span>Pastikan wajahmu terlihat jelas</span>
                </div>
                <div class="kamera-bingkai" id="kameraBingkai"></div>
                <canvas id="efekCanvas"></canvas>
                <div class="reaksi-badges" id="reaksiBadges"></div>
                <div class="kamera-label" id="kameraLabel"><span class="titik"></span> <span id="kameraStatus">Kamera siap</span></div>
            </div>

            <div class="kamera-aksi" id="kameraAksi">
                <button type="button" class="btn btn-primary" id="ambilFotoBtn" hidden><i class="ti ti-camera"></i> Ambil foto</button>
                <button type="button" class="btn btn-secondary" id="fotoUlangBtn" hidden><i class="ti ti-refresh"></i> Foto ulang</button>
            </div>

            <p class="reaksi-status" id="reaksiStatus"><i class="ti ti-wand"></i> Reaksi (maks. 3 orang): 👎 hujan · 🫶 hati · 🤘 DJ</p>

            <p class="kamera-catatan"><i class="ti ti-shield-check"></i> Foto hanya digunakan sebagai bukti kehadiran hari ini.</p>
            <div class="absen-alert" id="absenAlert"></div>
        </div>

        <div class="card absen-panel">
            <h3><i class="ti ti-clock"></i> <span id="judulInfo">{{ $judulAbsen }}</span></h3>
            <p class="sub" id="subInfo">{{ $mode === 'selesai' ? 'Semua catatan kehadiranmu sudah lengkap' : ($mode === 'pulang' ? 'Ambil foto lalu kirim absen pulang' : 'Lengkapi kehadiranmu hari ini') }}</p>

            <div class="info-row">
                <span class="lbl"><i class="ti ti-calendar-event"></i> Hari ini</span>
                <span class="val">{{ $tanggalLabel }}</span>
            </div>
            <div class="info-row">
                <span class="lbl"><i class="ti ti-clock"></i> Waktu sekarang</span>
                <span class="val" style="font-size: 15px;">{{ \Carbon\Carbon::now()->format('H.i') }}</span>
            </div>
            <div class="waktu-besar" id="jamSekarang">{{ \Carbon\Carbon::now()->format('H.i') }}</div>

            <div class="info-divider"></div>

            <div class="info-row">
                <span class="lbl"><i class="ti ti-calendar-time"></i> Jadwal hari ini</span>
                <span class="val">
                    @if ($libur)
                        Hari Libur
                    @elseif (! $jadwal)
                        Tidak ada jadwal
                    @else
                        {{ $jam($jadwal->jam_masuk) }} - {{ $jam($jadwal->jam_pulang) }}
                    @endif
                </span>
            </div>
            <div class="info-row" id="barisAbsenMasuk">
                <span class="lbl"><i class="ti ti-login"></i> {{ $mode === 'pulang' ? 'Absen masuk tadi' : 'Absen masuk' }}</span>
                <span class="val" id="nilaiAbsenMasuk">{{ $sudahMasuk ? $jam($presensiHariIni->jam_masuk) : 'Belum' }}</span>
            </div>

            <div class="selesai-box {{ $mode === 'selesai' ? 'show' : '' }}" id="selesaiBox">
                <div class="ico"><i class="ti ti-circle-check"></i></div>
                <h4>Absen hari ini selesai</h4>
                <p>Terima kasih, sampai jumpa besok</p>
                <div class="tercatat-grid">
                    <div class="tercatat-item">
                        <div class="lbl"><i class="ti ti-login"></i> Absen masuk</div>
                        <div class="jam" id="tercatatMasuk">{{ $sudahMasuk ? $jam($presensiHariIni->jam_masuk) : '-' }}</div>
                    </div>
                    <div class="tercatat-item">
                        <div class="lbl"><i class="ti ti-logout"></i> Absen pulang</div>
                        <div class="jam" id="tercatatPulang">{{ $sudahPulang ? $jam($presensiHariIni->jam_pulang) : '-' }}</div>
                    </div>
                </div>
                <div class="catatan-jurnal"><i class="ti ti-notebook"></i> Jangan lupa isi jurnal harian di menu Jurnal.</div>
            </div>

            <div class="nonaktif-note {{ in_array($mode, ['libur', 'tidak_ada_jadwal']) ? 'show' : '' }}" id="nonaktifNote">
                @if ($libur)
                    Hari ini adalah tanggal merah ({{ $libur->keterangan }}). Tidak perlu melakukan absen.
                @elseif (! $jadwal)
                    Tidak ada jadwal magang untuk hari ini. Absen hanya dilakukan pada hari kerja sesuai jadwal.
                @endif
            </div>

            <button type="button" class="btn btn-primary kirim-btn" id="kirimAbsenBtn"
                data-label-masuk="Kirim absen masuk" data-label-pulang="Kirim absen pulang"
                @if (! in_array($mode, ['masuk', 'pulang'])) hidden @endif>
                <i class="ti ti-send"></i> <span id="kirimAbsenLabel">Kirim absen {{ $mode === 'pulang' ? 'pulang' : 'masuk' }}</span>
            </button>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('js/absen-reaksi.js') }}"></script>
<script>
(function () {
    const app = document.getElementById('absenApp');
    if (!app) return;

    const video = document.getElementById('kameraVideo');
    const preview = document.getElementById('fotoPreview');
    const placeholder = document.getElementById('kameraPlaceholder');
    const bingkai = document.getElementById('kameraBingkai');
    const statusLabel = document.getElementById('kameraStatus');
    const kameraLabel = document.getElementById('kameraLabel');
    const ambilBtn = document.getElementById('ambilFotoBtn');
    const ulangBtn = document.getElementById('fotoUlangBtn');
    const kirimBtn = document.getElementById('kirimAbsenBtn');
    const kirimLabel = document.getElementById('kirimAbsenLabel');
    const alertBox = document.getElementById('absenAlert');
    const judulKamera = document.getElementById('judulKamera');
    const subKamera = document.getElementById('subKamera');
    const judulInfo = document.getElementById('judulInfo');
    const subInfo = document.getElementById('subInfo');
    const barisAbsenMasuk = document.getElementById('barisAbsenMasuk');
    const nilaiAbsenMasuk = document.getElementById('nilaiAbsenMasuk');
    const selesaiBox = document.getElementById('selesaiBox');
    const nonaktifNote = document.getElementById('nonaktifNote');
    const tercatatMasuk = document.getElementById('tercatatMasuk');
    const tercatatPulang = document.getElementById('tercatatPulang');
    const jamSekarang = document.getElementById('jamSekarang');
    const efekCanvas = document.getElementById('efekCanvas');
    const reaksiBadges = document.getElementById('reaksiBadges');
    const reaksiStatus = document.getElementById('reaksiStatus');

    let mode = app.dataset.mode || 'masuk';
    let stream = null;
    let fotoTerpilih = null;
    let urlPreview = null;

    const formatterJam = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hour12: false
    });
    function formatJam(date) {
        return formatterJam.format(date).replace(':', '.');
    }
    function perbaruiJam() { jamSekarang.textContent = formatJam(new Date()); }
    perbaruiJam();
    setInterval(perbaruiJam, 1000);

    function tampilkanAlert(pesan) {
        alertBox.textContent = pesan;
        alertBox.classList.add('show');
    }
    function sembunyikanAlert() { alertBox.classList.remove('show'); }

    function hentikanKamera() {
        if (window.AbsenReaksi) window.AbsenReaksi.hentikan();
        if (stream) {
            stream.getTracks().forEach(function (t) { t.stop(); });
            stream = null;
        }
        video.srcObject = null;
        video.hidden = true;
    }

    function bersihkanPreview() {
        if (urlPreview) { URL.revokeObjectURL(urlPreview); urlPreview = null; }
        fotoTerpilih = null;
        preview.hidden = true;
        preview.removeAttribute('src');
    }

    function tampilkanPreview(file) {
        hentikanKamera();
        bersihkanPreview();
        fotoTerpilih = file;
        urlPreview = URL.createObjectURL(file);
        preview.src = urlPreview;
        preview.hidden = false;
        placeholder.hidden = true;
        bingkai.hidden = true;
        statusLabel.textContent = 'Foto siap dikirim';
        kameraLabel.classList.add('selesai');
        ambilBtn.hidden = true;
        ulangBtn.hidden = false;
        kirimBtn.disabled = false;
        sembunyikanAlert();
    }

    async function mulaiKamera() {
        ambilBtn.hidden = true;
        ulangBtn.hidden = true;
        kirimBtn.disabled = true;
        sembunyikanAlert();

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            placeholder.hidden = false;
            bingkai.hidden = true;
            statusLabel.textContent = 'Kamera tidak tersedia';
            kameraLabel.classList.add('selesai');
            tampilkanAlert('Browser tidak mendukung akses kamera. Gunakan browser dengan kamera dan izinkan akses kamera.');
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: false
            });
            video.srcObject = stream;
            await video.play();
            video.hidden = false;
            preview.hidden = true;
            placeholder.hidden = true;
            bingkai.hidden = false;
            statusLabel.textContent = 'Kamera aktif';
            kameraLabel.classList.remove('selesai');
            ambilBtn.hidden = false;
            if (window.AbsenReaksi) window.AbsenReaksi.mulai(video, efekCanvas, reaksiBadges, reaksiStatus);
        } catch (err) {
            hentikanKamera();
            placeholder.hidden = false;
            bingkai.hidden = true;
            statusLabel.textContent = 'Kamera belum aktif';
            kameraLabel.classList.add('selesai');
            tampilkanAlert('Kamera tidak bisa diakses. Izinkan akses kamera di browser dan pastikan perangkat kamera terhubung.');
        }
    }

    function ambilFoto() {
        if (!stream || !video.videoWidth) {
            tampilkanAlert('Kamera belum siap. Izinkan akses kamera lalu coba lagi.');
            return;
        }
        const canvas = document.createElement('canvas');
        const skala = Math.min(1, 1280 / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * skala);
        canvas.height = Math.round(video.videoHeight * skala);
        const ctx = canvas.getContext('2d');
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(function (blob) {
            if (!blob) { tampilkanAlert('Gagal mengambil foto. Coba lagi.'); return; }
            tampilkanPreview(new File([blob], 'absen-wajah.jpg', { type: 'image/jpeg' }));
        }, 'image/jpeg', 0.85);
    }

    function terapkanMode(modeBaru, jamMasuk, jamPulang) {
        mode = modeBaru;
        app.dataset.mode = modeBaru;
        hentikanKamera();
        bersihkanPreview();
        placeholder.hidden = false;
        bingkai.hidden = true;
        statusLabel.textContent = modeBaru === 'selesai' ? 'Absen selesai' : 'Kamera siap';
        kameraLabel.classList.add('selesai');
        ambilBtn.hidden = true;
        ulangBtn.hidden = true;
        kirimBtn.hidden = true;
        kirimBtn.disabled = true;

        if (modeBaru === 'masuk' || modeBaru === 'pulang') {
            const kata = modeBaru === 'masuk' ? 'Absen masuk' : 'Absen pulang';
            judulKamera.textContent = kata;
            subKamera.textContent = 'Foto diambil langsung dari kamera';
            judulInfo.textContent = kata;
            subInfo.textContent = modeBaru === 'masuk' ? 'Ambil foto lalu kirim absen masuk' : 'Ambil foto lalu kirim absen pulang';
            kirimBtn.hidden = false;
            kirimLabel.textContent = modeBaru === 'masuk' ? kirimBtn.dataset.labelMasuk : kirimBtn.dataset.labelPulang;
            selesaiBox.classList.remove('show');
            nonaktifNote.classList.remove('show');
            if (modeBaru === 'pulang') {
                barisAbsenMasuk.querySelector('.lbl').innerHTML = '<i class="ti ti-login"></i> Absen masuk tadi';
                if (jamMasuk) nilaiAbsenMasuk.textContent = jamMasuk;
            }
            mulaiKamera();
        } else if (modeBaru === 'selesai') {
            judulKamera.textContent = 'Absen hari ini selesai';
            subKamera.textContent = 'Terima kasih, sampai jumpa besok';
            judulInfo.textContent = 'Absen hari ini selesai';
            subInfo.textContent = 'Semua catatan kehadiranmu sudah lengkap';
            selesaiBox.classList.add('show');
            nonaktifNote.classList.remove('show');
            if (jamMasuk) { tercatatMasuk.textContent = jamMasuk; nilaiAbsenMasuk.textContent = jamMasuk; }
            if (jamPulang) tercatatPulang.textContent = jamPulang;
        }
    }

    ambilBtn.addEventListener('click', ambilFoto);
    ulangBtn.addEventListener('click', function () {
        bersihkanPreview();
        mulaiKamera();
    });
    kirimBtn.addEventListener('click', async function () {
        if (!fotoTerpilih) { tampilkanAlert('Ambil foto wajahmu terlebih dahulu.'); return; }
        kirimBtn.disabled = true;
        kirimLabel.textContent = 'Mengirim...';
        sembunyikanAlert();

        const data = new FormData();
        data.append('_token', document.querySelector('meta[name="csrf-token"]').content);
        data.append('jenis', mode);
        data.append('foto', fotoTerpilih);

        try {
            const res = await fetch('{{ route('portal.absen.simpan') }}', {
                method: 'POST',
                body: data,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                const pesan = (json.errors && Object.values(json.errors)[0] && Object.values(json.errors)[0][0]) || json.message || 'Absen gagal dikirim.';
                tampilkanAlert(pesan);
                if (window.notifikasi) window.notifikasi(pesan, 'error');
                return;
            }
            if (window.notifikasi) window.notifikasi(json.message);
            if (json.jenis === 'masuk' && !json.lengkap) {
                nilaiAbsenMasuk.textContent = json.jam;
                terapkanMode('pulang', json.jam, null);
            } else {
                terapkanMode('selesai', nilaiAbsenMasuk.textContent, json.jam);
            }
        } catch (e) {
            tampilkanAlert('Koneksi bermasalah. Coba kirim ulang.');
            if (window.notifikasi) window.notifikasi('Koneksi bermasalah. Coba kirim ulang.', 'error');
        } finally {
            if (mode === 'masuk' || mode === 'pulang') {
                kirimLabel.textContent = mode === 'masuk' ? kirimBtn.dataset.labelMasuk : kirimBtn.dataset.labelPulang;
            }
        }
    });

    window.addEventListener('pagehide', hentikanKamera);
    if (mode === 'masuk' || mode === 'pulang') mulaiKamera();
})();
</script>
@endpush
