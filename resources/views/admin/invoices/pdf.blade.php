<!DOCTYPE html>
<html lang="{{ ($language ?? 'id') === 'en' ? 'en' : 'id' }}">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        .letterhead { width: 100%; border-collapse: collapse; border-bottom: 3px solid #17498f; margin-bottom: 17px; }
        .letterhead td { border: none; vertical-align: middle; padding: 0 0 8px; }
        .letterhead-logo { text-align: left; border-right: 1px solid #9ca3af !important; padding-right: 9px !important; }
        .letterhead-logo img { width: 135px; max-width: 100%; max-height: 76px; object-fit: contain; }
        .letterhead-info { padding-left: 11px !important; text-align: left; color: #25324a; font-size: 8px; line-height: 1.3; }
        .letterhead-name { color: #17498f; font-size: 20px; font-weight: bold; line-height: 1.05; margin-bottom: 4px; }
        .letterhead-tagline { color: #0783df; font-size: 12px; font-weight: bold; letter-spacing: .2px; margin-bottom: 3px; }
        .letterhead-services { font-size: 8px; margin-bottom: 2px; }
        .letterhead-contact { margin-top: 2px; }
        .letterhead-separator { color: #9ca3af; padding: 0 5px; }
        .invoice-heading td { vertical-align: top; border: none; }
        .invoice-title { color: #17498f; font-size: 29px; font-weight: bold; letter-spacing: 1px; }
        .invoice-meta td { padding: 2px 0; border: none; font-size: 9px; }
        .invoice-meta td:first-child { color: #64748b; width: 42%; }
        .badge { display: inline-block; padding: 3px 8px; color: #fff; border-radius: 10px; font-size: 8px; font-weight: bold; }
        .paid { background: #15803d; }
        .unpaid, .overdue { background: #dc2626; }
        .partial { background: #d97706; }
        .cancelled { background: #64748b; }
        .info-grid { margin: 14px 0; }
        .info-grid td { width: 50%; border: none; vertical-align: top; }
        .info-grid td:first-child { padding-right: 6px; }
        .info-grid td:last-child { padding-left: 6px; }
        .box { border: 1px solid #dbe2ea; padding: 9px; min-height: 62px; }
        .section-title { color: #17498f; font-size: 10px; font-weight: bold; margin-bottom: 5px; }
        .items th { background: #17498f; color: #fff; padding: 6px 5px; border: 1px solid #dbe2ea; font-size: 8px; }
        .items td { padding: 6px 5px; border: 1px solid #dbe2ea; vertical-align: top; font-size: 8px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .summary-payment { margin-top: 13px; }
        .summary-payment > tbody > tr > td { border: none; vertical-align: top; }
        .payment-column { width: 58%; padding-right: 8px; }
        .summary-column { width: 42%; padding-left: 8px; }
        .notes { border: 1px solid #dbe2ea; padding: 8px; margin-bottom: 8px; min-height: 35px; }
        .bank-heading { margin-top: 12px; }
        .banks { table-layout: fixed; }
        .banks th, .banks td { border: 1px solid #dbe2ea; padding: 5px 7px; text-align: left; overflow-wrap: break-word; }
        .banks th { background: #edf3fa; color: #17498f; }
        .summary td { border: 1px solid #dbe2ea; padding: 6px; font-size: 8px; }
        .summary .late-fee { color: #dc2626; font-weight: bold; }
        .summary .tax-deduction { color: #b91c1c; }
        .summary .total td { background: #17498f; color: #fff; font-size: 11px; font-weight: bold; }
        .tax-note { margin-top: 5px; color: #475569; font-size: 7px; }
        .signatures { margin-top: 22px; page-break-inside: avoid; }
        .signatures td { width: 50%; border: none; vertical-align: top; text-align: center; padding: 0 18px; }
        .signatures.with-qr-and-client td { width: 39%; padding: 0 9px; }
        .signatures.with-qr-and-client .verification { width: 22%; }
        .signature-space { height: 52px; }
        .approval-images { margin: 4px 0; white-space: nowrap; }
        .approval-images img { max-height: 68px; vertical-align: middle; }
        .approval-images .signature-image { max-width: 100px; }
        .approval-images .stamp-image { max-width: 68px; }
        .verification img { width: 80px; height: 80px; }
        .verification a { display: block; color: #17498f; font-weight: bold; text-decoration: none; }
        .signer-name { display: block; font-weight: bold; text-decoration: underline; }
        .footer { margin-top: 18px; padding-top: 6px; border-top: 2px solid #17498f; text-align: center; color: #64748b; font-size: 7px; }
    </style>
</head>
<body>
@php
    $language = $language ?? 'id';
    $language = in_array($language, ['id', 'en'], true) ? $language : 'id';
    $labels = [
        'id' => [
            'invoice_number' => 'Nomor Invoice',
            'invoice_date' => 'Tanggal Invoice',
            'invoice_type' => 'Jenis Invoice',
            'package_renewal' => 'Perpanjangan Paket',
            'project' => 'Proyek',
            'general' => 'Invoice Umum',
            'service_rental' => 'Jasa/Sewa',
            'spj' => 'SPJ/Rekanan',
            'invoice_details' => 'RINCIAN INVOICE',
            'due_date' => 'Jatuh Tempo',
            'late_fee' => 'Denda',
            'per_30_days' => '/ 30 hari',
            'status' => 'Status',
            'bill_to' => 'DITAGIHKAN KEPADA',
            'description' => 'Deskripsi',
            'qty' => 'Jumlah',
            'price' => 'Harga',
            'item_type' => 'Jenis',
            'specification' => 'Spesifikasi',
            'unit' => 'Satuan',
            'duration' => 'Durasi',
            'period' => 'Periode',
            'total' => 'Total',
            'day' => 'Hari',
            'month' => 'Bulan',
            'year' => 'Tahun',
            'to' => 's.d.',
            'notes' => 'CATATAN',
            'payment_information' => 'INFORMASI PEMBAYARAN',
            'account_number' => 'Nomor Rekening',
            'account_holder' => 'ATAS NAMA',
            'payment_missing' => 'Silakan hubungi kami untuk informasi rekening pembayaran.',
            'subtotal' => 'Subtotal',
            'vat' => 'PPN',
            'service_fee' => 'Biaya Layanan',
            'tax_status' => 'Status Pajak',
            'non_pkp' => 'Non-PKP',
            'non_pkp_note' => 'Penyedia berstatus Non-PKP sehingga tidak memungut PPN dan tidak menerbitkan Faktur Pajak.',
            'gross_total' => 'Total Tagihan Bruto',
            'income_tax' => 'PPh Final UMKM Dipotong',
            'net_payment' => 'PEMBAYARAN BERSIH',
            'amount_paid' => 'Pembayaran tercatat',
            'balance_due' => 'Sisa Tagihan',
            'issued_by' => 'Dibuat oleh,',
            'verify_invoice' => 'Verifikasi invoice',
            'received_by' => 'Diterima oleh,',
            'approved_by' => 'Disetujui oleh,',
            'thank_you' => 'Terima kasih atas kepercayaan Anda!',
            'default_note' => 'Terima kasih telah mempercayakan kebutuhan teknologi Anda kepada',
            'paid' => 'LUNAS',
            'unpaid' => 'BELUM LUNAS',
            'partial' => 'DIBAYAR SEBAGIAN',
            'cancelled' => 'DIBATALKAN',
            'overdue' => 'TERLAMBAT',
        ],
        'en' => [
            'invoice_number' => 'Invoice Number',
            'invoice_date' => 'Invoice Date',
            'invoice_type' => 'Invoice Type',
            'package_renewal' => 'Package Renewal',
            'project' => 'Project',
            'general' => 'General Invoice',
            'service_rental' => 'Service/Rental',
            'spj' => 'Procurement/SPJ',
            'invoice_details' => 'INVOICE DETAILS',
            'due_date' => 'Due Date',
            'late_fee' => 'Late Fee',
            'per_30_days' => '/ 30 days',
            'status' => 'Status',
            'bill_to' => 'BILL TO',
            'description' => 'Description',
            'qty' => 'Qty',
            'price' => 'Price',
            'item_type' => 'Type',
            'specification' => 'Specification',
            'unit' => 'Unit',
            'duration' => 'Duration',
            'period' => 'Period',
            'total' => 'Total',
            'day' => 'Day(s)',
            'month' => 'Month(s)',
            'year' => 'Year(s)',
            'to' => 'to',
            'notes' => 'NOTES',
            'payment_information' => 'PAYMENT INFORMATION',
            'account_number' => 'Account Number',
            'account_holder' => 'ACCOUNT HOLDER',
            'payment_missing' => 'Please contact us for payment account details.',
            'subtotal' => 'Subtotal',
            'vat' => 'VAT',
            'service_fee' => 'Service Fee',
            'tax_status' => 'Tax Status',
            'non_pkp' => 'Non-VAT Registered',
            'non_pkp_note' => 'The provider is not VAT-registered; VAT is not charged and no VAT invoice is issued.',
            'gross_total' => 'Gross Invoice Total',
            'income_tax' => 'Final MSME Income Tax Withheld',
            'net_payment' => 'NET PAYMENT',
            'amount_paid' => 'Payments recorded',
            'balance_due' => 'Outstanding Balance',
            'issued_by' => 'Issued by,',
            'verify_invoice' => 'Verify invoice',
            'received_by' => 'Received by,',
            'approved_by' => 'Approved by,',
            'thank_you' => 'Thank you for your business!',
            'default_note' => 'Thank you for entrusting your technology needs to',
            'paid' => 'PAID',
            'unpaid' => 'UNPAID',
            'partial' => 'PARTIALLY PAID',
            'cancelled' => 'CANCELLED',
            'overdue' => 'OVERDUE',
        ],
    ][$language];
    $configuredLogo = $company?->logo ? storage_path('app/public/'.$company->logo) : null;
    $defaultLogo = public_path('logo/siscombg2.png');
    $logoPath = $configuredLogo && file_exists($configuredLogo) ? $configuredLogo : $defaultLogo;
    $banks = $company?->activeBankAccounts ?? collect();
    $clientSignatureMode = $invoice->clientSignatureMode();
    $verificationUrl = $invoice->verificationUrl();
    $approvalImages = $verificationUrl && $invoice->company_signature_mode === 'artwork'
        ? app(\App\Services\InvoiceApprovalArtwork::class)->images()
        : [];
    $schoolSignerName = $invoice->client?->authorized_official_name;
    $schoolSignerTitleSource = $invoice->client?->authorized_official_title
        ?: ($invoice->client ? ($language === 'id' ? 'Kepala Sekolah' : 'Principal') : null);
    $schoolSignerTitle = \App\Support\JobTitleTranslator::translate(
        $schoolSignerTitleSource,
        $language,
    );
    $directorName = $company?->director_name;
    $directorTitleSource = $company?->director_title
        ?: ($language === 'id' ? 'Direktur' : 'Director');
    $directorTitle = \App\Support\JobTitleTranslator::translate(
        $directorTitleSource,
        $language,
    );
    $companyName = $company?->legal_name ?: ($company?->company_name ?: 'SIS.COM');
    $city = $company?->city ?: 'Tangerang';
    $isOverdue = $invoice->late_months > 0 && $invoice->status !== 'paid';
    $amountPaid = $invoice->status === 'partial' ? $invoice->recordedPaymentsTotal() : 0;
    $displayStatus = $isOverdue
        ? $labels['overdue']
        : ($labels[$invoice->status] ?? strtoupper($invoice->status));
    $formatDate = fn ($date) => $language === 'id'
        ? $date->copy()->locale('id')->translatedFormat('d F Y')
        : $date->format('d M Y');
    $invoiceTypeLabels = [
        'general' => $labels['general'],
        'project' => $labels['service_rental'],
        'spj' => $labels['spj'],
        'renewal' => $labels['package_renewal'],
    ];
    $detailedItems = in_array($invoice->invoice_type, ['general', 'spj'], true);
    $itemTypeLabels = $language === 'id'
        ? \App\Models\InvoiceItem::TYPES
        : [
            'goods' => 'Goods',
            'delivery' => 'Delivery',
            'service' => 'Service',
            'rental' => 'Rental',
            'license' => 'Software/License',
            'other' => 'Other',
        ];
@endphp

@include('admin.procurement-documents._company-letterhead')

<table class="invoice-heading">
    <tr>
        <td width="58%"><div class="invoice-title">{{ $invoice->invoice_type === 'spj' ? 'INVOICE SPJ' : 'INVOICE' }}</div></td>
        <td width="42%">
            <table class="invoice-meta">
                <tr><td>{{ $labels['invoice_number'] }}</td><td>: {{ $invoice->invoice_number }}</td></tr>
                <tr><td>{{ $labels['invoice_date'] }}</td><td>: {{ $formatDate($invoice->invoice_date ?? $invoice->created_at) }}</td></tr>
                <tr><td>{{ $labels['invoice_type'] }}</td><td>: {{ $invoiceTypeLabels[$invoice->invoice_type] ?? ucfirst($invoice->invoice_type) }}</td></tr>
                <tr><td>{{ $labels['due_date'] }}</td><td>: {{ $invoice->due_date ? $formatDate($invoice->due_date) : '-' }}</td></tr>
                @if($invoice->late_fee_active)
                    <tr><td>{{ $labels['late_fee'] }}</td><td>: Rp {{ number_format($invoice->late_fee_per_month, 0, ',', '.') }} {{ $labels['per_30_days'] }}</td></tr>
                @endif
                <tr><td>{{ $labels['tax_status'] }}</td><td>: {{ $invoice->provider_tax_status === 'non_pkp' ? $labels['non_pkp'] : strtoupper($invoice->provider_tax_status) }}</td></tr>
                <tr><td>{{ $labels['status'] }}</td><td>: <span class="badge {{ $isOverdue ? 'overdue' : $invoice->status }}">{{ $displayStatus }}</span></td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="info-grid">
    <tr>
        <td>
            <div class="box">
                <div class="section-title">{{ $labels['bill_to'] }}</div>
                <strong>{{ $invoice->billingName() }}</strong><br>
                @if($invoice->billingAddress()){{ $invoice->billingAddress() }}<br>@endif
                {{ $invoice->billingEmail() }}
            </div>
        </td>
        <td>
            <div class="box">
                <div class="section-title">{{ $invoice->project ? strtoupper($labels['project']) : $labels['invoice_details'] }}</div>
                <strong>{{ $invoice->project?->title ?? ($invoiceTypeLabels[$invoice->invoice_type] ?? ucfirst($invoice->invoice_type)) }}</strong>
                @if($invoice->project?->description)<br>{{ $invoice->project->description }}@endif
            </div>
        </td>
    </tr>
</table>

<table class="items">
    <thead>
        @if($detailedItems)
        <tr>
            <th width="4%">No.</th><th width="12%">{{ $labels['item_type'] }}</th><th width="25%">{{ $labels['description'] }}</th>
            <th width="22%">{{ $labels['specification'] }}</th><th width="10%">{{ $labels['qty'] }}/{{ $labels['unit'] }}</th>
            <th width="13%">{{ $labels['price'] }}</th><th width="14%">{{ $labels['total'] }}</th>
        </tr>
        @else
        <tr>
            <th width="5%">No.</th><th width="29%">{{ $labels['description'] }}</th><th width="7%">{{ $labels['qty'] }}</th>
            <th width="16%">{{ $labels['price'] }}</th><th width="12%">{{ $labels['duration'] }}</th><th width="15%">{{ $labels['period'] }}</th><th width="16%">{{ $labels['total'] }}</th>
        </tr>
        @endif
    </thead>
    <tbody>
        @foreach($invoice->items as $item)
            @if($detailedItems)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td class="text-center">{{ $itemTypeLabels[$item->item_type] ?? $item->type_label }}</td>
                <td><strong>{{ $item->description }}</strong></td>
                <td>{{ $item->specification ?: '-' }}</td>
                <td class="text-center">{{ $item->qty }} {{ $item->unit ?: 'Paket' }}</td>
                <td class="text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                <td class="text-right"><strong>Rp {{ number_format($item->total, 0, ',', '.') }}</strong></td>
            </tr>
            @else
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td><strong>{{ $item->description }}</strong></td>
                <td class="text-center">{{ $item->qty }}</td>
                <td class="text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                <td class="text-center">
                    @if($item->duration)
                        {{ $item->duration }}
                        {{ match ($item->duration_type) {
                            'Hari' => $labels['day'], 'Bulan' => $labels['month'], 'Tahun' => $labels['year'], default => $item->duration_type,
                        } }}
                    @else - @endif
                </td>
                <td class="text-center">
                    @if($item->start_date)
                        {{ $formatDate(\Carbon\Carbon::parse($item->start_date)) }}<br>{{ $labels['to'] }}<br>
                        {{ $item->end_date ? $formatDate(\Carbon\Carbon::parse($item->end_date)) : '-' }}
                    @else - @endif
                </td>
                <td class="text-right"><strong>Rp {{ number_format($item->total, 0, ',', '.') }}</strong></td>
            </tr>
            @endif
        @endforeach
    </tbody>
</table>

<table class="summary-payment">
    <tr>
        <td class="payment-column">
            <div class="notes">
                <div class="section-title">{{ $labels['notes'] }}</div>
                {{ $invoice->notes ?: $labels['default_note'].' '.$companyName.'.' }}
            </div>
        </td>
        <td class="summary-column">
            <table class="summary">
                <tr><td>{{ $labels['subtotal'] }}</td><td class="text-right">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td></tr>
                <tr><td>{{ $labels['vat'] }} {{ number_format($invoice->vat_percent, 0) }}%</td><td class="text-right">Rp {{ number_format($invoice->vat, 0, ',', '.') }}</td></tr>
                <tr><td>{{ $labels['service_fee'] }}</td><td class="text-right">Rp {{ number_format($invoice->service_fee, 0, ',', '.') }}</td></tr>
                @if($invoice->late_fee_amount > 0)
                    <tr class="late-fee"><td>{{ $labels['late_fee'] }} ({{ $invoice->late_months }} {{ $labels['month'] }})</td><td class="text-right">Rp {{ number_format($invoice->late_fee_amount, 0, ',', '.') }}</td></tr>
                @endif
                @if($invoice->income_tax_withheld && (float) $invoice->income_tax_amount > 0)
                    <tr><td>{{ $labels['gross_total'] }}</td><td class="text-right">Rp {{ number_format($invoice->total_due, 0, ',', '.') }}</td></tr>
                    <tr class="tax-deduction"><td>{{ $labels['income_tax'] }} {{ number_format($invoice->income_tax_rate, 2, ',', '.') }}%</td><td class="text-right">- Rp {{ number_format($invoice->income_tax_amount, 0, ',', '.') }}</td></tr>
                    <tr class="total"><td>{{ $labels['net_payment'] }}</td><td class="text-right">Rp {{ number_format($invoice->net_receivable, 0, ',', '.') }}</td></tr>
                @else
                    <tr class="total"><td>TOTAL</td><td class="text-right">Rp {{ number_format($invoice->total_due, 0, ',', '.') }}</td></tr>
                @endif
                @if($amountPaid > 0)
                    <tr><td>{{ $labels['amount_paid'] }}</td><td class="text-right">Rp {{ number_format($amountPaid, 0, ',', '.') }}</td></tr>
                    <tr><td><strong>{{ $labels['balance_due'] }}</strong></td><td class="text-right"><strong>Rp {{ number_format($invoice->outstandingBalance($amountPaid), 0, ',', '.') }}</strong></td></tr>
                @endif
            </table>
            @if($invoice->provider_tax_status === 'non_pkp')
                <div class="tax-note">{{ $labels['non_pkp_note'] }}</div>
            @endif
        </td>
    </tr>
</table>

<div class="section-title bank-heading">{{ $labels['payment_information'] }}</div>
@if($banks->isNotEmpty())
    <table class="banks">
        <thead>
            <tr>
                <th width="28%">Bank</th>
                <th width="30%">{{ $labels['account_number'] }}</th>
                <th width="42%">{{ $labels['account_holder'] }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($banks as $account)
                <tr>
                    <td>{{ $account->bank_name }}</td>
                    <td><strong>{{ $account->account_number }}</strong></td>
                    <td>{{ $account->account_holder ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <div class="notes">{{ $labels['payment_missing'] }}</div>
@endif

<table class="signatures {{ $verificationUrl && $clientSignatureMode !== 'none' ? 'with-qr-and-client' : '' }}">
    <tr>
        @if($clientSignatureMode === 'none')
            @include('admin.invoices._verification')
        @endif
        <td>
            {{ $city }}, {{ $formatDate($invoice->invoice_date ?? $invoice->created_at) }}<br>
            {{ $labels['issued_by'] }}<br><strong>{{ $directorTitle }}</strong>
            <br> {{ $companyName }}
            @if($approvalImages !== [])
                <div class="approval-images">
                    <img class="signature-image" src="{{ $approvalImages['signature'] }}" alt="">
                    <img class="stamp-image" src="{{ $approvalImages['stamp'] }}" alt="">
                </div>
            @else
                <div class="signature-space"></div>
            @endif
            <span class="signer-name">{{ $directorName ?: '(...................................)' }}</span>
        </td>
        @if($clientSignatureMode !== 'none')
            @if($verificationUrl)
                @include('admin.invoices._verification')
            @endif
            <td>
                &nbsp;<br>
                {{ $clientSignatureMode === 'received' ? $labels['received_by'] : $labels['approved_by'] }}<br><strong>{{ $schoolSignerTitle }}</strong>
                <br> {{ $invoice->client ? trim((string) $invoice->client->company) : $invoice->billingName() }}
                <div class="signature-space"></div>
                <span class="signer-name">{{ $schoolSignerName ?: '(...................................)' }}</span>
            </td>
        @endif
    </tr>
</table>

<div class="footer">
    {{ $labels['thank_you'] }}<br>
    {{ $company?->website ?: 'SIS.COM' }} — {{ $companyName }}
</div>
</body>
</html>
