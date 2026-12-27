@extends('layouts.client')

@section('page-title', 'File Proyek')

@section('client-content')

<div class="sis-client-projects">
<header class="sis-client-projects__hero">
    <div>
        <span class="sis-projects__eyebrow">Dokumen proyek</span>
        <h2>File proyek</h2>
        <p>{{ $project->title }}</p>
    </div>
    <a class="btn btn-outline-primary" href="{{ route('client.projects.show', $project) }}">
        <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i>Kembali ke detail
    </a>
</header>

<div class="row">

    @forelse($files as $file)

        <div class="col-lg-4 mb-4">

            <article class="card sis-client-projects__card h-100">

                <div class="card-body">

                    <div class="mb-3 text-center">

                        <div class="sis-client-projects__file-icon" aria-hidden="true">
                            <i class="fas fa-file-alt"></i>

                        </div>

                    </div>

                    <div class="text-center">

                        <h5 class="font-weight-bold text-break">

                            {{ $file->file_name }}

                        </h5>

                        <small class="text-muted">

                            Diunggah {{ $file->created_at->format('d M Y') }}

                        </small>

                    </div>

                    <div class="mt-3">

                        <p class="text-muted text-center mb-0">

                            {{ strtoupper(pathinfo($file->file_name, PATHINFO_EXTENSION)) ?: 'FILE' }}

                        </p>

                    </div>

                    <div class="mt-4 text-center">

                        <a href="{{ asset('storage/' . $file->file_path) }}"
                           target="_blank"
                           rel="noopener"
                           aria-label="Unduh file {{ $file->file_name }}"
                           class="btn btn-primary btn-sm">

                            Unduh file

                        </a>

                    </div>

                </div>

            </article>

        </div>

    @empty

        <div class="col-12">

            <div class="card sis-client-projects__empty">

                <div class="card-body text-center py-5">

                    <span class="sis-client-projects__empty-icon" aria-hidden="true"><i class="fas fa-folder-open"></i></span>
                    <h3 class="h5 mb-2">Belum ada file</h3>
                    <p class="text-muted mb-0">File yang dibagikan untuk proyek ini akan muncul di sini.</p>

                </div>

            </div>

        </div>

    @endforelse

</div>

</div>
@endsection
