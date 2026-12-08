@extends('layouts.admin')

@section('page-title', 'Berita Acara Serah Terima')

@section('admin-content')
    <div class="card">
        <div class="card-header">
            <h3 class="h5 mb-1">Berita Acara Serah Terima</h3>
            <p class="text-muted mb-0">Invoice {{ $invoice->invoice_number }}@if($handover->exists) · {{ $handover->number }}@endif</p>
        </div>
        <form method="POST" action="{{ route('invoices.handover.update', $invoice) }}">
            @csrf
            @method('PUT')
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <ul class="alert alert-danger px-4">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                <fieldset @disabled($invoice->status === 'cancelled')>
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="handover_date">Tanggal serah terima</label>
                            <input type="date" class="form-control" id="handover_date" name="handover_date"
                                   value="{{ old('handover_date', $handover->handover_date?->toDateString()) }}" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="location">Tempat serah terima</label>
                            <input class="form-control" id="location" name="location"
                                   value="{{ old('location', $handover->location) }}" maxlength="255" required>
                        </div>
                        @foreach([
                            'recipient_name' => 'Nama klien atau instansi penerima',
                            'recipient_address' => 'Alamat penerima',
                            'recipient_signer' => 'Nama penandatangan penerima',
                            'recipient_title' => 'Jabatan penandatangan penerima',
                            'provider_signer' => 'Nama penandatangan SIS',
                            'provider_title' => 'Jabatan penandatangan SIS',
                        ] as $field => $label)
                            <div class="form-group col-md-6">
                                <label for="{{ $field }}">{{ $label }}</label>
                                <input class="form-control" id="{{ $field }}" name="{{ $field }}"
                                       value="{{ old($field, $handover->{$field}) }}" maxlength="255">
                            </div>
                        @endforeach
                    </div>
                    <p class="text-muted mb-2">Ruang lingkup mengikuti rincian pada invoice terkait.</p>
                    @include('admin.invoice-handovers._scope', ['items' => $invoice->items])
                    <div class="form-group mb-0">
                        <label for="notes">Catatan pemeriksaan atau serah terima</label>
                        <textarea class="form-control" id="notes" name="notes" rows="4" maxlength="4000">{{ old('notes', $handover->notes) }}</textarea>
                    </div>
                </fieldset>
            </div>
            <div class="card-footer d-flex flex-wrap">
                @if($invoice->status !== 'cancelled')
                    <button type="submit" class="btn btn-primary mr-2 mb-2">Simpan BAST</button>
                @endif
                @if($handover->exists)
                    <a class="btn btn-outline-danger mr-2 mb-2" href="{{ route('invoices.handover.pdf', $invoice) }}">Lihat dan cetak PDF</a>
                @endif
                <a class="btn btn-light mb-2" href="{{ route('invoices.index') }}">Kembali ke Invoice</a>
            </div>
        </form>
    </div>
@endsection
