@extends('layouts.admin')

@section('page-title', 'File Proyek')

@section('admin-content')

<div class="sis-projects">
<section class="card sis-projects__card">

    <div class="card-header sis-projects__heading">

        <div>
            <span class="sis-projects__eyebrow">Dokumen proyek</span>
            <h2 class="mb-1">{{ $project->title }}</h2>
            <p class="mb-0 text-muted">Kelola file yang dibagikan kepada client.</p>
        </div>

        <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i>Kembali ke proyek
        </a>

    </div>

    <div class="card-body">

        @if(session('success'))

            <div class="alert alert-success">

                {{ session('success') }}

            </div>

        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- UPLOAD --}}
        <form action="{{ route('project.files.store', $project->id) }}"
              method="POST"
              enctype="multipart/form-data"
              class="sis-projects__upload">

            @csrf

            <div class="row">

                <div class="col-md-10 mb-3">

                    <input type="file"
                           name="file"
                           class="form-control"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.rar,.png,.jpg,.jpeg"
                           required>

                </div>

                <div class="col-md-2 mb-3">

                    <button class="btn btn-primary w-100">

                        Upload

                    </button>

                </div>

            </div>

        </form>

        <hr>

        {{-- FILE TABLE --}}
        <p class="sis-table-hint">Format: PDF, Word, Excel, ZIP/RAR, JPG, atau PNG · Maksimal 10 MB.</p>
        <div class="table-responsive sis-projects__table-wrap" role="region" aria-label="File proyek, dapat digulir ke samping" tabindex="0">

            <table class="table table-hover align-middle sis-projects__file-table">

                <thead>

                    <tr>

                        <th>#</th>

                        <th>Nama File</th>

                        <th>Tipe</th>

                        <th>Ukuran</th>

                        <th>Tanggal Upload</th>

                        <th class="text-center">

                            Aksi

                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($files as $file)

                        @php

                            $extension =
                                pathinfo(
                                    $file->file_name,
                                    PATHINFO_EXTENSION
                                );

                            $filePath =
                                storage_path(
                                    'app/public/' .
                                    $file->file_path
                                );

                            $size =
                                file_exists($filePath)
                                ? round(filesize($filePath) / 1024, 2)
                                : 0;

                        @endphp

                        <tr>

                            <td>

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                <div class="font-weight-bold">

                                    {{ $file->file_name }}

                                </div>

                            </td>

                            <td>

                                <span class="badge bg-info">

                                    {{ strtoupper($extension) }}

                                </span>

                            </td>

                            <td>

                                {{ number_format($size, 1, ',', '.') }} KB

                            </td>

                            <td>

                                {{ $file->created_at->format('d M Y H:i') }}

                            </td>

                            <td class="text-center">

                                <a href="{{ asset('storage/' . $file->file_path) }}"
                                   target="_blank"
                                   rel="noopener"
                                   aria-label="Unduh file {{ $file->file_name }}"
                                   class="btn btn-success btn-sm">

                                    Unduh

                                </a>

                                <form action="{{ route('project.files.delete', $file->id) }}"
                                      method="POST"
                                      class="d-inline">

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        class="btn btn-danger btn-sm"
                                        type="submit"
                                        aria-label="Hapus file {{ $file->file_name }}"
                                        onclick="return confirm('Hapus file ini?')">

                                        Hapus

                                    </button>

                                </form>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="text-center text-muted py-5">

                                Belum ada file. Unggah dokumen agar dapat dibagikan kepada client.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </section>
        </div>

    </div>

</div>

@endsection
