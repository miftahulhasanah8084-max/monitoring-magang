@extends('layouts.app')

@section('title', 'Izin atau Sakit')
@section('judul', 'Izin atau sakit')
@section('subjudul', 'Ajukan jika kamu tidak bisa hadir')

@section('isi')
    <style>
        .dua-kolom { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
        .dua-kolom .card h3 { margin: 0 0 4px; font-size: 18px; font-weight: 800; color: #0b2a6b; }
        .dua-kolom .card .sub { margin: 0 0 20px; font-size: 13px; color: #64748b; }
        .alasan-pilih { display: flex; gap: 12px; flex-wrap: wrap; }
        .alasan-pilih label { flex: 1 1 130px; position: relative; cursor: pointer; }
        .alasan-pilih input { position: absolute; opacity: 0; pointer-events: none; }
        .alasan-pilih .opsi { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 16px; border: 1.5px solid #c7d2fe; border-radius: 11px; background: #fff; font-weight: 700; font-size: 14px; color: #3b5bb0; transition: all .16s ease; }
        .alasan-pilih input:checked + .opsi { background: #e3ecff; border-color: #0b2a6b; color: #0b2a6b; box-shadow: 0 0 0 3px rgba(11,42,107,.1); }
        .alasan-pilih .opsi i { font-size: 19px; }
        .file-drop { display: flex; align-items: center; gap: 12px; padding: 13px 15px; border: 1.5px dashed #a5b4fc; border-radius: 12px; background: #f8faff; flex-wrap: wrap; }
        .file-drop .btn { background: #e3ecff; color: #0b2a6b; padding: 8px 13px; font-size: 13px; }
        .file-drop .nama-file { font-size: 12.5px; color: #64748b; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }
        .status-badge { padding: 5px 11px; border-radius: 20px; font-size: 12px; font-weight: 800; white-space: nowrap; }
        .status-setuju { background: #d1fae5; color: #047857; }
        .status-tolak { background: #fee2e2; color: #b91c1c; }
        .status-menunggu { background: #fef3c7; color: #b45309; }
        .catatan-kecil { margin: 14px 0 0; font-size: 12.5px; color: #64748b; display: flex; align-items: center; gap: 7px; }
        .btn-link { border: 0; background: none; color: #1d438f; font: 700 12.5px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; padding: 4px 6px; }
        .btn-link:hover { text-decoration: underline; }
        .btn-batal { border: 0; background: #fee2e2; color: #b91c1c; font: 700 12.5px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; padding: 6px 10px; border-radius: 8px; }
        .btn-batal:hover { background: #fecaca; }
        .izin-modal { position: fixed; inset: 0; z-index: 1100; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(11,42,107,.45); backdrop-filter: blur(3px); }
        .izin-modal.show { display: flex; }
        .izin-modal .modal-card { max-width: 520px; }
        .bukti-preview { margin-top: 12px; max-width: 100%; max-height: 260px; border-radius: 10px; border: 1px solid #e2e8f0; }
        @media (max-width: 980px) { .dua-kolom { grid-template-columns: 1fr; } }
    </style>

    <div class="page-head">
        <div>
            <h2>Izin atau sakit</h2>
            <p>Ajukan jika kamu tidak bisa hadir</p>
        </div>
        <span class="date-pill"><i class="ti ti-calendar-event"></i> {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
    </div>

    <div class="dua-kolom">
        <div class="card">
            <h3>Form pengajuan</h3>
            <p class="sub">Isi data di bawah untuk mengajukan izin atau sakit</p>
            <div class="alert alert-error form-error" id="errIzin"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span id="errIzinPesan"></span></div>
            <form id="formIzin" method="POST" action="{{ route('portal.izin.simpan') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="field-group">
                        <label for="f_tanggal">Tanggal <span class="req">*</span></label>
                        <input type="date" id="f_tanggal" name="tanggal" value="{{ \Carbon\Carbon::now()->toDateString() }}" max="{{ \Carbon\Carbon::now()->toDateString() }}" required>
                    </div>
                    <div class="field-group">
                        <label>Alasan <span class="req">*</span></label>
                        <div class="alasan-pilih">
                            <label>
                                <input type="radio" name="alasan" value="I" checked>
                                <span class="opsi"><i class="ti ti-file-description"></i> Izin</span>
                            </label>
                            <label>
                                <input type="radio" name="alasan" value="S">
                                <span class="opsi"><i class="ti ti-heart-rate-monitor"></i> Sakit</span>
                            </label>
                        </div>
                    </div>
                    <div class="field-group">
                        <label for="f_keterangan">Keterangan <span class="req">*</span></label>
                        <textarea id="f_keterangan" name="keterangan" rows="3" required maxlength="500" placeholder="Contoh: Ada keperluan keluarga" style="width:100%;padding:11px 13px;border:1.5px solid #c7d2fe;border-radius:10px;font:14px 'Plus Jakarta Sans',Arial,sans-serif;color:#0b2a6b;resize:vertical;"></textarea>
                    </div>
                    <div class="field-group">
                        <label for="f_bukti">Foto atau file surat</label>
                        <div class="file-drop">
                            <input type="file" id="f_bukti" name="bukti" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" hidden>
                            <button type="button" class="btn" id="btnPilihFile"><i class="ti ti-paperclip"></i> Pilih file (JPG, PNG, PDF)</button>
                            <span class="nama-file" id="namaFile">Belum ada file dipilih</span>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="btnKirimIzin"><i class="ti ti-send"></i> Kirim pengajuan</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h3>Pengajuan saya</h3>
            <p class="sub">Daftar izin dan sakit yang pernah kamu ajukan</p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:92px;">Tanggal</th>
                            <th style="width:96px;">Alasan</th>
                            <th>Status</th>
                            <th style="width:130px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyIzin"></tbody>
                </table>
            </div>
            <p class="catatan-kecil"><i class="ti ti-info-circle"></i> Pengajuan yang masih menunggu bisa dibatalkan.</p>
        </div>
    </div>

    <div class="izin-modal" id="modalDetail" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judulDetail">
            <div class="modal-head">
                <div>
                    <h3 id="judulDetail">Detail pengajuan</h3>
                    <p id="subDetail"></p>
                </div>
                <button type="button" class="modal-close" id="btnTutupDetail" aria-label="Tutup"><i class="ti ti-x"></i></button>
            </div>
            <div style="display:flex;gap:10px;align-items:center;margin-bottom:12px;">
                <span id="detailAlasan" class="badge badge-gray"></span>
                <span id="detailStatus"></span>
            </div>
            <div style="font-weight:700;font-size:13px;color:#3b5bb0;margin-bottom:6px;">Keterangan</div>
            <div class="j-detail" id="detailKeterangan" style="background:#f4f8ff;border:1px solid #e3ecff;border-radius:12px;padding:14px 16px;white-space:pre-line;font-size:14px;line-height:1.6;"></div>
            <div id="detailBuktiWrap" hidden>
                <div style="font-weight:700;font-size:13px;color:#3b5bb0;margin:14px 0 6px;">Foto / file surat</div>
                <div id="detailBukti"></div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-primary" id="btnTutupDetail2">Tutup</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const routeIzin = '{{ route('portal.izin') }}';
            const tbody = document.getElementById('tbodyIzin');
            const form = document.getElementById('formIzin');
            const inputFile = document.getElementById('f_bukti');
            const modal = document.getElementById('modalDetail');
            let dataSekarang = @json($pengajuan);

            function aman(text) {
                return String(text ?? '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }
            function tampilError(pesan) {
                document.getElementById('errIzinPesan').textContent = pesan || 'Terjadi kesalahan. Coba lagi.';
                document.getElementById('errIzin').classList.add('show');
            }
            function sembunyikanError() { document.getElementById('errIzin').classList.remove('show'); }
            function tutupModal() { modal.classList.remove('show'); modal.setAttribute('aria-hidden', 'true'); }

            function renderBaris(b) {
                const aksi = b.status === 0
                    ? '<div class="actions"><button type="button" class="btn-link" data-aksi="detail" data-id="' + b.id_presensi + '">Detail</button>' +
                      '<button type="button" class="btn-batal" data-aksi="batal" data-id="' + b.id_presensi + '">Batalkan</button></div>'
                    : '<button type="button" class="btn-link" data-aksi="detail" data-id="' + b.id_presensi + '">Detail</button>';

                return '<tr>' +
                    '<td><strong>' + aman(b.tanggal) + '</strong></td>' +
                    '<td>' + aman(b.alasan_label) + '</td>' +
                    '<td><span class="status-badge status-' + b.status_kelas + '">' + aman(b.status_label) + '</span></td>' +
                    '<td>' + aksi + '</td>' +
                    '</tr>';
            }

            function renderTabel() {
                tbody.innerHTML = dataSekarang.length
                    ? dataSekarang.map(renderBaris).join('')
                    : '<tr><td colspan="4" class="empty">Belum ada pengajuan izin atau sakit.</td></tr>';
            }

            function bukaDetail(b) {
                document.getElementById('judulDetail').textContent = 'Pengajuan ' + b.tanggal;
                document.getElementById('subDetail').textContent = b.tanggal_lengkap;
                document.getElementById('detailAlasan').textContent = b.alasan_label;
                document.getElementById('detailStatus').innerHTML = '<span class="status-badge status-' + b.status_kelas + '">' + aman(b.status_label) + '</span>';
                document.getElementById('detailKeterangan').textContent = b.keterangan || '-';
                const wrap = document.getElementById('detailBuktiWrap');
                const isi = document.getElementById('detailBukti');
                if (b.bukti) {
                    wrap.hidden = false;
                    const gambar = /\.(jpg|jpeg|png)$/i.test(b.bukti);
                    isi.innerHTML = gambar
                        ? '<a href="' + aman(b.bukti) + '" target="_blank" rel="noopener"><img src="' + aman(b.bukti) + '" class="bukti-preview" alt="Bukti surat"></a>'
                        : '<a href="' + aman(b.bukti) + '" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><i class="ti ti-file-text"></i> Buka file PDF</a>';
                } else {
                    wrap.hidden = true;
                    isi.innerHTML = '';
                }
                modal.classList.add('show');
                modal.setAttribute('aria-hidden', 'false');
            }

            document.getElementById('btnPilihFile').addEventListener('click', function () { inputFile.click(); });
            inputFile.addEventListener('change', function () {
                document.getElementById('namaFile').textContent = inputFile.files.length ? inputFile.files[0].name : 'Belum ada file dipilih';
            });
            document.getElementById('btnTutupDetail').addEventListener('click', tutupModal);
            document.getElementById('btnTutupDetail2').addEventListener('click', tutupModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) tutupModal(); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutupModal(); });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                sembunyikanError();
                const btn = document.getElementById('btnKirimIzin');
                btn.disabled = true;
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: new FormData(form),
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || !data.success) {
                        let pesan = (data && data.message) || 'Gagal mengirim pengajuan.';
                        if (data && data.errors) pesan = Object.values(data.errors).flat().join(' ');
                        tampilError(pesan);
                        return;
                    }
                    const idx = dataSekarang.findIndex(function (x) { return x.id_presensi === data.baris.id_presensi; });
                    if (idx >= 0) dataSekarang[idx] = data.baris;
                    else dataSekarang.unshift(data.baris);
                    dataSekarang.sort(function (a, b) { return b.tanggal_iso.localeCompare(a.tanggal_iso) || b.id_presensi - a.id_presensi; });
                    renderTabel();
                    form.reset();
                    document.getElementById('f_tanggal').value = '{{ \Carbon\Carbon::now()->toDateString() }}';
                    document.getElementById('namaFile').textContent = 'Belum ada file dipilih';
                    window.notifikasi(data.message);
                } catch (err) {
                    tampilError('Koneksi bermasalah. Coba lagi.');
                } finally {
                    btn.disabled = false;
                }
            });

            tbody.addEventListener('click', async function (e) {
                const btn = e.target.closest('[data-aksi]');
                if (!btn) return;
                const id = Number(btn.getAttribute('data-id'));
                const b = dataSekarang.find(function (x) { return x.id_presensi === id; });
                if (!b) return;

                if (btn.getAttribute('data-aksi') === 'detail') { bukaDetail(b); return; }
                const yakin = await window.konfirmasi('Batalkan pengajuan ' + b.alasan_label.toLowerCase() + ' tanggal ' + b.tanggal + '?', { ya: 'Ya, batalkan' });
                if (!yakin) return;
                try {
                    const res = await fetch(routeIzin + '/' + id, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || !data.success) {
                        window.notifikasi((data && data.message) || 'Gagal membatalkan pengajuan.', 'error');
                        return;
                    }
                    dataSekarang = dataSekarang.filter(function (x) { return x.id_presensi !== id; });
                    renderTabel();
                    window.notifikasi(data.message);
                } catch (err) {
                    window.notifikasi('Koneksi bermasalah.', 'error');
                }
            });

            renderTabel();
        })();
    </script>
@endpush
