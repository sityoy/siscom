@extends('layouts.admin')

@section('page-title', 'Pembagian Gaji')

@section('admin-content')
@php($rp = fn ($n) => (\Brick\Math\BigDecimal::of((string) $n)->isNegative() ? '−' : '').'Rp '.number_format(abs((float) (string) $n), 0, ',', '.'))
<div class="sis-salary-page">
    <section class="sis-salary-hero">
        <div class="sis-salary-hero__actions">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('capital.index', request()->only('month','invoice_id','invoice_page','page','per_page')) }}">
                <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Kembali ke Modal Usaha
            </a>
            @if($rows->isNotEmpty())
                <a class="btn btn-sm btn-outline-success" href="{{ route('salary.invoice-slips', $invoice) }}" target="_blank" rel="noopener">
                    <i class="fas fa-print mr-1" aria-hidden="true"></i> Cetak semua slip invoice
                </a>
            @endif
        </div>
        <div class="sis-salary-hero__heading">
            <span class="sis-salary-eyebrow"><i class="fas fa-file-invoice-dollar mr-1" aria-hidden="true"></i> Pengelolaan gaji</span>
            <h2>Pembagian Gaji</h2>
            <p>{{ $invoice->invoice_number }} <span aria-hidden="true">·</span> {{ $invoice->billingName() ?: 'Invoice tanpa nama perusahaan' }}</p>
        </div>
    </section>

    <section class="sis-salary-metrics" aria-label="Ringkasan invoice">
        <article class="sis-salary-metric">
            <span>Pembayaran diterima</span>
            <strong>{{ $rp($payments) }}</strong>
        </article>
        <article class="sis-salary-metric">
            <span>Modal terpakai</span>
            <strong>{{ $rp($capital) }}</strong>
        </article>
        <article class="sis-salary-metric sis-salary-metric--blue">
            <span>Laba sebelum pembagian</span>
            <strong class="{{ $profit->isNegative() ? 'text-danger' : '' }}">{{ $rp($profit) }}</strong>
        </article>
        <article class="sis-salary-metric sis-salary-metric--green">
            <span>Sisa untuk dibagikan</span>
            <strong class="{{ $remaining->isNegative() ? 'text-danger' : '' }}">{{ $rp($remaining) }}</strong>
        </article>
    </section>

    <p class="sis-salary-help">
        Persentase dihitung ulang mengikuti laba invoice. Nominal tetap mengikuti nilai yang disimpan.
        Slip gaji mencatat alokasi saat ini dan dapat diunduh dari setiap baris.
    </p>

    @if($profit->isNegative() || $remaining->isNegative())
        <div class="alert alert-warning" role="alert">
            Pembayaran atau pengeluaran modal berubah. Sesuaikan alokasi agar jumlah gaji tidak melebihi laba tersedia.
        </div>
    @endif

    <section class="card sis-salary-card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Daftar alokasi</h3>
                <p class="sis-salary-card__subtitle">Kelola nilai gaji dan cetak slip untuk masing-masing penerima.</p>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover sis-salary-table">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Penerima</th>
                            <th scope="col">Dasar pembagian</th>
                            <th scope="col" class="text-right">Alokasi gaji</th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <td class="text-nowrap">{{ $row->allocated_on?->format('d/m/Y') ?? 'Belum dicatat' }}</td>
                                <td><strong>{{ $row->recipient }}</strong></td>
                                <td>
                                    @if($row->mode === 'percent')
                                        <span class="badge badge-info">{{ $row->value }}% dari laba</span>
                                    @else
                                        <span class="badge badge-light">Nominal tetap</span>
                                    @endif
                                </td>
                                <td class="text-right text-nowrap font-weight-bold">{{ $rp($row->amount) }}</td>
                                <td class="text-right text-nowrap">
                                    <div class="sis-salary-actions">
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('salary.edit', [$invoice, $row, ...request()->only('month','invoice_id','invoice_page','page','per_page')]) }}">
                                            <i class="fas fa-pen mr-1" aria-hidden="true"></i> Edit
                                        </a>
                                        <a class="btn btn-sm btn-outline-success" href="{{ route('salary.slip', [$invoice, $row]) }}" target="_blank" rel="noopener">
                                            <i class="fas fa-file-pdf mr-1" aria-hidden="true"></i> Slip
                                        </a>
                                        <form action="{{ route('salary.destroy', [$invoice, $row]) }}" method="post" onsubmit="return confirm('Hapus alokasi gaji untuk penerima ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">
                                                <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada alokasi gaji untuk invoice ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card sis-salary-card sis-salary-form-card">
        <div class="card-header">
            <div>
                <h3 class="card-title">{{ $editing ? 'Edit alokasi gaji' : 'Tambah alokasi gaji' }}</h3>
                <p class="sis-salary-card__subtitle">Gunakan persentase laba atau tetapkan nominal tetap untuk penerima.</p>
            </div>
            @if($editing)
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('salary.show', [$invoice, ...request()->only('month','invoice_id','invoice_page','page','per_page')]) }}">Batal edit</a>
            @endif
        </div>
        <div class="card-body">
            <form method="post" action="{{ $editing ? route('salary.update', [$invoice, $editing]) : route('salary.store', $invoice) }}">
                @csrf
                @if($editing)
                    @method('PUT')
                @endif
                <div class="sis-salary-form">
                    <div class="form-group">
                        <label for="salary-allocated-on">Tanggal pembagian</label>
                        <input id="salary-allocated-on" class="form-control @error('allocated_on') is-invalid @enderror" type="date" name="allocated_on" max="{{ today()->toDateString() }}" value="{{ old('allocated_on', $editing?->allocated_on?->format('Y-m-d') ?? today()->toDateString()) }}" required>
                        @error('allocated_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="salary-recipient">Nama penerima</label>
                        <input id="salary-recipient" class="form-control @error('recipient') is-invalid @enderror" name="recipient" maxlength="100" value="{{ old('recipient', $editing?->recipient) }}" placeholder="Contoh: Nama karyawan" required>
                        @error('recipient')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="salary-mode">Dasar pembagian</label>
                        <select id="salary-mode" name="mode" class="form-control @error('mode') is-invalid @enderror">
                            <option value="percent" @selected(old('mode', $editing?->mode ?? 'percent') === 'percent')>Persentase laba (%)</option>
                            <option value="fixed" @selected(old('mode', $editing?->mode) === 'fixed')>Nominal tetap (Rp)</option>
                        </select>
                        @error('mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="salary-value">Nilai</label>
                        <input id="salary-value" type="number" name="value" class="form-control @error('value') is-invalid @enderror" min="0.01" step="0.01" value="{{ old('value', $editing?->value) }}" placeholder="Masukkan nilai" required>
                        @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="sis-salary-form__footer">
                    <p class="small text-muted mb-0">Total alokasi tidak boleh melebihi laba tersedia atau 100% untuk pembagian persentase.</p>
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-save mr-1" aria-hidden="true"></i> {{ $editing ? 'Simpan perubahan' : 'Simpan alokasi' }}
                    </button>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
