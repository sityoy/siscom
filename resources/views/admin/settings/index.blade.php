@extends('layouts.admin')

@section('page-title', 'Pengaturan Perusahaan')

@section('admin-content')

<div class="card sis-settings-main">

    <div class="card-header">
        <div>
            <h4 class="mb-1 font-weight-bold">Profil Perusahaan</h4>
            <small class="text-muted">Kelola identitas, perpajakan, legalitas, dan informasi yang digunakan pada dokumen.</small>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="#rekening-pembayaran">
            <i class="fas fa-university mr-1" aria-hidden="true"></i> Rekening Pembayaran
        </a>
    </div>

    <form action="{{ route('settings.update') }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf
        @method('PUT')

        <div class="card-body">

            <nav class="sis-settings-nav" aria-label="Navigasi pengaturan perusahaan">
                <a href="#profil-perusahaan">Profil</a>
                <a href="#profil-perpajakan">Perpajakan</a>
                <a href="#legalitas-perusahaan">Legalitas</a>
                <a href="#kontak-perusahaan">Kontak dan logo</a>
                <a href="#rekening-pembayaran">Rekening</a>
                <a href="#tanda-tangan-invoice">Tanda tangan invoice</a>
            </nav>

            <section class="sis-settings-section" id="profil-perusahaan">
                <div class="sis-settings-section__heading">
                    <span class="sis-settings-section__icon"><i class="fas fa-building" aria-hidden="true"></i></span>
                    <div>
                        <h5>Identitas Perusahaan</h5>
                        <p>Nama dan email utama perusahaan.</p>
                    </div>
                </div>
            <div class="row">

                <div class="col-md-6 mb-3">

                    <label>Nama Perusahaan</label>

                    <input type="text"
                           name="company_name"
                           class="form-control"
                           value="{{ $setting->company_name }}">

                </div>

                <div class="col-md-6 mb-3">

                    <label>Email</label>

                    <input type="email"
                           name="company_email"
                           class="form-control"
                           value="{{ $setting->company_email }}">
                </div>

            </div>
            </section>

            <section class="sis-settings-section" id="profil-perpajakan">
                <div class="sis-settings-section__heading">
                    <span class="sis-settings-section__icon"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i></span>
                    <div>
                        <h5>Profil Perpajakan</h5>
                        <p>Pengaturan pajak ini diterapkan pada invoice dan paket SPJ.</p>
                    </div>
                </div>

            <div class="alert alert-info sis-settings-tax-note">
                Pengaturan ini menjadi sumber data otomatis untuk Invoice dan Paket SPJ.
                Status Non-PKP membuat PPN selalu 0 dan aplikasi tidak menerbitkan Faktur Pajak.
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label>Status PKP</label>
                    <select name="tax_status" class="form-control" required>
                        <option value="non_pkp" @selected(old('tax_status', $setting->tax_status ?: 'non_pkp') === 'non_pkp')>Non-PKP</option>
                        <option value="pkp" @selected(old('tax_status', $setting->tax_status) === 'pkp')>PKP</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label>Skema PPh</label>
                    <select name="income_tax_scheme" class="form-control" required>
                        <option value="umkm_final" @selected(old('income_tax_scheme', $setting->income_tax_scheme ?: 'umkm_final') === 'umkm_final')>PPh Final UMKM</option>
                        <option value="normal" @selected(old('income_tax_scheme', $setting->income_tax_scheme) === 'normal')>PPh Normal/Lainnya</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label>Tarif PPh (%)</label>
                    <input type="number" name="income_tax_rate" class="form-control"
                           min="0" max="100" step="0.01"
                           value="{{ old('income_tax_rate', $setting->income_tax_rate ?? 0.50) }}" required>
                </div>

                <div class="col-md-4 mb-3">
                    <input type="hidden" name="pp55_active" value="0">
                    <div class="form-check mt-4 pt-2">
                        <input type="checkbox" name="pp55_active" id="pp55-active"
                               class="form-check-input" value="1"
                               @checked(old('pp55_active', $setting->pp55_active ?? true))>
                        <label class="form-check-label" for="pp55-active">
                            Fasilitas PP 55 aktif
                        </label>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <label>Nomor BPE</label>
                    <input type="text" name="pp55_bpe_number" class="form-control"
                           value="{{ old('pp55_bpe_number', $setting->pp55_bpe_number) }}">
                </div>

                <div class="col-md-4 mb-3">
                    <label>Nomor Kasus Coretax</label>
                    <input type="text" name="pp55_case_number" class="form-control"
                           value="{{ old('pp55_case_number', $setting->pp55_case_number) }}">
                </div>

                <div class="col-md-4 mb-3">
                    <label>Tanggal Berlaku Fasilitas</label>
                    <input type="date" name="pp55_effective_date" class="form-control"
                           value="{{ old('pp55_effective_date', optional($setting->pp55_effective_date)->format('Y-m-d')) }}">
                </div>

                <div class="col-md-8 mb-3">
                    <label>Dokumen BPE (PDF)</label>
                    <input type="file" name="pp55_document" class="form-control" accept="application/pdf">
                    @if($setting->pp55_document)
                        <a href="{{ route('procurement-documents.tax-documents.download', 'bpe') }}"
                           class="btn btn-sm btn-outline-primary mt-2" target="_blank">
                            Lihat dokumen tersimpan
                        </a>
                    @endif
                    <small class="form-text text-muted">Surat Keterangan PP 55 dikelola terpisah melalui menu Rekanan & SPJ → Dokumen Pajak & PP 55.</small>
                </div>
            </div>
            </section>

            <section class="sis-settings-section" id="legalitas-perusahaan">
                <div class="sis-settings-section__heading">
                    <span class="sis-settings-section__icon"><i class="fas fa-stamp" aria-hidden="true"></i></span>
                    <div>
                        <h5>Legalitas dan Penandatangan</h5>
                        <p>Informasi badan usaha dan penanggung jawab dokumen.</p>
                    </div>
                </div>
            <div class="mb-3">

                <label>Nama Legal/Badan Usaha</label>

                <input type="text"
                       name="legal_name"
                       class="form-control"
                       value="{{ old('legal_name', $setting->legal_name) }}"
                       placeholder="Contoh: PT Sityoy IT Solutions">

            </div>

            <div class="row">

                <div class="col-md-6 mb-3">
                    <label>NIB</label>
                    <input type="text" name="nib" class="form-control"
                           value="{{ old('nib', $setting->nib) }}">
                </div>

                <div class="col-md-6 mb-3">
                    <label>NPWP</label>
                    <input type="text" name="npwp" class="form-control"
                           value="{{ old('npwp', $setting->npwp) }}">
                </div>

                <div class="col-md-5 mb-3">
                    <label>Nama Penandatangan</label>
                    <input type="text" name="director_name" class="form-control"
                           value="{{ old('director_name', $setting->director_name) }}"
                           placeholder="Nama direktur/pimpinan">
                </div>

                <div class="col-md-4 mb-3">
                    <label>Jabatan</label>
                    <input type="text" name="director_title" class="form-control"
                           value="{{ old('director_title', $setting->director_title) }}"
                           placeholder="Direktur/Pimpinan">
                    <small class="form-text text-muted">
                        Simpan dalam Bahasa Indonesia. Jabatan perusahaan dan sekolah seperti Direktur, Manajer,
                        Komisaris, Kepala Sekolah, Wakasek, serta Bendahara otomatis diterjemahkan pada Invoice PDF English.
                    </small>
                </div>

                <div class="col-md-3 mb-3">
                    <label>Kota Penandatanganan</label>
                    <input type="text" name="city" class="form-control"
                           value="{{ old('city', $setting->city) }}"
                           placeholder="Tangerang">
                </div>

            </div>
            </section>

            <section class="sis-settings-section" id="kontak-perusahaan">
                <div class="sis-settings-section__heading">
                    <span class="sis-settings-section__icon"><i class="fas fa-address-card" aria-hidden="true"></i></span>
                    <div>
                        <h5>Kontak dan Identitas Visual</h5>
                        <p>Saluran resmi, alamat, website, dan logo perusahaan.</p>
                    </div>
                </div>
            <div class="mb-3">
                <label>No. WhatsApp</label>
                <input type="text" name="company_phone" class="form-control" value="{{ $setting->company_phone }}">
            </div>
            <div class="mb-3">

                <label>Instagram</label>

                <input type="text"
                    name="instagram"
                    class="form-control"
                    value="{{ $setting->instagram }}">

            </div>

            <div class="mb-3">

                <label>LinkedIn</label>

                <input type="text"
                    name="linkedin"
                    class="form-control"
                    value="{{ $setting->linkedin }}">

            </div>

            <div class="mb-3">

                <label>Facebook</label>

                <input type="text"
                    name="facebook"
                    class="form-control"
                    value="{{ $setting->facebook }}">

            </div>


            <div class="mb-3">

                <label>Alamat</label>

                <textarea
                    name="company_address"
                    class="form-control"
                    rows="3">{{ $setting->company_address }}</textarea>

            </div>

            <div class="mb-3">

                <label>Website</label>

                <input type="text"
                    name="website"
                    class="form-control"
                    value="{{ $setting->website }}">

            </div>

            <div class="mb-3">

                <label>Logo Perusahaan</label>

                <input type="file"
                    name="logo"
                    class="form-control">

                    @if($setting->logo)

                        <div class="mt-2">

                            <img
                                src="{{ asset('storage/'.$setting->logo) }}"
                                style="max-height:100px;">

                        </div>

                    @endif

                <small class="text-muted">

                Format:
                PNG, JPG, JPEG, WEBP
                (Maksimal 2 MB)

                </small>

            </div>
            </section>

        </div>


        <div class="card-footer d-flex justify-content-between">

            <a href="{{ route('admin.dashboard') }}"
            class="btn btn-secondary">

                <i class="fas fa-arrow-left"></i>
                Kembali

            </a>

            <button class="btn btn-primary">

                <i class="fas fa-save"></i>
                Simpan Pengaturan

            </button>

        </div>

    </form>

</div>

@include('admin.settings._bank-accounts')

@role('super_admin')
    @include('admin.settings._invoice-artwork', ['artworkReady' => app(\App\Services\InvoiceApprovalArtwork::class)->exists()])
@endrole

@endsection
