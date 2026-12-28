<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Arsip Slip Gaji</title>
    <style>
        @page { margin: 25pt; }
        body { color: #1e293b; font: 9pt/1.45 "DejaVu Sans", sans-serif; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .letterhead { border-bottom: 2pt solid #17498f; margin-bottom: 14pt; }
        .letterhead td { padding: 0 0 8pt; vertical-align: middle; }
        .logo { width: 62pt; padding-right: 9pt !important; }
        .logo img { max-width: 58pt; max-height: 40pt; }
        .company { color: #17498f; font-size: 13pt; font-weight: bold; }
        .contact { color: #475569; font-size: 7.5pt; }
        h1 { color: #17498f; font-size: 19pt; margin: 0; }
        .reference { color: #64748b; margin: 2pt 0 13pt; }
        .summary { background: #eef4fc; border: 1pt solid #dbe2ea; margin: 0 0 12pt; padding: 10pt; }
        .summary-label { color: #475569; font-size: 8pt; }
        .summary-amount { color: #17498f; font-size: 20pt; font-weight: bold; margin-top: 3pt; }
        .details th, .details td { border-bottom: 1pt solid #dbe2ea; padding: 6pt 7pt; vertical-align: top; }
        .details th { color: #475569; font-weight: normal; text-align: left; width: 35%; }
        .details td { overflow-wrap: break-word; }
        .note { color: #64748b; font-size: 7pt; margin-top: 10pt; }
        .signatures { margin-top: 20pt; page-break-inside: avoid; }
        .signatures td { text-align: center; vertical-align: top; width: 50%; }
        .signature-space { height: 38pt; }
        .signer { font-weight: bold; text-decoration: underline; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
@php
    $companyName = $company?->legal_name ?: ($company?->company_name ?: 'PT SITYOY IT SOLUTIONS');
    $printedOn = today()->locale('id')->translatedFormat('d F Y');
    $configuredLogo = $company?->logo ? storage_path('app/public/'.$company->logo) : null;
    $logoPath = $configuredLogo && is_file($configuredLogo) ? $configuredLogo : public_path('logo/siscombg2.png');
@endphp

@if(empty($slips))
<table class="letterhead">
    <tr>
        @if(is_file($logoPath))
            <td class="logo"><img src="{{ $logoPath }}" alt="Logo perusahaan"></td>
        @endif
        <td>
            <div class="company">{{ $companyName }}</div>
            @if($company?->company_email)<div class="contact">{{ $company->company_email }}</div>@endif
            @if($company?->company_address)<div class="contact">{{ $company->company_address }}</div>@endif
        </td>
    </tr>
</table>

<h1>Arsip Slip Gaji</h1>
<p class="reference">Belum ada alokasi gaji pada filter yang dipilih · Dicetak {{ $printedOn }}</p>
@else
@foreach($slips as $slip)
    @php
        $invoice = $slip['invoice'];
        $allocation = $slip['allocation'];
        $amountValue = (float) (string) $slip['amount'];
        $formattedAmount = 'Rp '.number_format($amountValue, floor($amountValue) === $amountValue ? 0 : 2, ',', '.');
        $allocationDate = $allocation->allocated_on?->locale('id')->translatedFormat('d F Y') ?? 'Belum dicatat';
        $basis = $allocation->mode === 'percent'
            ? number_format((float) $allocation->value, 2, ',', '.').'% dari laba invoice'
            : 'Nominal tetap';
    @endphp
    <div class="slip-page {{ $loop->last ? '' : 'page-break' }}">
        <table class="letterhead">
            <tr>
                @if(is_file($logoPath))
                    <td class="logo"><img src="{{ $logoPath }}" alt="Logo perusahaan"></td>
                @endif
                <td>
                    <div class="company">{{ $companyName }}</div>
                    @if($company?->company_email)<div class="contact">{{ $company->company_email }}</div>@endif
                    @if($company?->company_address)<div class="contact">{{ $company->company_address }}</div>@endif
                </td>
            </tr>
        </table>

        <h1>Slip Gaji</h1>
        <p class="reference">{{ $slip['slipNumber'] }} · Dicetak {{ $printedOn }}</p>

        <div class="summary">
            <div class="summary-label">Jumlah alokasi gaji</div>
            <div class="summary-amount">{{ $formattedAmount }}</div>
        </div>

        <table class="details">
            <tr><th scope="row">Nama penerima</th><td>{{ $allocation->recipient }}</td></tr>
            <tr><th scope="row">Tanggal pembagian</th><td>{{ $allocationDate }}</td></tr>
            <tr><th scope="row">Dasar pembagian</th><td>{{ $basis }}</td></tr>
            <tr><th scope="row">Invoice</th><td>{{ $invoice->invoice_number }}</td></tr>
            <tr><th scope="row">Perusahaan client</th><td>{{ $invoice->billingName() ?: '—' }}</td></tr>
        </table>

        <p class="note">Slip ini mencatat alokasi gaji pada sistem. Untuk alokasi persentase, jumlah mengikuti laba invoice saat slip diterbitkan.</p>

        <table class="signatures">
            <tr>
                <td>
                    Penerima,<div class="signature-space"></div>
                    <span class="signer">{{ $allocation->recipient }}</span>
                </td>
                <td>
                    {{ $company?->city ?: 'Tangerang' }}, {{ $printedOn }}<br>
                    Disetujui oleh,<div class="signature-space"></div>
                    <span class="signer">{{ $company?->director_name ?: 'Perusahaan' }}</span>
                </td>
            </tr>
        </table>
    </div>
@endforeach
@endif
</body>
</html>
