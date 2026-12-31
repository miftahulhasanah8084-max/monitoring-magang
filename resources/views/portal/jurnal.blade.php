@extends('layouts.app')

@section('title', 'Jurnal Harian')
@section('judul', 'Jurnal harian')
@section('subjudul', 'Catat kegiatan dan foto magangmu, satu jurnal per hari')

@section('isi')
    <style>
        .page-head { margin-bottom: 20px; }
        .kalender-card { max-width: 1120px; }
        .kal-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 14px; }
        .kal-head h3 { margin: 0; font-size: 20px; font-weight: 800; color: #0b2a6b; }
        .kal-head p { margin: 4px 0 0; font-size: 13px; color: #64748b; }
        .kal-nav { display: flex; gap: 8px; align-items: center; }
        .kal-nav .btn-sm { padding: 8px 12px; }
        .kal-legend { display: flex; flex-wrap: wrap; gap: 16px; margin-bottom: 14px; font-size: 12.5px; color: #475569; font-weight: 600; }
        .kal-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
        .dot-foto { background: #059669; }
        .dot-jurnal { background: #1d438f; }
        .dot-libur { background: #dc2626; }
        .kal-wrap { overflow-x: auto; }
        .kal-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px; min-width: 700px; }
        .kal-hari { text-align: center; font-size: 12px; font-weight: 800; color: #3b5bb0; text-transform: uppercase; letter-spacing: .04em; padding: 6px 0 8px; }
        .kal-sel { position: relative; display: flex; flex-direction: column; align-items: stretch; gap: 5px; min-height: 118px; padding: 8px; border: 1.5px solid #e3ecff; border-radius: 11px; background: #fff; text-align: left; cursor: pointer; transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease; font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
        .kal-sel:focus-visible { outline: 2px solid #1d438f; outline-offset: 2px; }
        .kal-sel:hover { border-color: #1d438f; box-shadow: 0 6px 16px rgba(11,42,107,.1); transform: translateY(-1px); }
        .kal-sel.kosong-blok { border-color: transparent; background: #f8faff; cursor: default; box-shadow: none; transform: none; }
        .kal-no { font-size: 13px; font-weight: 800; color: #0b2a6b; line-height: 1; }
        .kal-sel.libur .kal-no { color: #dc2626; }
        .kal-sel.hari-ini { border-color: #1d438f; background: #f2f6ff; }
        .kal-sel.hari-ini .kal-no { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; margin: -4px 0 -2px -3px; border-radius: 50%; background: #0b2a6b; color: #fff; }
        .kal-sel.ada-foto { border-color: #a7f3d0; background: #f6fefb; }
        .kal-thumb-btn { display: block; width: 100%; padding: 0; border: 0; background: none; cursor: zoom-in; position: relative; }
        .kal-thumb { width: 100%; height: 64px; object-fit: cover; border-radius: 7px; display: block; border: 1px solid #d1fae5; background: #e5e7eb; transition: border-color .15s ease, filter .15s ease; }
        .kal-thumb-btn:hover .kal-thumb { border-color: #1d438f; filter: brightness(.94); }
        .kal-zoom { position: absolute; right: 5px; bottom: 5px; width: 22px; height: 22px; border-radius: 50%; background: rgba(11,42,107,.78); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 13px; }
        .kal-chip { display: inline-flex; align-items: center; gap: 4px; align-self: flex-start; padding: 3px 7px; border-radius: 20px; background: #e3ecff; color: #1d438f; font-size: 10.5px; font-weight: 700; }
        .kal-chip i { font-size: 12px; }
        .kal-plus { position: absolute; right: 8px; bottom: 7px; font-size: 15px; color: #94a3b8; opacity: 0; transition: opacity .15s ease; }
        .kal-sel:not(.ada-jurnal):hover .kal-plus { opacity: 1; color: #1d438f; }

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
        .btn-hapus-jurnal { border: 0; background: none; color: #dc2626; font: 700 12.5px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; padding: 4px 0; }
        .btn-hapus-jurnal:hover { text-decoration: underline; }

        .jurnal-modal { position: fixed; inset: 0; z-index: 1100; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(11,42,107,.45); backdrop-filter: blur(3px); }
        .jurnal-modal.show { display: flex; }
        .jurnal-modal .modal-card { max-width: 620px; width: 100%; }
        .jurnal-modal#modalFoto { z-index: 1150; }
        .jurnal-modal#modalCatatan { z-index: 1200; }
        .jurnal-modal#modalCatatan .modal-card { max-width: 500px; }
        .daftar-scroll { max-height: 55vh; overflow: auto; padding-right: 4px; }
        .catatan-isi { background: #f4f8ff; border: 1px solid #e3ecff; border-radius: 12px; padding: 14px 16px; white-space: pre-line; font-size: 14px; line-height: 1.6; color: #1e293b; }
        .catatan-label { font-size: 13px; font-weight: 800; color: #1d438f; margin: 0 0 7px; }
        .blok-catatan { margin-bottom: 16px; }
        .foto-upload { display: flex; gap: 14px; align-items: flex-start; flex-wrap: wrap; }
        .foto-preview { position: relative; width: 150px; height: 108px; border: 1.5px dashed #c7d2fe; border-radius: 11px; background: #f8faff; display: flex; align-items: center; justify-content: center; text-align: center; padding: 8px; color: #94a3b8; font: 600 12px 'Plus Jakarta Sans', Arial, sans-serif; overflow: hidden; flex: 0 0 150px; }
        .foto-preview img { width: 100%; height: 100%; object-fit: cover; border-radius: 8px; }
        .foto-preview.ada-gambar { cursor: zoom-in; border-style: solid; border-color: #a7f3d0; }
        .foto-preview.ada-gambar:hover { border-color: #1d438f; }
        .foto-preview .foto-zoom { position: absolute; right: 6px; bottom: 6px; width: 24px; height: 24px; border-radius: 50%; background: rgba(11,42,107,.8); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 14px; }
        .foto-petunjuk { font-size: 11.5px; font-weight: 700; color: #059669; }
        .foto-lengkap { display: block; width: 100%; max-height: 66vh; object-fit: contain; border-radius: 12px; background: #f1f5ff; border: 1px solid #e3ecff; }
        .foto-keterangan { margin-top: 12px; background: #f4f8ff; border: 1px solid #e3ecff; border-radius: 10px; padding: 12px 14px; font-size: 13.5px; line-height: 1.55; color: #1e293b; white-space: pre-line; }
        .foto-keterangan strong { color: #0b2a6b; }
        .foto-kontrol { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; font-size: 12.5px; color: #64748b; }
        .foto-kontrol small { max-width: 320px; word-break: break-all; }
        .form-actions { flex-wrap: wrap; }
    </style>

    <div class="page-head">
        <div>
            <h2>Jurnal harian</h2>
            <p>Catat kegiatan magangmu, satu jurnal per hari</p>
        </div>
        <button type="button" class="btn btn-secondary" id="btnLihatSebelumnya"><i class="ti ti-list"></i> Lihat jurnal sebelumnya</button>
    </div>

    <div class="card kalender-card">
        <div class="kal-head">
            <div>
                <h3 id="judulBulan"></h3>
                <p>Klik sebuah tanggal untuk mengisi jurnal dan memposting foto kegiatan</p>
            </div>
            <div class="kal-nav">
                <button type="button" class="btn btn-secondary btn-sm" id="btnBulanSebelumnya" aria-label="Bulan sebelumnya"><i class="ti ti-chevron-left"></i> Sebelumnya</button>
                <button type="button" class="btn btn-secondary btn-sm" id="btnBulanIni">Hari ini</button>
                <button type="button" class="btn btn-secondary btn-sm" id="btnBulanBerikutnya" aria-label="Bulan berikutnya">Berikutnya <i class="ti ti-chevron-right"></i></button>
            </div>
        </div>
        <div class="kal-legend">
            <span><i class="dot dot-foto"></i> Ada foto kegiatan</span>
            <span><i class="dot dot-jurnal"></i> Jurnal tanpa foto</span>
            <span><i class="dot dot-libur"></i> Tanggal merah</span>
        </div>
        <div class="kal-wrap">
            <div class="kal-grid">
                <div class="kal-hari">Min</div>
                <div class="kal-hari">Sen</div>
                <div class="kal-hari">Sel</div>
                <div class="kal-hari">Rab</div>
                <div class="kal-hari">Kam</div>
                <div class="kal-hari">Jum</div>
                <div class="kal-hari">Sab</div>
                <div id="kalSel" style="display:contents;"></div>
            </div>
        </div>
    </div>

    <div class="jurnal-modal" id="modalIsi" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judulIsi">
            <div class="modal-head">
                <div>
                    <h3 id="judulIsi">Isi jurnal</h3>
                    <p id="subIsi" style="margin:4px 0 0;font-size:13px;color:#64748b;"></p>
                </div>
                <button type="button" class="modal-close" id="btnTutupIsi" aria-label="Tutup"><i class="ti ti-x"></i></button>
            </div>
            <div class="blok-catatan" id="blokCatatan" hidden>
                <p class="catatan-label">Catatan pembimbing</p>
                <div class="catatan-isi" id="isiCatatan"></div>
            </div>
            <form id="formJurnal" method="POST" action="{{ route('portal.jurnal.simpan') }}">
                @csrf
                <input type="hidden" id="f_id_jurnal">
                <input type="hidden" id="f_tanggal" name="tanggal">
                <input type="hidden" id="f_foto_hapus" name="foto_hapus" value="0">
                <div class="alert alert-error form-error" id="errJurnal"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span id="errJurnalPesan"></span></div>
                <div class="field-group" style="margin-bottom:16px;">
                    <label for="f_foto">Foto kegiatan <small>(JPG / PNG / WebP, maksimal 3 MB)</small></label>
                    <div class="foto-upload">
                        <button type="button" class="foto-preview" id="fotoPreview" aria-label="Lihat foto kegiatan">Belum ada foto</button>
                        <div class="foto-kontrol">
                            <label class="btn btn-secondary btn-sm" for="f_foto" style="cursor:pointer;"><i class="ti ti-camera"></i> Pilih foto</label>
                            <input type="file" id="f_foto" name="foto" accept="image/jpeg,image/png,image/webp" hidden>
                            <button type="button" class="btn btn-danger btn-sm" id="btnHapusFoto" hidden><i class="ti ti-trash"></i> Hapus foto</button>
                            <small id="fotoNama"></small>
                            <span class="foto-petunjuk" id="fotoPetunjuk" hidden><i class="ti ti-zoom-in"></i> Klik foto untuk melihat ukuran penuh</span>
                        </div>
                    </div>
                </div>
                <div class="field-group">
                    <label for="f_kegiatan">Kegiatan hari ini <span class="req">*</span></label>
                    <textarea id="f_kegiatan" name="kegiatan" rows="6" required minlength="5" maxlength="5000" placeholder="Tuliskan kegiatan magangmu hari ini..." style="width:100%;padding:12px 14px;border:1.5px solid #c7d2fe;border-radius:11px;font:14px 'Plus Jakarta Sans',Arial,sans-serif;color:#0b2a6b;resize:vertical;"></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="btnSimpanJurnal"><i class="ti ti-plus"></i> Tambah jurnal</button>
                    <button type="button" class="btn btn-danger" id="btnHapusJurnal" hidden><i class="ti ti-trash"></i> Hapus jurnal</button>
                    <button type="button" class="btn btn-secondary" id="btnBatalIsi">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <div class="jurnal-modal" id="modalFoto" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judulFoto">
            <div class="modal-head">
                <div>
                    <h3 id="judulFoto">Foto kegiatan</h3>
                    <p id="subFoto" style="margin:4px 0 0;font-size:13px;color:#64748b;"></p>
                </div>
                <button type="button" class="modal-close" id="btnTutupFoto" aria-label="Tutup"><i class="ti ti-x"></i></button>
            </div>
            <a id="linkFotoPenuh" href="#" target="_blank" rel="noopener"><img id="gambarFotoLengkap" class="foto-lengkap" src="" alt="Foto kegiatan"></a>
            <div class="foto-keterangan" id="keteranganFoto"></div>
            <div class="form-actions">
                <a id="btnBukaFotoBaru" class="btn btn-secondary" href="#" target="_blank" rel="noopener"><i class="ti ti-external-link"></i> Buka ukuran penuh</a>
                <button type="button" class="btn btn-primary" id="btnTutupFoto2">Tutup</button>
            </div>
        </div>
    </div>

    <div class="jurnal-modal" id="modalSebelumnya" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judulSebelumnya">
            <div class="modal-head">
                <div>
                    <h3 id="judulSebelumnya">Jurnal sebelumnya</h3>
                    <p>Riwayat kegiatan, foto, dan catatan dari pembimbing</p>
                </div>
                <button type="button" class="modal-close" id="btnTutupSebelumnya" aria-label="Tutup"><i class="ti ti-x"></i></button>
            </div>
            <div class="daftar-scroll">
                <div class="jurnal-list" id="daftarJurnal"></div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-primary" id="btnTutupSebelumnya2">Tutup</button>
            </div>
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
            <div class="catatan-isi" id="isiCatatanModal"></div>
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
            const routeJurnal = '{{ route('portal.jurnal') }}';
            const form = document.getElementById('formJurnal');
            const inputId = document.getElementById('f_id_jurnal');
            const inputTanggal = document.getElementById('f_tanggal');
            const inputKegiatan = document.getElementById('f_kegiatan');
            const inputFoto = document.getElementById('f_foto');
            const inputFotoHapus = document.getElementById('f_foto_hapus');
            const fotoPreview = document.getElementById('fotoPreview');
            const fotoNama = document.getElementById('fotoNama');
            const btnHapusFoto = document.getElementById('btnHapusFoto');
            const btnSimpan = document.getElementById('btnSimpanJurnal');
            const btnHapusJurnal = document.getElementById('btnHapusJurnal');
            const daftar = document.getElementById('daftarJurnal');
            const kalSel = document.getElementById('kalSel');
            const modalIsi = document.getElementById('modalIsi');
            const modalFoto = document.getElementById('modalFoto');
            const modalSebelumnya = document.getElementById('modalSebelumnya');
            const modalCatatan = document.getElementById('modalCatatan');
            const hariIni = '{{ \Carbon\Carbon::now()->toDateString() }}';
            const libur = @json($libur);
            const namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const hariNama = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

            let dataSekarang = @json($daftarJurnal);
            let petaJurnal = new Map(dataSekarang.map(function (b) { return [b.tanggal_iso, b]; }));
            let tampil = { tahun: Number(hariIni.slice(0, 4)), bulan: Number(hariIni.slice(5, 7)) - 1 };
            let tanggalAktif = null;
            let urlPreviewSementara = null;
            let fotoSaatIni = null;

            function aman(text) {
                return String(text ?? '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }
            function iso(tahun, bulan, tanggal) {
                return tahun + '-' + String(bulan + 1).padStart(2, '0') + '-' + String(tanggal).padStart(2, '0');
            }
            function tanggalPendek(tglIso) {
                const p = tglIso.split('-');
                return Number(p[2]) + ' ' + namaBulan[Number(p[1]) - 1];
            }
            function tanggalLengkap(tglIso) {
                const d = new Date(tglIso + 'T00:00:00');
                return hariNama[d.getDay()] + ', ' + tanggalPendek(tglIso) + ' ' + d.getFullYear();
            }
            function tampilError(pesan) {
                document.getElementById('errJurnalPesan').textContent = pesan || 'Terjadi kesalahan. Coba lagi.';
                document.getElementById('errJurnal').classList.add('show');
            }
            function sembunyikanError() { document.getElementById('errJurnal').classList.remove('show'); }
            function bukaModal(el) { el.classList.add('show'); el.setAttribute('aria-hidden', 'false'); }
            function tutupModal(el) { el.classList.remove('show'); el.setAttribute('aria-hidden', 'true'); }
            function tutupSemuaModal() { tutupModal(modalIsi); tutupModal(modalFoto); tutupModal(modalSebelumnya); tutupModal(modalCatatan); }

            function bersihkanPreview() {
                if (urlPreviewSementara) {
                    URL.revokeObjectURL(urlPreviewSementara);
                    urlPreviewSementara = null;
                }
            }
            function aturPreview(url, pesan) {
                bersihkanPreview();
                fotoSaatIni = url || null;
                if (url) {
                    fotoPreview.classList.add('ada-gambar');
                    fotoPreview.title = 'Klik untuk melihat foto ukuran penuh';
                    fotoPreview.innerHTML = '<img src="' + aman(url) + '" alt="Foto kegiatan"><span class="foto-zoom"><i class="ti ti-zoom-in"></i></span>';
                    document.getElementById('fotoPetunjuk').hidden = false;
                } else {
                    fotoPreview.classList.remove('ada-gambar');
                    fotoPreview.removeAttribute('title');
                    fotoPreview.textContent = pesan || 'Belum ada foto';
                    document.getElementById('fotoPetunjuk').hidden = true;
                }
            }

            function tampilFotoLengkap(url, tanggal, sub, kegiatan, catatan) {
                if (!url) return;
                document.getElementById('judulFoto').textContent = 'Foto kegiatan';
                document.getElementById('subFoto').textContent = sub || tanggalLengkap(tanggal);
                const gambar = document.getElementById('gambarFotoLengkap');
                gambar.src = url;
                gambar.alt = 'Foto kegiatan ' + (sub || tanggalLengkap(tanggal));
                document.getElementById('linkFotoPenuh').href = url;
                document.getElementById('btnBukaFotoBaru').href = url;
                let teks = '';
                if (kegiatan) teks += '<strong>Kegiatan:</strong><br>' + aman(kegiatan);
                if (catatan) teks += (teks ? '<br><br>' : '') + '<strong>Catatan pembimbing:</strong><br>' + aman(catatan);
                document.getElementById('keteranganFoto').innerHTML = teks || 'Foto kegiatan yang diposting pada tanggal ini.';
                bukaModal(modalFoto);
            }

            function bukaFoto(tglIso) {
                const b = petaJurnal.get(tglIso);
                if (!b || !b.ada_foto || !b.foto) return;
                tampilFotoLengkap(b.foto, tglIso, b.tanggal_lengkap, b.kegiatan, b.catatan_pembimbing);
            }

            function renderKalender() {
                document.getElementById('judulBulan').textContent = namaBulan[tampil.bulan] + ' ' + tampil.tahun;
                const pertama = new Date(tampil.tahun, tampil.bulan, 1);
                const jumlahHari = new Date(tampil.tahun, tampil.bulan + 1, 0).getDate();
                let html = '';
                for (let i = 0; i < pertama.getDay(); i++) {
                    html += '<div class="kal-sel kosong-blok"></div>';
                }
                for (let tanggal = 1; tanggal <= jumlahHari; tanggal++) {
                    const tgl = iso(tampil.tahun, tampil.bulan, tanggal);
                    const b = petaJurnal.get(tgl);
                    const kelas = ['kal-sel'];
                    if (b && b.id_jurnal) kelas.push('ada-jurnal');
                    if (b && b.ada_foto) kelas.push('ada-foto');
                    if (libur[tgl]) kelas.push('libur');
                    if (tgl === hariIni) kelas.push('hari-ini');

                    const judul = tanggalLengkap(tgl) + (libur[tgl] ? ' · ' + libur[tgl] : '') +
                        (b && b.id_jurnal ? (b.ada_foto ? ' · Ada foto kegiatan' : ' · Sudah ada jurnal') : ' · Belum diisi');
                    let isi = '<span class="kal-no">' + tanggal + '</span>';
                    if (b && b.ada_foto) {
                        isi += '<button type="button" class="kal-thumb-btn" data-lihat-foto="' + tgl + '" title="Klik untuk melihat foto kegiatan ukuran penuh">' +
                            '<img class="kal-thumb" src="' + aman(b.foto) + '" alt="Foto kegiatan ' + tanggalPendek(tgl) + '" loading="lazy">' +
                            '<span class="kal-zoom"><i class="ti ti-zoom-in"></i></span>' +
                            '</button>';
                    } else if (b && b.id_jurnal) {
                        isi += '<span class="kal-chip"><i class="ti ti-notebook"></i> Jurnal</span>';
                    } else {
                        isi += '<span class="kal-plus"><i class="ti ti-plus"></i></span>';
                    }
                    html += '<div class="' + kelas.join(' ') + '" role="button" tabindex="' + (kelas.includes('kosong-blok') ? '-1' : '0') + '" data-tanggal="' + tgl + '" title="' + aman(judul) + '">' + isi + '</div>';
                }
                kalSel.innerHTML = html;
                document.getElementById('btnBulanSebelumnya').disabled = (tampil.tahun === 2026 && tampil.bulan === 0);
                document.getElementById('btnBulanBerikutnya').disabled = (tampil.tahun === 2030 && tampil.bulan === 11);
            }

            function renderBaris(b) {
                const keg = b.kegiatan
                    ? '<div class="j-keg">' + aman(b.kegiatan) + '</div>'
                    : '<div class="j-keg kosong">Belum diisi</div>';
                const photo = b.ada_foto
                    ? '<div style="margin-top:6px;"><img src="' + aman(b.foto) + '" alt="Foto kegiatan" title="Klik untuk melihat foto ukuran penuh" style="width:110px;height:76px;object-fit:cover;border-radius:8px;border:1px solid #d1fae5;cursor:zoom-in;" data-aksi="lihat-foto" data-tanggal="' + aman(b.tanggal_iso) + '"></div>'
                    : '';
                let cat = '';
                if (b.ada_catatan) {
                    cat = '<button type="button" class="catatan-badge" data-aksi="catatan" data-tanggal="' + aman(b.tanggal_iso) + '"><i class="ti ti-message-circle"></i> Ada catatan</button>';
                } else if (b.kegiatan) {
                    cat = '<span style="color:#94a3b8;font-size:12px;">Belum ada catatan</span>';
                } else {
                    cat = '<button type="button" class="isi-sekarang" data-aksi="isi" data-tanggal="' + aman(b.tanggal_iso) + '">Isi sekarang</button>';
                }
                const aksiBaris = b.id_jurnal
                    ? '<div style="margin-top:6px;display:flex;gap:10px;justify-content:flex-end;align-items:center;">' +
                        '<button type="button" class="isi-sekarang" data-aksi="ubah" data-tanggal="' + aman(b.tanggal_iso) + '"><i class="ti ti-pencil"></i> Ubah</button>' +
                        '<button type="button" class="btn-hapus-jurnal" data-aksi="hapus" data-tanggal="' + aman(b.tanggal_iso) + '" data-id="' + b.id_jurnal + '"><i class="ti ti-trash"></i> Hapus</button>' +
                      '</div>'
                    : '';

                return '<div class="jurnal-item">' +
                    '<div class="j-tgl" title="' + aman(b.tanggal_lengkap) + '">' + aman(b.tanggal_pendek) + '</div>' +
                    '<div>' + keg + photo + '</div>' +
                    '<div class="j-cat">' + cat + aksiBaris + '</div>' +
                    '</div>';
            }

            function renderDaftar() {
                daftar.innerHTML = dataSekarang.length
                    ? dataSekarang.map(renderBaris).join('')
                    : '<div class="empty">Belum ada jurnal.</div>';
            }

            function bukaPopup(tglIso) {
                const b = petaJurnal.get(tglIso) || null;
                tanggalAktif = tglIso;
                sembunyikanError();
                inputId.value = b ? b.id_jurnal : '';
                inputTanggal.value = tglIso;
                inputKegiatan.value = b ? (b.kegiatan || '') : '';
                inputFoto.value = '';
                inputFotoHapus.value = '0';
                fotoNama.textContent = '';
                btnHapusFoto.hidden = true;
                aturPreview(b ? b.foto : null);

                document.getElementById('judulIsi').textContent = b ? 'Ubah jurnal' : 'Isi jurnal';
                document.getElementById('subIsi').textContent = tanggalLengkap(tglIso) + (libur[tglIso] ? ' · ' + libur[tglIso] : '');
                btnSimpan.innerHTML = b
                    ? '<i class="ti ti-device-floppy"></i> Simpan perubahan'
                    : '<i class="ti ti-plus"></i> Tambah jurnal';
                btnHapusJurnal.hidden = !b;
                const blokCatatan = document.getElementById('blokCatatan');
                blokCatatan.hidden = !(b && b.ada_catatan);
                if (b && b.ada_catatan) document.getElementById('isiCatatan').textContent = b.catatan_pembimbing;

                bukaModal(modalIsi);
                setTimeout(function () { inputKegiatan.focus(); }, 60);
            }

            function simpanBaris(b) {
                petaJurnal.set(b.tanggal_iso, b);
                const idx = dataSekarang.findIndex(function (x) { return x.tanggal_iso === b.tanggal_iso; });
                if (idx >= 0) dataSekarang[idx] = b;
                else dataSekarang.push(b);
                dataSekarang.sort(function (x, y) { return y.tanggal_iso.localeCompare(x.tanggal_iso); });
                renderKalender();
                renderDaftar();
            }

            async function hapusJurnal(b) {
                const yakin = await window.konfirmasi('Hapus jurnal tanggal ' + b.tanggal_pendek + '?', { ya: 'Ya, hapus' });
                if (!yakin) return;
                try {
                    const res = await fetch(routeJurnal + '/' + b.id_jurnal, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || !data.success) {
                        window.notifikasi((data && data.message) || 'Gagal menghapus jurnal.', 'error');
                        return;
                    }
                    simpanBaris(data.baris);
                    tutupModal(modalIsi);
                    window.notifikasi(data.message);
                } catch (err) {
                    window.notifikasi('Koneksi bermasalah.', 'error');
                }
            }

            kalSel.addEventListener('click', function (e) {
                const foto = e.target.closest('[data-lihat-foto]');
                if (foto) {
                    bukaFoto(foto.getAttribute('data-lihat-foto'));
                    return;
                }
                const btn = e.target.closest('[data-tanggal]');
                if (btn) bukaPopup(btn.getAttribute('data-tanggal'));
            });
            kalSel.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' && e.key !== ' ') return;
                const sel = e.target.closest('.kal-sel[data-tanggal]');
                if (!sel || e.target !== sel) return;
                e.preventDefault();
                bukaPopup(sel.getAttribute('data-tanggal'));
            });

            fotoPreview.addEventListener('click', function () {
                if (!fotoSaatIni) return;
                const b = petaJurnal.get(tanggalAktif);
                tampilFotoLengkap(
                    fotoSaatIni,
                    tanggalAktif,
                    tanggalLengkap(tanggalAktif),
                    inputKegiatan.value || (b && b.kegiatan),
                    b && b.catatan_pembimbing
                );
            });

            document.getElementById('btnBulanSebelumnya').addEventListener('click', function () {
                tampil.bulan -= 1;
                if (tampil.bulan < 0) { tampil.bulan = 11; tampil.tahun -= 1; }
                renderKalender();
            });
            document.getElementById('btnBulanBerikutnya').addEventListener('click', function () {
                tampil.bulan += 1;
                if (tampil.bulan > 11) { tampil.bulan = 0; tampil.tahun += 1; }
                renderKalender();
            });
            document.getElementById('btnBulanIni').addEventListener('click', function () {
                tampil = { tahun: Number(hariIni.slice(0, 4)), bulan: Number(hariIni.slice(5, 7)) - 1 };
                renderKalender();
            });

            inputFoto.addEventListener('change', function () {
                const file = inputFoto.files && inputFoto.files[0];
                if (!file) return;
                if (!file.type.startsWith('image/')) {
                    tampilError('File harus berupa gambar.');
                    inputFoto.value = '';
                    return;
                }
                if (file.size > 3 * 1024 * 1024) {
                    tampilError('Ukuran foto maksimal 3 MB.');
                    inputFoto.value = '';
                    return;
                }
                sembunyikanError();
                inputFotoHapus.value = '0';
                urlPreviewSementara = URL.createObjectURL(file);
                aturPreview(urlPreviewSementara);
                fotoNama.textContent = file.name;
                btnHapusFoto.hidden = false;
            });
            btnHapusFoto.addEventListener('click', function () {
                const adaFotoLama = !!fotoSaatIni;
                inputFoto.value = '';
                inputFotoHapus.value = '1';
                fotoNama.textContent = '';
                btnHapusFoto.hidden = true;
                aturPreview(null, adaFotoLama ? 'Foto lama akan dihapus' : 'Belum ada foto');
            });

            document.getElementById('btnLihatSebelumnya').addEventListener('click', function () {
                renderDaftar();
                bukaModal(modalSebelumnya);
            });
            document.getElementById('btnBatalIsi').addEventListener('click', function () { tutupModal(modalIsi); });
            document.getElementById('btnTutupIsi').addEventListener('click', function () { tutupModal(modalIsi); });
            modalIsi.addEventListener('click', function (e) { if (e.target === modalIsi) tutupModal(modalIsi); });
            document.getElementById('btnTutupFoto').addEventListener('click', function () { tutupModal(modalFoto); });
            document.getElementById('btnTutupFoto2').addEventListener('click', function () { tutupModal(modalFoto); });
            modalFoto.addEventListener('click', function (e) { if (e.target === modalFoto) tutupModal(modalFoto); });
            document.getElementById('btnTutupSebelumnya').addEventListener('click', function () { tutupModal(modalSebelumnya); });
            document.getElementById('btnTutupSebelumnya2').addEventListener('click', function () { tutupModal(modalSebelumnya); });
            modalSebelumnya.addEventListener('click', function (e) { if (e.target === modalSebelumnya) tutupModal(modalSebelumnya); });
            document.getElementById('btnTutupCatatan').addEventListener('click', function () { tutupModal(modalCatatan); });
            document.getElementById('btnTutupCatatan2').addEventListener('click', function () { tutupModal(modalCatatan); });
            modalCatatan.addEventListener('click', function (e) { if (e.target === modalCatatan) tutupModal(modalCatatan); });
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') return;
                if (modalCatatan.classList.contains('show')) tutupModal(modalCatatan);
                else if (modalFoto.classList.contains('show')) tutupModal(modalFoto);
                else if (modalIsi.classList.contains('show')) tutupModal(modalIsi);
                else if (modalSebelumnya.classList.contains('show')) tutupModal(modalSebelumnya);
            });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                sembunyikanError();
                const id = inputId.value;
                btnSimpan.disabled = true;
                try {
                    const res = await fetch(id ? routeJurnal + '/' + id : form.action, {
                        method: id ? 'PATCH' : 'POST',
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
                    simpanBaris(data.baris);
                    tutupModal(modalIsi);
                    window.notifikasi(data.message);
                } catch (err) {
                    tampilError('Koneksi bermasalah. Coba lagi.');
                } finally {
                    btnSimpan.disabled = false;
                }
            });

            btnHapusJurnal.addEventListener('click', function () {
                const b = petaJurnal.get(tanggalAktif);
                if (b && b.id_jurnal) hapusJurnal(b);
            });

            daftar.addEventListener('click', async function (e) {
                const btn = e.target.closest('[data-aksi]');
                if (!btn) return;
                const tgl = btn.getAttribute('data-tanggal');
                const b = petaJurnal.get(tgl);
                if (!b) return;
                const aksi = btn.getAttribute('data-aksi');

                if (aksi === 'isi' || aksi === 'ubah') {
                    tutupSemuaModal();
                    bukaPopup(tgl);
                    return;
                }
                if (aksi === 'hapus') {
                    await hapusJurnal(b);
                    return;
                }
                if (aksi === 'lihat-foto') {
                    tutupModal(modalSebelumnya);
                    bukaFoto(tgl);
                    return;
                }
                document.getElementById('judulCatatan').textContent = 'Catatan pembimbing';
                document.getElementById('subCatatan').textContent = b.tanggal_lengkap;
                document.getElementById('isiCatatanModal').textContent = b.catatan_pembimbing || '-';
                bukaModal(modalCatatan);
            });

            renderKalender();
            renderDaftar();
        })();
    </script>
@endpush
