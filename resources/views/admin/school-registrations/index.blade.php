@extends('layouts.admin')
@section('page-title', 'Pendaftaran Sekolah')
@section('admin-content')
<div class="sis-school-registration">
<header class="sis-school-registration__hero">
    <div>
        <span class="sis-school-registration__eyebrow">Manajemen layanan sekolah</span>
        <h1>Pendaftaran Sekolah</h1>
        <p>Hubungkan akun, atur layanan, dan pantau status sekolah dari satu tempat.</p>
    </div>
    <a class="btn btn-light" href="{{ route('school-registrations.proposal') }}">
        <i class="fas fa-file-signature mr-2" aria-hidden="true"></i>Buat proposal paket
    </a>
</header>
@if($unavailable ?? false)
    <div class="alert alert-warning">Daftar belum dapat dibuka. Periksa migrasi SISCOM dan akses baca ke db_portalsiscom.schools.</div>
@else
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    <section class="card sis-school-registration__card" id="hubungkan">
        <div class="card-header">
            <div>
                <h2 class="card-title">Hubungkan pengguna SISCOM ke sekolah</h2>
                <p class="sis-school-registration__subtitle">Berikan akses Kepala Sekolah kepada penanggung jawab yang tepat.</p>
            </div>
            <span class="sis-school-registration__icon"><i class="fas fa-link" aria-hidden="true"></i></span>
        </div>
        <div class="card-body">
        <p class="text-muted">Cocokkan NPSN dengan dokumen sekolah. Jika sekolah sudah memiliki kode portal, masukkan kode tersebut agar data dan masa aktif tetap dipertahankan.</p>
        <form method="post" action="{{ route('school-registrations.link') }}">@csrf
            <label for="owner">Pengguna SISCOM</label>
            <select class="form-control mb-2" id="owner" name="user_id" required>
                <option value="">Pilih pengguna klien</option>
                @foreach($users as $owner)
                    <option value="{{ $owner->id }}" @selected((string) old('user_id', request('pengguna')) === (string) $owner->id)>{{ $owner->name }} · {{ $owner->email }}</option>
                @endforeach
            </select>
            <label>NPSN <input class="form-control" name="npsn" value="{{ old('npsn') }}" pattern="[A-Za-z0-9]{8}" maxlength="8" required></label>
            <label>Kode portal aktif, jika sudah ada <input class="form-control" id="school-portal-code" name="code" value="{{ old('code') }}" maxlength="32"></label>
            <fieldset id="school-new-settings"><legend class="h6 mt-3">Untuk sekolah yang belum memiliki kode portal</legend>
                <label>Nama sekolah <input class="form-control" name="name" value="{{ old('name') }}" maxlength="160"></label>
                <label>Masa aktif sampai <input class="form-control" name="until_date" type="date" min="{{ now('Asia/Jakarta')->toDateString() }}"></label>
                <fieldset class="sis-module-picker mt-3" data-module-picker data-module-min="1" data-module-max="3"
                          data-module-allow-full="true" aria-describedby="school-module-help">
                    <legend class="h6">Modul layanan <span class="sis-module-picker__count" data-module-count aria-live="polite">0 dari 3 dipilih</span></legend>
                    <p class="text-muted mb-2" id="school-module-help">Pilih 1–3 modul, atau seluruh modul Portal (dengan atau tanpa CBT) untuk paket lengkap.</p>
                    <div class="sis-module-picker__options">
                        @foreach($modules as $key => $label)
                            <label class="sis-module-picker__option">
                                <input type="checkbox" name="modules[]" value="{{ $key }}" @checked(in_array($key, old('modules', []), true))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </fieldset>
            <button class="btn btn-primary mt-3"><i class="fas fa-link mr-1" aria-hidden="true"></i>Hubungkan pengguna</button>
        </form>
        </div>
    </section>
    <div class="card border-primary sis-school-registration__card" id="sekolah-terdaftar">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <h2 class="h5 mb-2">Sekolah terdaftar <span class="badge badge-light">{{ $registered->total() }}</span></h2>
            <form method="get" class="form-inline" action="{{ route('school-registrations.index') }}#sekolah-terdaftar">
                <label class="sr-only" for="cari-sekolah">Cari nama, NPSN, atau kode</label>
                <input class="form-control form-control-sm mr-2" id="cari-sekolah" name="cari" maxlength="80" value="{{ request('cari') }}" placeholder="Nama, NPSN, atau kode">
                <button class="btn btn-sm btn-outline-primary">Cari</button>
            </form>
        </div>
        <div class="card-body">
            <p class="text-muted">Gunakan daftar ini untuk menambah layanan atau menghapus centang modul yang ingin dinonaktifkan. Riwayat dan data sekolah tetap tersimpan.</p>
            @forelse($registered as $entry)
                @php
                    $current = explode(',', $entry->modules);
                    $active = $entry->active && $entry->until_date >= now('Asia/Jakarta')->toDateString();
                @endphp
                <details class="border rounded p-3 mb-3">
                    <summary class="font-weight-bold">{{ $entry->name }}
                        <span class="badge {{ $active ? 'badge-success' : 'badge-secondary' }}">{{ $active ? 'Aktif' : 'Tidak aktif' }}</span>
                        <small class="text-muted ml-2">{{ $entry->npsn ?: 'NPSN belum ada' }} · {{ strtoupper($entry->code) }}</small>
                    </summary>
                    <div class="mt-3">
                        @if($current === ['cbt'])
                            <p class="mb-2"><strong>Paket CBT Sekolah saja</strong> · <a href="https://cbt-sekolah.sityoyitsolutions.com/">Buka CBT Sekolah</a></p>
                        @endif
                        @forelse(array_intersect_key($modules, array_flip($current)) as $label)
                            <span class="badge badge-primary mb-1">{{ $label }}</span>
                        @empty
                            <span class="text-muted">Belum ada modul dipilih.</span>
                        @endforelse
                        <p class="small mt-2">Masa layanan hingga {{ $entry->until_date }}
                        @if(in_array('cbt', $current, true))
                            · CBT {{ ['ready'=>'siap', 'legacy'=>'lama', 'error'=>'perlu diperiksa'][$entry->cbt_status] ?? 'menunggu penyiapan' }}<br>
                            <strong>Tarif CBT</strong>
                            @if($entry->amount !== null)
                                Rp {{ number_format($entry->amount,0,',','.') }} · {{ $cbtBases[$entry->basis] }}
                                @if($entry->units) · {{ $entry->units }} {{ $entry->basis }} · Total Rp {{ number_format($entry->amount * $entry->units,0,',','.') }} @endif
                            @else
                                Belum dicatat
                            @endif
                        @endif
                        </p>
                        <div class="border rounded p-3 mb-3 bg-light">
                            <h3 class="h6 mb-2">Perpanjangan masa layanan</h3>
                            <p class="small text-muted mb-2">Perpanjangan memperbarui masa aktif Portal Sekolah dan tanggal berlangganan Client SISCOM yang terhubung. Kode sekolah, NPSN, dan data peserta tetap dipertahankan.</p>
                            <form method="post" action="{{ route('school-registrations.renew', $entry->id) }}" class="form-row align-items-end">
                                @csrf @method('PATCH')
                                <div class="col-md-4">
                                    <label>Masa aktif baru sampai</label>
                                    <input class="form-control" type="date" name="until_date" min="{{ $entry->until_date }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Catatan perpanjangan (opsional)</label>
                                    <input class="form-control" name="notes" maxlength="1000" placeholder="Nomor invoice, periode, atau catatan kesepakatan">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-success btn-block">Perpanjang</button>
                                </div>
                            </form>
                        </div>
                        <form method="post" action="{{ route('school-registrations.services', $entry->id) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="current_modules" value="{{ $entry->modules }}">
                            <fieldset class="sis-module-picker mb-3" data-module-picker data-module-min="1" data-module-max="3"
                                      data-module-allow-full="true"
                                      aria-describedby="registered-modules-help-{{ $entry->id }}">
                                <legend class="h6">
                                    Kelola modul sekolah
                                    <span class="sis-module-picker__count" data-module-count aria-live="polite">0 dari 3 dipilih</span>
                                </legend>
                                <p class="text-muted mb-2" id="registered-modules-help-{{ $entry->id }}">
                                    Pilih 1–3 modul, atau seluruh modul Portal (dengan atau tanpa CBT) untuk paket lengkap.
                                </p>
                                <div class="sis-module-picker__options">
                                    @foreach($modules as $key => $label)
                                        <label class="sis-module-picker__option">
                                            <input type="checkbox" name="modules[]" value="{{ $key }}" @checked(in_array($key,$current,true))>
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <fieldset class="border rounded p-2 mb-3">
                                <legend class="h6">Kesepakatan CBT</legend>
                                <div class="form-row">
                                    <label class="col-md">Dasar tarif<select class="form-control" name="basis">
                                        <option value="">Pilih dasar tarif</option>
                                        @foreach($cbtBases as $key=>$label)
                                            <option value="{{ $key }}" @selected($entry->basis === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select></label>
                                    <label class="col-md">Tarif (Rp)<input class="form-control" type="number" name="amount" min="0" max="9999999999999" value="{{ $entry->amount }}"></label>
                                    <label class="col-md">Jumlah siswa atau ujian<input class="form-control" type="number" name="units" min="1" max="100000" value="{{ $entry->units }}"></label>
                                </div>
                                <label class="d-block">Catatan kesepakatan <input class="form-control" name="note" maxlength="500" value="{{ $entry->note }}"></label>
                            </fieldset>
                            <button class="btn btn-primary">Simpan layanan sekolah</button>
                        </form>
                    </div>
                </details>
            @empty
                <p class="text-muted mb-0">Tidak ada sekolah yang cocok dengan pencarian.</p>
            @endforelse
            {{ $registered->withQueryString()->links() }}
        </div>
    </div>
    <div class="card sis-school-registration__card"><div class="card-body">
        <h2 class="h5">Menunggu verifikasi ({{ $pending->total() }})</h2>
        <p>Verifikasi NPSN dan pastikan pendaftar berwenang mewakili sekolah sebelum memberikan akses Kepala Sekolah.</p>
        @forelse($pending as $school)
            <details class="border rounded p-3 mb-2">
                <summary><strong>{{ $school->name }}</strong> · {{ strtoupper($school->code) }}</summary>
                <p class="mt-3">Kontak pendaftar: {{ $school->contact }} · Paket yang diminta: {{ ['cbt'=>'CBT Sekolah saja','portal'=>'Portal Sekolah','lengkap'=>'Portal + CBT','pilihan'=>'CBT + modul pilihan'][$school->requested_package] ?? $school->requested_package }}</p>
                <form method="POST" action="{{ route('school-registrations.approve', $school->id) }}">
                    @csrf
                    <label>NPSN terverifikasi <input class="form-control" name="npsn" value="{{ $school->npsn }}" pattern="[A-Za-z0-9]{8}" maxlength="8" @readonly($school->npsn) required></label>
                    <label for="c-{{ $school->id }}">Klien SISCOM sesuai kontrak</label>
                    <select class="form-control mb-3" name="client_id" id="c-{{ $school->id }}">
                        <option value="">Sekolah baru · gunakan akun portal pendaftar</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->company }} · {{ $client->name }} (#{{ $client->id }}) @if($client->package_name) · {{ $client->package_name }} @endif @if($client->subscription_end) · s.d. {{ $client->subscription_end->format('d/m/Y') }} @endif</option>
                        @endforeach
                    </select>
                    <label for="p-{{ $school->id }}">Pengguna SISCOM jika sudah ada</label>
                    <select class="form-control mb-3" name="user_id" id="p-{{ $school->id }}">
                        <option value="">Gunakan akun klien yang dipilih atau akun portal pendaftar</option>
                        @foreach($users as $owner)
                            <option value="{{ $owner->id }}">{{ $owner->name }} · {{ $owner->email }}</option>
                        @endforeach
                    </select>
                    <label for="u-{{ $school->id }}">Masa aktif portal sampai</label>
                    <input class="form-control mb-3" id="u-{{ $school->id }}" type="date" name="until_date" min="{{ now('Asia/Jakarta')->toDateString() }}" required>
                    <fieldset @if($school->requested_package === 'pilihan') class="sis-module-picker" data-module-picker data-module-min="2" data-module-min-message="Pilih CBT dan minimal 1 modul pilihan." data-module-max="3" aria-describedby="approval-modules-help-{{ $school->id }}" @endif>
                        <legend class="h6">
                            Modul sesuai pesanan
                            @if($school->requested_package === 'pilihan')
                                <span class="sis-module-picker__count" data-module-count aria-live="polite">1 dari 3 dipilih</span>
                            @endif
                        </legend>
                        @if($school->requested_package === 'cbt')
                            <input type="hidden" name="modules[]" value="cbt">
                            <p class="mb-1"><strong>CBT Sekolah saja</strong> · Layanan ujian berbasis komputer.</p>
                            <p class="small text-muted">Setelah ruang ujian siap, pengguna masuk melalui <a href="https://cbt-sekolah.sityoyitsolutions.com/">CBT Sekolah</a> dengan NPSN atau kode SIS.</p>
                        @else
                        @if($school->requested_package === 'pilihan')
                            <p class="small text-muted" id="approval-modules-help-{{ $school->id }}">CBT sudah termasuk sebagai 1 modul. Pilih minimal 1 dan maksimal 2 modul pilihan (maksimal 3 modul total).</p>
                        @endif
                        @foreach($modules as $key => $label)
                            <label @if($school->requested_package === 'pilihan') class="sis-module-picker__option" @else class="mr-3" @endif>
                                @if($school->requested_package === 'pilihan' && $key === 'cbt')
                                    <input type="checkbox" checked disabled data-module-locked="true">
                                    <input type="hidden" name="modules[]" value="cbt">
                                    <span>CBT Sekolah (modul dasar)</span>
                                @else
                                    <input type="checkbox" name="modules[]" value="{{ $key }}" @checked($school->requested_package === 'lengkap' || ($school->requested_package === 'portal' && $key !== 'cbt') || ($school->requested_package === 'pilihan' && in_array($key,explode(',', $school->requested_modules ?? ''),true)))>
                                    <span>{{ $label }}</span>
                                @endif
                            </label>
                        @endforeach
                        @endif
                    </fieldset>
                    <button class="btn btn-primary mt-2">Konfirmasi dan aktifkan sekolah</button>
                </form>
            </details>
        @empty
            <p class="text-muted mb-0">Belum ada sekolah yang menunggu verifikasi.</p>
        @endforelse
        {{ $pending->withQueryString()->links() }}
    </div></div>
    <div class="card sis-school-registration__card"><div class="card-body">
        <h2 class="h5">Riwayat perpanjangan sekolah</h2>
        <div class="table-responsive"><table class="table table-sm">
            <thead><tr><th>Kode</th><th>Client SISCOM</th><th>Masa sebelumnya</th><th>Masa baru</th><th>Catatan</th><th>Operator</th><th>Waktu</th></tr></thead>
            <tbody>
                @forelse($renewals as $renewal)
                    <tr><td>{{ strtoupper($renewal->school_code) }}</td><td>{{ $renewal->client ?: 'Client belum terhubung' }}</td><td>{{ $renewal->previous_until_date }}</td><td>{{ $renewal->new_until_date }}</td><td>{{ $renewal->notes ?: '—' }}</td><td>{{ $renewal->operator ?: 'Akun sudah dihapus' }}</td><td>{{ $renewal->renewed_at }}</td></tr>
                @empty
                    <tr><td colspan="7" class="text-muted">Belum ada perpanjangan.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $renewals->withQueryString()->links() }}
    </div></div>
    <div class="card sis-school-registration__card"><div class="card-body">
        <h2 class="h5">Riwayat konfirmasi melalui SISCOM</h2>
        <div class="table-responsive"><table class="table"><thead><tr><th>Kode sekolah</th><th>Klien</th><th>Modul aktif</th><th>Status CBT</th><th>Masa aktif disetujui</th><th>Dikonfirmasi oleh</th><th>Waktu</th></tr></thead><tbody>
            @forelse($history as $item)
                <tr><td>{{ strtoupper($item->school_code) }}</td><td>{{ $item->client }}</td><td>{{ implode(', ', array_intersect_key($modules, array_flip(explode(',', $item->current_modules ?? $item->modules)))) }}</td><td>@if(in_array('cbt', explode(',', $item->current_modules ?? ''), true)){{ ['ready'=>'Siap', 'legacy'=>'CBT lama', 'error'=>'Perlu diperiksa'][$item->cbt_status] ?? 'Menunggu penyiapan' }}@else — @endif</td><td>{{ $item->until_date }}</td><td>{{ $item->operator ?? 'Akun sudah dihapus' }}</td><td>{{ $item->approved_at }}</td></tr>
            @empty
                <tr><td colspan="7">Belum ada konfirmasi melalui SISCOM.</td></tr>
            @endforelse
        </tbody></table></div>
        {{ $history->withQueryString()->links() }}
    </div></div>
@endif
</div>
@endsection
