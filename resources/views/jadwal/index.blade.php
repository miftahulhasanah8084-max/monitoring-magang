@extends('layouts.app')

@section('title', 'Data Jadwal')
@section('judul', 'Data Jadwal')
@section('subjudul', 'Kelola jadwal masuk dan pulang per group dan hari')

@section('isi')
    @if (session('success'))
        <div class="alert alert-success"><span class="alert-icon"><i class="ti ti-circle-check"></i></span><span>{{ session('success') }}</span></div>
    @endif
    @if (session('error'))
        <div class="alert alert-error"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span>{{ session('error') }}</span></div>
    @endif

    <div id="jadwalToast" class="toast" hidden></div>

    <div class="card">
        <div class="card-head">
            <h3>Daftar Jadwal</h3>
            <button type="button" class="btn btn-primary" id="btnTambahJadwal"><i class="ti ti-plus"></i> Tambah Jadwal</button>
        </div>

        <div class="filter-bar">
            <div class="filter-field filter-search">
                <label for="filterQ"><i class="ti ti-search"></i> Cari nama jadwal / group</label>
                <input type="search" id="filterQ" value="{{ $filters['q'] }}" placeholder="Ketik nama jadwal atau group...">
            </div>
            <div class="filter-field">
                <label for="filterGroup">Group Jadwal</label>
                <select id="filterGroup">
                    <option value="">Semua group</option>
                    @foreach ($groups as $g)
                        <option value="{{ $g->id_group }}" @selected($filters['id_group'] == $g->id_group)>{{ $g->nama_group }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label for="filterHari">Hari</label>
                <select id="filterHari">
                    <option value="">Semua hari</option>
                    @foreach ($hariList as $val => $label)
                        <option value="{{ $val }}" @selected($filters['hari'] == $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" class="btn btn-secondary" id="btnResetFilter"><i class="ti ti-refresh"></i> Reset</button>
            <span class="filter-info" id="filterInfo">{{ $jadwal->count() }} data</span>
        </div>

        <div class="table-wrap">
            <table id="jadwal-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Group</th>
                        <th>Nama Jadwal</th>
                        <th>Hari</th>
                        <th>Jam Masuk</th>
                        <th>Jam Pulang</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jadwal as $item)
                        <tr data-id="{{ $item->id_jadwal }}">
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->groupJadwal?->nama_group ?? '-' }}</td>
                            <td><strong>{{ $item->nama_jadwal }}</strong></td>
                            <td>{{ \App\Models\Jadwal::namaHari((int) $item->hari) }}</td>
                            <td>{{ substr($item->jam_masuk, 0, 5) }}</td>
                            <td>{{ substr($item->jam_pulang, 0, 5) }}</td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="btn btn-sm btn-edit"
                                        data-id="{{ $item->id_jadwal }}"
                                        data-group="{{ $item->id_group }}"
                                        data-nama="{{ $item->nama_jadwal }}"
                                        data-hari="{{ $item->hari }}"
                                        data-masuk="{{ substr($item->jam_masuk, 0, 5) }}"
                                        data-pulang="{{ substr($item->jam_pulang, 0, 5) }}">
                                        <i class="ti ti-edit"></i> Ubah
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger btn-delete"
                                        data-id="{{ $item->id_jadwal }}" data-nama="{{ $item->nama_jadwal }}">
                                        <i class="ti ti-trash"></i> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Belum ada data jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal-backdrop" id="jadwalModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3 id="modalTitle">Tambah Jadwal</h3>
                <button type="button" class="modal-close" id="btnTutupModal" aria-label="Tutup">&times;</button>
            </div>
            <div class="alert alert-error" id="modalErrors" hidden></div>
            <form id="jadwalForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <div class="form-grid">
                    <div class="field-group">
                        <label for="f_group">Group Jadwal <span class="req">*</span></label>
                        <select id="f_group" name="id_group" required>
                            <option value="">-- Pilih group --</option>
                            @foreach ($groups as $g)
                                <option value="{{ $g->id_group }}">{{ $g->nama_group }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="f_nama">Nama Jadwal <span class="req">*</span></label>
                        <input type="text" id="f_nama" name="nama_jadwal" required maxlength="50" placeholder="Contoh: Senin normal">
                    </div>
                    <div class="field-group">
                        <label for="f_hari">Hari <span class="req">*</span></label>
                        <select id="f_hari" name="hari" required>
                            <option value="">-- Pilih hari --</option>
                            @foreach ($hariList as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field-group">
                        <label>&nbsp;</label>
                        <small style="color:#3b5bb0;">Satu group hanya boleh punya satu jadwal per hari.</small>
                    </div>
                    <div class="field-group">
                        <label for="f_masuk">Jam Masuk <span class="req">*</span></label>
                        <input type="time" id="f_masuk" name="jam_masuk" required>
                    </div>
                    <div class="field-group">
                        <label for="f_pulang">Jam Pulang <span class="req">*</span></label>
                        <input type="time" id="f_pulang" name="jam_pulang" required>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="modalSubmit"><i class="ti ti-device-floppy"></i> Simpan</button>
                    <button type="button" class="btn btn-secondary" id="btnBatalModal">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const baseUrl = '{{ url('jadwal') }}';
            const csrf = '{{ csrf_token() }}';
            const modal = document.getElementById('jadwalModal');
            const form = document.getElementById('jadwalForm');
            const title = document.getElementById('modalTitle');
            const methodInput = document.getElementById('formMethod');
            const submitBtn = document.getElementById('modalSubmit');
            const errorsBox = document.getElementById('modalErrors');
            const tbody = document.querySelector('#jadwal-table tbody');
            let editId = null;

            function setField(id, value) { document.getElementById(id).value = value ?? ''; }
            function openModal(mode, btn) {
                errorsBox.hidden = true; errorsBox.innerHTML = ''; form.reset();
                if (mode === 'edit') {
                    editId = btn.dataset.id;
                    title.textContent = 'Ubah Jadwal';
                    setField('f_group', btn.dataset.group);
                    setField('f_nama', btn.dataset.nama);
                    setField('f_hari', btn.dataset.hari);
                    setField('f_masuk', btn.dataset.masuk);
                    setField('f_pulang', btn.dataset.pulang);
                    form.action = baseUrl + '/' + editId;
                    methodInput.value = 'PUT';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan Perubahan';
                } else {
                    editId = null;
                    title.textContent = 'Tambah Jadwal';
                    form.action = baseUrl;
                    methodInput.value = 'POST';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan';
                }
                modal.hidden = false;
                document.getElementById('f_group').focus();
            }
            function closeModal() { modal.hidden = true; editId = null; errorsBox.hidden = true; errorsBox.innerHTML = ''; }
            function showErrors(errors) { errorsBox.innerHTML = '<span class="alert-icon"><i class="ti ti-alert-circle"></i></span><div><strong>Periksa kembali:</strong><ul>' + Object.values(errors || {}).flat().map(function (e) { return '<li>' + e + '</li>'; }).join('') + '</ul></div>'; errorsBox.hidden = false; }
            function toast(message, type) {
                const el = document.getElementById('jadwalToast');
                const ok = type !== 'error';
                el.className = 'toast toast-' + (ok ? 'success' : 'error');
                el.innerHTML = '<span class="toast-icon"><i class="ti ' + (ok ? 'ti-circle-check' : 'ti-alert-circle') + '"></i></span><span class="toast-msg"></span>';
                el.querySelector('.toast-msg').textContent = message;
                el.hidden = false; clearTimeout(el._t);
                el._t = setTimeout(function () { el.hidden = true; }, 3200);
            }
            const filterQ = document.getElementById('filterQ');
            const filterGroup = document.getElementById('filterGroup');
            const filterHari = document.getElementById('filterHari');
            const filterInfo = document.getElementById('filterInfo');
            let filterTimer = null;

            function filterParams() {
                const p = new URLSearchParams();
                if (filterQ.value.trim()) p.set('q', filterQ.value.trim());
                if (filterGroup.value) p.set('id_group', filterGroup.value);
                if (filterHari.value) p.set('hari', filterHari.value);
                return p;
            }

            async function refreshTable() {
                const qs = filterParams().toString();
                const res = await fetch(baseUrl + (qs ? '?' + qs : ''), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.querySelector('#jadwal-table tbody');
                if (fresh) tbody.innerHTML = fresh.innerHTML;
                const count = doc.getElementById('filterInfo');
                if (count) filterInfo.textContent = count.textContent;
            }

            filterQ.addEventListener('input', function () {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(refreshTable, 300);
            });
            filterGroup.addEventListener('change', refreshTable);
            filterHari.addEventListener('change', refreshTable);
            document.getElementById('btnResetFilter').addEventListener('click', function () {
                filterQ.value = ''; filterGroup.value = ''; filterHari.value = '';
                refreshTable();
            });

            document.getElementById('btnTambahJadwal').addEventListener('click', function () { openModal('create'); });
            document.getElementById('btnTutupModal').addEventListener('click', closeModal);
            document.getElementById('btnBatalModal').addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

            tbody.addEventListener('click', function (e) {
                const editBtn = e.target.closest('.btn-edit');
                if (editBtn) { openModal('edit', editBtn); return; }
                const delBtn = e.target.closest('.btn-delete');
                if (delBtn) {
                    konfirmasi('Hapus jadwal "' + delBtn.dataset.nama + '"?', { ya: 'Ya, hapus' }).then(function (ok) {
                        if (!ok) return;
                        fetch(baseUrl + '/' + delBtn.dataset.id, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                        .then(function (r) { if (!r.ok || !r.data.success) { toast(r.data.message || 'Gagal menghapus.', 'error'); return; } toast(r.data.message); refreshTable(); })
                        .catch(function () { toast('Gagal menghapus jadwal.', 'error'); });
                    });
                }
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault(); errorsBox.hidden = true; errorsBox.innerHTML = '';
                const payload = new FormData(form); payload.set('_method', methodInput.value);
                fetch(form.action, { method: 'POST', body: payload, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                .then(async function (res) { const data = await res.json().catch(function () { return null; }); if (!res.ok) { if (data && data.errors) showErrors(data.errors); else toast((data && data.message) || 'Gagal menyimpan.', 'error'); return; } closeModal(); toast(data.message); refreshTable(); })
                .catch(function () { toast('Gagal menyimpan jadwal.', 'error'); });
            });
        })();
    </script>
@endsection
