@extends('layouts.app')

@section('title', 'Hari Libur')
@section('judul', 'Hari Libur')
@section('subjudul', 'Kelola tanggal libur agar tidak dihitung sebagai hari magang')

@section('isi')
    @if (session('success'))
        <div class="alert alert-success"><span class="alert-icon"><i class="ti ti-circle-check"></i></span><span>{{ session('success') }}</span></div>
    @endif
    @if (session('error'))
        <div class="alert alert-error"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span>{{ session('error') }}</span></div>
    @endif

    <div id="liburToast" class="toast" hidden></div>

    {{-- Kalender tanggal merah yang bisa diklik --}}
    <div class="card kalender-card">
        <div class="card-head">
            <div>
                <h3><i class="ti ti-calendar-event" style="color:#dc2626;"></i> Kalender Tanggal Merah</h3>
                <p class="kal-sub">Tanggal merah sudah tercatat — tinggal klik untuk langsung mengisi form.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn btn-primary" id="btnSimpanSemua">
                    <i class="ti ti-checks"></i> Simpan Semua <span id="tahunSimpanSemua">{{ $tahunTersedia[0] }}</span>
                </button>
                <button type="button" class="btn btn-secondary" id="btnSimpanSemuaTahun">
                    <i class="ti ti-calendar-check"></i> Simpan Semua Tahun ({{ $tahunTersedia[0] }}–{{ end($tahunTersedia) }})
                </button>
            </div>
        </div>

        <div class="tahun-tabs" id="tahunTabs">
            @foreach ($tahunTersedia as $t)
                <button type="button" class="tahun-tab {{ $t === $tahunTersedia[0] ? 'active' : '' }}" data-tahun="{{ $t }}">{{ $t }}</button>
            @endforeach
            <span class="status-katalog" id="statusKatalog">SKB 3 Menteri resmi</span>
        </div>

        <div class="kal-layout">
            <div class="kal-grid-wrap">
                <div class="kal-nav">
                    <button type="button" class="kal-nav-btn" id="btnBulanPrev" aria-label="Bulan sebelumnya"><i class="ti ti-chevron-left"></i></button>
                    <strong id="kalLabel">Januari {{ $tahunTersedia[0] }}</strong>
                    <button type="button" class="kal-nav-btn" id="btnBulanNext" aria-label="Bulan berikutnya"><i class="ti ti-chevron-right"></i></button>
                </div>
                <div class="kal-weekdays">
                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                </div>
                <div class="kal-days" id="kalDays"></div>
                <div class="kal-legend">
                    <span><i class="dot dot-nasional"></i> Libur Nasional</span>
                    <span><i class="dot dot-cuti"></i> Cuti Bersama</span>
                    <span><i class="dot dot-tersimpan"></i> Sudah tersimpan</span>
                </div>
            </div>

            <div class="kal-list-wrap">
                <h4>Tanggal Merah <span id="listBulanLabel">Januari {{ $tahunTersedia[0] }}</span></h4>
                <div class="kal-list" id="kalList"></div>
                <p class="kal-catatan">
                    <i class="ti ti-info-circle"></i>
                    Data 2026–2027 sesuai SKB 3 Menteri (Setneg). Tahun 2028–2030 masih proyeksi; tanggal keagamaan dapat bergeser saat SKB resmi terbit, jadi keterangannya tetap bisa diubah.
                </p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h3>Daftar Hari Libur</h3>
            <button type="button" class="btn btn-primary" id="btnTambahLibur"><i class="ti ti-plus"></i> Tambah Hari Libur</button>
        </div>

        <div class="table-wrap">
            <table id="libur-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($libur as $item)
                        <tr data-id="{{ $item->id_libur }}" data-tanggal="{{ $item->tanggal->format('Y-m-d') }}">
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                            <td><strong>{{ $item->keterangan }}</strong></td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="btn btn-sm btn-edit"
                                        data-id="{{ $item->id_libur }}"
                                        data-tanggal="{{ $item->tanggal->format('Y-m-d') }}"
                                        data-keterangan="{{ $item->keterangan }}">
                                        <i class="ti ti-edit"></i> Ubah
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger btn-delete"
                                        data-id="{{ $item->id_libur }}" data-nama="{{ $item->keterangan }}">
                                        <i class="ti ti-trash"></i> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada hari libur. Klik tanggal merah di kalender di atas untuk mulai menambahkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal-backdrop" id="liburModal" hidden>
        <div class="modal-card" style="max-width:600px;">
            <div class="modal-head">
                <h3 id="modalTitle">Tambah Hari Libur</h3>
                <button type="button" class="modal-close" id="btnTutupModal" aria-label="Tutup">&times;</button>
            </div>
            <div class="alert alert-error" id="modalErrors" hidden></div>
            <form id="liburForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="field-group">
                        <label for="f_pilih_merah">Pilih dari tanggal merah <small>(opsional, otomatis mengisi tanggal &amp; keterangan)</small></label>
                        <select id="f_pilih_merah">
                            <option value="">-- Pilih tanggal merah atau isi manual --</option>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="f_tanggal">Tanggal <span class="req">*</span></label>
                        <input type="date" id="f_tanggal" name="tanggal" required>
                    </div>
                    <div class="field-group">
                        <label for="f_keterangan">Keterangan <span class="req">*</span></label>
                        <input type="text" id="f_keterangan" name="keterangan" required maxlength="100" placeholder="Contoh: Libur Nasional / Cuti Bersama">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="modalSubmit"><i class="ti ti-device-floppy"></i> Simpan</button>
                    <button type="button" class="btn btn-secondary" id="btnBatalModal">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .kalender-card { margin-bottom: 22px; }
        .kal-sub { margin: 5px 0 0; font-size: 13px; color: #3b5bb0; }
        .tahun-tabs { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
        .tahun-tab { padding: 7px 16px; border-radius: 999px; border: 1.5px solid #c7d2fe; background: #fff; color: #0b2a6b; font: 700 13px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; }
        .tahun-tab:hover { background: #e3ecff; }
        .tahun-tab.active { background: #0b2a6b; border-color: #0b2a6b; color: #fff; box-shadow: 0 5px 12px rgba(11,42,107,.2); }
        .status-katalog { margin-left: auto; font-size: 12px; font-weight: 700; color: #047857; background: #d1fae5; padding: 6px 12px; border-radius: 999px; }
        .status-katalog.proyeksi { color: #9a3412; background: #ffedd5; }
        .kal-layout { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); gap: 20px; }
        .kal-grid-wrap { background: #f6f9ff; border: 1px solid #e3ecff; border-radius: 14px; padding: 14px; }
        .kal-nav { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .kal-nav strong { font-size: 16px; color: #1d438f; }
        .kal-nav-btn { width: 32px; height: 32px; border-radius: 50%; border: 1px solid #c7d2fe; background: #fff; color: #0b2a6b; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; }
        .kal-nav-btn:hover { background: #e3ecff; }
        .kal-weekdays, .kal-days { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 5px; }
        .kal-weekdays span { text-align: center; font-size: 11px; font-weight: 800; color: #3b5bb0; padding-bottom: 5px; }
        .kal-hari { position: relative; min-height: 56px; border: 1px solid #e3ecff; border-radius: 9px; background: #fff; padding: 5px 4px; text-align: left; cursor: pointer; display: flex; flex-direction: column; gap: 2px; font: inherit; color: #0b2a6b; transition: transform .12s ease, box-shadow .12s ease; }
        .kal-hari:hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(11,42,107,.12); }
        .kal-hari .tgl { font-size: 13px; font-weight: 800; line-height: 1; }
        .kal-hari .nama { font-size: 9px; font-weight: 700; line-height: 1.2; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .kal-hari.kosong { background: transparent; border-color: transparent; cursor: default; box-shadow: none; }
        .kal-hari.merah { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }
        .kal-hari.cuti { background: #ffedd5; border-color: #fdba74; color: #9a3412; }
        .kal-hari.tersimpan { box-shadow: inset 0 0 0 2px #10b981; }
        .kal-hari .cek { position: absolute; top: 4px; right: 4px; font-size: 12px; color: #059669; }
        .kal-legend { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 12px; font-size: 11px; font-weight: 600; color: #3b5bb0; }
        .kal-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .dot { width: 11px; height: 11px; border-radius: 3px; display: inline-block; }
        .dot-nasional { background: #fca5a5; border: 1px solid #dc2626; }
        .dot-cuti { background: #fdba74; border: 1px solid #ea580c; }
        .dot-tersimpan { background: #10b981; border: 1px solid #059669; }
        .kal-list-wrap h4 { margin: 0 0 12px; font-size: 15px; color: #1d438f; }
        .kal-list { display: flex; flex-direction: column; gap: 7px; max-height: 340px; overflow: auto; padding-right: 4px; }
        .kal-item { display: flex; align-items: center; gap: 10px; width: 100%; padding: 9px 11px; border: 1px solid #e3ecff; border-radius: 10px; background: #fff; text-align: left; cursor: pointer; font: inherit; color: #0b2a6b; }
        .kal-item:hover { background: #f4f8ff; border-color: #93c5fd; }
        .kal-item .tgl-badge { flex: 0 0 42px; text-align: center; padding: 5px 0; border-radius: 8px; font-size: 12px; font-weight: 800; }
        .kal-item.nasional .tgl-badge { background: #fee2e2; color: #b91c1c; }
        .kal-item.cuti .tgl-badge { background: #ffedd5; color: #9a3412; }
        .kal-item .info { flex: 1; min-width: 0; }
        .kal-item .judul { display: block; font-size: 12px; font-weight: 700; line-height: 1.35; }
        .kal-item .meta { display: flex; gap: 6px; margin-top: 3px; flex-wrap: wrap; }
        .chip { font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 999px; }
        .chip-resmi { background: #d1fae5; color: #047857; }
        .chip-proyeksi { background: #fef3c7; color: #92400e; }
        .chip-simpan { background: #dbeafe; color: #1d4ed8; }
        .kal-item .aksi { font-size: 11px; font-weight: 800; color: #1d438f; white-space: nowrap; }
        .kal-catatan { margin: 12px 0 0; font-size: 11px; line-height: 1.5; color: #3b5bb0; display: flex; gap: 6px; }
        .kal-catatan i { flex: 0 0 auto; margin-top: 2px; }
        .kal-kosong { font-size: 13px; color: #3b5bb0; padding: 18px; text-align: center; background: #f6f9ff; border-radius: 10px; }
        @media (max-width: 900px) { .kal-layout { grid-template-columns: 1fr; } }
        @media (max-width: 500px) { .kal-hari { min-height: 46px; } .kal-hari .nama { display: none; } }
    </style>

    <script>
        (function () {
            const baseUrl = '{{ url('hari-libur') }}';
            const csrf = '{{ csrf_token() }}';
            const katalog = @json($kalenderLibur);
            const tahunTersedia = @json($tahunTersedia);
            const modal = document.getElementById('liburModal');
            const form = document.getElementById('liburForm');
            const title = document.getElementById('modalTitle');
            const methodInput = document.getElementById('formMethod');
            const submitBtn = document.getElementById('modalSubmit');
            const errorsBox = document.getElementById('modalErrors');
            const tbody = document.querySelector('#libur-table tbody');
            const pilihMerah = document.getElementById('f_pilih_merah');
            const tanggalInput = document.getElementById('f_tanggal');
            const keteranganInput = document.getElementById('f_keterangan');
            const namaBulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            let editId = null;
            let tahunAktif = tahunTersedia[0];
            let bulanAktif = 1;

            function tersimpanSet() {
                return new Set(Array.from(tbody.querySelectorAll('tr[data-tanggal]')).map(function (r) { return r.dataset.tanggal; }));
            }

            function shortLabel(keterangan) {
                return keterangan.replace(/^Cuti Bersama\s+/, 'CB: ').replace(/\s+\d{4} H(ijriah)?/i, '').replace(/\s+Kongzili/, '').replace(/\s+BE$/, '');
            }

            function isiPilihanMerah() {
                const tersimpan = tersimpanSet();
                let html = '<option value="">-- Pilih tanggal merah atau isi manual --</option>';
                katalog.forEach(function (item) {
                    const parts = item.tanggal.split('-');
                    const label = parts[2] + '/' + parts[1] + '/' + parts[0] + ' — ' + item.keterangan
                        + (tersimpan.has(item.tanggal) ? ' [✓ tersimpan]' : '')
                        + (item.status === 'proyeksi' ? ' (proyeksi)' : '');
                    html += '<option value="' + item.tanggal + '">' + label.replace(/"/g, '&quot;') + '</option>';
                });
                pilihMerah.innerHTML = html;
            }

            function renderKalender() {
                const tersimpan = tersimpanSet();
                const label = namaBulan[bulanAktif - 1] + ' ' + tahunAktif;
                document.getElementById('kalLabel').textContent = label;
                document.getElementById('listBulanLabel').textContent = label;
                document.getElementById('tahunSimpanSemua').textContent = tahunAktif;
                const statusEl = document.getElementById('statusKatalog');
                statusEl.textContent = tahunAktif <= 2027 ? 'SKB 3 Menteri resmi' : 'Proyeksi (SKB belum terbit)';
                statusEl.className = 'status-katalog' + (tahunAktif <= 2027 ? '' : ' proyeksi');

                const bulanIni = katalog.filter(function (i) { return i.tahun === tahunAktif && Number(i.tanggal.slice(5, 7)) === bulanAktif; });
                const peta = {};
                bulanIni.forEach(function (i) { peta[Number(i.tanggal.slice(8, 10))] = i; });

                const hariPertama = new Date(tahunAktif, bulanAktif - 1, 1).getDay();
                const jumlahHari = new Date(tahunAktif, bulanAktif, 0).getDate();
                let cells = '';
                for (let b = 0; b < hariPertama; b++) cells += '<div class="kal-hari kosong"></div>';
                for (let d = 1; d <= jumlahHari; d++) {
                    const iso = tahunAktif + '-' + String(bulanAktif).padStart(2, '0') + '-' + String(d).padStart(2, '0');
                    const item = peta[d];
                    const kelas = 'kal-hari' + (item ? (item.jenis === 'cuti' ? ' cuti' : ' merah') : '') + (tersimpan.has(iso) ? ' tersimpan' : '');
                    const judul = item ? item.keterangan + (tersimpan.has(iso) ? ' (sudah tersimpan — klik untuk ubah)' : ' (klik untuk tambah)') : 'Klik untuk tambah libur manual';
                    cells += '<button type="button" class="' + kelas + '" data-tanggal="' + iso + '" title="' + judul.replace(/"/g, '&quot;') + '">'
                        + '<span class="tgl">' + d + '</span>'
                        + (item ? '<span class="nama">' + shortLabel(item.keterangan).replace(/</g, '&lt;') + '</span>' : '')
                        + (tersimpan.has(iso) ? '<i class="ti ti-circle-check cek"></i>' : '')
                        + '</button>';
                }
                document.getElementById('kalDays').innerHTML = cells;

                const listEl = document.getElementById('kalList');
                if (!bulanIni.length) {
                    listEl.innerHTML = '<div class="kal-kosong">Tidak ada tanggal merah di bulan ini.</div>';
                } else {
                    listEl.innerHTML = bulanIni.map(function (item) {
                        const hari = Number(item.tanggal.slice(8, 10));
                        const sudah = tersimpan.has(item.tanggal);
                        return '<button type="button" class="kal-item ' + item.jenis + '" data-tanggal="' + item.tanggal + '">'
                            + '<span class="tgl-badge">' + hari + '</span>'
                            + '<span class="info"><span class="judul">' + item.keterangan.replace(/</g, '&lt;') + '</span>'
                            + '<span class="meta"><span class="chip ' + (item.status === 'resmi' ? 'chip-resmi' : 'chip-proyeksi') + '">' + (item.status === 'resmi' ? 'Resmi' : 'Proyeksi') + '</span>'
                            + (sudah ? '<span class="chip chip-simpan">✓ Tersimpan</span>' : '') + '</span></span>'
                            + '<span class="aksi">' + (sudah ? 'Ubah ›' : 'Tambah ›') + '</span></button>';
                    }).join('');
                }
                isiPilihanMerah();
            }

            function openModal(mode, btn) {
                errorsBox.hidden = true; errorsBox.innerHTML = ''; form.reset();
                if (mode === 'edit') {
                    editId = btn.dataset.id;
                    title.textContent = 'Ubah Hari Libur';
                    tanggalInput.value = btn.dataset.tanggal || '';
                    keteranganInput.value = btn.dataset.keterangan || '';
                    pilihMerah.value = tanggalInput.value;
                    form.action = baseUrl + '/' + editId;
                    methodInput.value = 'PUT';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan Perubahan';
                } else {
                    editId = null;
                    title.textContent = 'Tambah Hari Libur';
                    if (btn && btn.dataset.tanggal) tanggalInput.value = btn.dataset.tanggal;
                    if (btn && btn.dataset.keterangan) keteranganInput.value = btn.dataset.keterangan;
                    pilihMerah.value = tanggalInput.value;
                    form.action = baseUrl;
                    methodInput.value = 'POST';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan';
                }
                modal.hidden = false;
                (btn && btn.dataset.keterangan ? keteranganInput : tanggalInput).focus();
            }

            function closeModal() { modal.hidden = true; editId = null; errorsBox.hidden = true; errorsBox.innerHTML = ''; }
            function showErrors(errors) { errorsBox.innerHTML = '<span class="alert-icon"><i class="ti ti-alert-circle"></i></span><div><strong>Periksa kembali:</strong><ul>' + Object.values(errors || {}).flat().map(function (e) { return '<li>' + e + '</li>'; }).join('') + '</ul></div>'; errorsBox.hidden = false; }
            function toast(message, type) {
                const el = document.getElementById('liburToast');
                const ok = type !== 'error';
                el.className = 'toast toast-' + (ok ? 'success' : 'error');
                el.innerHTML = '<span class="toast-icon"><i class="ti ' + (ok ? 'ti-circle-check' : 'ti-alert-circle') + '"></i></span><span class="toast-msg"></span>';
                el.querySelector('.toast-msg').textContent = message;
                el.hidden = false; clearTimeout(el._t);
                el._t = setTimeout(function () { el.hidden = true; }, 3400);
            }
            async function refreshTable() {
                const res = await fetch(baseUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.querySelector('#libur-table tbody');
                if (fresh) tbody.innerHTML = fresh.innerHTML;
                renderKalender();
            }

            function klikTanggal(tanggal) {
                const item = katalog.find(function (i) { return i.tanggal === tanggal; });
                const row = Array.from(tbody.querySelectorAll('tr[data-tanggal]')).find(function (r) { return r.dataset.tanggal === tanggal; });
                if (row) {
                    openModal('edit', row.querySelector('.btn-edit'));
                } else {
                    openModal('create', item ? { dataset: { tanggal: item.tanggal, keterangan: item.keterangan } } : { dataset: { tanggal: tanggal } });
                }
            }

            pilihMerah.addEventListener('change', function () {
                const item = katalog.find(function (i) { return i.tanggal === pilihMerah.value; });
                if (item) { tanggalInput.value = item.tanggal; keteranganInput.value = item.keterangan; }
            });

            document.getElementById('tahunTabs').addEventListener('click', function (e) {
                const tab = e.target.closest('.tahun-tab');
                if (!tab) return;
                tahunAktif = Number(tab.dataset.tahun);
                bulanAktif = 1;
                document.querySelectorAll('.tahun-tab').forEach(function (t) { t.classList.toggle('active', t === tab); });
                renderKalender();
            });
            document.getElementById('btnBulanPrev').addEventListener('click', function () {
                if (bulanAktif === 1 && tahunAktif <= tahunTersedia[0]) return;
                bulanAktif--; if (bulanAktif < 1) { bulanAktif = 12; tahunAktif--; }
                renderKalender();
            });
            document.getElementById('btnBulanNext').addEventListener('click', function () {
                if (bulanAktif === 12 && tahunAktif >= tahunTersedia[tahunTersedia.length - 1]) return;
                bulanAktif++; if (bulanAktif > 12) { bulanAktif = 1; tahunAktif++; }
                renderKalender();
            });
            document.getElementById('kalDays').addEventListener('click', function (e) {
                const cell = e.target.closest('.kal-hari[data-tanggal]');
                if (cell) klikTanggal(cell.dataset.tanggal);
            });
            document.getElementById('kalList').addEventListener('click', function (e) {
                const item = e.target.closest('.kal-item[data-tanggal]');
                if (item) klikTanggal(item.dataset.tanggal);
            });

            document.getElementById('btnSimpanSemua').addEventListener('click', function () {
                const tahun = tahunAktif;
                const belum = katalog.filter(function (i) { return i.tahun === tahun && !tersimpanSet().has(i.tanggal); }).length;
                konfirmasi('Simpan ' + belum + ' tanggal merah tahun ' + tahun + ' yang belum tercatat ke daftar hari libur?', { ya: 'Ya, simpan semua' }).then(function (ok) {
                    if (!ok) return;
                    const payload = new FormData();
                    payload.set('tahun', tahun);
                    fetch(baseUrl + '/simpan-semua', { method: 'POST', body: payload, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                    .then(async function (res) { const data = await res.json().catch(function () { return null; }); if (!res.ok || !data || !data.success) { toast((data && data.message) || 'Gagal menyimpan tanggal merah.', 'error'); return; } toast(data.message); refreshTable(); })
                    .catch(function () { toast('Gagal menyimpan tanggal merah.', 'error'); });
                });
            });

            document.getElementById('btnSimpanSemuaTahun').addEventListener('click', function () {
                const belum = katalog.filter(function (i) { return !tersimpanSet().has(i.tanggal); }).length;
                konfirmasi('Simpan ' + belum + ' tanggal merah tahun ' + tahunTersedia[0] + '–' + tahunTersedia[tahunTersedia.length - 1] + ' yang belum tercatat ke daftar hari libur?', { ya: 'Ya, simpan semua tahun' }).then(function (ok) {
                    if (!ok) return;
                    fetch(baseUrl + '/simpan-semua-tahun', { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                    .then(async function (res) { const data = await res.json().catch(function () { return null; }); if (!res.ok || !data || !data.success) { toast((data && data.message) || 'Gagal menyimpan tanggal merah.', 'error'); return; } toast(data.message); refreshTable(); })
                    .catch(function () { toast('Gagal menyimpan tanggal merah.', 'error'); });
                });
            });

            document.getElementById('btnTambahLibur').addEventListener('click', function () { openModal('create'); });
            document.getElementById('btnTutupModal').addEventListener('click', closeModal);
            document.getElementById('btnBatalModal').addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

            tbody.addEventListener('click', function (e) {
                const editBtn = e.target.closest('.btn-edit');
                if (editBtn) { openModal('edit', editBtn); return; }
                const delBtn = e.target.closest('.btn-delete');
                if (delBtn) {
                    konfirmasi('Hapus hari libur "' + delBtn.dataset.nama + '"?', { ya: 'Ya, hapus' }).then(function (ok) {
                        if (!ok) return;
                        fetch(baseUrl + '/' + delBtn.dataset.id, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                        .then(function (r) { if (!r.ok || !r.data.success) { toast(r.data.message || 'Gagal menghapus.', 'error'); return; } toast(r.data.message); refreshTable(); })
                        .catch(function () { toast('Gagal menghapus hari libur.', 'error'); });
                    });
                }
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault(); errorsBox.hidden = true; errorsBox.innerHTML = '';
                const payload = new FormData(form); payload.set('_method', methodInput.value);
                fetch(form.action, { method: 'POST', body: payload, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                .then(async function (res) { const data = await res.json().catch(function () { return null; }); if (!res.ok) { if (data && data.errors) showErrors(data.errors); else toast((data && data.message) || 'Gagal menyimpan.', 'error'); return; } closeModal(); toast(data.message); refreshTable(); })
                .catch(function () { toast('Gagal menyimpan hari libur.', 'error'); });
            });

            renderKalender();
        })();
    </script>
@endsection
