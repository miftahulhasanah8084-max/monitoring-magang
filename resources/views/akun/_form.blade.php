<div class="form-grid">
    <div class="field-group">
        <label for="nama">Nama <span class="req">*</span></label>
        <input type="text" id="nama" name="nama" value="{{ old('nama', $akun->nama) }}" required maxlength="100" placeholder="Nama pengguna">
        @error('nama') <small class="err">{{ $message }}</small> @enderror
    </div>

    <div class="field-group">
        <label for="email">Email <span class="req">*</span></label>
        <input type="email" id="email" name="email" value="{{ old('email', $akun->email) }}" required placeholder="nama@email.com">
        @error('email') <small class="err">{{ $message }}</small> @enderror
    </div>

    <div class="field-group">
        <label for="password">Password {{ $akun->exists ? '(kosongkan jika tidak diubah)' : '*' }}</label>
        <input type="password" id="password" name="password" {{ $akun->exists ? '' : 'required' }} minlength="6" placeholder="Minimal 6 karakter">
        @error('password') <small class="err">{{ $message }}</small> @enderror
    </div>

    <div class="field-group">
        <label for="id_role">Role <span class="req">*</span></label>
        <select id="id_role" name="id_role" required>
            <option value="">-- Pilih role --</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id_role }}" {{ old('id_role', $akun->id_role) == $role->id_role ? 'selected' : '' }}>
                    {{ $role->nama_role }}
                </option>
            @endforeach
        </select>
        @error('id_role') <small class="err">{{ $message }}</small> @enderror
    </div>

    <div class="field-group">
        <label for="id_siswa">Siswa / Peserta <small>(khusus akun siswa)</small></label>
        <select id="id_siswa" name="id_siswa">
            <option value="">-- Tidak ada --</option>
            @foreach ($siswa as $s)
                <option value="{{ $s->id_siswa }}" {{ old('id_siswa', $akun->id_siswa) == $s->id_siswa ? 'selected' : '' }}>
                    {{ $s->nama_siswa }} ({{ $s->nis }})
                </option>
            @endforeach
        </select>
        @error('id_siswa') <small class="err">{{ $message }}</small> @enderror
    </div>

    <div class="field-group">
        <label for="id_instansi">Instansi <small>(khusus akun guru, opsional)</small></label>
        <select id="id_instansi" name="id_instansi">
            <option value="">-- Tidak ada --</option>
            @foreach ($instansi as $i)
                <option value="{{ $i->id_instansi }}" {{ old('id_instansi', $akun->id_instansi) == $i->id_instansi ? 'selected' : '' }}>
                    {{ $i->nama_instansi }}
                </option>
            @endforeach
        </select>
        @error('id_instansi') <small class="err">{{ $message }}</small> @enderror
    </div>

    <div class="field-group field-full">
        <label class="check">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $akun->exists ? $akun->is_active : true) ? 'checked' : '' }}>
            Akun aktif (centang untuk mengizinkan login)
        </label>
    </div>
</div>

<div class="form-actions">
    <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan</button>
    <a href="{{ route('akun.index') }}" class="btn btn-secondary">Batal</a>
</div>
