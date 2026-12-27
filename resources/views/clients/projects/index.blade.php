@extends('layouts.client')

@section('page-title', 'Proyek Saya')

@section('client-content')

<div class="sis-client-projects">
    <header class="sis-client-projects__hero">
        <div>
            <span class="sis-projects__eyebrow">Ruang kerja client</span>
            <h2>Proyek Anda</h2>
            <p>Pantau perkembangan, tenggat, dan dokumen pekerjaan Anda.</p>
        </div>
        <span class="sis-client-projects__count">{{ $projects->total() }} proyek</span>
    </header>

<div class="row">

    @forelse($projects as $project)

        <div class="col-lg-6 mb-4">

            <article class="card sis-client-projects__card h-100">

                <div class="card-body">

                    <div class="d-flex
                                justify-content-between
                                align-items-start">

                        <div>

                            <h3 class="font-weight-bold mb-1">

                                {{ $project->title }}

                            </h3>

                            <small class="text-muted">

                                Dibuat:
                                {{ $project->created_at->format('d M Y') }}

                            </small>

                        </div>

                        <div>

                            @if($project->isComplete())
                                <span class="badge badge-success">Selesai</span>
                            @elseif($project->status === 'cancelled')
                                <span class="badge badge-danger">Dibatalkan</span>
                            @elseif($project->status === 'pending')
                                <span class="badge badge-warning">Menunggu</span>
                            @else
                                <span class="badge badge-primary">Berjalan</span>
                            @endif

                        </div>

                    </div>

                    <div class="mt-3">

                        <p class="text-muted mb-0 sis-client-projects__description">

                            {{ $project->description ?: 'Belum ada deskripsi proyek.' }}

                        </p>

                    </div>

                    <div class="mt-4">

                        <div class="d-flex
                                    justify-content-between
                                    mb-2">

                            <strong>

                                Progress proyek

                            </strong>

                            <strong class="text-primary">

                                {{ $project->progress ?? 0 }}%

                            </strong>

                        </div>

                        <div class="progress sis-client-projects__progress" role="progressbar"
                                 aria-label="Progress {{ $project->title }}"
                                 aria-valuenow="{{ $project->progress ?? 0 }}" aria-valuemin="0" aria-valuemax="100">

                            <div class="progress-bar {{ $project->status === 'cancelled' ? 'bg-secondary' : ($project->isComplete() ? 'bg-success' : 'bg-primary') }}"
                                 aria-hidden="true"
                                 style="
                                    width:
                                    {{ $project->progress ?? 0 }}%;
                                 ">

                            </div>

                        </div>

                    </div>

                    <div class="mt-4">

                        <small class="text-muted d-block">

                            Tenggat waktu

                        </small>

                        <strong>

                            @if($project->isComplete())
                            Selesai
                        @else
                            {{ $project->deadline
                                ? \Carbon\Carbon::parse($project->deadline)->format('d M Y')
                                : 'Belum ditentukan' }}
                        @endif

                        </strong>

                    </div>

                    @if($project->late_fee_active)

                        <div class="mt-3">
                            <small class="text-danger">
                                Denda keterlambatan:
                                Rp {{ number_format($project->late_fee_per_month,0,',','.') }}
                                per 30 hari
                            </small>
                        </div>

                    @endif

                    <div class="mt-4 d-flex
                                justify-content-between
                                align-items-center">

                        <small class="text-muted">

                            Buka detail untuk melihat file dan invoice

                        </small>

                        <a href="{{ route('client.projects.show', $project->id) }}"
                           class="btn btn-primary btn-sm">

                            Lihat detail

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
                    <h3 class="h5 mb-2">Belum ada proyek</h3>
                    <p class="text-muted mb-0">Proyek yang terhubung dengan akun Anda akan muncul di sini.</p>

                </div>

            </div>

        </div>

    @endforelse

</div>

@include('layouts.partials.pagination', ['paginator' => $projects])

</div>
@endsection
