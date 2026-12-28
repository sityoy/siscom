@extends('layouts.admin')

@section('page-title', 'Modal Usaha')

@section('admin-content')
<div class="card">
    <div class="card-header">
        <div>
            <h4 class="mb-1 font-weight-bold">Ringkasan Modal dan Pendapatan</h4>
            <p class="text-muted mb-0">Pantau arus kas dan hasil bersih sesuai periode atau invoice.</p>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('capital.index') }}" class="sis-capital-filter mb-4">
            <div class="form-row align-items-end">
                <div class="form-group col-md-3">
                    <label for="capital-month">Bulan</label>
                    <input type="month" id="capital-month" name="month" value="{{ $month }}" class="form-control">
                </div>
                <div class="form-group col-md-6">
                    <label for="capital-filter-invoice">Invoice</label>
                    <select id="capital-filter-invoice" name="invoice_id" class="custom-select">
                        <option value="">Semua invoice dan pengeluaran umum</option>
                        @foreach($invoices as $invoice)
                            <option value="{{ $invoice->id }}" @selected((string) $invoiceId === (string) $invoice->id)>
                                {{ $invoice->invoice_number }}{{ $invoice->recipientName() ? ' — '.$invoice->recipientName() : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3 d-flex">
                    <button class="btn btn-primary mr-2" type="submit">
                        <i class="fas fa-filter mr-1" aria-hidden="true"></i> Tampilkan
                    </button>
                    @if($month || $invoiceId)
                        <a href="{{ route('capital.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </div>
        </form>
        <section class="sis-capital-metrics" aria-label="Ringkasan keuangan">
            <article class="sis-capital-metric sis-capital-metric--blue">
                <span class="sis-capital-metric__icon"><i class="fas fa-arrow-down" aria-hidden="true"></i></span>
                <p>Total dana masuk</p>
                <strong>Rp {{ number_format((float) $cashInTotal, 0, ',', '.') }}</strong>
                <a href="{{ route('payments.index') }}">Lihat pembayaran</a>
            </article>
            <article class="sis-capital-metric sis-capital-metric--amber">
                <span class="sis-capital-metric__icon"><i class="fas fa-wallet" aria-hidden="true"></i></span>
                <p>Modal terpakai</p>
                <strong>Rp {{ number_format((float) $expenseTotal, 0, ',', '.') }}</strong>
            </article>
            @unless($invoiceId)
                <article class="sis-capital-metric sis-capital-metric--cyan">
                    <span class="sis-capital-metric__icon"><i class="fas fa-university" aria-hidden="true"></i></span>
                    <p>Biaya bank tercatat</p>
                    <strong>Rp {{ number_format((float) $bankFeeTotal, 0, ',', '.') }}</strong>
                    <a href="{{ route('settings.index') }}#biaya-rekening">Lihat potongan</a>
                </article>
            @endunless
            <article class="sis-capital-metric sis-capital-metric--violet">
                <span class="sis-capital-metric__icon"><i class="fas fa-users" aria-hidden="true"></i></span>
                <p>Gaji dialokasikan</p>
                <strong>Rp {{ number_format((float) $salaryTotal, 0, ',', '.') }}</strong>
            </article>
            <article class="sis-capital-metric sis-capital-metric--green">
                <span class="sis-capital-metric__icon"><i class="fas fa-chart-line" aria-hidden="true"></i></span>
                <p>Pendapatan bersih</p>
                <strong class="{{ $netTotal < 0 ? 'text-danger' : '' }}">
                    {{ $netTotal < 0 ? '−' : '' }}Rp {{ number_format(abs((float) $netTotal), 0, ',', '.') }}
                </strong>
            </article>
        </section>
        <p class="sis-capital-note small text-muted mb-0">
            {{ $month ? 'Periode '.$month : 'Semua periode' }}.
            Pendapatan bersih = total dana masuk − modal terpakai{{ $invoiceId ? '' : ' − biaya bank tercatat' }} − gaji yang dialokasikan.
        </p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title font-weight-bold">Pencocokan Modal per Invoice</h2>
    </div>
    <div class="card-body">
        <p class="text-muted small">Selisih bersih per invoice dihitung dari pembayaran tercatat, dikurangi modal terpakai dan gaji yang dialokasikan. Filter bulan untuk gaji mengikuti tanggal pembagian. Alokasi lama tanpa tanggal tampil di Semua periode.</p>
        <div class="sis-capital-archive-action">
            <a class="btn btn-outline-success" href="{{ route('salary.archive', array_filter(['month' => $month, 'invoice_id' => $invoiceId])) }}" target="_blank" rel="noopener">
                <i class="fas fa-file-archive mr-1" aria-hidden="true"></i> Cetak arsip semua slip gaji
            </a>
            <small class="text-muted">Mengikuti filter bulan dan invoice yang sedang ditampilkan.</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th scope="col">Invoice dan Client</th>
                        <th scope="col" class="text-right">Nilai Invoice (Bruto)</th>
                        <th scope="col" class="text-right">Modal Terpakai</th>
                        <th scope="col" class="text-right">Pembayaran Tercatat</th>
                        <th scope="col" class="text-right">Gaji</th>
                        <th scope="col" class="text-right">Selisih bersih</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoiceBalances as $balance)
                        <tr>
                            <td>
                                <a href="{{ route('capital.index', ['invoice_id' => $balance['invoice']->id, 'month' => $month]) }}">
                                    {{ $balance['invoice']->invoice_number }}
                                </a>
                                <small class="d-block text-muted">{{ $balance['invoice']->recipientName() }}</small>
                                <a class="btn btn-sm btn-outline-primary mt-1" href="{{ route('salary.show', [$balance['invoice'], ...request()->only('month','invoice_id','invoice_page','page','per_page')]) }}">Pembagian gaji</a>
                            </td>
                            <td class="text-right text-nowrap">Rp {{ number_format((float) $balance['invoice']->grand_total, 0, ',', '.') }}</td>
                            <td class="text-right text-nowrap">Rp {{ number_format((float) $balance['capital'], 0, ',', '.') }}</td>
                            <td class="text-right text-nowrap">Rp {{ number_format((float) $balance['payments'], 0, ',', '.') }}</td>
                            <td class="text-right text-nowrap">Rp {{ number_format((float) $balance['salary'], 0, ',', '.') }}</td>
                            <td class="text-right text-nowrap font-weight-bold {{ $balance['difference'] < 0 ? 'text-danger' : '' }}">
                                {{ $balance['difference'] < 0 ? '−' : '' }}Rp {{ number_format(abs((float) $balance['difference']), 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada invoice.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $invoiceBalances->withQueryString()->onEachSide(1)->links() }}
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title font-weight-bold">Catat Pengeluaran Modal</h2>
    </div>
    <div class="card-body">
        <p class="text-muted">Catat biaya yang sudah dikeluarkan untuk invoice tertentu atau operasional umum.</p>
        <form method="POST" action="{{ route('capital.store') }}">
            @csrf
            @include('admin.capital._fields', ['contribution' => null])
            <button type="submit" class="btn btn-primary">Simpan Pengeluaran</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title font-weight-bold">Riwayat Pengeluaran Modal</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Keperluan dan Catatan</th>
                        <th scope="col">Alokasi dan Transfer</th>
                        <th scope="col">Invoice</th>
                        <th scope="col" class="text-right">Nominal</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contributions as $contribution)
                        <tr>
                            <td class="text-nowrap">{{ $contribution->contribution_date->format('d/m/Y') }}</td>
                            <td class="text-break">
                                <strong>{{ $contribution->source }}</strong>
                                @if($contribution->notes)
                                    <small class="d-block text-muted">{{ $contribution->notes }}</small>
                                @endif
                            </td>
                            <td class="text-break">
                                @if($contribution->recipient)
                                    <strong class="d-block">{{ $contribution->recipient }}</strong>
                                    @if($contribution->transferred_on)
                                        <span class="badge badge-info">Sudah ditransfer</span>
                                        <small class="d-block text-muted">{{ $contribution->transferred_on->format('d/m/Y') }}</small>
                                    @else
                                        <span class="badge badge-light">Dialokasikan</span>
                                    @endif
                                    @if($contribution->transfer_reference)
                                        <small class="d-block text-muted">Ref. {{ $contribution->transfer_reference }}</small>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($contribution->invoice)
                                    <a href="{{ route('capital.index', ['invoice_id' => $contribution->invoice_id, 'month' => $month]) }}">
                                        {{ $contribution->invoice->invoice_number }}
                                    </a>
                                @elseif($contribution->invoice_reference)
                                    {{ $contribution->invoice_reference }} <small class="text-muted">(invoice dihapus)</small>
                                @else
                                    <span class="text-muted">Pengeluaran umum</span>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">Rp {{ number_format((float) $contribution->amount, 0, ',', '.') }}</td>
                            <td>
                                @if($contribution->voided_at)
                                    <span class="badge badge-secondary">Dibatalkan</span>
                                    <small class="d-block text-muted">{{ $contribution->voided_at->format('d/m/Y H:i') }}</small>
                                @else
                                    <span class="badge badge-success">Tercatat</span>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                @unless($contribution->voided_at)
                                    <a href="{{ route('capital.edit', $contribution) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form method="POST" action="{{ route('capital.destroy', $contribution) }}" class="d-inline"
                                          onsubmit="return confirm('Batalkan pengeluaran ini? Nominalnya akan dikeluarkan dari perhitungan modal terpakai.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengeluaran modal untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('layouts.partials.pagination', ['paginator' => $contributions])
    </div>
</div>
@endsection
