@extends('layouts.app')

@section('title', 'Hari Libur')
@section('judul', 'Hari Libur')
@section('subjudul', 'Kelola tanggal libur agar tidak dihitung sebagai hari magang')

@section('isi')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <div id="liburToast" class="toast" hidden></div>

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
                        <tr data-id="{{ $item->id_libur }}">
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
                        <tr><td colspan="4" class="empty">Belum ada hari libur.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal-backdrop" id="liburModal" hidden>
        <div class="modal-card" style="max-width:560px;">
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

    <script>
        (function () {
            const baseUrl = '{{ url('hari-libur') }}';
            const csrf = '{{ csrf_token() }}';
            const modal = document.getElementById('liburModal');
            const form = document.getElementById('liburForm');
            const title = document.getElementById('modalTitle');
            const methodInput = document.getElementById('formMethod');
            const submitBtn = document.getElementById('modalSubmit');
            const errorsBox = document.getElementById('modalErrors');
            const tbody = document.querySelector('#libur-table tbody');
            let editId = null;

            function openModal(mode, btn) {
                errorsBox.hidden = true; errorsBox.innerHTML = ''; form.reset();
                if (mode === 'edit') {
                    editId = btn.dataset.id;
                    title.textContent = 'Ubah Hari Libur';
                    document.getElementById('f_tanggal').value = btn.dataset.tanggal || '';
                    document.getElementById('f_keterangan').value = btn.dataset.keterangan || '';
                    form.action = baseUrl + '/' + editId;
                    methodInput.value = 'PUT';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan Perubahan';
                } else {
                    editId = null;
                    title.textContent = 'Tambah Hari Libur';
                    form.action = baseUrl;
                    methodInput.value = 'POST';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan';
                }
                modal.hidden = false;
                document.getElementById('f_tanggal').focus();
            }
            function closeModal() { modal.hidden = true; editId = null; errorsBox.hidden = true; errorsBox.innerHTML = ''; }
            function showErrors(errors) { errorsBox.innerHTML = '<ul>' + Object.values(errors || {}).flat().map(function (e) { return '<li>' + e + '</li>'; }).join('') + '</ul>'; errorsBox.hidden = false; }
            function toast(message, type) { const el = document.getElementById('liburToast'); el.textContent = message; el.className = 'toast toast-' + (type || 'success'); el.hidden = false; setTimeout(function () { el.hidden = true; }, 3200); }
            async function refreshTable() { const res = await fetch(baseUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }); const html = await res.text(); const doc = new DOMParser().parseFromString(html, 'text/html'); const fresh = doc.querySelector('#libur-table tbody'); if (fresh) tbody.innerHTML = fresh.innerHTML; }

            document.getElementById('btnTambahLibur').addEventListener('click', function () { openModal('create'); });
            document.getElementById('btnTutupModal').addEventListener('click', closeModal);
            document.getElementById('btnBatalModal').addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

            tbody.addEventListener('click', function (e) {
                const editBtn = e.target.closest('.btn-edit');
                if (editBtn) { openModal('edit', editBtn); return; }
                const delBtn = e.target.closest('.btn-delete');
                if (delBtn) {
                    if (!confirm('Hapus hari libur "' + delBtn.dataset.nama + '"?')) return;
                    fetch(baseUrl + '/' + delBtn.dataset.id, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                    .then(function (r) { if (!r.ok || !r.data.success) { toast(r.data.message || 'Gagal menghapus.', 'error'); return; } toast(r.data.message); refreshTable(); })
                    .catch(function () { toast('Gagal menghapus hari libur.', 'error'); });
                }
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault(); errorsBox.hidden = true; errorsBox.innerHTML = '';
                const payload = new FormData(form); payload.set('_method', methodInput.value);
                fetch(form.action, { method: 'POST', body: payload, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } })
                .then(async function (res) { const data = await res.json().catch(function () { return null; }); if (!res.ok) { if (data && data.errors) showErrors(data.errors); else toast((data && data.message) || 'Gagal menyimpan.', 'error'); return; } closeModal(); toast(data.message); refreshTable(); })
                .catch(function () { toast('Gagal menyimpan hari libur.', 'error'); });
            });
        })();
    </script>
@endsection
