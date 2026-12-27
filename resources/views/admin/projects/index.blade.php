@extends('layouts.admin')

@section('page-title', 'Proyek')

@section('admin-content')

<div class="sis-projects">
<section class="card sis-projects__card">

    <div class="card-header sis-projects__heading">

        <div>

            <span class="sis-projects__eyebrow">Manajemen pekerjaan</span>
            <h2 class="mb-1">Daftar proyek</h2>
            <p class="mb-0 text-muted">Kelola proyek, tagihan, file, dan dokumen setiap client.</p>
        </div>

        <a href="{{ route('projects.create') }}"
           class="btn btn-primary sis-projects__primary-action">
            <i class="fas fa-plus mr-2" aria-hidden="true"></i>Buat proyek

        </a>

    </div>

    <div class="card-body">

@if(session('success'))

            <div class="alert alert-success">

                {{ session('success') }}

            </div>

@endif

        @if(session('warning'))

            <div class="alert alert-warning">

                {{ session('warning') }}

            </div>

        @endif

        @if(session('error'))

            <div class="alert alert-danger">

                {{ session('error') }}

            </div>

        @endif

        <p class="sis-table-hint">Geser tabel ke samping untuk melihat seluruh informasi dan aksi.</p>
        <div class="table-responsive sis-projects__table-wrap" role="region" aria-label="Daftar proyek, dapat digulir ke samping" tabindex="0">

            <table class="table table-hover align-middle sis-projects__table">

                <thead>

                    <tr>

                        <th>#</th>

                        <th>Client</th>

                        <th>Proyek</th>

                        <th>Anggaran</th>

                        <th>Denda per 30 Hari</th>

                        <th>Tenggat</th>

                        <th>Status</th>

                        <th>Progress</th>

                        <th class="text-center">

                            Aksi

                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($projects as $project)

                        <tr>

                            <td>

                                {{ $projects->firstItem() + $loop->index }}

                            </td>

                            <td>

                                <div class="font-weight-bold">

                                    {{ $project->client?->company ?: ($project->client?->name ?? 'Client tidak tersedia') }}

                                </div>

                                <small class="text-muted">

                                    {{ $project->client?->email ?? 'Client SIS.COM' }}

                                </small>

                            </td>

                            <td>

                                <div class="font-weight-bold">

                                    {{ $project->title }}

                                </div>

                                <small class="text-muted">

                                    {{ \Illuminate\Support\Str::limit($project->description, 40) }}

                                </small>

                            </td>

                            <td>

                                <span class="font-weight-bold text-success">

                                    Rp {{ number_format($project->budget,0,',','.') }}

                                </span>

                            </td>

                            <td>

                                @if($project->late_fee_active && $project->late_fee_per_month)

                                    <span class="font-weight-bold text-primary">

                                        Rp {{ number_format($project->late_fee_per_month,0,',','.') }}

                                    </span>

                                    <small class="d-block text-muted">
                                        Setiap 30 hari terlambat
                                    </small>

                                @else

                                    <span class="badge bg-secondary">

                                        Nonaktif

                                    </span>

                                @endif

                            </td>

                            <td>

                                @if($project->isComplete())
                                    <span class="badge bg-success">Selesai</span>
                                @elseif($project->deadline)

                                    @php
                                        $deadline =
                                            \Carbon\Carbon::parse(
                                                $project->deadline
                                            );
                                    @endphp

                                    <span class="
                                        @if($deadline->isBefore(today()))
                                            text-danger
                                        @else
                                            text-primary
                                        @endif
                                    ">
                                        {{ $deadline->format('d M Y') }}
                                    </span>

                                @else

                                    <span class="text-muted">

                                        Belum ditentukan

                                    </span>

                                @endif

                            </td>

                            <td>

                                @if($project->isComplete())

                                    <span class="badge bg-success">

                                        Selesai

                                    </span>

                                @elseif($project->status == 'pending')

                                    <span class="badge bg-warning">

                                        Menunggu

                                    </span>

                                @elseif($project->status == 'progress')

                                    <span class="badge bg-info">

                                        Berjalan

                                    </span>

                                @else

                                    <span class="badge bg-danger">

                                        Dibatalkan

                                    </span>

                                @endif

                            </td>

                            <td>

                            <div class="progress" role="progressbar" aria-label="Progress {{ $project->title }}"
                                 aria-valuenow="{{ $project->progress }}" aria-valuemin="0" aria-valuemax="100">

                                <div class="progress-bar
                                    @if($project->status === 'cancelled')
                                        bg-secondary
                                    @elseif($project->progress >= 100)
                                        bg-success
                                    @elseif($project->progress >= 50)
                                        bg-info
                                    @else
                                        bg-warning
                                    @endif"
                                    style="width: {{ $project->progress }}%">

                                    <span>{{ $project->progress }}%</span>

                                </div>

                            </div>

                            </td>

                            <td>
                            <div class="sis-projects__actions" aria-label="Aksi untuk {{ $project->title }}">

                                @if($project->latestInvoice)
                                    <a href="{{ route('invoices.edit', $project->latestInvoice) }}"
                                       aria-label="Edit invoice untuk {{ $project->title }}"
                                       class="btn btn-warning btn-sm">

                                        Edit Invoice

                                    </a>
                                @else
                                    <a href="{{ route('invoices.create', [
                                        'project_id' => $project->id
                                    ]) }}"
                                       aria-label="Buat invoice untuk {{ $project->title }}"
                                       class="btn btn-success btn-sm">

                                        Buat Invoice

                                    </a>
                                @endif

                                <a href="{{ route('project.files', $project->id) }}"
                                   aria-label="Kelola file {{ $project->title }}"
                                   class="btn btn-info btn-sm">

                                    File {{ $project->files_count }}

                                </a>

                                <a href="{{ route('procurement-documents.index', [
                                    'project_id' => $project->id
                                ]) }}"
                                   aria-label="Kelola SPJ {{ $project->title }}"
                                   class="btn btn-primary btn-sm">

                                    SPJ {{ $project->procurement_documents_count }}

                                </a>

                                @if($project->procurement_documents_count === 0 && $project->latestInvoice)
                                    <form method="POST"
                                          action="{{ route('procurement-documents.generate', $project) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Buat paket dokumen rekanan untuk proyek ini sesuai tanggal invoice?')">
                                        @csrf
                                        <button class="btn btn-outline-primary btn-sm">Buat Paket SPJ</button>
                                    </form>
                                @elseif($project->procurement_documents_count > 0)
                                    <form method="POST"
                                          action="{{ route('procurement-documents.package.destroy', $project) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Yakin hapus seluruh {{ $project->procurement_documents_count }} dokumen paket SPJ proyek ini? File bertanda tangan yang sudah diunggah juga akan dihapus. Tindakan ini tidak dapat dibatalkan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm">Hapus Paket SPJ</button>
                                    </form>
                                @else
                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm"
                                            disabled
                                            title="Buat invoice terlebih dahulu">
                                        Buat Paket SPJ
                                    </button>
                                @endif
                                <a href="{{ route('projects.edit', $project->id) }}"
                                   aria-label="Edit proyek {{ $project->title }}"
                                   class="btn btn-warning btn-sm">

                                    Edit

                                </a>

                                <form action="{{ route('projects.destroy', $project->id) }}"
                                      method="POST"
                                      class="d-inline">

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        class="btn btn-danger btn-sm"
                                        type="submit"
                                        aria-label="Hapus proyek {{ $project->title }}"
                                        onclick="return confirm('Yakin hapus proyek?')">

                                        Hapus

                                    </button>

                                </form>
                            </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="9"
                                class="text-center text-muted py-4">

                                Belum ada proyek. Mulai dengan membuat proyek baru.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="mt-4">

            @include('layouts.partials.pagination', ['paginator' => $projects])

        </div>

    </div>

</section>
</div>

@endsection
