@extends('layouts.admin')

@section('page-title', $agreement->exists ? 'MoU Kerja Sama' : 'Buat MoU dari Invoice')

@section('admin-content')
<div class="card">
    <div class="card-header d-flex align-items-center flex-wrap">
        <h2 class="card-title font-weight-bold mr-3">{{ $agreement->number ?? ($agreement->exists ? 'Draf MoU' : 'Draf MoU Baru') }}</h2>
        @if($agreement->exists)
            <span class="badge badge-{{ $agreement->finalized_at ? 'success' : 'warning' }}">{{ $agreement->finalized_at ? 'Final' : 'Draf' }}</span>
            <a class="btn btn-sm btn-outline-success ml-auto" href="{{ route('agreements.pdf', $agreement) }}">
                {{ $agreement->finalized_at ? 'Unduh PDF Final' : 'Unduh PDF Draf' }}
            </a>
        @endif
    </div>
    <div class="card-body">
        <dl class="row mb-3">
            <dt class="col-sm-4">Invoice Sumber</dt>
            <dd class="col-sm-8">
                {{ $agreement->invoice_reference ?? $invoice->invoice_number }}
                @if($agreement->exists && !$agreement->invoice_id)
                    <span class="text-muted">(invoice sumber dihapus)</span>
                @endif
            </dd>
            <dt class="col-sm-4">Client</dt>
            <dd class="col-sm-8">{{ $agreement->client_name ?? $invoice->recipientName() }}</dd>
            <dt class="col-sm-4">Nilai Bruto Referensi</dt>
            <dd class="col-sm-8">Rp {{ number_format((float) ($agreement->invoice_total ?? $invoice->grand_total), 0, ',', '.') }}</dd>
        </dl>

        @unless($agreement->exists)
            <div class="mb-3">
                <div class="d-flex align-items-center flex-wrap" aria-label="Format draf">
                    <span class="mr-2 mb-1">Format draf</span>
                    @php($templates = ['umum' => 'Umum', 'cbt' => 'Template CBT'])
                    @if($goodsCategories->isNotEmpty())
                        @php($templates = ['pengadaan' => 'Pengadaan Barang'] + $templates)
                    @endif
                    @foreach($templates as $key => $label)
                        <a href="{{ route('agreements.create', ['invoice' => $invoice, 'template' => $key]) }}"
                           class="btn btn-sm mr-1 mb-1 {{ $template === $key ? 'btn-primary' : 'btn-outline-primary' }}"
                           @if($template === $key) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </div>
                @if($goodsCategories->isNotEmpty())
                    <div class="mt-1">
                        <span class="small text-muted mr-1">Jenis barang terdeteksi</span>
                        @foreach($goodsCategories as $category)
                            <span class="badge badge-info mr-1 mb-1">{{ $category }}</span>
                        @endforeach
                    </div>
                @endif
                @if($template === 'cbt')
                    <small class="d-block text-muted mt-1">Isi jumlah peserta untuk menghitung biaya per periode. Periksa ketentuan dan rekening sebelum menyimpan.</small>
                @endif
            </div>
        @endunless

        <form method="POST" action="{{ $agreement->exists ? route('agreements.update', $agreement) : route('agreements.store', $invoice) }}">
            @csrf
            @if($agreement->exists)
                @method('PUT')
            @endif
            <fieldset @disabled($agreement->finalized_at !== null)>
                <div class="form-group">
                    <label for="mou-title">Judul Kerja Sama</label>
                    <input id="mou-title" name="title" class="form-control" maxlength="180" required value="{{ old('title', $agreement->title) }}">
                </div>
                <div class="form-row">
                    @foreach(['document_date' => 'Tanggal MoU', 'starts_on' => 'Awal Masa Berlaku', 'ends_on' => 'Akhir Masa Berlaku'] as $field => $label)
                        <div class="form-group col-md-3">
                            <label for="mou-{{ $field }}">{{ $label }}</label>
                            <input type="date" id="mou-{{ $field }}" name="{{ $field }}" class="form-control" required
                                   value="{{ old($field, $agreement->{$field}?->toDateString()) }}">
                        </div>
                    @endforeach
                    <div class="form-group col-md-3">
                        <label for="mou-city">Kota Penandatanganan</label>
                        <input id="mou-city" name="city" class="form-control" maxlength="100" required value="{{ old('city', $agreement->city) }}">
                    </div>
                </div>
                @foreach(['scope' => ['Ruang Lingkup', \App\Models\Agreement::MAX_SCOPE_LENGTH], 'payment_terms' => ['Ketentuan Pembayaran', 1600], 'additional_terms' => ['Ketentuan Tambahan (opsional)', 2400]] as $field => [$label, $limit])
                    <div class="form-group">
                        <label for="mou-{{ $field }}">{{ $label }}</label>
                        <textarea id="mou-{{ $field }}" name="{{ $field }}" class="form-control" rows="{{ $field === 'scope' ? 9 : 4 }}" maxlength="{{ $limit }}"
                                  @required($field !== 'additional_terms')>{{ old($field, $agreement->{$field}) }}</textarea>
                        @if($field === 'scope' && !$agreement->exists)
                            <small class="form-text text-muted">Uraian, jumlah, satuan, dan spesifikasi diambil dari invoice. Periksa rincian sebelum menyimpan.</small>
                        @endif
                    </div>
                @endforeach
                @if(($template ?? null) !== 'pengadaan')
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="mou-student-count">Jumlah Peserta CBT per Periode</label>
                            <input type="number" name="details[student_count]" id="mou-student-count" class="form-control" min="1" max="1000000"
                                   value="{{ old('details.student_count', $agreement->details['student_count'] ?? null) }}">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="mou-student-rate">Tarif per Siswa (Rp)</label>
                            <input type="number" name="details[fee_per_student]" id="mou-student-rate" class="form-control" min="1" max="1000000000"
                                   value="{{ \App\Support\Rupiah::input(old('details.fee_per_student', $agreement->details['fee_per_student'] ?? null)) }}">
                        </div>
                    </div>
                    <p class="small text-muted">Isi kedua kolom untuk mencantumkan biaya CBT per periode, lalu cocokkan hasilnya dengan invoice sumber di PDF draf. Kosongkan keduanya jika tarif per siswa tidak berlaku.</p>
                @endif

                <h3 class="h5 mt-4">Pasal Kerja Sama</h3>
                @foreach(\App\Models\Agreement::CLAUSES as $key => $label)
                    <div class="form-group">
                        <label for="mou-detail-{{ $key }}">{{ $label }}</label>
                        <textarea id="mou-detail-{{ $key }}" name="details[{{ $key }}]" class="form-control" rows="3"
                                  maxlength="2400">{{ old('details.'.$key, $agreement->details[$key] ?? null) }}</textarea>
                    </div>
                @endforeach

                <h3 class="h5 mt-4">Identitas dan Penandatangan</h3>
                <div class="form-row">
                    @foreach(['provider' => 'Penyedia', 'client' => 'Client'] as $side => $label)
                        <div class="form-group col-md-6">
                            <label for="mou-{{ $side }}-address">Alamat {{ $label }}</label>
                            <input id="mou-{{ $side }}-address" name="details[{{ $side }}_address]" class="form-control" maxlength="350"
                                   value="{{ old('details.'.$side.'_address', $agreement->details[$side.'_address'] ?? null) }}">
                            <label for="mou-{{ $side }}-signer" class="mt-2">Nama Penandatangan {{ $label }}</label>
                            <input id="mou-{{ $side }}-signer" name="{{ $side }}_signer" class="form-control" maxlength="150" required
                                   value="{{ old($side.'_signer', $agreement->{$side.'_signer'}) }}">
                            <label for="mou-{{ $side }}-title" class="mt-2">Jabatan {{ $label }}</label>
                            <input id="mou-{{ $side }}-title" name="{{ $side }}_title" class="form-control" maxlength="150" required
                                   value="{{ old($side.'_title', $agreement->{$side.'_title'}) }}">
                        </div>
                    @endforeach
                </div>
                @unless($agreement->finalized_at)
                    <button type="submit" class="btn btn-primary">Simpan Draf</button>
                @endunless
            </fieldset>
        </form>
        @if($agreement->exists && !$agreement->finalized_at)
            <form class="mt-3" method="POST" action="{{ route('agreements.finalize', $agreement) }}"
                  onsubmit="return confirm('Finalkan draf terakhir yang sudah disimpan? MoU akan terkunci dan tampil di portal client.')">
                @csrf
                <p class="small text-muted mb-2">Simpan perubahan dan periksa PDF draf. Nomor resmi diberikan saat finalisasi.</p>
                <button type="submit" class="btn btn-outline-success">Finalkan MoU</button>
            </form>
        @endif
    </div>
    <div class="card-footer d-flex align-items-center flex-wrap">
        <a href="{{ route($agreement->exists ? 'agreements.index' : 'invoices.index') }}" class="btn btn-outline-secondary">Kembali</a>
        @if($agreement->exists)
            <form method="POST" action="{{ route('agreements.destroy', $agreement) }}" class="ml-auto pl-2"
                  onsubmit="return confirm('Hapus permanen MoU ini? Dokumen akan hilang dari portal client dan tidak dapat dipulihkan melalui SIS.COM. Invoice sumber tetap tersimpan.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Hapus MoU Permanen</button>
            </form>
        @endif
    </div>
</div>
@endsection
