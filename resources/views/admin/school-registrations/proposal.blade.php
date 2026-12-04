@extends('layouts.admin')
@section('page-title', 'Proposal dan Penawaran Sekolah')
@section('admin-content')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <a class="btn btn-outline-secondary mb-3" href="{{ route('school-registrations.offers.index') }}">Daftar surat dan arsip</a>

    <form method="post" action="{{ route('school-registrations.proposal.pdf') }}" data-no-submit-lock>
        @csrf
        <input type="hidden" name="submission_token" value="{{ old('submission_token', $submissionToken) }}">

        <section class="card" aria-labelledby="proposal-recipient">
            <div class="card-body">
                <h2 class="h5 mb-3" id="proposal-recipient">Penerima dan tanda tangan</h2>
                <div class="form-group">
                    <label for="proposal-format">Format proposal</label>
                    <select class="form-control" id="proposal-format" name="proposal_format" aria-describedby="proposal-format-help">
                        @foreach($formats as $format => $label)
                            <option value="{{ $format }}" @selected(old('proposal_format', request('format') === 'penawaran' ? 'principal' : 'standard') === $format)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small id="proposal-format-help" class="form-text text-muted">
                        Pilih Opsi 2 untuk mengirim penawaran sebelum mengetahui nama kepala sekolah.
                    </small>
                </div>
                <div class="form-group">
                    <label for="proposal-client">Data sekolah</label>
                    <select class="form-control" id="proposal-client" name="client_id">
                        <option value="">Isi data sekolah secara manual</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" data-school="{{ $client->signatureCompanyName() }}"
                                    data-signer="{{ $client->authorized_official_name }}" data-title="{{ $client->authorized_official_title }}"
                                    @selected((string) old('client_id') === (string) $client->id)>{{ $client->signatureCompanyName() }}</option>
                        @endforeach
                    </select>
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
                <div class="form-group" id="proposal-manual-number">
                    <label for="proposal-letter-number">Nomor surat <small>(opsional)</small></label>
                    <input class="form-control" id="proposal-letter-number" name="letter_number" maxlength="80" value="{{ old('letter_number') }}">
                </div>
                <p class="text-muted d-none" id="proposal-number-note">Nomor surat diberikan otomatis saat penawaran diterbitkan.</p>
                <div class="border rounded p-3 mb-3">
                    <div class="font-weight-bold">Tujuan penawaran</div>
                    <div>Kepada Yth.</div>
                    <div id="proposal-recipient-title">Kepala Sekolah</div>
                    <div id="proposal-recipient-school" class="font-weight-bold">Nama sekolah</div>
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
                    <label for="proposal-period">Periode biaya Portal dan modul</label>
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
                                       @checked(in_array($key, (array) old('packages', array_diff(array_keys($packages), ['website'])), true))> {{ $name }}
                            </label>
                            <p class="text-muted mb-2">{{ $description }}</p>
                            @if(in_array($key, \App\Support\SchoolOfferPricing::WITH_CBT, true))
                                <p class="small font-weight-bold mb-2" data-cbt-total="{{ $key }}" aria-live="polite"></p>
                            @endif
                        </div>
                        @if($key !== 'cbt')
                            <div class="form-group col-md-4 mb-2">
                                <label for="proposal-price-{{ $key }}">{{ \App\Support\SchoolOfferPricing::SERVICE_LABELS[$key] }} (Rp)</label>
                                <input class="form-control" id="proposal-price-{{ $key }}" name="prices[{{ $key }}]" value="{{ old('prices.'.$key) }}"
                                       type="number" min="0" max="9999999999999">
                            </div>
                        @endif
                    </div>
                @endforeach

                <fieldset class="border rounded p-3 my-3" id="proposal-cbt-rates">
                    <legend class="h6 w-auto px-2">Tarif CBT untuk semua paket yang mencakup CBT</legend>
                    <p class="small text-muted">Total paket dihitung dari tarif CBT × jumlah siswa, ditambah biaya modul pilihan atau Portal Sekolah sesuai paket.</p>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="cbt-rate">Tarif CBT per siswa (Rp)</label>
                            <input class="form-control" id="cbt-rate" name="cbt_rate" type="number" min="0"
                                max="9999999999999" value="{{ old('cbt_rate', old('prices.cbt')) }}">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="cbt-units">Jumlah siswa</label>
                            <input class="form-control" id="cbt-units" name="cbt_units" value="{{ old('cbt_units') }}"
                                   type="number" min="1" max="100000">
                        </div>
                    </div>
                    <label for="cbt-note">Ketentuan harga CBT</label>
                    <textarea class="form-control" id="cbt-note" name="cbt_note" rows="2" maxlength="500">{{ old('cbt_note') }}</textarea>
                </fieldset>

                <fieldset id="proposal-modules" class="border rounded p-3" aria-describedby="proposal-modules-help">
                    <legend class="h6 w-auto px-2">Modul untuk paket CBT + Modul Pilihan</legend>
                    <p class="text-muted mb-2" id="proposal-modules-help">Pilih minimal 1 dan maksimal 3 modul portal. CBT sudah termasuk dalam paket.</p>
                    <p class="small font-weight-bold mb-2" id="proposal-modules-count" role="status"></p>
                    <div class="form-row">
                        @foreach($modules as $key => $label)
                            <div class="col-sm-6 col-xl-4 mb-2">
                                <label class="d-flex align-items-center border rounded px-2 py-2 mb-0">
                                    <input class="mr-2" type="checkbox" name="modules[]" value="{{ $key }}" @checked(in_array($key, (array) old('modules', [])))> {{ $label }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @if($errors->has('modules') || $errors->has('modules.*'))
                        <p class="text-danger small mb-2" role="alert">{{ $errors->first('modules') ?: $errors->first('modules.*') }}</p>
                    @endif
                    <p class="text-muted mt-2 mb-0">{{ $moduleNotice }}</p>
                </fieldset>

                <fieldset id="proposal-website-features" class="border rounded p-3 mt-3">
                    <legend class="h6 w-auto px-2">Cakupan Website Sekolah</legend>
                    <p class="small text-muted">Pilih halaman dan fitur yang akan dikerjakan untuk sekolah. Biaya pembuatan ditawarkan sekali bayar.</p>
                    @foreach($websiteFeatures as $code => $feature)
                        <label class="d-block mb-2">
                            <input type="checkbox" name="website_features[]" value="{{ $code }}"
                                   @checked(in_array($code, (array) old('website_features', []), true))> {{ $feature }}
                        </label>
                    @endforeach
                </fieldset>
            </div>
        </section>
        <p class="small text-muted">PDF dan Word mencakup tabel harga dan katalog layanan sesuai paket yang ditawarkan.</p>
        <div class="d-flex flex-wrap proposal-actions">
            <button class="btn btn-outline-primary" id="proposal-pdf" type="submit" name="output" value="pdf">Unduh PDF</button>
            <button class="btn btn-outline-primary" id="proposal-word" type="submit" name="output" value="docx">Unduh Word</button>
            <button class="btn btn-outline-secondary" id="proposal-print" type="submit" name="output" value="print" formtarget="_blank">Buka untuk cetak</button>
            <button class="btn btn-primary d-none" id="offer-finalize" type="submit" name="output" value="finalize">Terbitkan surat</button>
        </div>
    </form>
    <script>
        (() => {
            const format = document.getElementById('proposal-format');
            const schoolSignature = document.getElementById('proposal-school-signature');
            const title = document.getElementById('proposal-title');
            const client = document.getElementById('proposal-client');
            const school = document.getElementById('proposal-school');
            const signer = document.getElementById('proposal-signer');
            const optionalPackage = document.getElementById('proposal-package-pilihan');
            const moduleGroup = document.getElementById('proposal-modules');
            const modules = [...moduleGroup.querySelectorAll('input[type=checkbox]')];
            const moduleCount = document.getElementById('proposal-modules-count');
            const cbtFields = document.getElementById('proposal-cbt-rates');
            const websiteFields = document.getElementById('proposal-website-features');
            const websitePackage = document.getElementById('proposal-package-website');
            const websiteChoices = [...websiteFields.querySelectorAll('input')];
            const currency = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', maximumFractionDigits: 0});
            const number = field => /^\d+$/.test(field.value) ? BigInt(field.value) : null;

            function syncPricing() {
                const rate = number(document.getElementById('cbt-rate'));
                const students = number(document.getElementById('cbt-units'));
                const subtotal = rate === null || students === null ? null : rate * students;
                let hasCbt = false;
                document.querySelectorAll('[data-cbt-total]').forEach(output => {
                    const key = output.dataset.cbtTotal;
                    const enabled = document.getElementById('proposal-package-' + key).checked;
                    hasCbt ||= enabled;
                    const fee = key === 'cbt' ? 0n : number(document.getElementById('proposal-price-' + key));
                    output.textContent = enabled && subtotal !== null && fee !== null ? 'Total ' + currency.format(subtotal + fee) : '';
                });
                cbtFields.hidden = cbtFields.disabled = !hasCbt;

                websiteFields.hidden = websiteFields.disabled = !websitePackage.checked;
                websiteChoices[0].setCustomValidity(websitePackage.checked && !websiteChoices.some(input => input.checked)
                    ? 'Pilih minimal satu fitur Website Sekolah.' : '');
            }

            function syncRecipient() {
                document.getElementById('proposal-recipient-title').textContent =
                    format.value === 'principal' ? 'Kepala Sekolah' : (title.value.trim() || 'Kepala Sekolah');
                document.getElementById('proposal-recipient-school').textContent = school.value.trim() || 'Nama sekolah';
            }

            function syncModules() {
                const count = modules.filter(input => input.checked).length;
                const enabled = optionalPackage.checked;
                moduleGroup.disabled = !enabled;
                moduleGroup.hidden = !enabled;
                modules.forEach(input => { input.disabled = enabled && count >= 3 && !input.checked; });
                moduleCount.textContent = count === 3 ? '3 dari 3 modul dipilih. Hapus satu centang untuk mengganti pilihan.' : `${count} dari 3 modul dipilih.`;
                const message = count === 0 ? 'Pilih minimal 1 modul.' : (count > 3 ? 'Pilih maksimal 3 modul.' : '');
                const checkedModule = modules.find(input => input.checked) || modules[0];
                modules.forEach(input => input.setCustomValidity(enabled && input === checkedModule ? message : ''));
            }

            function syncFormat() {
                const needsSchoolSignature = format.value === 'standard';
                schoolSignature.classList.toggle('d-none', !needsSchoolSignature);
                schoolSignature.querySelectorAll('input').forEach(input => { input.disabled = !needsSchoolSignature; });
                title.required = needsSchoolSignature;
                document.getElementById('proposal-manual-number').classList.toggle('d-none', !needsSchoolSignature);
                document.getElementById('proposal-letter-number').disabled = !needsSchoolSignature;
                document.getElementById('proposal-number-note').classList.toggle('d-none', needsSchoolSignature);
                document.getElementById('offer-finalize').classList.toggle('d-none', needsSchoolSignature);
                document.getElementById('offer-finalize').disabled = needsSchoolSignature;
                document.getElementById('proposal-pdf').textContent = needsSchoolSignature ? 'Unduh PDF' : 'Unduh draf PDF';
                document.getElementById('proposal-word').textContent = needsSchoolSignature ? 'Unduh Word' : 'Unduh draf Word';
                document.getElementById('proposal-print').textContent = needsSchoolSignature ? 'Buka untuk cetak' : 'Pratinjau draf';
                syncRecipient();
            }

            client.addEventListener('change', () => {
                const option = client.selectedOptions[0];
                school.readOnly = client.value !== '';
                if (client.value) {
                    school.value = option.dataset.school;
                    title.value = option.dataset.title || 'Kepala Sekolah';
                    signer.value = option.dataset.signer || '';
                }
                syncRecipient();
            });
            [title, school].forEach(input => input.addEventListener('input', syncRecipient));
            format.addEventListener('change', syncFormat);
            optionalPackage.addEventListener('change', syncModules);
            moduleGroup.addEventListener('change', syncModules);
            optionalPackage.form.addEventListener('input', syncPricing);
            school.readOnly = client.value !== '';
            syncFormat();
            syncModules();
            syncPricing();
        })();
    </script>
@endsection
