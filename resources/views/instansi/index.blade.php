@extends('layouts.app')

@section('title', 'Data Instansi')
@section('judul', 'Data Instansi')
@section('subjudul', 'Kelola data sekolah dan universitas peserta magang')

@section('isi')
    @if (session('success'))
        <div class="alert alert-success"><span class="alert-icon"><i class="ti ti-circle-check"></i></span><span>{{ session('success') }}</span></div>
    @endif
    @if (session('error'))
        <div class="alert alert-error"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span>{{ session('error') }}</span></div>
    @endif

    <div id="instansiToast" class="toast" hidden></div>

    <div class="card">
        <div class="card-head">
            <h3>Daftar Instansi</h3>
            <button type="button" class="btn btn-primary" id="btnTambahInstansi">
                <i class="ti ti-plus"></i> Tambah Instansi
            </button>
        </div>

        <div class="table-wrap">
            <table id="instansi-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Instansi</th>
                        <th>Jenis</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($instansi as $item)
                        <tr data-id="{{ $item->id_instansi }}">
                            <td>{{ $loop->iteration }}</td>
                            <td><strong>{{ $item->nama_instansi }}</strong></td>
                            <td>{{ $item->jenis == 1 ? 'Sekolah' : 'Universitas' }}</td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="btn btn-sm btn-edit"
                                        data-id="{{ $item->id_instansi }}"
                                        data-nama="{{ $item->nama_instansi }}"
                                        data-jenis="{{ $item->jenis }}">
                                        <i class="ti ti-edit"></i> Ubah
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger btn-delete"
                                        data-id="{{ $item->id_instansi }}"
                                        data-nama="{{ $item->nama_instansi }}">
                                        <i class="ti ti-trash"></i> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada data instansi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal-backdrop" id="instansiModal" hidden>
        <div class="modal-card" style="max-width:560px;">
            <div class="modal-head">
                <h3 id="modalTitle">Tambah Instansi</h3>
                <button type="button" class="modal-close" id="btnTutupModal" aria-label="Tutup">&times;</button>
            </div>

            <div class="alert alert-error" id="modalErrors" hidden></div>

            <form id="instansiForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="field-group">
                        <label for="f_nama">Nama Instansi <span class="req">*</span></label>
                        <input type="text" id="f_nama" name="nama_instansi" required maxlength="150" placeholder="Contoh: SMK Negeri 1 / Universitas ...">
                    </div>

                    <div class="field-group">
                        <label for="f_jenis">Jenis <span class="req">*</span></label>
                        <select id="f_jenis" name="jenis" required>
                            <option value="">-- Pilih jenis --</option>
                            <option value="1">Sekolah</option>
                            <option value="2">Universitas</option>
                        </select>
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
            const baseUrl = '{{ url('instansi') }}';
            const csrf = '{{ csrf_token() }}';
            const modal = document.getElementById('instansiModal');
            const form = document.getElementById('instansiForm');
            const title = document.getElementById('modalTitle');
            const methodInput = document.getElementById('formMethod');
            const submitBtn = document.getElementById('modalSubmit');
            const errorsBox = document.getElementById('modalErrors');
            const tbody = document.querySelector('#instansi-table tbody');
            let editId = null;

            function openModal(mode, btn) {
                errorsBox.hidden = true; errorsBox.innerHTML = ''; form.reset();
                if (mode === 'edit') {
                    editId = btn.dataset.id;
                    title.textContent = 'Ubah Instansi';
                    document.getElementById('f_nama').value = btn.dataset.nama || '';
                    document.getElementById('f_jenis').value = btn.dataset.jenis || '';
                    form.action = baseUrl + '/' + editId;
                    methodInput.value = 'PUT';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan Perubahan';
                } else {
                    editId = null;
                    title.textContent = 'Tambah Instansi';
                    form.action = baseUrl;
                    methodInput.value = 'POST';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan';
                }
                modal.hidden = false;
                document.getElementById('f_nama').focus();
            }
            function closeModal() { modal.hidden = true; editId = null; errorsBox.hidden = true; errorsBox.innerHTML = ''; }
            function showErrors(errors) {
                const items = Object.values(errors || {}).flat();
                errorsBox.innerHTML = '<span class="alert-icon"><i class="ti ti-alert-circle"></i></span><div><strong>Periksa kembali:</strong><ul>' + items.map(function (e) { return '<li>' + e + '</li>'; }).join('') + '</ul></div>';
                errorsBox.hidden = false;
            }
            function toast(message, type) {
                const el = document.getElementById('instansiToast');
                const ok = type !== 'error';
                el.className = 'toast toast-' + (ok ? 'success' : 'error');
                el.innerHTML = '<span class="toast-icon"><i class="ti ' + (ok ? 'ti-circle-check' : 'ti-alert-circle') + '"></i></span><span class="toast-msg"></span>';
                el.querySelector('.toast-msg').textContent = message;
                el.hidden = false; clearTimeout(el._t);
                el._t = setTimeout(function () { el.hidden = true; }, 3200);
            }
            async function refreshTable() {
                const res = await fetch(baseUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.querySelector('#instansi-table tbody');
                if (fresh) tbody.innerHTML = fresh.innerHTML;
            }

            document.getElementById('btnTambahInstansi').addEventListener('click', function () { openModal('create'); });
            document.getElementById('btnTutupModal').addEventListener('click', closeModal);
            document.getElementById('btnBatalModal').addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

            tbody.addEventListener('click', function (e) {
                const editBtn = e.target.closest('.btn-edit');
                if (editBtn) { openModal('edit', editBtn); return; }
                const delBtn = e.target.closest('.btn-delete');
                if (delBtn) {
                    konfirmasi('Hapus instansi "' + delBtn.dataset.nama + '"?', { ya: 'Ya, hapus' }).then(function (ok) {
                        if (!ok) return;
                        fetch(baseUrl + '/' + delBtn.dataset.id, {
                            method: 'DELETE',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf }
                        })
                        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                        .then(function (r) {
                            if (!r.ok || !r.data.success) { toast(r.data.message || 'Gagal menghapus.', 'error'); return; }
                            toast(r.data.message); refreshTable();
                        })
                        .catch(function () { toast('Gagal menghapus instansi.', 'error'); });
                    });
                }
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                errorsBox.hidden = true; errorsBox.innerHTML = '';

                const pesan = editId
                    ? 'Simpan perubahan data instansi ini?'
                    : 'Simpan data instansi baru ini?';
                konfirmasi(pesan, { ya: 'Ya, simpan' }).then(function (ok) {
                    if (!ok) return;

                    const payload = new FormData(form);
                    payload.set('_method', methodInput.value);
                    fetch(form.action, {
                        method: 'POST', body: payload,
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf }
                    })
                    .then(async function (res) {
                        const data = await res.json().catch(function () { return null; });
                        if (!res.ok) {
                            if (data && data.errors) showErrors(data.errors);
                            else toast((data && data.message) || 'Gagal menyimpan.', 'error');
                            return;
                        }
                        closeModal(); toast(data.message); refreshTable();
                    })
                    .catch(function () { toast('Gagal menyimpan instansi.', 'error'); });
                });
            });
        })();
    </script>
@endsection
