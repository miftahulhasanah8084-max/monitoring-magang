@extends('layouts.app')

@section('title', 'Pemantauan Magang')
@section('judul', 'Pemantauan Magang')
@section('subjudul', 'Cek absen, izin/sakit, jurnal, dan rekap seluruh peserta magang')

@section('isi')
    <style>
        .p-filter { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; }
        .p-filter select, .p-filter input[type="text"] { padding: 9px 12px; border: 1.5px solid #c7d2fe; border-radius: 10px; background: #fff; color: #0b2a6b; font: 600 13.5px 'Plus Jakarta Sans', Arial, sans-serif; }
        .p-filter input[type="text"] { min-width: 230px; }
        .p-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
        .p-tab { padding: 9px 16px; border-radius: 999px; border: 1.5px solid #c7d2fe; background: #fff; color: #0b2a6b; font: 700 13px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; }
        .p-tab:hover { background: #e3ecff; }
        .p-tab.active { background: #0b2a6b; border-color: #0b2a6b; color: #fff; box-shadow: 0 5px 12px rgba(11,42,107,.2); }
        .pane[hidden] { display: none !important; }
        .p-card h3 { margin: 0 0 4px; font-size: 18px; font-weight: 800; color: #0b2a6b; }
        .p-card .p-sub { margin: 0 0 16px; font-size: 13px; color: #64748b; }
        .badge-status { display: inline-block; padding: 5px 11px; border-radius: 20px; font-size: 12px; font-weight: 700; white-space: nowrap; }
        .b-hadir, .b-setuju { background: #d1fae5; color: #047857; }
        .b-izin { background: #dbeafe; color: #1d4ed8; }
        .b-sakit { background: #fef3c7; color: #b45309; }
        .b-tk, .b-tolak { background: #fee2e2; color: #b91c1c; }
        .b-belum, .b-menunggu { background: #e0e7ff; color: #4338ca; }
        .p-aksi { display: flex; gap: 6px; flex-wrap: wrap; }
        .btn-mini { padding: 6px 10px; border: 0; border-radius: 8px; font: 700 12px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .btn-lihat { background: #e3ecff; color: #0b2a6b; }
        .btn-lihat:hover { background: #cddcfb; }
        .btn-setuju { background: #d1fae5; color: #047857; }
        .btn-setuju:hover { background: #a7f3d0; }
        .btn-tolak { background: #fee2e2; color: #b91c1c; }
        .btn-tolak:hover { background: #fecaca; }
        .teks-keg { max-width: 340px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; font-size: 13px; line-height: 1.45; }
        .p-modal { position: fixed; inset: 0; z-index: 1150; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(11,42,107,.45); backdrop-filter: blur(3px); }
        .p-modal.show { display: flex; }
        .p-modal .modal-card { width: 100%; max-width: 740px; }
        .p-modal#modalCatatan .modal-card { max-width: 520px; }
        .foto-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .foto-slot { border: 1px solid #e8edf7; border-radius: 12px; overflow: hidden; background: #fafcff; }
        .foto-slot .lbl { padding: 9px 12px; font-size: 12.5px; font-weight: 700; color: #3b5bb0; background: #f3f7ff; }
        .foto-slot img { width: 100%; display: block; aspect-ratio: 4 / 3; object-fit: cover; }
        .foto-slot .tidak-ada { padding: 36px 12px; text-align: center; color: #94a3b8; font-size: 13px; }
        .catatan-box { width: 100%; padding: 11px 13px; border: 1.5px solid #c7d2fe; border-radius: 10px; font: 14px 'Plus Jakarta Sans', Arial, sans-serif; color: #0b2a6b; resize: vertical; }
        @media (max-width: 620px) { .foto-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="page-head">
        <div>
            <h2>Pemantauan Magang</h2>
            <p>Lihat seluruh peserta magang: absen &amp; foto, izin/sakit, jurnal, dan rekap kehadiran</p>
        </div>
    </div>

    <form method="GET" action="{{ route('pemantauan.index') }}" class="p-filter" id="formFilter">
        <input type="hidden" name="tab" id="filterTab" value="{{ $tab }}">
        <select name="bulan" onchange="this.form.submit()" aria-label="Bulan">
            @foreach ($opsiBulan as $o)
                <option value="{{ $o['nilai'] }}" {{ $o['nilai'] === $bulan->format('Y-m') ? 'selected' : '' }}>{{ $o['label'] }}</option>
            @endforeach
        </select>
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau NIS siswa...">
        <button type="submit" class="btn btn-primary"><i class="ti ti-search"></i> Cari</button>
        @if ($q !== '')
            <a href="{{ route('pemantauan.index', ['tab' => $tab, 'bulan' => $bulan->format('Y-m')]) }}" class="btn btn-secondary">Reset</a>
        @endif
    </form>

    <div class="p-tabs" id="pTabs">
        <button type="button" class="p-tab" data-tab="absen"><i class="ti ti-camera"></i> Absen &amp; Foto</button>
        <button type="button" class="p-tab" data-tab="izin"><i class="ti ti-file-description"></i> Izin / Sakit</button>
        <button type="button" class="p-tab" data-tab="jurnal"><i class="ti ti-notebook"></i> Jurnal Siswa</button>
        <button type="button" class="p-tab" data-tab="rekap"><i class="ti ti-chart-bar"></i> Rekap Kehadiran</button>
    </div>

    <div class="card p-card pane" id="pane-absen">
        <h3><i class="ti ti-camera" style="color:#1d438f;"></i> Absen &amp; Foto Siswa</h3>
        <p class="p-sub">Semua siswa — bulan {{ $bulanLabel }}</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width:100px;">Tanggal</th>
                        <th>Siswa</th>
                        <th>Instansi</th>
                        <th style="width:78px;">Masuk</th>
                        <th style="width:78px;">Pulang</th>
                        <th style="width:120px;">Status</th>
                        <th style="width:90px;">Foto</th>
                    </tr>
                </thead>
                <tbody id="tbodyAbsen"></tbody>
            </table>
        </div>
    </div>

    <div class="card p-card pane" id="pane-izin">
        <h3><i class="ti ti-file-description" style="color:#1d438f;"></i> Pengajuan Izin / Sakit</h3>
        <p class="p-sub">Semua pengajuan siswa — setujui atau tolak yang masih menunggu</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width:100px;">Tanggal</th>
                        <th style="width:170px;">Siswa</th>
                        <th style="width:80px;">Alasan</th>
                        <th>Keterangan</th>
                        <th style="width:110px;">Status</th>
                        <th style="width:160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyIzin"></tbody>
            </table>
        </div>
    </div>

    <div class="card p-card pane" id="pane-jurnal">
        <h3><i class="ti ti-notebook" style="color:#1d438f;"></i> Jurnal Siswa</h3>
        <p class="p-sub">Lihat kegiatan dan foto yang diunggah siswa, lalu beri catatan — {{ $bulanLabel }}</p>
        @include('partials.jurnal-pemantauan', [
            'dataJurnal' => $jurnal,
            'bulan' => $bulan,
            'routeIndex' => route('pemantauan.index', ['tab' => 'jurnal', 'q' => $q]),
            'routeCatatan' => route('pemantauan.jurnal.catatan', ['jurnal' => '__ID__']),
        ])
    </div>

    <div class="card p-card pane" id="pane-rekap">
        <h3><i class="ti ti-chart-bar" style="color:#1d438f;"></i> Rekap Kehadiran per Siswa</h3>
        <p class="p-sub">Ringkasan {{ $bulanLabel }} untuk seluruh peserta magang</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Instansi</th>
                        <th style="width:75px;">Hadir</th>
                        <th style="width:70px;">Izin</th>
                        <th style="width:75px;">Sakit</th>
                        <th style="width:95px;">Tanpa ket.</th>
                        <th style="width:70px;">Jurnal</th>
                        <th style="width:130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekap as $r)
                        <tr>
                            <td><strong>{{ $r['nama_siswa'] }}</strong><br><small style="color:#64748b;">{{ $r['nis'] }}</small></td>
                            <td>{{ $r['nama_instansi'] ?? '-' }}</td>
                            <td><span class="badge-status b-hadir">{{ $r['hadir'] }}</span></td>
                            <td><span class="badge-status b-izin">{{ $r['izin'] }}</span></td>
                            <td><span class="badge-status b-sakit">{{ $r['sakit'] }}</span></td>
                            <td><span class="badge-status b-tk">{{ $r['tanpa_ket'] }}</span></td>
                            <td><strong>{{ $r['jurnal'] }}</strong></td>
                            <td>
                                <a class="btn-mini btn-lihat" href="{{ route('pemantauan.index', ['tab' => 'absen', 'bulan' => $bulan->format('Y-m'), 'q' => $r['nama_siswa']]) }}"><i class="ti ti-eye"></i> Lihat absen</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">Belum ada siswa yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="p-modal" id="modalFoto" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judulFoto">
            <div class="modal-head">
                <div>
                    <h3 id="judulFoto">Foto Absen</h3>
                    <p id="subFoto"></p>
                </div>
                <button type="button" class="modal-close" id="btnTutupFoto" aria-label="Tutup"><i class="ti ti-x"></i></button>
            </div>
            <div class="foto-grid" id="isiFoto"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-primary" id="btnTutupFoto2">Tutup</button>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const routeUtama = '{{ route('pemantauan.index') }}';
            let dataAbsen = @json($absen);
            let dataIzin = @json($izin);
            let idFoto = null;

            function aman(text) {
                return String(text ?? '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }
            function buka(el) { el.classList.add('show'); el.setAttribute('aria-hidden', 'false'); }
            function tutup(el) { el.classList.remove('show'); el.setAttribute('aria-hidden', 'true'); }
            const modalFoto = document.getElementById('modalFoto');

            function switchTab(tab, updateUrl) {
                document.querySelectorAll('.p-tab').forEach(function (b) { b.classList.toggle('active', b.dataset.tab === tab); });
                document.querySelectorAll('.pane').forEach(function (p) { p.hidden = p.id !== 'pane-' + tab; });
                document.getElementById('filterTab').value = tab;
                if (updateUrl !== false) {
                    const u = new URL(window.location.href);
                    u.searchParams.set('tab', tab);
                    history.replaceState(null, '', u.toString());
                }
            }

            function renderAbsen() {
                const el = document.getElementById('tbodyAbsen');
                el.innerHTML = dataAbsen.length ? dataAbsen.map(function (b) {
                    return '<tr>' +
                        '<td><strong>' + aman(b.tanggal_label) + '</strong></td>' +
                        '<td><strong>' + aman(b.nama_siswa) + '</strong><br><small style="color:#64748b;">' + aman(b.nis) + '</small></td>' +
                        '<td>' + aman(b.nama_instansi || '-') + '</td>' +
                        '<td>' + aman(b.jam_masuk) + '</td>' +
                        '<td>' + aman(b.jam_pulang) + '</td>' +
                        '<td><span class="badge-status b-' + b.status_kelas + '">' + aman(b.status) + '</span></td>' +
                        '<td>' + ((b.foto_masuk || b.foto_pulang)
                            ? '<button type="button" class="btn-mini btn-lihat" data-aksi="foto" data-id="' + b.id_presensi + '"><i class="ti ti-photo"></i> Lihat</button>'
                            : '<span style="color:#94a3b8;font-size:12px;">-</span>') + '</td>' +
                        '</tr>';
                }).join('') : '<tr><td colspan="7" class="empty">Belum ada catatan absen pada bulan ini.</td></tr>';
            }

            function renderIzin() {
                const el = document.getElementById('tbodyIzin');
                el.innerHTML = dataIzin.length ? dataIzin.map(function (b) {
                    const aksi = b.status === 0
                        ? '<div class="p-aksi">' +
                            '<button type="button" class="btn-mini btn-setuju" data-aksi="setuju" data-id="' + b.id_presensi + '"><i class="ti ti-check"></i> Setujui</button>' +
                            '<button type="button" class="btn-mini btn-tolak" data-aksi="tolak" data-id="' + b.id_presensi + '"><i class="ti ti-x"></i> Tolak</button>' +
                          '</div>'
                        : '<span style="color:#94a3b8;font-size:12px;">Sudah diproses</span>';
                    const bukti = b.bukti
                        ? ' <a href="' + aman(b.bukti) + '" target="_blank" rel="noopener" style="color:#1d438f;font-weight:700;">[Bukti]</a>'
                        : '';
                    return '<tr>' +
                        '<td><strong>' + aman(b.tanggal_label) + '</strong></td>' +
                        '<td><strong>' + aman(b.nama_siswa) + '</strong><br><small style="color:#64748b;">' + aman(b.nis) + '</small></td>' +
                        '<td>' + aman(b.alasan_label) + '</td>' +
                        '<td>' + aman(b.keterangan || '-') + bukti + '</td>' +
                        '<td><span class="badge-status b-' + b.status_kelas + '">' + aman(b.status_label) + '</span></td>' +
                        '<td>' + aksi + '</td>' +
                        '</tr>';
                }).join('') : '<tr><td colspan="6" class="empty">Belum ada pengajuan izin atau sakit.</td></tr>';
            }

            function bukaFoto(b) {
                document.getElementById('judulFoto').textContent = 'Foto Absen — ' + b.nama_siswa;
                document.getElementById('subFoto').textContent = b.tanggal_label + ' · ' + (b.nama_instansi || '-');
                function slot(label, url) {
                    return '<div class="foto-slot"><div class="lbl">' + label + '</div>' +
                        (url ? '<a href="' + aman(url) + '" target="_blank" rel="noopener"><img src="' + aman(url) + '" alt="' + label + '"></a>'
                            : '<div class="tidak-ada">Tidak ada foto</div>') + '</div>';
                }
                document.getElementById('isiFoto').innerHTML = slot('Foto Datang', b.foto_masuk) + slot('Foto Pulang', b.foto_pulang);
                buka(modalFoto);
            }

            document.getElementById('pTabs').addEventListener('click', function (e) {
                const btn = e.target.closest('.p-tab');
                if (btn) switchTab(btn.dataset.tab);
            });
            document.getElementById('btnTutupFoto').addEventListener('click', function () { tutup(modalFoto); });
            document.getElementById('btnTutupFoto2').addEventListener('click', function () { tutup(modalFoto); });
            modalFoto.addEventListener('click', function (e) { if (e.target === modalFoto) tutup(modalFoto); });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modalFoto.classList.contains('show')) tutup(modalFoto);
            });

            document.getElementById('tbodyAbsen').addEventListener('click', function (e) {
                const btn = e.target.closest('[data-aksi="foto"]');
                if (!btn) return;
                idFoto = Number(btn.dataset.id);
                const b = dataAbsen.find(function (x) { return x.id_presensi === idFoto; });
                if (b) bukaFoto(b);
            });

            document.getElementById('tbodyIzin').addEventListener('click', async function (e) {
                const btn = e.target.closest('[data-aksi]');
                if (!btn) return;
                const id = Number(btn.dataset.id);
                const status = btn.dataset.aksi === 'setuju' ? 1 : 2;
                const b = dataIzin.find(function (x) { return x.id_presensi === id; });
                if (!b) return;
                const yakin = await window.konfirmasi(
                    (status === 1 ? 'Setujui' : 'Tolak') + ' pengajuan ' + b.alasan_label.toLowerCase() + ' ' + b.nama_siswa + ' tanggal ' + b.tanggal_label + '?',
                    { ya: status === 1 ? 'Ya, setujui' : 'Ya, tolak' }
                );
                if (!yakin) return;
                btn.disabled = true;
                try {
                    const res = await fetch(routeUtama + '/izin/' + id, {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' },
                        body: JSON.stringify({ status: status }),
                    });
                    const data = await res.json().catch(function () { return null; });
                    if (!res.ok || !data || !data.success) {
                        window.notifikasi((data && data.message) || 'Gagal memproses pengajuan.', 'error');
                        return;
                    }
                    b.status = data.status;
                    b.status_label = data.status_label;
                    b.status_kelas = data.status_kelas;
                    renderIzin();
                    window.notifikasi(data.message);
                } catch (err) {
                    window.notifikasi('Koneksi bermasalah.', 'error');
                } finally {
                    btn.disabled = false;
                }
            });

            renderAbsen();
            renderIzin();
            switchTab(@json($tab), false);
        })();
    </script>
@endpush
