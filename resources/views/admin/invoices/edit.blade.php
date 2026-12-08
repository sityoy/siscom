@extends('layouts.admin')

@section('page-title', 'Edit Invoice')

@section('admin-content')
    @if($invoice->status === 'paid')
        <div class="alert alert-info">
            Invoice ini sudah lunas dan tetap dapat diedit. Riwayat transaksi tersedia di menu Pembayaran.
        </div>
    @endif
    @if($invoice->status !== 'cancelled' || $invoice->handover()->exists())
        <div class="mb-3">
            <a class="btn btn-outline-primary" href="{{ route('invoices.handover.edit', $invoice) }}">
                <i class="fas fa-file-alt mr-1"></i> Berita Acara (BAST)
            </a>
        </div>
    @endif
    @include('admin.invoices._form', ['invoiceDefaults' => []])
@endsection
