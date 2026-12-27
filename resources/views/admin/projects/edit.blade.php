@extends('layouts.admin')

@section('page-title', 'Edit Proyek')

@section('admin-content')

<div class="sis-projects">
<section class="card sis-projects__card sis-projects__form-card">

    <div class="card-header sis-projects__heading">
        <div>
            <span class="sis-projects__eyebrow">Manajemen proyek</span>
            <h2 class="mb-1">Edit proyek</h2>
            <p class="mb-0 text-muted">Perbarui informasi, progress, dan ketentuan proyek.</p>
        </div>
        <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i>Kembali ke proyek
        </a>

    </div>

    <form action="{{ route('projects.update', $project->id) }}"
          method="POST">

        @csrf
        @method('PUT')

        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger" role="alert" aria-labelledby="project-errors-title">
                    <strong id="project-errors-title">Periksa kembali data proyek.</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row">

                {{-- CLIENT --}}
                <div class="col-md-6 mb-3">

                    <label for="project-client">Client</label>

                    <select name="client_id"
                            id="project-client"
                            class="form-control @error('client_id') is-invalid @enderror"
                            required>

                        @foreach($clients as $client)

                            <option value="{{ $client->id }}"
                                @selected((string) old('client_id', $project->client_id) === (string) $client->id)>

                                {{ $client->company ?: $client->name }}

                            </option>

                        @endforeach

                    </select>
                    @error('client_id') <div class="invalid-feedback">{{ $message }}</div> @enderror

                </div>

                {{-- STATUS --}}
                <div class="col-md-6 mb-3">

                    <label for="project-status">Status</label>

                    <select name="status"
                            id="project-status"
                            class="form-control @error('status') is-invalid @enderror">

                        <option value="pending" @selected(old('status', $project->status) === 'pending')>Menunggu</option>

                        <option value="progress" @selected(old('status', $project->status) === 'progress')>Berjalan</option>

                        <option value="completed" @selected(old('status', $project->status) === 'completed')>Selesai</option>

                        <option value="cancelled" @selected(old('status', $project->status) === 'cancelled')>Dibatalkan</option>

                    </select>
                    <small class="form-text text-muted">Progress 0% berarti Menunggu, 1-99% Berjalan, dan 100% Selesai. Status Dibatalkan dapat dipilih manual.</small>
                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror

                </div>

            </div>

            <div class="mb-3">

                <label for="project-title">Nama proyek</label>

                <input type="text"
                       id="project-title"
                       name="title"
                       class="form-control @error('title') is-invalid @enderror"
                       value="{{ old('title', $project->title) }}"
                       maxlength="255"
                       required>
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror

            </div>

            <div class="mb-3">

                <label for="project-description">Deskripsi</label>

                <textarea name="description"
                          id="project-description"
                          class="form-control"
                          rows="4"
                          maxlength="10000">{{ old('description', $project->description) }}</textarea>
                @error('description') <div class="text-danger small mt-1">{{ $message }}</div> @enderror

            </div>

            <div class="row">

                <div class="col-md-6 mb-3">

                    <label for="project-budget">Anggaran (Rp)</label>

                    <input type="number"
                           name="budget"
                           id="project-budget"
                           min="0"
                           max="9999999999999"
                           step="0.01"
                           class="form-control @error('budget') is-invalid @enderror"
                           value="{{ \App\Support\Rupiah::input(old('budget', $project->budget)) }}">
                    @error('budget') <div class="invalid-feedback">{{ $message }}</div> @enderror

                </div>

                <div class="col-md-6 mb-3">

                    <label for="project-progress">Progress (%)</label>

                    <input type="number"
                        name="progress"
                        id="project-progress"
                        class="form-control @error('progress') is-invalid @enderror"
                        value="{{ old('progress', $project->progress ?? 0) }}"
                        min="0"
                        max="100">
                    @error('progress') <div class="invalid-feedback">{{ $message }}</div> @enderror

                </div>

                <div class="col-md-6 mb-3">

                    <label for="project-deadline">Tenggat waktu</label>

                    <input type="date"
                           name="deadline"
                           class="form-control @error('deadline') is-invalid @enderror"
                           id="project-deadline"
                           value="{{ old('deadline', $project->deadline ? \Carbon\Carbon::parse($project->deadline)->format('Y-m-d') : '') }}">
                    @error('deadline') <div class="invalid-feedback">{{ $message }}</div> @enderror

                </div>

            </div>

            <hr>

            <h3 class="h5 font-weight-bold">Denda keterlambatan pembayaran</h3>

            <div class="form-check mb-3">

                <input type="hidden"
                       name="late_fee_active"
                       value="0">

                <input type="checkbox"
                       name="late_fee_active"
                       id="late_fee_active"
                       class="form-check-input"
                       value="1"
                       @checked(old('late_fee_active', $project->late_fee_active))>

                <label class="form-check-label"
                       for="late_fee_active">

                    Aktifkan denda

                </label>

            </div>

            <div class="row">

                <div class="col-md-6 mb-3">

                    <label for="project-late-fee">Denda per 30 hari (Rp)</label>

                    <input type="number"
                           name="late_fee_per_month"
                           id="project-late-fee"
                           class="form-control @error('late_fee_per_month') is-invalid @enderror"
                           value="{{ \App\Support\Rupiah::input(old('late_fee_per_month', $project->late_fee_per_month ?? 100000)) }}"
                           min="0"
                           max="9999999999999"
                           step="1000">

                    @error('late_fee_per_month')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                </div>

                <div class="col-md-6 mb-3 d-flex align-items-end">

                    <small class="text-muted">Berlaku pada invoice yang terlambat; perhitungan dilakukan per 30 hari.</small>

                </div>

            </div>

        </div>

        <div class="card-footer sis-projects__form-footer">
            <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button class="btn btn-primary" type="submit">
                <i class="fas fa-save mr-2" aria-hidden="true"></i>Simpan perubahan
            </button>
        </div>

    </form>

</section>
</div>

@endsection
