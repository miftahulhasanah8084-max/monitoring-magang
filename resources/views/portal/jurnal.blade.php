@extends('layouts.app')

@section('title', 'Jurnal Harian')
@section('judul', 'Jurnal harian')
@section('subjudul', 'Catat kegiatan magangmu, satu jurnal per hari')

@section('isi')
    <style>
        .dua-kolom { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
        .dua-kolom .card h3 { margin: 0 0 4px; font-size: 18px; font-weight: 800; color: #0b2a6b; }
        .dua-kolom .card .sub { margin: 0 0 18px; font-size: 13px; color: #64748b; }
        .label-kecil { display: block; font-size: 12px; font-weight: 700; color: #3b5bb0; margin-bottom: 5px; }
        .jurnal-list { display: flex; flex-direction: column; }
        .jurnal-item { display: grid; grid-template-columns: 64px 1fr auto; gap: 14px; align-items: start; padding: 14px 0; border-bottom: 1px solid #e8edf7; }
        .jurnal-item:last-child { border-bottom: 0; }
        .j-tgl { font-size: 14px; font-weight: 800; color: #0b2a6b; }
        .j-keg { font-size: 13.5px; color: #1e293b; line-height: 1.5; }
        .j-keg.kosong { color: #94a3b8; font-style: italic; }
        .j-cat { text-align: right; }
        .catatan-badge { display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 20px; background: #e3ecff; color: #1d438f; font-size: 12px; font-weight: 700; border: 0; cursor: pointer; }
        .catatan-badge:hover { background: #d2e1ff; }
        .isi-sekarang { border: 0; background: none; color: #1d438f; font: 700 12.5px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; padding: 4px 0; }
        .isi-sekarang:hover { text-decoration: underline; }
        .jurnal-modal { position: fixed; inset: 0; z-index: 1100; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(11,42,107,.45); backdrop-filter: blur(3px); }
        .jurnal-modal.show { display: flex; }
        .jurnal-modal .modal-card { max-width: 500px; }
        .catatan-isi { background: #f4f8ff; border: 1px solid #e3ecff; border-radius: 12px; padding: 14px 16px; white-space: pre-line; font-size: 14px; line-height: 1.6; color: #1e293b; }
        @media (max-width: 980px) { .dua-kolom { grid-template-columns: 1fr; } }
    </style>

    <div class="page-head">
        <div>
            <h2>Jurnal harian</h2>
            <p>Catat kegiatan magangmu, satu jurnal per hari</p>
        </div>
        <button type="button" class="btn btn-primary" id="btnIsiJurnal"><i class="ti ti-pencil"></i> Isi jurnal</button>
    </div>

    <div class="dua-kolom">
        <div class="card" id="kartuForm">
            <h3>Isi jurnal</h3>
            <p class="sub">Tuliskan kegiatan yang kamu kerjakan pada tanggal yang dipilih</p>
            <div class="alert alert-error form-error" id="errJurnal"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span id="errJurnalPesan"></span></div>
            <form id="formJurnal" method="POST" action="{{ route('portal.jurnal.simpan') }}">
                @csrf
                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="field-group">
                        <label for="f_tanggal">Tanggal <span class="req">*</span></label>
                        <input type="date" id="f_tanggal" name="tanggal" value="{{ $jurnalHariIni ? $jurnalHariIni->tanggal->toDateString() : \Carbon\Carbon::now()->toDateString() }}" max="{{ \Carbon\Carbon::now()->toDateString() }}" required>
                    </div>
                    <div class="field-group">
                        <label for="f_kegiatan">Kegiatan hari ini <span class="req">*</span></label>
                        <textarea id="f_kegiatan" name="kegiatan" rows="7" required minlength="5" maxlength="5000" placeholder="Tuliskan kegiatan magangmu hari ini..." style="width:100%;padding:12px 14px;border:1.5px solid #c7d2fe;border-radius:11px;font:14px 'Plus Jakarta Sans',Arial,sans-serif;color:#0b2a6b;resize:vertical;">{{ old('kegiatan', $jurnalHariIni?->kegiatan) }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="btnSimpanJurnal"><i class="ti ti-device-floppy"></i> Simpan jurnal</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h3>Jurnal sebelumnya</h3>
            <p class="sub">Riwayat kegiatan harian dan catatan dari pembimbing</p>
            <div class="jurnal-list" id="daftarJurnal"></div>
        </div>
    </div>

    <div class="jurnal-modal" id="modalCatatan" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judulCatatan">
            <div class="modal-head">
                <div>
                    <h3 id="judulCatatan">Catatan pembimbing</h3>
                    <p id="subCatatan"></p>
                </div>
                <button type="button" class="modal-close" id="btnTutupCatatan" aria-label="Tutup"><i class="ti ti-x"></i></button>
            </div>
            <div class="catatan-isi" id="isiCatatan"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-primary" id="btnTutupCatatan2">Tutup</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const form = document.getElementById('formJurnal');
            const inputTanggal = document.getElementById('f_tanggal');
            const inputKegiatan = document.getElementById('f_kegiatan');
            const daftar = document.getElementById('daftarJurnal');
            const modal = document.getElementById('modalCatatan');
            const hariIni = '{{ \Carbon\Carbon::now()->toDateString() }}';
            let dataSekarang = @json($daftarSebelumnya);

            function aman(text) {
                return String(text ?? '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }
            function tampilError(pesan) {
                document.getElementById('errJurnalPesan').textContent = pesan || 'Terjadi kesalahan. Coba lagi.';
                document.getElementById('errJurnal').classList.add('show');
            }
            function sembunyikanError() { document.getElementById('errJurnal').classList.remove('show'); }
            function tutupModal() { modal.classList.remove('show'); modal.setAttribute('aria-hidden', 'true'); }

            function renderBaris(b) {
                const keg = b.kegiatan
                    ? '<div class="j-keg">' + aman(b.kegiatan) + '</div>'
                    : '<div class="j-keg kosong">Belum diisi</div>';
                const cat = b.ada_catatan
                    ? '<button type="button" class="catatan-badge" data-aksi="catatan" data-tanggal="' + aman(b.tanggal_iso) + '"><i class="ti ti-message-circle"></i> Ada catatan</button>'
                    : (b.kegiatan ? '<span style="color:#94a3b8;font-size:12px;">Belum ada catatan</span>' :
                        '<button type="button" class="isi-sekarang" data-aksi="isi" data-tanggal="' + aman(b.tanggal_iso) + '">Isi sekarang</button>');

                return '<div class="jurnal-item">' +
                    '<div class="j-tgl" title="' + aman(b.tanggal_lengkap) + '">' + aman(b.tanggal_pendek) + '</div>' +
                    keg +
                    '<div class="j-cat">' + cat + '</div>' +
                    '</div>';
            }

            function renderDaftar() {
                daftar.innerHTML = dataSekarang.length
                    ? dataSekarang.map(renderBaris).join('')
                    : '<div class="empty">Belum ada jurnal sebelumnya.</div>';
            }

            document.getElementById('btnIsiJurnal').addEventListener('click', function () {
                document.getElementById('kartuForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
                inputKegiatan.focus();
            });
            document.getElementById('btnTutupCatatan').addEventListener('click', tutupModal);
            document.getElementById('btnTutupCatatan2').addEventListener('click', tutupModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) tutupModal(); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutupModal(); });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                sembunyikanError();
                const btn = document.getElementById('btnSimpanJurnal');
                btn.disabled = true;
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: new FormData(form),
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || !data.success) {
                        let pesan = (data && data.message) || 'Gagal menyimpan jurnal.';
                        if (data && data.errors) pesan = Object.values(data.errors).flat().join(' ');
                        tampilError(pesan);
                        return;
                    }
                    const b = data.baris;
                    if (b.tanggal_iso < hariIni) {
                        const idx = dataSekarang.findIndex(function (x) { return x.tanggal_iso === b.tanggal_iso; });
                        if (idx >= 0) dataSekarang[idx] = b;
                        else dataSekarang.push(b);
                        dataSekarang.sort(function (x, y) { return y.tanggal_iso.localeCompare(x.tanggal_iso); });
                        dataSekarang = dataSekarang.slice(0, 10);
                        renderDaftar();
                    }
                    window.notifikasi(data.message);
                } catch (err) {
                    tampilError('Koneksi bermasalah. Coba lagi.');
                } finally {
                    btn.disabled = false;
                }
            });

            daftar.addEventListener('click', function (e) {
                const btn = e.target.closest('[data-aksi]');
                if (!btn) return;
                const tgl = btn.getAttribute('data-tanggal');
                const b = dataSekarang.find(function (x) { return x.tanggal_iso === tgl; });
                if (!b) return;

                if (btn.getAttribute('data-aksi') === 'isi') {
                    inputTanggal.value = tgl;
                    inputKegiatan.value = '';
                    document.getElementById('kartuForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
                    inputKegiatan.focus();
                    return;
                }
                document.getElementById('judulCatatan').textContent = 'Catatan pembimbing';
                document.getElementById('subCatatan').textContent = b.tanggal_lengkap;
                document.getElementById('isiCatatan').textContent = b.catatan_pembimbing || '-';
                modal.classList.add('show');
                modal.setAttribute('aria-hidden', 'false');
            });

            renderDaftar();
        })();
    </script>
@endpush
