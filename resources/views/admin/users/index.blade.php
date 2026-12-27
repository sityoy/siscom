@extends('layouts.admin')

@section('page-title', 'Pengguna')

@section('admin-content')
    <div class="sis-users">
        <section class="sis-users__intro">
            <div class="sis-users__intro-icon"><i class="fas fa-users" aria-hidden="true"></i></div>
            <div>
                <span class="sis-users__eyebrow">Manajemen akses</span>
                <h2>Pengguna SIS.COM</h2>
                <p>Kelola akun, peran, dan akses pengguna platform.</p>
            </div>
            <a href="{{ route('users.create') }}" class="btn btn-primary sis-users__create">
                <i class="fas fa-user-plus mr-1" aria-hidden="true"></i> Tambah pengguna
            </a>
        </section>

        <section class="card sis-users__card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Daftar pengguna</h3>
                    <p class="sis-users__subtitle">
                        {{ number_format($users->total(), 0, ',', '.') }}
                        akun terdaftar
                    </p>
                </div>
                <span class="sis-users__count">
                    <i class="fas fa-user-shield" aria-hidden="true"></i>
                    Data akses terkelola
                </span>
            </div>

            <div class="table-responsive" role="region" aria-label="Daftar pengguna, dapat digulir ke samping" tabindex="0">
                <table class="table table-hover sis-users__table">
                    <thead>
                        <tr>
                            <th scope="col">Pengguna</th>
                            <th scope="col">Alamat email</th>
                            <th scope="col">Peran</th>
                            <th scope="col">Terdaftar</th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            @php
                                $roleName = $user->roles->pluck('name')->first();
                                $rolePresentation = match ($roleName) {
                                    'super_admin' => ['Super Admin', 'danger'],
                                    'admin' => ['Administrator', 'primary'],
                                    'client' => ['Client', 'info'],
                                    default => [$roleName ? ucwords(str_replace('_', ' ', $roleName)) : 'Belum diatur', 'secondary'],
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="sis-users__identity">
                                        <span class="sis-users__avatar" aria-hidden="true">
                                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                        </span>
                                        <span class="sis-users__name">{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td class="sis-users__email">{{ $user->email }}</td>
                                <td><span class="badge badge-{{ $rolePresentation[1] }}">{{ $rolePresentation[0] }}</span></td>
                                <td class="text-nowrap">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                                <td class="text-right">
                                    <div class="sis-users__actions">
                                        @if($user->hasRole('client'))
                                            <a class="btn btn-outline-primary btn-sm"
                                               href="{{ route('school-registrations.index', ['pengguna' => $user->id]) }}#hubungkan"
                                               title="Hubungkan akun client ke sekolah">
                                                <i class="fas fa-link mr-1" aria-hidden="true"></i> Hubungkan sekolah
                                            </a>
                                        @endif
                                        <a href="{{ route('users.edit', $user->id) }}"
                                           class="btn btn-outline-secondary btn-sm"
                                           aria-label="Edit pengguna {{ $user->name }}">
                                            <i class="fas fa-pen mr-1" aria-hidden="true"></i> Edit
                                        </a>
                                        <form action="{{ route('users.destroy', $user->id) }}"
                                              method="POST"
                                              class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-outline-danger btn-sm"
                                                    aria-label="Hapus pengguna {{ $user->name }}"
                                                    onclick="return confirm('Yakin ingin menghapus pengguna ini?')">
                                                <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="sis-users__empty">
                                        <span><i class="fas fa-user-plus" aria-hidden="true"></i></span>
                                        <strong>Belum ada pengguna</strong>
                                        <p>Buat akun pengguna untuk mulai mengelola akses SIS.COM.</p>
                                        <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">Tambah pengguna</a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-body pt-0">
                @include('layouts.partials.pagination', ['paginator' => $users])
            </div>
        </section>
    </div>
@endsection
