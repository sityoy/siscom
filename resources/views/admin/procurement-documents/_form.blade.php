@php
    $selectedProjectId = old('project_id', $document->project_id);
    $selectedInvoiceId = old('invoice_id', $document->invoice_id);
    $invoiceOptions = $document->exists
        ? ($document->project_id ? $invoices->where('project_id', $document->project_id) : $invoices->where('id', $document->invoice_id))
        : $invoices;
    $projectOptions = $document->exists ? $projects->where('id', $document->project_id) : $projects;
    $selectedInvoice = $invoiceOptions->firstWhere('id', (int) $selectedInvoiceId);
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Periksa kembali data berikut:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="alert alert-info">
    <i class="fas fa-info-circle mr-1"></i>
    Pilih invoice untuk mengisi data dokumen. Invoice tanpa proyek atau akun klien tetap bisa digunakan.
    Untuk dokumen proyek tanpa invoice, pilih proyek sebagai sumber.
</div>

<div class="row">
    <div class="col-md-7 mb-3">
        <label for="invoice_id">Invoice Sumber</label>
        <select name="invoice_id" id="invoice_id" class="form-control">
            <option value="">Pilih invoice</option>
            @foreach($invoiceOptions as $invoice)
                <option value="{{ $invoice->id }}"
                        data-project="{{ $invoice->project_id }}"
                        data-recipient="{{ $invoice->billingName() }}"
                        data-address="{{ $invoice->billingAddress() }}"
                        data-signer="{{ $invoice->client?->authorized_official_name }}"
                        data-signer-title="{{ $invoice->client?->authorized_official_title }}"
                        data-invoice-date="{{ ($invoice->invoice_date ?? $invoice->created_at)->format('Y-m-d') }}"
                        data-total="{{ $invoice->total_due }}"
                        data-tax-status="{{ $invoice->income_tax_scheme === 'umkm_final' ? 'umkm_final' : $invoice->provider_tax_status }}"
                        data-tax-base="{{ $invoice->income_tax_base }}"
                        data-vat="{{ $invoice->vat }}"
                        data-income-tax="{{ $invoice->income_tax_amount }}"
                        @selected((string) $selectedInvoiceId === (string) $invoice->id)>
                    {{ $invoice->invoice_number }} — {{ $invoice->billingName() ?: 'Penerima belum diisi' }}{{ $invoice->project ? ' · '.$invoice->project->title : ' · Tanpa proyek' }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-5 mb-3">
        <label for="project_id">Proyek</label>
        <select name="project_id" id="project_id" class="form-control">
            <option value="">Tanpa proyek</option>
            @foreach($projectOptions as $project)
                <option value="{{ $project->id }}"
                        data-budget="{{ \App\Support\Rupiah::input($project->budget) }}"
                        data-school-signer-name="{{ $project->client?->authorized_official_name }}"
                        data-school-signer-title="{{ $project->client?->authorized_official_title }}"
                        @selected((string) $selectedProjectId === (string) $project->id)>
                    {{ $project->client?->name }} — {{ $project->title }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-12" id="manual-recipient" @if($selectedProjectId || !$selectedInvoiceId) hidden @endif>
        <div class="form-row">
            <div class="col-md-6 mb-3">
                <label for="recipient_name">Nama Penerima Dokumen</label>
                <input id="recipient_name" name="recipient_name" class="form-control" maxlength="255"
                       value="{{ $selectedInvoice?->billingName() ?: old('recipient_name', $document->metadata['recipient_name'] ?? null) }}"
                       @readonly(filled($selectedInvoice?->billingName()))>
            </div>
            <div class="col-md-6 mb-3">
                <label for="recipient_address">Alamat Penerima Dokumen</label>
                <textarea id="recipient_address" name="recipient_address" class="form-control" rows="2" maxlength="1000"
                          @readonly(filled($selectedInvoice?->billingAddress()))>{{ $selectedInvoice?->billingAddress() ?: old('recipient_address', $document->metadata['recipient_address'] ?? null) }}</textarea>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <label>Jenis Dokumen <span class="text-danger">*</span></label>
        <select name="type" class="form-control" required>
            @foreach(\App\Models\ProcurementDocument::TYPES as $value => $label)
                <option value="{{ $value }}" @selected(old('type', $document->type) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-4 mb-3">
        <label>Nomor Dokumen</label>
        <input type="text" name="document_number" class="form-control"
               value="{{ old('document_number', $document->exists ? $document->document_number : '') }}"
               placeholder="Kosongkan untuk nomor otomatis">
    </div>

    <div class="col-md-4 mb-3">
        <label>Tanggal Dokumen <span class="text-danger">*</span></label>
        <input type="date" name="document_date" id="document_date" class="form-control" required
               value="{{ old('document_date', optional($document->document_date)->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
    </div>

    <div class="col-md-4 mb-3">
        <label>Status <span class="text-danger">*</span></label>
        <select name="status" class="form-control" required>
            @foreach(\App\Models\ProcurementDocument::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $document->status ?: 'ready') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-8 mb-3">
        <label>Perihal/Judul</label>
        <input type="text" name="subject" class="form-control"
               value="{{ old('subject', $document->subject) }}"
               placeholder="Contoh: Pengadaan dan Pengembangan Sistem SPMB Berbasis Online">
    </div>

    <div class="col-md-4 mb-3">
        <label>Nilai Pekerjaan <span class="text-danger">*</span></label>
        <input type="number" name="amount" id="amount" min="0" step="1" class="form-control" required
               value="{{ \App\Support\Rupiah::input(old('amount', $document->amount ?? 0)) }}">
    </div>

    <div class="col-md-4 mb-3">
        <label>Mulai Pekerjaan</label>
        <input type="date" name="work_start_date" class="form-control"
               value="{{ old('work_start_date', optional($document->work_start_date)->format('Y-m-d')) }}">
    </div>

    <div class="col-md-4 mb-3">
        <label>Selesai Pekerjaan</label>
        <input type="date" name="work_end_date" class="form-control"
               value="{{ old('work_end_date', optional($document->work_end_date)->format('Y-m-d')) }}">
    </div>
</div>

<hr>
<h5 class="font-weight-bold">Penandatangan</h5>
<div class="row">
    <div class="col-md-3 mb-3">
        <label>Nama dari Sekolah</label>
        <input type="text" name="school_signer_name" id="school_signer_name" class="form-control"
               value="{{ old('school_signer_name', $document->school_signer_name) }}">
    </div>
    <div class="col-md-3 mb-3">
        <label>Jabatan di Sekolah</label>
        <input type="text" name="school_signer_title" id="school_signer_title" class="form-control"
               value="{{ old('school_signer_title', $document->school_signer_title) }}"
               placeholder="Kepala Sekolah/Bendahara">
    </div>
    <div class="col-md-3 mb-3">
        <label>Nama dari SIS.COM</label>
        <input type="text" name="provider_signer_name" class="form-control"
               value="{{ old('provider_signer_name', $document->provider_signer_name) }}">
    </div>
    <div class="col-md-3 mb-3">
        <label>Jabatan di SIS.COM</label>
        <input type="text" name="provider_signer_title" class="form-control"
               value="{{ old('provider_signer_title', $document->provider_signer_title) }}"
               placeholder="Direktur/Pimpinan">
    </div>
</div>

<hr>
<h5 class="font-weight-bold">Sumber Dana dan Perpajakan</h5>
<div class="alert alert-light border">
    Data pajak otomatis mengikuti invoice. Untuk penyedia Non-PKP, PPN bernilai 0.
    PPh Final UMKM hanya tampil sebagai potongan apabila pada invoice dipilih dipotong oleh sekolah/client.
</div>
<div class="row">
    <div class="col-md-3 mb-3">
        <label>Sumber Dana</label>
        <select name="funding_source" class="form-control">
            @foreach(['' => '-- Pilih --', 'BOSP' => 'BOSP/BOS', 'Yayasan' => 'Yayasan', 'Komite' => 'Komite', 'Mandiri' => 'Mandiri/Non-anggaran', 'Lainnya' => 'Lainnya'] as $value => $label)
                <option value="{{ $value }}" @selected(old('funding_source', $document->funding_source) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label>Metode Transaksi</label>
        <select name="transaction_method" class="form-control">
            <option value="non_siplah" @selected(old('transaction_method', $document->transaction_method) === 'non_siplah')>Non-SIPLah/Langsung</option>
            <option value="siplah" @selected(old('transaction_method', $document->transaction_method) === 'siplah')>SIPLah</option>
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label>Jenis Transaksi</label>
        <select name="transaction_type" class="form-control">
            @foreach(['' => '-- Pilih --', 'goods' => 'Barang', 'services' => 'Jasa', 'rental' => 'Sewa', 'other' => 'Lainnya'] as $value => $label)
                <option value="{{ $value }}" @selected(old('transaction_type', $document->transaction_type) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label>Status Pajak Penyedia</label>
        <select name="provider_tax_status" id="provider_tax_status" class="form-control">
            @foreach(['' => '-- Pilih --', 'pkp' => 'PKP', 'non_pkp' => 'Non-PKP', 'umkm_final' => 'UMKM Pajak Final', 'other' => 'Lainnya'] as $value => $label)
                <option value="{{ $value }}" @selected(old('provider_tax_status', $document->provider_tax_status) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label>Dasar Pengenaan Pajak (DPP)</label>
        <input type="number" name="tax_base" id="tax_base" min="0" class="form-control" value="{{ old('tax_base', $document->tax_base ?? 0) }}">
    </div>
    <div class="col-md-4 mb-3">
        <label>PPN</label>
        <input type="number" name="vat_amount" id="vat_amount" min="0" class="form-control" value="{{ \App\Support\Rupiah::input(old('vat_amount', $document->vat_amount ?? 0)) }}">
    </div>
    <div class="col-md-4 mb-3">
        <label>PPh/Potongan Pajak</label>
        <input type="number" name="income_tax_amount" id="income_tax_amount" min="0" class="form-control" value="{{ \App\Support\Rupiah::input(old('income_tax_amount', $document->income_tax_amount ?? 0)) }}">
    </div>
</div>

<div class="mb-3">
    <label>Ketentuan Pekerjaan/Pembayaran</label>
    <textarea name="terms" class="form-control" rows="4" placeholder="Satu ketentuan per baris">{{ old('terms', $document->terms) }}</textarea>
</div>

<div class="mb-3" id="delivery-fields" @if(old('type', $document->type) !== 'delivery_note') hidden @endif>
    <label for="delivery-address">Alamat Pengiriman</label>
    <textarea id="delivery-address" name="delivery_address" class="form-control" rows="2" maxlength="1000"
              placeholder="Alamat penerima pada invoice">{{ old('delivery_address', $document->metadata['delivery_address'] ?? null) }}</textarea>
    <small class="form-text text-muted">Isi jika alamat tujuan pengiriman berbeda dari alamat pada invoice.</small>
</div>

<div class="mb-3">
    <label>Catatan Tambahan</label>
    <textarea name="notes" class="form-control" rows="3">{{ old('notes', $document->notes) }}</textarea>
</div>

@if(isset($scopeInvoice) && ($scopeHeading = $document->invoiceItemHeading()))
    <div id="invoice-scope-preview" data-invoice="{{ $scopeInvoice->id }}" data-type="{{ $document->type }}"
         @if((string) $selectedInvoiceId !== (string) $scopeInvoice->id || old('type', $document->type) !== $document->type) hidden @endif>
        @include('admin.invoice-handovers._scope', [
            'items' => $document->type === 'delivery_note' ? $scopeInvoice->items->where('item_type', 'goods') : $scopeInvoice->items,
            'heading' => $scopeHeading,
            'emptyMessage' => $document->type === 'delivery_note' ? 'Belum ada barang pada invoice.' : null,
        ])
    </div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const project = document.getElementById('project_id');
    const invoice = document.getElementById('invoice_id');
    const type = document.querySelector('select[name="type"]');
    const deliveryFields = document.getElementById('delivery-fields');
    const amount = document.getElementById('amount');
    const documentDate = document.getElementById('document_date');
    const schoolSignerName = document.getElementById('school_signer_name');
    const schoolSignerTitle = document.getElementById('school_signer_title');
    const providerTaxStatus = document.getElementById('provider_tax_status');
    const taxBase = document.getElementById('tax_base');
    const vatAmount = document.getElementById('vat_amount');
    const incomeTaxAmount = document.getElementById('income_tax_amount');

    const manualRecipient = document.getElementById('manual-recipient');
    const recipientName = document.getElementById('recipient_name');
    const recipientAddress = document.getElementById('recipient_address');

    function syncSigners() {
        const source = project.value ? project.selectedOptions[0] : invoice.selectedOptions[0];
        schoolSignerName.value = source?.dataset.schoolSignerName || source?.dataset.signer || '';
        schoolSignerTitle.value = source?.dataset.schoolSignerTitle || source?.dataset.signerTitle || '';
    }

    function syncInvoiceData() {
        const option = invoice.selectedOptions[0];
        if (option?.value) {
            if (type.value !== 'delivery_note') {
                documentDate.value = option.dataset.invoiceDate || documentDate.value;
            }

            amount.value = option.dataset.total || 0;
            providerTaxStatus.value = option.dataset.taxStatus || '';
            taxBase.value = option.dataset.taxBase || 0;
            vatAmount.value = option.dataset.vat || 0;
            incomeTaxAmount.value = option.dataset.incomeTax || 0;
        } else {
            amount.value = project.selectedOptions[0]?.dataset.budget || 0;
            providerTaxStatus.value = '';
            taxBase.value = 0;
            vatAmount.value = 0;
            incomeTaxAmount.value = 0;
        }

        recipientName.value = option?.dataset.recipient || '';
        recipientAddress.value = option?.dataset.address || '';
        recipientName.readOnly = Boolean(option?.dataset.recipient);
        recipientAddress.readOnly = Boolean(option?.dataset.address);
        syncSigners();
    }

    invoice.addEventListener('change', () => {
        if (invoice.value) {
            project.value = invoice.selectedOptions[0].dataset.project || '';
        }
        syncInvoiceData();
    });

    project.addEventListener('change', () => {
        const selectedInvoiceProject = invoice.selectedOptions[0]?.dataset.project || '';
        if (!invoice.value || selectedInvoiceProject !== project.value) {
            const match = project.value && Array.from(invoice.options).find(option => option.dataset.project === project.value);
            invoice.value = match ? match.value : '';
            syncInvoiceData();
        }
    });

    const scopePreview = document.getElementById('invoice-scope-preview');
    const updateDocumentFields = () => {
        const delivery = type.value === 'delivery_note';
        deliveryFields.hidden = !delivery;
        const useManualRecipient = Boolean(invoice.value) && !project.value;
        manualRecipient.hidden = !useManualRecipient;
        recipientName.required = useManualRecipient;
        recipientName.disabled = !useManualRecipient;
        recipientAddress.disabled = !useManualRecipient;
        invoice.required = delivery || !project.value;
        if (scopePreview) {
            scopePreview.hidden = type.value !== scopePreview.dataset.type || invoice.value !== scopePreview.dataset.invoice;
        }
    };
    project.addEventListener('change', updateDocumentFields);
    invoice.addEventListener('change', updateDocumentFields);
    type.addEventListener('change', updateDocumentFields);
    updateDocumentFields();
});
</script>
