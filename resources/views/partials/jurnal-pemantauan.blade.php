@php
    $bulanAwal = $bulan->copy()->startOfMonth();
    $bulanSebelum = $bulanAwal->copy()->subMonth()->startOfMonth();
    $bulanBerikut = $bulanAwal->copy()->addMonth()->startOfMonth();
    $bisaSebelum = $bulanSebelum->year >= 2026;
    $bisaBerikut = $bulanBerikut->year <= 2030;
    $urlDasar = str_contains($routeIndex, '?') ? $routeIndex . '&bulan=' : $routeIndex . '?bulan=';
@endphp

<style>
    .jp-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
    .jp-toggle { display: inline-flex; gap: 4px; padding: 4px; background: #f1f5ff; border: 1px solid #e3ecff; border-radius: 11px; }
    .jp-tampil { border: 0; background: none; padding: 8px 14px; border-radius: 8px; font: 700 13px 'Plus Jakarta Sans', Arial, sans-serif; color: #3b5bb0; cursor: pointer; }
    .jp-tampil.active { background: #0b2a6b; color: #fff; }
    .jp-nav { display: flex; align-items: center; gap: 10px; }
    .jp-nav strong { font-size: 16px; color: #0b2a6b; min-width: 155px; text-align: center; }
    .jp-nav .btn-sm.disabled { opacity: .4; pointer-events: none; }
    .jp-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 7px; min-width: 780px; }
    .jp-hari { text-align: center; font-size: 11.5px; font-weight: 800; color: #3b5bb0; text-transform: uppercase; padding: 4px 0 7px; }
    .jp-sel { min-height: 112px; padding: 7px; border: 1.5px solid #e3ecff; border-radius: 10px; background: #fff; display: flex; flex-direction: column; gap: 5px; }
    .jp-sel.kosong-blok { border-color: transparent; background: #f8faff; }
    .jp-sel.ada-foto { background: #f6fefb; border-color: #c7f0dd; }
    .jp-sel.hari-ini { border-color: #1d438f; }
    .jp-no { font-size: 12.5px; font-weight: 800; color: #0b2a6b; line-height: 1; }
    .jp-sel.hari-ini .jp-no { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; margin: -3px 0 -2px -2px; border-radius: 50%; background: #0b2a6b; color: #fff; }
    .jp-isi { display: flex; flex-direction: column; gap: 4px; }
    .jp-entri { display: flex; align-items: center; gap: 6px; padding: 3px; border: 1px solid #e3ecff; border-radius: 7px; background: #fff; cursor: pointer; text-align: left; width: 100%; font: 600 10.5px 'Plus Jakarta Sans', Arial, sans-serif; color: #1e293b; }
    .jp-entri:hover { border-color: #1d438f; background: #f2f6ff; }
    .jp-entri img { width: 34px; height: 30px; object-fit: cover; border-radius: 5px; flex: 0 0 34px; }
    .jp-entri .jp-nama { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .jp-entri.tanpa-foto { justify-content: center; color: #1d438f; background: #eef3ff; }
    .jp-lainnya { border: 0; background: none; color: #1d438f; font: 700 10.5px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; text-align: left; padding: 0 2px; }
    .jp-lainnya:hover { text-decoration: underline; }
    .jp-modal { position: fixed; inset: 0; z-index: 1150; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(11,42,107,.45); backdrop-filter: blur(3px); }
    .jp-modal.show { display: flex; }
    .jp-modal .modal-card { width: 100%; max-width: 620px; }
    .jp-modal#jpModalCatatan .modal-card { max-width: 500px; }
    .jp-foto-besar { width: 100%; max-height: 50vh; object-fit: contain; border-radius: 11px; background: #f1f5ff; border: 1px solid #e3ecff; display: block; }
    .jp-foto-kosong { padding: 34px; text-align: center; border: 1.5px dashed #c7d2fe; border-radius: 11px; background: #f8faff; color: #94a3b8; font-size: 13px; }
    .jp-teks-box { background: #f4f8ff; border: 1px solid #e3ecff; border-radius: 10px; padding: 12px 14px; margin-top: 12px; font-size: 13.5px; line-height: 1.55; color: #1e293b; white-space: pre-line; }
    .jp-teks-box strong { color: #0b2a6b; }
    .jp-foto-nav { display: flex; align-items: center; justify-content: space-between; margin-top: 10px; font-size: 12.5px; font-weight: 700; color: #3b5bb0; }
    .catatan-box { width: 100%; padding: 11px 13px; border: 1.5px solid #c7d2fe; border-radius: 10px; font: 14px 'Plus Jakarta Sans', Arial, sans-serif; color: #0b2a6b; resize: vertical; }
</style>

<div class="jp-toolbar">
    <div class="jp-toggle">
        <button type="button" class="jp-tampil active" data-tampil="kalender"><i class="ti ti-calendar"></i> Kalender foto</button>
        <button type="button" class="jp-tampil" data-tampil="tabel"><i class="ti ti-list"></i> Tabel</button>
    </div>
    <div class="jp-nav">
        @if ($bisaSebelum)
            <a class="btn btn-secondary btn-sm" href="{{ $urlDasar . $bulanSebelum->format('Y-m') }}" aria-label="Bulan sebelumnya"><i class="ti ti-chevron-left"></i></a>
        @else
            <span class="btn btn-secondary btn-sm disabled"><i class="ti ti-chevron-left"></i></span>
        @endif
        <strong>{{ $bulan->translatedFormat('F Y') }}</strong>
        @if ($bisaBerikut)
            <a class="btn btn-secondary btn-sm" href="{{ $urlDasar . $bulanBerikut->format('Y-m') }}" aria-label="Bulan berikutnya"><i class="ti ti-chevron-right"></i></a>
        @else
            <span class="btn btn-secondary btn-sm disabled"><i class="ti ti-chevron-right"></i></span>
        @endif
    </div>
</div>

<div id="jpPaneKalender">
    <div class="table-wrap">
        <div class="jp-grid">
            <div class="jp-hari">Min</div>
            <div class="jp-hari">Sen</div>
            <div class="jp-hari">Sel</div>
            <div class="jp-hari">Rab</div>
            <div class="jp-hari">Kam</div>
            <div class="jp-hari">Jum</div>
            <div class="jp-hari">Sab</div>
            <div id="jpSel" style="display:contents;"></div>
        </div>
    </div>
</div>

<div id="jpPaneTabel" hidden>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:100px;">Tanggal</th>
                    <th style="width:170px;">Siswa</th>
                    <th>Kegiatan</th>
                    <th style="width:120px;">Foto</th>
                    <th style="width:180px;">Catatan pembimbing</th>
                    <th style="width:150px;">Aksi</th>
                </tr>
            </thead>
            <tbody id="jpTbody"></tbody>
        </table>
    </div>
</div>

<div class="jp-modal" id="jpModalFoto" aria-hidden="true">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="jpJudulFoto">
        <div class="modal-head">
            <div>
                <h3 id="jpJudulFoto">Foto kegiatan</h3>
                <p id="jpSubFoto" style="margin:4px 0 0;font-size:13px;color:#64748b;"></p>
            </div>
            <button type="button" class="modal-close" id="btnTutupJpFoto" aria-label="Tutup"><i class="ti ti-x"></i></button>
        </div>
        <div id="jpIsiFoto"></div>
        <div class="form-actions">
            <button type="button" class="btn btn-secondary" id="btnJpCatatan"><i class="ti ti-pencil"></i> Beri / ubah catatan</button>
            <button type="button" class="btn btn-primary" id="btnTutupJpFoto2">Tutup</button>
        </div>
    </div>
</div>

<div class="jp-modal" id="jpModalCatatan" aria-hidden="true">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="jpJudulCatatan">
        <div class="modal-head">
            <div>
                <h3 id="jpJudulCatatan">Catatan Pembimbing</h3>
                <p id="jpSubCatatan" style="margin:4px 0 0;font-size:13px;color:#64748b;"></p>
            </div>
            <button type="button" class="modal-close" id="btnTutupJpCatatan" aria-label="Tutup"><i class="ti ti-x"></i></button>
        </div>
        <div class="field-group">
            <label for="jpF_catatan">Catatan untuk siswa</label>
            <textarea id="jpF_catatan" class="catatan-box" rows="5" maxlength="2000" placeholder="Tuliskan catatan atau masukan untuk jurnal ini..."></textarea>
        </div>
        <div class="form-actions">
            <button type="button" class="btn btn-primary" id="btnSimpanJpCatatan"><i class="ti ti-device-floppy"></i> Simpan catatan</button>
            <button type="button" class="btn btn-secondary" id="btnTutupJpCatatan2">Batal</button>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const routeCatatanTpl = @json($routeCatatan);
            const dataJurnal = @json($dataJurnal);
            const bulanKalender = @json([$bulan->year, $bulan->month - 1]);
            const hariIni = '{{ \Carbon\Carbon::now()->toDateString() }}';
            const namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const modalFoto = document.getElementById('jpModalFoto');
            const modalCatatan = document.getElementById('jpModalCatatan');
            let tanggalDipilih = null;
            let indeksDipilih = 0;
            let idCatatan = null;

            function aman(text) {
                return String(text ?? '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }
            function iso(tahun, bulan, tanggal) {
                return tahun + '-' + String(bulan + 1).padStart(2, '0') + '-' + String(tanggal).padStart(2, '0');
            }
            function buka(el) { el.classList.add('show'); el.setAttribute('aria-hidden', 'false'); }
            function tutup(el) { el.classList.remove('show'); el.setAttribute('aria-hidden', 'true'); }
            function entriUntuk(tgl) {
                return dataJurnal.filter(function (b) { return b.tanggal === tgl; });
            }

            function renderTabel() {
                document.getElementById('jpTbody').innerHTML = dataJurnal.length ? dataJurnal.map(function (b) {
                    return '<tr>' +
                        '<td><strong>' + aman(b.tanggal_label) + '</strong></td>' +
                        '<td><strong>' + aman(b.nama_siswa) + '</strong><br><small style="color:#64748b;">' + aman(b.nis) + '</small></td>' +
                        '<td><div class="teks-keg" title="' + aman(b.kegiatan) + '">' + aman(b.kegiatan) + '</div></td>' +
                        '<td>' + (b.foto
                            ? '<button type="button" class="btn-mini btn-lihat" data-aksi="foto" data-id="' + b.id_jurnal + '"><i class="ti ti-photo"></i> Lihat</button>'
                            : '<span style="color:#94a3b8;font-size:12px;">Belum ada</span>') + '</td>' +
                        '<td>' + (b.catatan_pembimbing
                            ? '<span class="teks-keg" title="' + aman(b.catatan_pembimbing) + '">' + aman(b.catatan_pembimbing) + '</span>'
                            : '<span style="color:#94a3b8;font-size:12px;">Belum ada catatan</span>') + '</td>' +
                        '<td><button type="button" class="btn-mini btn-lihat" data-aksi="catatan" data-id="' + b.id_jurnal + '"><i class="ti ti-pencil"></i> ' + (b.catatan_pembimbing ? 'Ubah catatan' : 'Beri catatan') + '</button></td>' +
                        '</tr>';
                }).join('') : '<tr><td colspan="6" class="empty">Belum ada jurnal pada bulan ini.</td></tr>';
            }

            function renderKalender() {
                const tahun = bulanKalender[0];
                const bulan = bulanKalender[1];
                const pertama = new Date(tahun, bulan, 1);
                const jumlahHari = new Date(tahun, bulan + 1, 0).getDate();
                let html = '';
                for (let i = 0; i < pertama.getDay(); i++) html += '<div class="jp-sel kosong-blok"></div>';
                for (let tanggal = 1; tanggal <= jumlahHari; tanggal++) {
                    const tgl = iso(tahun, bulan, tanggal);
                    const daftar = entriUntuk(tgl);
                    const kelas = ['jp-sel'];
                    if (daftar.some(function (b) { return b.foto; })) kelas.push('ada-foto');
                    if (tgl === hariIni) kelas.push('hari-ini');
                    let isi = '<span class="jp-no">' + tanggal + '</span><div class="jp-isi">';
                    daftar.slice(0, 2).forEach(function (b, i) {
                        isi += '<button type="button" class="jp-entri' + (b.foto ? '' : ' tanpa-foto') + '" data-tanggal="' + tgl + '" data-indeks="' + i + '" title="' + aman(b.nama_siswa) + '">' +
                            (b.foto ? '<img src="' + aman(b.foto) + '" alt="Foto ' + aman(b.nama_siswa) + '" loading="lazy">' : '') +
                            '<span class="jp-nama">' + aman(b.nama_siswa.split(' ')[0]) + (b.foto ? '' : ' · Jurnal') + '</span>' +
                            '</button>';
                    });
                    if (daftar.length > 2) {
                        isi += '<button type="button" class="jp-lainnya" data-tanggal="' + tgl + '" data-indeks="0">+' + (daftar.length - 2) + ' lainnya</button>';
                    }
                    isi += '</div>';
                    html += '<div class="' + kelas.join(' ') + '">' + isi + '</div>';
                }
                document.getElementById('jpSel').innerHTML = html;
            }

            function tampilFoto(tgl, idx) {
                const daftar = entriUntuk(tgl);
                if (!daftar.length) return;
                tanggalDipilih = tgl;
                indeksDipilih = Math.max(0, Math.min(idx, daftar.length - 1));
                const b = daftar[indeksDipilih];
                document.getElementById('jpJudulFoto').textContent = 'Foto kegiatan — ' + b.nama_siswa;
                document.getElementById('jpSubFoto').textContent = b.tanggal_label + ' · ' + b.nis + ' · ' + (b.nama_instansi || '-');
                let nav = '';
                if (daftar.length > 1) {
                    nav = '<div class="jp-foto-nav">' +
                        '<button type="button" class="btn btn-secondary btn-sm" data-nav="-1" ' + (indeksDipilih === 0 ? 'disabled' : '') + '><i class="ti ti-chevron-left"></i> Sebelumnya</button>' +
                        '<span>' + (indeksDipilih + 1) + ' / ' + daftar.length + '</span>' +
                        '<button type="button" class="btn btn-secondary btn-sm" data-nav="1" ' + (indeksDipilih === daftar.length - 1 ? 'disabled' : '') + '>Berikutnya <i class="ti ti-chevron-right"></i></button>' +
                        '</div>';
                }
                document.getElementById('jpIsiFoto').innerHTML =
                    (b.foto
                        ? '<a href="' + aman(b.foto) + '" target="_blank" rel="noopener"><img class="jp-foto-besar" src="' + aman(b.foto) + '" alt="Foto kegiatan ' + aman(b.nama_siswa) + '"></a>'
                        : '<div class="jp-foto-kosong"><i class="ti ti-photo-off" style="font-size:26px;display:block;margin-bottom:6px;"></i>Siswa belum mengunggah foto kegiatan pada tanggal ini</div>') +
                    '<div class="jp-teks-box"><strong>Kegiatan:</strong><br>' + aman(b.kegiatan) + '</div>' +
                    '<div class="jp-teks-box"><strong>Catatan pembimbing:</strong><br>' + aman(b.catatan_pembimbing || 'Belum ada catatan') + '</div>' + nav;
                document.getElementById('btnJpCatatan').dataset.id = b.id_jurnal;
                buka(modalFoto);
            }

            function bukaCatatan(id) {
                const b = dataJurnal.find(function (x) { return x.id_jurnal === id; });
                if (!b) return;
                idCatatan = id;
                document.getElementById('jpSubCatatan').textContent = b.tanggal_label + ' · ' + b.nama_siswa;
                document.getElementById('jpF_catatan').value = b.catatan_pembimbing || '';
                buka(modalCatatan);
                document.getElementById('jpF_catatan').focus();
            }

            document.querySelectorAll('.jp-tampil').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('.jp-tampil').forEach(function (x) { x.classList.toggle('active', x === btn); });
                    const Kalender = btn.dataset.tampil === 'kalender';
                    document.getElementById('jpPaneKalender').hidden = !Kalender;
                    document.getElementById('jpPaneTabel').hidden = Kalender;
                });
            });

            document.getElementById('jpSel').addEventListener('click', function (e) {
                const btn = e.target.closest('[data-tanggal]');
                if (btn) tampilFoto(btn.dataset.tanggal, Number(btn.dataset.indeks || 0));
            });
            document.getElementById('jpTbody').addEventListener('click', function (e) {
                const btn = e.target.closest('[data-aksi]');
                if (!btn) return;
                const b = dataJurnal.find(function (x) { return x.id_jurnal === Number(btn.dataset.id); });
                if (!b) return;
                if (btn.dataset.aksi === 'catatan') bukaCatatan(b.id_jurnal);
                else tampilFoto(b.tanggal, entriUntuk(b.tanggal).findIndex(function (x) { return x.id_jurnal === b.id_jurnal; }));
            });
            document.getElementById('jpIsiFoto').addEventListener('click', function (e) {
                const btn = e.target.closest('[data-nav]');
                if (btn) tampilFoto(tanggalDipilih, indeksDipilih + Number(btn.dataset.nav));
            });
            document.getElementById('btnJpCatatan').addEventListener('click', function () {
                const id = Number(this.dataset.id);
                if (id) bukaCatatan(id);
            });

            document.getElementById('btnTutupJpFoto').addEventListener('click', function () { tutup(modalFoto); });
            document.getElementById('btnTutupJpFoto2').addEventListener('click', function () { tutup(modalFoto); });
            modalFoto.addEventListener('click', function (e) { if (e.target === modalFoto) tutup(modalFoto); });
            document.getElementById('btnTutupJpCatatan').addEventListener('click', function () { tutup(modalCatatan); });
            document.getElementById('btnTutupJpCatatan2').addEventListener('click', function () { tutup(modalCatatan); });
            modalCatatan.addEventListener('click', function (e) { if (e.target === modalCatatan) tutup(modalCatatan); });
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') return;
                if (modalCatatan.classList.contains('show')) tutup(modalCatatan);
                else if (modalFoto.classList.contains('show')) tutup(modalFoto);
            });

            document.getElementById('btnSimpanJpCatatan').addEventListener('click', async function () {
                if (!idCatatan) return;
                const btn = this;
                btn.disabled = true;
                try {
                    const res = await fetch(routeCatatanTpl.replace('__ID__', idCatatan), {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' },
                        body: JSON.stringify({ catatan_pembimbing: document.getElementById('jpF_catatan').value }),
                    });
                    const data = await res.json().catch(function () { return null; });
                    if (!res.ok || !data || !data.success) {
                        let pesan = (data && data.message) || 'Gagal menyimpan catatan.';
                        if (data && data.errors) pesan = Object.values(data.errors).flat().join(' ');
                        window.notifikasi(pesan, 'error');
                        return;
                    }
                    const b = dataJurnal.find(function (x) { return x.id_jurnal === idCatatan; });
                    if (b) b.catatan_pembimbing = data.catatan_pembimbing;
                    renderTabel();
                    renderKalender();
                    tutup(modalCatatan);
                    window.notifikasi(data.message);
                } catch (err) {
                    window.notifikasi('Koneksi bermasalah.', 'error');
                } finally {
                    btn.disabled = false;
                }
            });

            renderTabel();
            renderKalender();
        })();
    </script>
@endpush
