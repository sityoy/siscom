@extends('layouts.admin')

@section('page-title', 'Edit Pengguna')

@section('admin-content')
    <div class="sis-users sis-users--form">
        <section class="sis-users__intro">
            <div class="sis-users__intro-icon"><i class="fas fa-user-edit" aria-hidden="true"></i></div>
            <div>
                <span class="sis-users__eyebrow">Manajemen akses</span>
                <h2>Edit pengguna</h2>
                <p>Perbarui informasi akun, password, atau peran akses.</p>
            </div>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary sis-users__back">
                <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Kembali ke daftar
            </a>
        </section>

        <section class="card sis-users__form-card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Informasi akun</h3>
                    <p class="sis-users__subtitle">Mengubah data pengguna <strong>{{ $user->name }}</strong>.</p>
                </div>
                <span class="sis-users__card-icon"><i class="fas fa-id-card" aria-hidden="true"></i></span>
            </div>

            <form action="{{ route('users.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="sis-users__form-grid">
                        <div class="form-group">
                            <label for="name">Nama lengkap <span class="text-danger">*</span></label>
                            <input id="name" type="text" name="name" class="form-control"
                                   value="{{ old('name', $user->name) }}" autocomplete="name" required autofocus
                                   placeholder="Nama lengkap pengguna">
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div class="form-group">
                            <label for="email">Alamat email <span class="text-danger">*</span></label>
                            <input id="email" type="email" name="email" class="form-control"
                                   value="{{ old('email', $user->email) }}" autocomplete="email" required
                                   placeholder="nama@email.com">
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <div class="form-group">
                            <label for="password">Password baru</label>
                            <input id="password" type="password" name="password" class="form-control"
                                   autocomplete="new-password" minlength="8"
                                   placeholder="Kosongkan jika tidak diubah">
                            <small class="form-text">Biarkan kosong untuk mempertahankan password saat ini. Jika diisi, gunakan minimal 8 karakter.</small>
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <div class="form-group">
                            <label for="role">Peran pengguna <span class="text-danger">*</span></label>
                            <select id="role" name="role" class="form-control" required>
                                @foreach($roles as $role)
                                    @php
                                        $roleLabel = match ($role->name) {
                                            'super_admin' => 'Super Admin',
                                            'admin' => 'Administrator',
                                            'client' => 'Client',
                                            default => ucwords(str_replace('_', ' ', $role->name)),
                                        };
                                    @endphp
                                    <option value="{{ $role->name }}"
                                        @selected(old('role', $user->roles->pluck('name')->first()) === $role->name)>
                                        {{ $roleLabel }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text">Peran menentukan menu dan hak akses yang tersedia.</small>
                            <x-input-error :messages="$errors->get('role')" class="mt-2" />
                        </div>
                    </div>
                </div>

                <div class="card-footer sis-users__form-footer">
                    <span class="sis-users__required-note"><span class="text-danger">*</span> Wajib diisi</span>
                    <div class="sis-users__form-actions">
                        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-1" aria-hidden="true"></i> Simpan perubahan
                        </button>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection
