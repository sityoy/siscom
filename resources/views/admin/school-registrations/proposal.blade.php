@extends('layouts.admin')
@section('page-title', 'Proposal Paket Sekolah')
@section('admin-content')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('school-registrations.proposal.pdf') }}" data-no-submit-lock>
        @csrf

        <section class="card" aria-labelledby="proposal-recipient">
            <div class="card-body">
                <h2 class="h5 mb-3" id="proposal-recipient">Penerima dan tanda tangan</h2>
                <div class="form-group">
                    <label for="proposal-format">Format proposal</label>
                    <select class="form-control" id="proposal-format" name="proposal_format" aria-describedby="proposal-format-help">
                        @foreach($formats as $format => $label)
                            <option value="{{ $format }}" @selected(old('proposal_format', 'standard') === $format)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small id="proposal-format-help" class="form-text text-muted">
                        Pilih Opsi 2 untuk mengirim penawaran sebelum mengetahui nama kepala sekolah.
                    </small>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-8">
                        <label for="proposal-school">Nama sekolah</label>
                        <input class="form-control" id="proposal-school" name="school" value="{{ old('school') }}" maxlength="150"
                               placeholder="Contoh: SMK Permata Bunda I Jakarta" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="proposal-date">Tanggal proposal</label>
                        <input class="form-control" type="date" id="proposal-date" name="date"
                               value="{{ old('date', today()->toDateString()) }}" required>
                    </div>
                </div>
                <div class="form-row" id="proposal-school-signature">
                    <div class="form-group col-md-6">
                        <label for="proposal-signer">Nama penandatangan sekolah <small>(opsional)</small></label>
                        <input class="form-control" id="proposal-signer" name="signer" value="{{ old('signer') }}" maxlength="100">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="proposal-title">Jabatan penandatangan sekolah</label>
                        <input class="form-control" id="proposal-title" name="title" value="{{ old('title', 'Kepala Sekolah') }}" maxlength="80">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label for="proposal-company-signature">Tanda tangan PT</label>
                    <select class="form-control" id="proposal-company-signature" name="company_signature_mode"
                            aria-describedby="proposal-signature-help">
                        @foreach($signatureModes as $mode => $label)
                            <option value="{{ $mode }}" @selected(old('company_signature_mode', 'blank') === $mode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small id="proposal-signature-help" class="form-text text-muted">
                        Pilihan stempel memakai gambar PT dari <a href="{{ route('settings.index') }}#tanda-tangan-invoice">Pengaturan Perusahaan</a>.
                    </small>
                </div>
            </div>
        </section>

        <section class="card" aria-labelledby="proposal-pricing">
            <div class="card-body">
                <h2 class="h5 mb-3" id="proposal-pricing">Paket dan tarif</h2>
                <div class="form-group">
                    <label for="proposal-period">Periode harga Portal dan paket gabungan</label>
                    <select class="form-control" id="proposal-period" name="period">
                        @foreach(['bulan', 'semester', 'tahun'] as $period)
                            <option value="{{ $period }}" @selected(old('period') === $period)>Per {{ $period }}</option>
                        @endforeach
                    </select>
                </div>
                <p>Pilih paket yang ditawarkan. Tarif dapat dikosongkan bila masih akan dibahas bersama sekolah.</p>
                @foreach($packages as $key => [$name, $description])
                    <div class="form-row border-top pt-3 pb-2">
                        <div class="col-md-8">
                            <label for="proposal-package-{{ $key }}">
                                <input type="checkbox" id="proposal-package-{{ $key }}" name="packages[]" value="{{ $key }}"
                                       @checked(in_array($key, old('packages', array_keys($packages))))> {{ $name }}
                            </label>
                            <p class="text-muted mb-2">{{ $description }}</p>
                        </div>
                        <div class="form-group col-md-4 mb-2">
                            <label for="proposal-price-{{ $key }}">Tarif {{ $name }} (Rp)</label>
                            <input class="form-control" id="proposal-price-{{ $key }}" name="prices[{{ $key }}]" value="{{ old('prices.'.$key) }}"
                                   type="number" min="0" max="9999999999999">
                        </div>
                    </div>
                @endforeach

                <fieldset class="border rounded p-3 my-3">
                    <legend class="h6 w-auto px-2">Dasar tarif CBT Sekolah saja</legend>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="cbt-basis">Metode tarif</label>
                            <select class="form-control" id="cbt-basis" name="cbt_basis">
                                @foreach($cbtBases as $key => $label)
                                    <option value="{{ $key }}" @selected(old('cbt_basis', 'kesepakatan') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="cbt-units">Jumlah siswa atau ujian <small>(opsional)</small></label>
                            <input class="form-control" id="cbt-units" name="cbt_units" value="{{ old('cbt_units') }}"
                                   type="number" min="1" max="100000">
                        </div>
                    </div>
                    <label for="cbt-note">Ketentuan harga CBT</label>
                    <textarea class="form-control" id="cbt-note" name="cbt_note" rows="2" maxlength="500">{{ old('cbt_note') }}</textarea>
                </fieldset>

                <fieldset>
                    <legend class="h6">Modul untuk paket CBT + Modul Pilihan</legend>
                    @foreach($modules as $key => $label)
                        <label class="mr-3">
                            <input type="checkbox" name="modules[]" value="{{ $key }}" @checked(in_array($key, old('modules', [])))> {{ $label }}
                        </label>
                    @endforeach
                </fieldset>
            </div>
        </section>
        <button class="btn btn-primary" type="submit">Unduh proposal PDF</button>
    </form>
    <script>
        (() => {
            const format = document.getElementById('proposal-format');
            const schoolSignature = document.getElementById('proposal-school-signature');
            const title = document.getElementById('proposal-title');

            function syncFormat() {
                const needsSchoolSignature = format.value === 'standard';
                schoolSignature.classList.toggle('d-none', !needsSchoolSignature);
                schoolSignature.querySelectorAll('input').forEach(input => { input.disabled = !needsSchoolSignature; });
                title.required = needsSchoolSignature;
            }

            format.addEventListener('change', syncFormat);
            syncFormat();
        })();
    </script>
@endsection
