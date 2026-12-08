@extends('admin.procurement-documents.pdf')

@section('document-body')
    <div class="document-title">BERITA ACARA SERAH TERIMA</div>
    <div class="document-number">Nomor {{ $handover->number }}</div>

    @php($handoverDate = $handover->handover_date->locale('id')->translatedFormat('d F Y'))
    <table class="meta-table">
        <tr><td width="28%">Referensi invoice</td><td>{{ $invoice->invoice_number }}</td></tr>
        @if($invoice->invoice_date)
            <tr><td>Tanggal invoice</td><td>{{ $invoice->invoice_date->locale('id')->translatedFormat('d F Y') }}</td></tr>
        @endif
        <tr><td>Tanggal serah terima</td><td>{{ $handoverDate }}</td></tr>
        <tr><td>Tempat serah terima</td><td>{{ $handover->location }}</td></tr>
        <tr><td>Pihak penerima</td><td>{{ $handover->recipient_name ?: '................................................' }}</td></tr>
        @if($handover->recipient_address)
            <tr><td>Alamat penerima</td><td>{{ $handover->recipient_address }}</td></tr>
        @endif
    </table>

    @include('admin.invoice-handovers._scope', ['items' => $invoice->items])

    @if($handover->notes)
        <h3 class="section-title">Catatan pemeriksaan atau serah terima</h3>
        <p>{!! nl2br(e($handover->notes)) !!}</p>
    @endif

    <p>Dengan menandatangani berita acara ini, pihak penyedia dan pihak penerima menyatakan telah
        melakukan serah terima sesuai rincian dan catatan di atas.</p>

    @include('pdf.signatures', [
        'placeDate' => $handover->location.', '.$handoverDate,
        'issuer' => ['Yang menyerahkan', $handover->provider_title, $handover->provider_signer, $company?->legal_name ?: 'PT SITYOY IT SOLUTIONS'],
        'recipient' => ['Yang menerima', $handover->recipient_title, $handover->recipient_signer, $handover->recipient_name],
    ])
@endsection
