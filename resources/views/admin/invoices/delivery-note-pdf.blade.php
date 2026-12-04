<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Jalan {{ $number }}</title>
<style>
    @page{margin:15mm}
    body{font:10pt/1.35 "DejaVu Sans",sans-serif;color:#19263b}
    h1{font-size:18pt;margin:14pt 0 7pt}
    p{margin:5pt 0}
    table{border-collapse:collapse;width:100%}
    .letterhead{border-bottom:2pt solid #1269b9}
    .letterhead td{padding-bottom:6pt}
    .letterhead img{width:90pt}
    .letterhead-name{font-size:14pt;font-weight:bold}
    .letterhead-info{font-size:8pt}
    .items{margin:12pt 0}
    .items th,.items td{padding:5pt;border:1px solid #9aacc1;text-align:left;vertical-align:top;overflow-wrap:break-word}
    .items th{background:#eaf0f6}
    .items thead{display:table-header-group}
    .items tr,.signatures{page-break-inside:avoid}
    .signatures{margin-top:18pt;text-align:center}
    .signature-space{height:48pt}
</style>
</head>
<body>
@include('admin.procurement-documents._company-letterhead')
<h1>Surat Jalan</h1>
<p><strong>Nomor</strong> {{ $number }}<br>
<strong>Invoice</strong> {{ $shipment['invoice_number'] }}<br>
<strong>Tanggal pengiriman</strong> {{ $date->locale('id')->translatedFormat('d F Y') }}</p>
<p><strong>Penerima</strong><br>{{ $shipment['recipient'] }}<br>{!! nl2br(e($shipment['address'])) !!}</p>
@if($shipment['shipment_reference'])
    <p><strong>Keterangan pengiriman</strong> {{ $shipment['shipment_reference'] }}</p>
@endif
<table class="items">
    <thead><tr><th style="width:7%">No.</th><th>Nama barang dan spesifikasi</th><th style="width:14%">Jumlah</th><th style="width:16%">Satuan</th></tr></thead>
    <tbody>
        @foreach($shipment['items'] as $item)
            <tr><td>{{ $loop->iteration }}</td><td>{{ $item['description'] }}
                @if($item['specification'])<br>{{ $item['specification'] }}@endif
            </td><td>{{ $item['qty'] }}</td><td>{{ $item['unit'] ?: 'Unit' }}</td></tr>
        @endforeach
    </tbody>
</table>
@if($shipment['notes'])<p><strong>Catatan</strong><br>{!! nl2br(e($shipment['notes'])) !!}</p>@endif
<table class="signatures">
    <tr><td width="50%">Diserahkan oleh</td><td width="50%">Diterima oleh</td></tr>
    <tr><td class="signature-space"></td><td></td></tr>
    <tr><td>(.......................................)</td><td>(.......................................)</td></tr>
</table>
</body></html>
