@php
    $client = $document->project->client;
    $invoice = $document->invoice;
    $recipient = $invoice?->billingName() ?: $client->name;
    $provider = $company?->legal_name ?: ($company?->company_name ?: 'PT SITYOY IT SOLUTIONS');
    $deliveryDate = $document->document_date->locale('id')->translatedFormat('d F Y');
@endphp

<div class="document-title">SURAT JALAN</div>
<div class="document-number">Nomor {{ $document->document_number }}</div>

<table class="meta-table">
    <tr><td width="28%">Tanggal Pengiriman</td><td width="3%">:</td><td>{{ $deliveryDate }}</td></tr>
    <tr><td>No. Invoice</td><td>:</td><td>{{ $invoice?->invoice_number ?? '—' }}</td></tr>
    <tr><td>Proyek</td><td>:</td><td>{{ $document->project->title }}</td></tr>
    <tr><td>Penerima</td><td>:</td><td>{{ $recipient }}</td></tr>
    @if($address = $document->deliveryAddress())
        <tr><td>Alamat Pengiriman</td><td>:</td><td>{!! nl2br(e($address)) !!}</td></tr>
    @endif
</table>

@include('admin.invoice-handovers._scope', [
    'items' => $document->invoiceLineItems() ?? collect(),
    'heading' => $document->invoiceItemHeading(),
    'emptyMessage' => 'Belum ada barang pada invoice terkait.',
])

@if($document->notes)
    <div class="section-title">Catatan Pengiriman</div>
    <p>{!! nl2br(e($document->notes)) !!}</p>
@endif

@include('pdf.signatures', [
    'placeDate' => ($company?->city ?: 'Tangerang').', '.$deliveryDate,
    'issuer' => ['Pengirim', $document->provider_signer_title, $document->provider_signer_name ?: $company?->director_name, $provider],
    'recipient' => ['Penerima', $document->school_signer_title, $document->school_signer_name, $recipient],
])
