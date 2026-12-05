@extends('layouts.admin')
@section('page-title', 'Kesepakatan Penawaran')
@section('admin-content')
    <a class="btn btn-outline-secondary mb-3" href="{{ route('school-registrations.offers.index', $offer->archived_at ? ['arsip' => 1] : []) }}">Kembali ke daftar surat</a>
    <div class="card"><div class="card-body">
        <h1 class="h4">{{ $offer->school }}</h1>
        <p>{{ $offer->letter_number }}</p>
        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        @if($offer->accepted_on)
            @php($terms = $offer->acceptance)
            <dl>
                <dt>Tanggal kesepakatan</dt><dd>{{ $offer->accepted_on->locale('id')->translatedFormat('d F Y') }}</dd>
                <dt>Paket</dt><dd>{{ $terms['package_name'] }}</dd>
                @if(!empty($terms['module_names']))
                    <dt>Modul disepakati</dt><dd><ul class="pl-4">@foreach($terms['module_names'] as $module)<li>{{ $module }}</li>@endforeach</ul></dd>
                @endif
                @if(array_key_exists('total', $terms))
                    @if($terms['cbt_subtotal'] !== null)
                        <dt>CBT per siswa</dt>
                        <dd>{{ number_format($terms['units'], 0, ',', '.') }} siswa × {{ \App\Support\SchoolOfferPricing::rupiah($terms['cbt_rate']) }} = {{ \App\Support\SchoolOfferPricing::rupiah($terms['cbt_subtotal']) }}</dd>
                    @endif
                    @if($terms['amount'] !== null)
                        <dt>{{ \App\Support\SchoolOfferPricing::SERVICE_LABELS[$terms['package']] }}</dt>
                        <dd>{{ \App\Support\SchoolOfferPricing::rupiah($terms['amount']) }} · {{ $terms['basis_label'] }}</dd>
                    @endif
                    @if($terms['website_fee'] !== null)
                        <dt>Website Sekolah</dt>
                        <dd>
                            {{ \App\Support\SchoolOfferPricing::rupiah($terms['website_fee']) }} · Sekali bayar
                            <ul class="pl-4">@foreach($terms['website_feature_names'] as $feature)<li>{{ $feature }}</li>@endforeach</ul>
                        </dd>
                    @endif
                    <dt>Total kesepakatan</dt><dd class="font-weight-bold">{{ \App\Support\SchoolOfferPricing::rupiah($terms['total']) }}</dd>
                @else
                    <dt>Tarif</dt><dd>{{ \App\Support\SchoolOfferPricing::rupiah($terms['amount']) }} · {{ $terms['basis_label'] }}</dd>
                    @if($terms['units'])
                        <dt>Jumlah dan total</dt><dd>{{ number_format($terms['units'], 0, ',', '.') }} {{ $terms['basis'] }} · {{ \App\Support\SchoolOfferPricing::rupiah($terms['amount'] * $terms['units']) }}</dd>
                    @endif
                @endif
                @if($terms['note'])<dt>Ketentuan</dt><dd class="text-break">{{ $terms['note'] }}</dd>@endif
            </dl>
        @elseif($offer->archived_at)
            <p class="mb-0">Surat ini sudah diarsipkan.</p>
        @else
            @if($offer->proposal_details === null)
                <p class="text-muted">Untuk surat lama, cocokkan paket dan modul dengan PDF penawaran sebelum menyimpan.</p>
            @endif
            @php($initialPackage = old('package', count($packages) === 1 ? array_key_first($packages) : ''))
            <form method="post" action="{{ route('school-registrations.offers.acceptance.store', $offer) }}"
                onsubmit="return confirm('Simpan paket, modul, dan tarif yang sudah disepakati?')">
                @csrf
                <div class="form-row">
                    <label class="col-md mb-3">Paket yang disepakati
                        <select class="form-control" name="package" id="accepted-package" required>
                            <option value="">Pilih paket</option>
                            @foreach($packages as $code => [$name])
                                <option value="{{ $code }}" @selected($initialPackage === $code)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="col-md mb-3">Tanggal kesepakatan
                        <input class="form-control" type="date" name="accepted_on" required min="{{ $offer->letter_date->toDateString() }}"
                            max="{{ today()->toDateString() }}" value="{{ old('accepted_on', today()->toDateString()) }}">
                    </label>
                </div>
                @if(isset($packages['pilihan']))
                    <fieldset id="accepted-modules" class="border rounded p-3 mb-3">
                        <legend class="h6 w-auto px-2">Modul portal yang disepakati</legend>
                        <p class="small mb-2">Pilih minimal 1 dan maksimal 3 modul. CBT Sekolah sudah termasuk dalam paket.</p>
                        @foreach($modules as $code => $name)
                            <label class="mr-3"><input type="checkbox" name="modules[]" value="{{ $code }}"
                                @checked(in_array($code, (array) old('modules', $offer->proposal_details['modules'] ?? []), true))> {{ $name }}</label>
                        @endforeach
                    </fieldset>
                @endif
                <fieldset id="accepted-cbt" class="border rounded p-3 mb-3">
                    <legend class="h6 w-auto px-2">CBT per siswa</legend>
                    <div class="form-row">
                        <label class="col-md mb-2">Tarif CBT per siswa (Rp)
                            <input class="form-control" type="number" name="cbt_rate" min="0" max="9999999999999" required
                                value="{{ old('cbt_rate', $offer->proposal_details['cbt_rate'] ?? null) }}">
                        </label>
                        <label class="col-md mb-2">Jumlah siswa
                            <input class="form-control" type="number" name="units" min="1" max="100000" required
                                value="{{ old('units', $offer->proposal_details['cbt_units'] ?? null) }}">
                        </label>
                    </div>
                </fieldset>
                <fieldset id="accepted-service">
                    <div class="form-row">
                        <label class="col-md mb-3">Dasar tarif layanan
                            <select class="form-control" name="basis" required>
                                @foreach($bases as $code => $name)
                                    <option value="{{ $code }}" @selected(old('basis', $offer->proposal_details['period'] ?? 'kesepakatan') === $code)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="col-md mb-3"><span id="accepted-service-label">Biaya layanan</span> (Rp)
                            <input class="form-control" type="number" name="amount" min="0" max="9999999999999" required
                                value="{{ old('amount', $offer->proposal_details['prices'][$initialPackage] ?? null) }}">
                        </label>
                    </div>
                </fieldset>
                @if(isset($packages['website']))
                    <label id="accepted-website-option" class="mb-2">
                        <input id="accepted-website-addon" type="checkbox" name="include_website" value="1" @checked(old('include_website'))>
                        Tambahkan Website Sekolah
                    </label>
                    <fieldset id="accepted-website" class="border rounded p-3 mb-3">
                        <legend class="h6 w-auto px-2">Cakupan Website Sekolah</legend>
                        @foreach($websiteFeatures as $code => $feature)
                            <label class="d-block mb-2"><input type="checkbox" name="website_features[]" value="{{ $code }}"
                                @checked(in_array($code, (array) old('website_features', array_keys($websiteFeatures)), true))> {{ $feature }}</label>
                        @endforeach
                        <label class="d-block mb-2">Biaya pembuatan, sekali bayar (Rp)
                            <input class="form-control" type="number" name="website_fee" min="0" max="9999999999999" required
                                value="{{ old('website_fee', $offer->proposal_details['prices']['website'] ?? null) }}">
                        </label>
                    </fieldset>
                @endif
                <label class="d-block mb-3">Ketentuan kesepakatan
                    <textarea class="form-control" name="note" maxlength="1000" rows="3">{{ old('note') }}</textarea>
                </label>
                <button class="btn btn-primary" type="submit">Simpan kesepakatan</button>
            </form>
            <script>
                (() => {
                    const pkg = document.getElementById('accepted-package');
                    const modules = document.getElementById('accepted-modules');
                    const cbt = document.getElementById('accepted-cbt');
                    const service = document.getElementById('accepted-service');
                    const serviceLabel = document.getElementById('accepted-service-label');
                    const serviceAmount = service.querySelector('[name=amount]');
                    const quotedPrices = @json($offer->proposal_details['prices'] ?? []);
                    const serviceLabels = @json(\App\Support\SchoolOfferPricing::SERVICE_LABELS);
                    const cbtPackages = @json(\App\Support\SchoolOfferPricing::WITH_CBT);
                    const website = document.getElementById('accepted-website');
                    const websiteAddon = document.getElementById('accepted-website-addon');
                    const websiteOption = document.getElementById('accepted-website-option');
                    const features = [...(website?.querySelectorAll('[type=checkbox]') || [])];
                    const choices = [...(modules?.querySelectorAll('input') || [])];

                    function update() {
                        if (modules) {
                            modules.hidden = modules.disabled = pkg.value !== 'pilihan';
                            const count = choices.filter(input => input.checked).length;
                            choices.forEach((input, index) => {
                                input.disabled = count >= 3 && !input.checked;
                                input.setCustomValidity(!modules.disabled && index === 0 && count === 0 ? 'Pilih minimal 1 modul.' : '');
                            });
                        }
                        cbt.hidden = cbt.disabled = !cbtPackages.includes(pkg.value);
                        service.hidden = service.disabled = !['portal', 'pilihan', 'lengkap'].includes(pkg.value);
                        serviceLabel.textContent = serviceLabels[pkg.value] || 'Biaya layanan';
                        if (website) {
                            const standalone = pkg.value === 'website';
                            websiteOption.hidden = websiteAddon.disabled = !pkg.value || standalone;
                            website.hidden = website.disabled = !standalone && (!pkg.value || !websiteAddon.checked);
                            features[0]?.setCustomValidity(!website.disabled && !features.some(input => input.checked)
                                ? 'Pilih minimal satu fitur Website Sekolah.' : '');
                        }
                    }

                    pkg.addEventListener('change', () => {
                        serviceAmount.value = quotedPrices[pkg.value] ?? '';
                        update();
                    });
                    modules?.addEventListener('change', update);
                    websiteAddon?.addEventListener('change', update);
                    website?.addEventListener('change', update);
                    update();
                })();
            </script>
        @endif
    </div></div>
@endsection
