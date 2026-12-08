@extends('layouts.admin')
@section('page-title', 'Surat Jalan')
@section('admin-content')
    <a class="btn btn-outline-secondary mb-3" href="{{ route('invoices.index') }}">Kembali ke invoice</a>
    <div class="card"><div class="card-body">
        <h1 class="h4">Surat Jalan</h1>
        <p>Invoice {{ $invoice->invoice_number }}</p>
        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        @php($note = $invoice->deliveryNote)
        @if($note)
            <dl>
                <dt>Nomor Surat Jalan</dt><dd>{{ $note->number }}</dd>
                <dt>Tanggal pengiriman</dt><dd>{{ $note->shipped_on->locale('id')->translatedFormat('d F Y') }}</dd>
                <dt>Tujuan</dt><dd>{{ $note->shipment['recipient'] }}<br>{{ $note->shipment['address'] }}</dd>
            </dl>
            <a class="btn btn-primary my-1" href="{{ route('invoices.delivery-note.pdf', $invoice) }}">Unduh PDF</a>
            <a class="btn btn-outline-primary my-1" href="{{ route('invoices.delivery-note.pdf', [$invoice, 'cetak' => 1]) }}" target="_blank" rel="noopener">Buka untuk cetak</a>
            <form class="mt-3" method="post" action="{{ route('invoices.delivery-note.destroy', [$invoice, $note]) }}"
                onsubmit="return confirm('Hapus permanen Surat Jalan ini? Bapak bisa menerbitkan Surat Jalan baru dari invoice yang sama.')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">Hapus Surat Jalan</button>
            </form>
        @elseif($invoice->status === 'cancelled')
            <p class="mb-0">Invoice dibatalkan.</p>
        @else
            @php($items = $invoice->items->filter->isShippable())
            @if($items->isEmpty())
                <p class="mb-0">Tambahkan item Barang atau Pengiriman melalui Edit Invoice, atau pilih item Sewa atau Lainnya yang perlu dikirim.</p>
            @else
                <form method="post" action="{{ route('invoices.delivery-note.store', $invoice) }}"
                    onsubmit="return confirm('Terbitkan Surat Jalan dengan data pengiriman ini?')">
                    @csrf
                    <div class="form-row">
                        <label class="col-md mb-3">Tanggal pengiriman
                            <input class="form-control" type="date" name="shipped_on" required value="{{ old('shipped_on', today()->toDateString()) }}">
                        </label>
                        <label class="col-md mb-3">Penerima
                            <input class="form-control" name="recipient" maxlength="160" required value="{{ old('recipient', $invoice->client->signatureCompanyName()) }}">
                        </label>
                    </div>
                    <label class="d-block mb-3">Alamat tujuan
                        <textarea class="form-control" name="address" maxlength="1000" rows="2" required>{{ old('address', $invoice->client->address) }}</textarea>
                    </label>
                    <label class="d-block mb-3">Kurir, kendaraan, atau nomor resi
                        <input class="form-control" name="shipment_reference" maxlength="160" value="{{ old('shipment_reference') }}">
                    </label>
                    <fieldset class="border rounded p-3 mb-3">
                        <legend class="h6 w-auto px-2">Barang yang dikirim</legend>
                        @foreach($items as $item)
                            <label class="d-flex align-items-start mb-2">
                                <input class="mt-1 mr-2" type="checkbox" name="item_ids[]" value="{{ $item->id }}"
                                    @checked(session()->hasOldInput() ? in_array($item->id, (array) old('item_ids', [])) : in_array($item->item_type, ['goods', 'delivery'], true))>
                                <span>{{ $item->description }} · {{ $item->qty }} {{ $item->unit }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                    <label class="d-block mb-3">Catatan pengiriman
                        <textarea class="form-control" name="notes" maxlength="500" rows="2">{{ old('notes') }}</textarea>
                    </label>
                    <p class="small text-muted">SISCOM memberikan nomor otomatis saat Surat Jalan diterbitkan.</p>
                    <button class="btn btn-primary" type="submit">Terbitkan Surat Jalan</button>
                </form>
            @endif
        @endif
    </div></div>
@endsection
