@extends('layouts.admin')

@section('page-title', 'Tambah Pengguna')

@section('admin-content')
    <div class="sis-users sis-users--form">
        <section class="sis-users__intro">
            <div class="sis-users__intro-icon"><i class="fas fa-user-plus" aria-hidden="true"></i></div>
            <div>
                <span class="sis-users__eyebrow">Manajemen akses</span>
                <h2>Tambah pengguna</h2>
                <p>Buat akun baru dan tentukan peran yang sesuai.</p>
            </div>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary sis-users__back">
                <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Kembali ke daftar
            </a>
        </section>

        <section class="card sis-users__form-card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Informasi akun</h3>
                    <p class="sis-users__subtitle">Lengkapi data untuk mendaftarkan pengguna.</p>
                </div>
                <span class="sis-users__card-icon"><i class="fas fa-id-card" aria-hidden="true"></i></span>
            </div>

            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="sis-users__form-grid">
                        <div class="form-group">
                            <label for="name">Nama lengkap <span class="text-danger">*</span></label>
                            <input id="name" type="text" name="name" class="form-control"
                                   value="{{ old('name') }}" autocomplete="name" required autofocus
                                   placeholder="Contoh: Nama Pengguna">
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div class="form-group">
                            <label for="email">Alamat email <span class="text-danger">*</span></label>
                            <input id="email" type="email" name="email" class="form-control"
                                   value="{{ old('email') }}" autocomplete="email" required
                                   placeholder="nama@email.com">
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <div class="form-group">
                            <label for="password">Password awal <span class="text-danger">*</span></label>
                            <input id="password" type="password" name="password" class="form-control"
                                   autocomplete="new-password" minlength="8" required
                                   placeholder="Minimal 8 karakter">
                            <small class="form-text">Gunakan password awal yang kuat dan sampaikan secara aman kepada pengguna.</small>
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <div class="form-group">
                            <label for="role">Peran pengguna <span class="text-danger">*</span></label>
                            <select id="role" name="role" class="form-control" required>
                                <option value="">Pilih peran</option>
                                @foreach($roles as $role)
                                    @php
                                        $roleLabel = match ($role->name) {
                                            'super_admin' => 'Super Admin',
                                            'admin' => 'Administrator',
                                            'client' => 'Client',
                                            default => ucwords(str_replace('_', ' ', $role->name)),
                                        };
                                    @endphp
                                    <option value="{{ $role->name }}" @selected(old('role') === $role->name)>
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
                            <i class="fas fa-user-check mr-1" aria-hidden="true"></i> Simpan pengguna
                        </button>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection
