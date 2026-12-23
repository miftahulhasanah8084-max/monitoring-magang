@extends('layouts.app')

@section('title', 'Group Jadwal')
@section('judul', 'Group Jadwal')
@section('subjudul', 'Kelola kelompok jadwal magang (normal, ramadhan, dll.)')

@section('isi')
    @if (session('success'))
        <div class="alert alert-success"><span class="alert-icon"><i class="ti ti-circle-check"></i></span><span>{{ session('success') }}</span></div>
    @endif
    @if (session('error'))
        <div class="alert alert-error"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span>{{ session('error') }}</span></div>
    @endif

    <div id="gjToast" class="toast" hidden></div>

    <div class="card">
        <div class="card-head">
            <h3>Daftar Group Jadwal</h3>
            <button type="button" class="btn btn-primary" id="btnTambahGJ"><i class="ti ti-plus"></i> Tambah Group</button>
        </div>

        <div class="table-wrap">
            <table id="gj-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Group</th>
                        <th>Periode Berlaku</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $item)
                        <tr data-id="{{ $item->id_group }}">
                            <td>{{ $loop->iteration }}</td>
                            <td><strong>{{ $item->nama_group }}</strong></td>
                            <td>
                                @if ($item->tanggal_mulai)
                                    {{ $item->tanggal_mulai->format('d/m/Y') }} - {{ optional($item->tanggal_selesai)->format('d/m/Y') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="btn btn-sm btn-edit"
                                        data-id="{{ $item->id_group }}"
                                        data-nama="{{ $item->nama_group }}"
                                        data-mulai="{{ optional($item->tanggal_mulai)->format('Y-m-d') }}"
                                        data-selesai="{{ optional($item->tanggal_selesai)->format('Y-m-d') }}">
                                        <i class="ti ti-edit"></i> Ubah
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger btn-delete"
                                        data-id="{{ $item->id_group }}" data-nama="{{ $item->nama_group }}">
                                        <i class="ti ti-trash"></i> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada group jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal-backdrop" id="gjModal" hidden>
        <div class="modal-card" style="max-width:560px;">
            <div class="modal-head">
                <h3 id="modalTitle">Tambah Group Jadwal</h3>
                <button type="button" class="modal-close" id="btnTutupModal" aria-label="Tutup">&times;</button>
            </div>
            <div class="alert alert-error" id="modalErrors" hidden></div>
            <form id="gjForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="field-group">
                        <label for="f_nama">Nama Group <span class="req">*</span></label>
                        <input type="text" id="f_nama" name="nama_group" required maxlength="50" placeholder="Contoh: Normal / Ramadhan">
                    </div>
                    <div class="field-group">
                        <label for="f_mulai">Tanggal Mulai <small>(opsional, untuk jadwal periode tertentu)</small></label>
                        <input type="date" id="f_mulai" name="tanggal_mulai">
                    </div>
                    <div class="field-group">
                        <label for="f_selesai">Tanggal Selesai <small>(opsional)</small></label>
                        <input type="date" id="f_selesai" name="tanggal_selesai">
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
            const baseUrl = '{{ url('group-jadwal') }}';
            const csrf = '{{ csrf_token() }}';
            const modal = document.getElementById('gjModal');
            const form = document.getElementById('gjForm');
            const title = document.getElementById('modalTitle');
            const methodInput = document.getElementById('formMethod');
            const submitBtn = document.getElementById('modalSubmit');
            const errorsBox = document.getElementById('modalErrors');
            const tbody = document.querySelector('#gj-table tbody');
            let editId = null;

            function openModal(mode, btn) {
                errorsBox.hidden = true; errorsBox.innerHTML = ''; form.reset();
                if (mode === 'edit') {
                    editId = btn.dataset.id;
                    title.textContent = 'Ubah Group Jadwal';
                    document.getElementById('f_nama').value = btn.dataset.nama || '';
                    document.getElementById('f_mulai').value = btn.dataset.mulai || '';
                    document.getElementById('f_selesai').value = btn.dataset.selesai || '';
                    form.action = baseUrl + '/' + editId;
                    methodInput.value = 'PUT';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan Perubahan';
                } else {
                    editId = null;
                    title.textContent = 'Tambah Group Jadwal';
                    form.action = baseUrl;
                    methodInput.value = 'POST';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan';
                }
                modal.hidden = false;
                document.getElementById('f_nama').focus();
            }
            function closeModal() { modal.hidden = true; editId = null; errorsBox.hidden = true; errorsBox.innerHTML = ''; }
            function showErrors(errors) { errorsBox.innerHTML = '<span class="alert-icon"><i class="ti ti-alert-circle"></i></span><div><strong>Periksa kembali:</strong><ul>' + Object.values(errors || {}).flat().map(function (e) { return '<li>' + e + '</li>'; }).join('') + '</ul></div>'; errorsBox.hidden = false; }
            function toast(message, type) {
                const el = document.getElementById('gjToast');
                const ok = type !== 'error';
                el.className = 'toast toast-' + (ok ? 'success' : 'error');
                el.innerHTML = '<span class="toast-icon"><i class="ti ' + (ok ? 'ti-circle-check' : 'ti-alert-circle') + '"></i></span><span class="toast-msg"></span>';
                el.querySelector('.toast-msg').textContent = message;
                el.hidden = false; clearTimeout(el._t);
                el._t = setTimeout(function () { el.hidden = true; }, 3200);
            }
            async function refreshTable() { const res = await fetch(baseUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }); const html = await res.text(); const doc = new DOMParser().parseFromString(html, 'text/html'); const fresh = doc.querySelector('#gj-table tbody'); if (fresh) tbody.innerHTML = fresh.innerHTML; }

            document.getElementById('btnTambahGJ').addEventListener('click', function () { openModal('create'); });
            document.getElementById('btnTutupModal').addEventListener('click', closeModal);
            document.getElementById('btnBatalModal').addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

            tbody.addEventListener('click', function (e) {
                const editBtn = e.target.closest('.btn-edit');
                if (editBtn) { openModal('edit', editBtn); return; }
                const delBtn = e.target.closest('.btn-delete');
                if (delBtn) {
                    konfirmasi('Hapus group "' + delBtn.dataset.nama + '"?', { ya: 'Ya, hapus' }).then(function (ok) {
                        if (!ok) return;
                        fetch(baseUrl + '/' + delBtn.dataset.id, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                        .then(function (r) { if (!r.ok || !r.data.success) { toast(r.data.message || 'Gagal menghapus.', 'error'); return; } toast(r.data.message); refreshTable(); })
                        .catch(function () { toast('Gagal menghapus group jadwal.', 'error'); });
                    });
                }
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault(); errorsBox.hidden = true; errorsBox.innerHTML = '';
                const payload = new FormData(form); payload.set('_method', methodInput.value);
                fetch(form.action, { method: 'POST', body: payload, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                .then(async function (res) { const data = await res.json().catch(function () { return null; }); if (!res.ok) { if (data && data.errors) showErrors(data.errors); else toast((data && data.message) || 'Gagal menyimpan.', 'error'); return; } closeModal(); toast(data.message); refreshTable(); })
                .catch(function () { toast('Gagal menyimpan group jadwal.', 'error'); });
            });
        })();
    </script>
@endsection
