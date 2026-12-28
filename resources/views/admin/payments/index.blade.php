@extends('layouts.admin')

@section('page-title', 'Pembayaran')

@section('admin-content')

<div class="card">

    <div class="card-header d-flex justify-content-between align-items-center">

        <div>

            <h4 class="mb-1 font-weight-bold">Riwayat Pembayaran</h4>
            <small class="text-muted">Pantau transaksi, bukti bayar, dan status invoice.</small>
        </div>
        <div class="sis-finance-actions">
            <a href="{{ route('payments.export') }}" class="btn btn-outline-success">
                <i class="fas fa-file-excel mr-1" aria-hidden="true"></i> Ekspor Excel
            </a>
            <a href="{{ route('payments.create') }}" class="btn btn-primary">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> Tambah Pembayaran
            </a>

        </div>

    </div>

    <div class="card-body">

        @if(session('success'))

            <div class="alert alert-success">

                {{ session('success') }}

            </div>

        @endif

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>

                    <tr>

                        <th>Invoice dan Client</th>
                        <th>Nominal</th>
                        <th>Tanggal</th>
                        <th>Bukti</th>
                        <th>Status Invoice</th>
                        <th class="text-center">

                            Aksi

                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($payments as $payment)

                        @php

                            $invoice = $payment->invoice;

                            $remaining = $invoice->outstandingBalance((float) $invoice->amount_paid);

                        @endphp

                        <tr>

                            <td>
                                <strong class="d-block">{{ $invoice->invoice_number }}</strong>
                                <span class="d-block">{{ $invoice->billingName() }}</span>
                                <small class="text-muted">
                                    {{ $invoice->type_label }}{{ $invoice->project_id ? '' : ' · Tanpa proyek' }}
                                </small>
                            </td>

                            <td class="text-nowrap">
                                <strong class="d-block text-success">Rp {{ number_format($payment->amount,0,',','.') }}</strong>
                                <small class="text-muted">{{ $payment->payment_method ?? 'Metode tidak dicatat' }}</small>
                            </td>

                            <td class="text-nowrap">
                                {{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}
                            </td>

                            <td>
                            @if($payment->proof)
                                <a href="{{ asset('storage/'.$payment->proof) }}" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-paperclip mr-1" aria-hidden="true"></i> Lihat
                                </a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                            </td>

                            <td>

                                @if($invoice->status === 'cancelled')
                                    <span class="badge badge-secondary">Dibatalkan</span>
                                @elseif($invoice->status === 'paid' || $remaining === 0.0)

                                    <span class="badge badge-success">Lunas</span>

                                @else

                                    <span class="badge badge-warning">Dibayar sebagian</span>

                                @endif

                            </td>

                            <td>
                                <div class="sis-payment-actions">

                                <a href="{{ route('payments.receipt', $payment) }}"
                                   class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-file-pdf mr-1" aria-hidden="true"></i> Nota
                                </a>

                                <a href="{{ route('payments.edit', $payment->id) }}"
                                   class="btn btn-outline-secondary btn-sm">Edit</a>

                                <form action="{{ route('payments.destroy', $payment->id) }}"
                                      method="POST"
                                      class="d-inline">

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        class="btn btn-outline-danger btn-sm"
                                        onclick="return confirm('Yakin hapus pembayaran?')">

                                        Hapus

                                    </button>

                                </form>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="text-center text-muted py-4">

                                Belum ada pembayaran untuk ditampilkan.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="mt-4">

            @include('layouts.partials.pagination', ['paginator' => $payments])

        </div>

    </div>

</div>

@endsection
