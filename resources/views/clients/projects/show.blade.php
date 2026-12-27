@extends('layouts.client')

@section('page-title', 'Detail Proyek')

@section('client-content')

<div class="sis-client-projects">
<header class="sis-client-projects__hero">
    <div>
        <span class="sis-projects__eyebrow">Detail proyek</span>
        <h2>{{ $project->title }}</h2>
        <p>Informasi progress, dokumen, dan invoice proyek Anda.</p>
    </div>
    <a class="btn btn-outline-primary" href="{{ route('client.projects') }}">
        <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i>Kembali ke proyek
    </a>
</header>

<div class="row">

    {{-- PROJECT DETAIL --}}
    <div class="col-lg-8 mb-4">

        <section class="card sis-client-projects__card">

            <div class="card-body">

                <div class="sis-client-projects__detail-heading">
                    <small class="text-muted">Dibuat {{ $project->created_at->format('d M Y') }}</small>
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

                <hr>

                <h3 class="h5 font-weight-bold mb-3">

                    Deskripsi proyek

                </h3>

                <p class="text-muted mb-0 sis-client-projects__detail-description">

                    {{ $project->description ?: 'Belum ada deskripsi proyek.' }}

                </p>

                {{-- PROGRESS --}}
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

                {{-- DEADLINE --}}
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

                <div class="mt-4">

                    <small class="text-muted d-block">
                        Denda Keterlambatan Pembayaran
                    </small>

                    @if($project->late_fee_active)

                        <strong class="text-danger">
                            Rp {{ number_format($project->late_fee_per_month,0,',','.') }}
                            per 30 hari
                        </strong>

                    @else

                        <strong class="text-muted">Tidak aktif</strong>

                    @endif

                </div>

            </div>

        </section>

    </div>

    {{-- SIDEBAR --}}
    <div class="col-lg-4">

        {{-- FILES --}}
        <section class="card sis-client-projects__side-card mb-4">

            <div class="card-header bg-white border-0 sis-client-projects__side-heading">
                <h3 class="h5 mb-0 font-weight-bold">
                    File proyek
                </h3>
                <a href="{{ route('client.project.files', $project) }}" class="small font-weight-bold">
                    Lihat semua ({{ $project->files->count() }})
                </a>
            </div>

            <div class="card-body">

                @forelse($project->files as $file)

                    <div class="sis-client-projects__file-row
                                d-flex
                                justify-content-between
                                align-items-center
                                mb-3">

                        <div>

                            <strong class="text-break">

                                {{ $file->file_name }}

                            </strong>

                        </div>

                        <a href="{{ asset('storage/' . $file->file_path) }}"
                           target="_blank"
                           rel="noopener"
                           aria-label="Unduh file {{ $file->file_name }}"
                           class="btn btn-primary btn-sm">

                            Unduh

                        </a>

                    </div>

                @empty

                    <p class="text-muted mb-0">

                        Belum ada file untuk proyek ini.

                    </p>

                @endforelse

            </div>

        </section>

        {{-- INVOICES --}}
        <section class="card sis-client-projects__side-card">

            <div class="card-header bg-white border-0">

                <h3 class="h5 mb-0 font-weight-bold">

                    Invoice proyek

                </h3>

            </div>

            <div class="card-body">

                @forelse($project->invoices as $invoice)

                    <div class="mb-3">

                        <strong class="text-break">

                            {{ $invoice->invoice_number }}

                        </strong>

                        <br>

                        <small class="text-success">

                            Rp {{ number_format($invoice->total_due,0,',','.') }}

                            @if($invoice->late_fee_amount > 0)

                                <span class="text-danger">
                                    (Denda Rp {{ number_format($invoice->late_fee_amount,0,',','.') }})
                                </span>

                            @endif

                        </small>

                        <span class="badge {{ $invoice->status === 'paid' ? 'badge-success' : ($invoice->status === 'cancelled' ? 'badge-secondary' : 'badge-warning') }}">
                            {{ $invoice->status === 'paid' ? 'Lunas' : ($invoice->status === 'cancelled' ? 'Dibatalkan' : 'Belum lunas') }}
                        </span>

                    </div>

                @empty

                    <p class="text-muted mb-0">

                        Belum ada invoice untuk proyek ini.

                    </p>

                @endforelse

            </div>

        </section>

    </div>

</div>

</div>
@endsection
