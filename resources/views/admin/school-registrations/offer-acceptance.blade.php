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
                <dt>Modul disepakati</dt><dd><ul class="pl-4">@foreach($terms['module_names'] as $module)<li>{{ $module }}</li>@endforeach</ul></dd>
                <dt>Tarif</dt><dd>Rp {{ number_format($terms['amount'], 0, ',', '.') }} · {{ $terms['basis_label'] }}</dd>
                @if($terms['units'])
                    <dt>Jumlah dan total</dt><dd>{{ number_format($terms['units'], 0, ',', '.') }} {{ $terms['basis'] }} · Rp {{ number_format($terms['amount'] * $terms['units'], 0, ',', '.') }}</dd>
                @endif
                @if($terms['note'])<dt>Ketentuan</dt><dd class="text-break">{{ $terms['note'] }}</dd>@endif
            </dl>
        @elseif($offer->archived_at)
            <p class="mb-0">Surat ini sudah diarsipkan.</p>
        @else
            @if($offer->proposal_details === null)
                <p class="text-muted">Untuk surat lama, cocokkan paket dan modul dengan PDF penawaran sebelum menyimpan.</p>
            @endif
            <form method="post" action="{{ route('school-registrations.offers.acceptance.store', $offer) }}"
                onsubmit="return confirm('Simpan paket, modul, dan tarif yang sudah disepakati?')">
                @csrf
                <div class="form-row">
                    <label class="col-md mb-3">Paket yang disepakati
                        <select class="form-control" name="package" id="accepted-package" required>
                            <option value="">Pilih paket</option>
                            @foreach($packages as $code => [$name])
                                <option value="{{ $code }}" @selected(old('package', count($packages) === 1 ? array_key_first($packages) : '') === $code)>{{ $name }}</option>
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
                <div class="form-row">
                    <label class="col-md mb-3">Dasar tarif
                        <select class="form-control" name="basis" id="accepted-basis" required>
                            @foreach($bases as $code => $name)
                                <option value="{{ $code }}" data-cbt="{{ in_array($code, $cbtBases, true) ? '1' : '0' }}"
                                    @selected(old('basis', 'kesepakatan') === $code)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="col-md mb-3">Tarif disepakati (Rp)
                        <input class="form-control" type="number" name="amount" min="0" max="9999999999999" required value="{{ old('amount') }}">
                    </label>
                    <label class="col-md mb-3" id="accepted-units">Jumlah siswa atau ujian
                        <input class="form-control" type="number" name="units" min="1" max="100000" value="{{ old('units') }}">
                    </label>
                </div>
                <label class="d-block mb-3">Ketentuan kesepakatan
                    <textarea class="form-control" name="note" maxlength="1000" rows="3">{{ old('note') }}</textarea>
                </label>
                <button class="btn btn-primary" type="submit">Simpan kesepakatan</button>
            </form>
            <script>
                (() => {
                    const pkg = document.getElementById('accepted-package');
                    const modules = document.getElementById('accepted-modules');
                    const basis = document.getElementById('accepted-basis');
                    const units = document.getElementById('accepted-units');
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
                        [...basis.options].forEach(option => {
                            option.disabled = option.value !== 'kesepakatan' && (option.dataset.cbt === '1') !== (pkg.value === 'cbt');
                        });
                        if (basis.selectedOptions[0]?.disabled) basis.value = 'kesepakatan';
                        units.hidden = !['siswa', 'ujian'].includes(basis.value);
                        units.querySelector('input').disabled = units.hidden;
                        units.querySelector('input').required = !units.hidden;
                    }

                    pkg.addEventListener('change', update);
                    modules?.addEventListener('change', update);
                    basis.addEventListener('change', update);
                    update();
                })();
            </script>
        @endif
    </div></div>
@endsection
