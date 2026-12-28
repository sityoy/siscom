@extends('layouts.admin')

@section('page-title', $activeType ? \App\Models\ProcurementDocument::TYPES[$activeType] : 'Dashboard Dokumen Rekanan')

@section('admin-content')

@if(!$activeType)
<div class="row mb-3">
    <div class="col-md-4 mb-3">
        <a href="{{ route('procurement-documents.packages', ['mode' => 'direct']) }}" class="card h-100 text-decoration-none">
            <div class="card-body d-flex align-items-center">
                <div class="bg-primary rounded-circle p-3 mr-3"><i class="fas fa-building text-white fa-lg"></i></div>
                <div><h5 class="font-weight-bold text-dark mb-1">SPJ Dikerjakan SIS.COM</h5><small class="text-muted">Pekerjaan dilaksanakan langsung tanpa vendor utama.</small></div>
            </div>
        </a>
    </div>
    <div class="col-md-4 mb-3">
        <a href="{{ route('procurement-documents.packages', ['mode' => 'third_party']) }}" class="card h-100 text-decoration-none">
            <div class="card-body d-flex align-items-center">
                <div class="bg-warning rounded-circle p-3 mr-3"><i class="fas fa-user-friends text-white fa-lg"></i></div>
                <div><h5 class="font-weight-bold text-dark mb-1">SPJ Rekanan / Vendor</h5><small class="text-muted">Ada pemasok atau pelaksana lain dan pembagian biaya.</small></div>
            </div>
        </a>
    </div>
    <div class="col-md-4 mb-3">
        <a href="{{ route('procurement-documents.tax-documents') }}" class="card h-100 text-decoration-none">
            <div class="card-body d-flex align-items-center">
                <div class="bg-success rounded-circle p-3 mr-3"><i class="fas fa-shield-alt text-white fa-lg"></i></div>
                <div><h5 class="font-weight-bold text-dark mb-1">Dokumen Pajak & PP 55</h5><small class="text-muted">Suket, BPE, tarif PPh, dan status Non-PKP.</small></div>
            </div>
        </a>
    </div>
</div>
@endif

<section class="sis-dashboard__metrics sis-procurement-metrics" aria-label="Ringkasan dokumen rekanan">
    <article class="sis-dashboard__metric sis-dashboard__metric--blue sis-procurement-metric">
        <span class="sis-dashboard__metric-icon"><i class="fas fa-file-contract" aria-hidden="true"></i></span>
        <div>
            <p>Total dokumen</p>
            <strong>{{ number_format($summary['total'], 0, ',', '.') }}</strong>
            <small>Seluruh dokumen rekanan</small>
        </div>
    </article>
    <article class="sis-dashboard__metric sis-dashboard__metric--amber sis-procurement-metric">
        <span class="sis-dashboard__metric-icon"><i class="fas fa-pen-nib" aria-hidden="true"></i></span>
        <div>
            <p>Siap digunakan</p>
            <strong>{{ number_format($summary['ready'], 0, ',', '.') }}</strong>
            <small>Menunggu tanda tangan atau penggunaan</small>
        </div>
    </article>
    <article class="sis-dashboard__metric sis-dashboard__metric--green sis-procurement-metric">
        <span class="sis-dashboard__metric-icon"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
        <div>
            <p>Ditandatangani / selesai</p>
            <strong>{{ number_format($summary['signed'], 0, ',', '.') }}</strong>
            <small>Dokumen yang telah diselesaikan</small>
        </div>
    </article>
    <article class="sis-dashboard__metric sis-dashboard__metric--cyan sis-procurement-metric">
        <span class="sis-dashboard__metric-icon"><i class="fas fa-project-diagram" aria-hidden="true"></i></span>
        <div>
            <p>Project berdokumen</p>
            <strong>{{ number_format($summary['projects'], 0, ',', '.') }}</strong>
            <small>Project dengan dokumen rekanan</small>
        </div>
    </article>
</section>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-1 font-weight-bold">
                {{ $activeType ? \App\Models\ProcurementDocument::TYPES[$activeType] : 'Administrasi Rekanan Sekolah' }}
            </h4>
            <small class="text-muted">
                {{ $activeType ? 'Daftar dokumen dipisahkan berdasarkan jenis agar mudah diperiksa dan diarsipkan.' : 'Kelola surat, BAST, kwitansi, perpajakan, dan paket SPJ per proyek atau invoice.' }}
            </small>
        </div>
        <a href="{{ route('procurement-documents.create', array_filter(['project_id' => request('project_id'), 'invoice_id' => request('invoice_id'), 'type' => $activeType])) }}"
           class="btn btn-primary">
            <i class="fas fa-plus mr-1"></i> Buat Dokumen
        </a>
    </div>

    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form method="GET" class="row mb-4">
            @if(request()->filled('invoice_id'))
                <input type="hidden" name="invoice_id" value="{{ request('invoice_id') }}">
            @endif
            <div class="{{ $activeType ? 'col-md-6' : 'col-md-4' }} mb-2">
                <label>Project</label>
                <select name="project_id" class="form-control">
                    <option value="">Semua project</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) request('project_id') === (string) $project->id)>
                            {{ $project->client->name }} — {{ $project->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            @if(!$activeType)
                <div class="col-md-3 mb-2">
                    <label>Jenis Dokumen</label>
                    <select name="type" class="form-control">
                        <option value="">Semua jenis</option>
                        @foreach(\App\Models\ProcurementDocument::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="{{ $activeType ? 'col-md-4' : 'col-md-3' }} mb-2">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">Semua status</option>
                    @foreach(\App\Models\ProcurementDocument::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mb-2 d-flex align-items-end">
                <button class="btn btn-outline-primary btn-block">Filter</button>
            </div>
        </form>

        @if($selectedProject)
            <div class="mb-3 d-flex flex-wrap">
                <form method="POST" action="{{ route('procurement-documents.generate', $selectedProject) }}" class="mr-2 mb-2"
                      onsubmit="return confirm('Buat seluruh draf dokumen yang belum tersedia untuk project ini?')">
                    @csrf
                    <button class="btn btn-outline-primary">
                        <i class="fas fa-magic mr-1"></i> Lengkapi Paket Otomatis
                    </button>
                </form>
                <a href="{{ route('procurement-documents.package', $selectedProject) }}"
                   class="btn btn-outline-danger mr-2 mb-2" target="_blank">
                    <i class="fas fa-file-pdf mr-1"></i> Cetak Dokumen Pendukung SPJ
                </a>
                @if($selectedProject->procurement_documents_count > 0)
                    <form method="POST"
                          action="{{ route('procurement-documents.package.destroy', $selectedProject) }}"
                          class="mb-2"
                          onsubmit="return confirm('Yakin hapus seluruh {{ $selectedProject->procurement_documents_count }} dokumen paket SPJ project ini? File bertanda tangan yang sudah diunggah juga akan dihapus. Tindakan ini tidak dapat dibatalkan.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger">
                            <i class="fas fa-trash-alt mr-1"></i> Hapus Paket SPJ
                        </button>
                    </form>
                @endif
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nomor/Tanggal</th>
                        <th>Jenis Dokumen</th>
                        <th>Client & Project</th>
                        <th>Nilai</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $document)
                        @php
                            $statusClasses = [
                                'draft' => 'secondary',
                                'ready' => 'info',
                                'awaiting_signature' => 'warning',
                                'signed' => 'success',
                                'paid' => 'primary',
                                'archived' => 'dark',
                            ];
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $document->document_number }}</strong>
                                <small class="d-block text-muted">{{ $document->document_date->format('d M Y') }}</small>
                            </td>
                            <td>{{ $document->type_label }}</td>
                            <td>
                                <strong>{{ $document->recipientName() ?: '—' }}</strong>
                                <small class="d-block text-muted">{{ $document->project?->title ?? ($document->invoiceReference() ? 'Invoice '.$document->invoiceReference() : 'Tanpa proyek') }}</small>
                            </td>
                            <td>Rp {{ number_format($document->amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge badge-{{ $statusClasses[$document->status] ?? 'secondary' }}">
                                    {{ $document->status_label }}
                                </span>
                                @if($document->signed_file_path)
                                    <small class="d-block text-success mt-1"><i class="fas fa-paperclip"></i> Berkas terunggah</small>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                <a href="{{ route('procurement-documents.show', $document) }}" class="btn btn-info btn-sm">Detail</a>
                                <a href="{{ route('procurement-documents.pdf', $document) }}" class="btn btn-danger btn-sm" target="_blank">PDF</a>
                                <form method="POST" action="{{ route('procurement-documents.destroy', $document) }}" class="d-inline"
                                      onsubmit="return confirm('Yakin hapus dokumen {{ $document->document_number }}? File bertanda tangan yang terkait juga akan dihapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm" title="Hapus dokumen">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Belum ada {{ $activeType ? strtolower(\App\Models\ProcurementDocument::TYPES[$activeType]) : 'dokumen rekanan' }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('layouts.partials.pagination', ['paginator' => $documents])
    </div>
</div>

@endsection
