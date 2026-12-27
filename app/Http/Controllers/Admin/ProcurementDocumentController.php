<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\ProcurementDocument;
use App\Models\ProcurementPackage;
use App\Models\ProcurementPackageFile;
use App\Models\Project;
use App\Support\NumberedPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\ProjectInvoiceSyncService;

class ProcurementDocumentController extends Controller
{
    public function index(Request $request)
    {
        $activeType = $request->route('type') ?: $request->input('type');

        if ($activeType && !array_key_exists($activeType, ProcurementDocument::TYPES)) {
            abort(404);
        }

        $documents = ProcurementDocument::with(['project.client', 'invoice.client'])
            ->when($request->filled('invoice_id'), fn ($query) =>
                $query->where('invoice_id', $request->integer('invoice_id')))
            ->when($request->filled('project_id'), fn ($query) =>
                $query->where('project_id', $request->integer('project_id')))
            ->when($activeType, fn ($query) =>
                $query->where('type', $activeType))
            ->when($request->filled('status'), fn ($query) =>
                $query->where('status', (string) $request->string('status')))
            ->latest('document_date')
            ->latest('id')
            ->paginate(\App\Support\Pagination::perPage())
            ->withQueryString();

        $projects = Project::with('client')
            ->withCount('procurementDocuments')
            ->latest()
            ->get();
        $selectedProject = $request->filled('project_id')
            ? $projects->firstWhere('id', $request->integer('project_id'))
            : null;

        $summaryQuery = ProcurementDocument::query()
            ->when($activeType, fn ($query) => $query->where('type', $activeType));

        $summary = [
            'total' => (clone $summaryQuery)->count(),
            'ready' => (clone $summaryQuery)->whereIn('status', ['ready', 'awaiting_signature'])->count(),
            'signed' => (clone $summaryQuery)->whereIn('status', ['signed', 'paid', 'archived'])->count(),
            'projects' => (clone $summaryQuery)->distinct('project_id')->count('project_id'),
        ];

        return view('admin.procurement-documents.index', compact(
            'documents',
            'projects',
            'selectedProject',
            'summary',
            'activeType',
        ));
    }

    public function packages(Request $request)
    {
        $mode = $request->input('mode');

        if ($mode && !array_key_exists($mode, ProcurementPackage::TYPES)) {
            abort(404);
        }

        $standalone = $request->query('source') === 'invoice';
        $activeInvoices = fn ($query) => $query->where('status', '!=', 'cancelled');
        $relations = [
            'client',
            'procurementPackage',
            'procurementDocuments' => fn ($query) => $query->orderBy('document_date')->orderBy('id'),
        ];
        $sources = $standalone
            ? Invoice::with($relations)->withExists('goodsItems')->whereNull('project_id')
                ->where(fn ($query) => $query->where('status', '!=', 'cancelled')
                    ->orWhereHas('procurementPackage')->orWhereHas('standaloneProcurementDocuments'))
            : Project::with($relations + [
                'invoices' => fn ($query) => $activeInvoices($query)->withExists('goodsItems')
                    ->orderByDesc('invoice_date')->orderByDesc('id'),
            ])->whereHas('invoices', $activeInvoices);

        $sources = $sources
            ->when($mode === 'direct', fn ($query) =>
                $query->where(fn ($query) => $query->whereDoesntHave('procurementPackage')
                    ->orWhereHas('procurementPackage', fn ($package) => $package->where('package_type', 'direct'))))
            ->when($mode === 'third_party', fn ($query) =>
                $query->whereHas('procurementPackage', fn ($package) => $package->where('package_type', 'third_party')))
            ->latest()->paginate(\App\Support\Pagination::perPage())->withQueryString();

        return view('admin.procurement-documents.packages', compact('sources', 'mode', 'standalone'));
    }

    public function editPackage(Project $project)
    {
        $invoice = app(ProjectInvoiceSyncService::class)->primaryInvoice($project);
        abort_unless($invoice, 404, 'Project harus memiliki invoice aktif.');

        return $this->packageSettings($project, $invoice);
    }

    public function editInvoicePackage(Invoice $invoice)
    {
        $this->ensureStandaloneInvoice($invoice);

        return $this->packageSettings($invoice, $invoice);
    }

    private function packageSettings(Project|Invoice $source, Invoice $invoice)
    {
        $source->loadMissing('procurementPackage.files.uploader');
        $invoice->loadMissing(['items', 'client']);
        $project = $source instanceof Project ? $source : null;
        $packageTitle = $project?->title ?? 'Invoice '.$invoice->invoice_number;
        $recipient = $project?->client?->name ?? $invoice->billingName();
        $updateUrl = $project
            ? route('procurement-documents.packages.update', $project)
            : route('procurement-documents.invoice.settings.update', $invoice);

        $company = CompanySetting::first();
        $taxRate = $company?->usesUmkmFinal()
            ? (float) $company->income_tax_rate
            : 0;
        $contractValue = (float) $invoice->grand_total;
        $taxBase = (float) ($invoice->income_tax_base ?: $contractValue);

        $package = $source->procurementPackage ?: new ProcurementPackage([
            'package_type' => 'direct',
            'procurement_method' => 'non_siplah',
            'status' => 'preparation',
            'contract_value' => $contractValue,
            'target_fee_percent' => 10,
            'income_tax_rate' => $taxRate,
            'income_tax_amount' => $taxBase * $taxRate / 100,
            'tax_collection_method' => $invoice->income_tax_withheld
                ? 'withheld'
                : 'self_paid',
        ]);

        return view('admin.procurement-documents.package-settings', compact(
            'packageTitle',
            'recipient',
            'updateUrl',
            'project',
            'invoice',
            'package',
            'company',
        ));
    }

    public function updatePackage(Request $request, Project $project)
    {
        $invoice = app(ProjectInvoiceSyncService::class)->primaryInvoice($project);
        abort_unless($invoice, 422, 'Project harus memiliki invoice aktif.');

        return $this->savePackageSettings($request, $project, $invoice);
    }

    public function updateInvoicePackage(Request $request, Invoice $invoice)
    {
        $this->ensureStandaloneInvoice($invoice);
        abort_if($invoice->status === 'cancelled', 422, 'Pengaturan membutuhkan invoice aktif.');

        return $this->savePackageSettings($request, $invoice, $invoice);
    }

    private function savePackageSettings(Request $request, Project|Invoice $source, Invoice $invoice)
    {
        $data = $request->validate([
            'package_type' => ['required', Rule::in(array_keys(ProcurementPackage::TYPES))],
            'procurement_method' => ['required', Rule::in(['siplah', 'non_siplah'])],
            'status' => ['required', Rule::in(array_keys(ProcurementPackage::STATUSES))],
            'vendor_name' => [
                Rule::requiredIf(fn () => $request->input('package_type') === 'third_party'),
                'nullable',
                'string',
                'max:255',
            ],
            'vendor_tax_id' => 'nullable|string|max:50',
            'vendor_tax_status' => ['nullable', Rule::in(['unknown', 'non_pkp', 'pkp', 'pp55', 'individual'])],
            'vendor_contact' => 'nullable|string|max:100',
            'vendor_address' => 'nullable|string|max:1000',
            'contract_value' => 'required|numeric|min:0',
            'vendor_cost' => 'nullable|numeric|min:0',
            'vendor_tax_amount' => 'nullable|numeric|min:0',
            'operational_cost' => 'nullable|numeric|min:0',
            'partner_name' => [
                Rule::requiredIf(fn () => (float) $request->input('partner_fee', 0) > 0),
                'nullable',
                'string',
                'max:255',
            ],
            'partner_fee' => 'nullable|numeric|min:0',
            'target_fee_percent' => 'required|numeric|min:0|max:100',
            'tax_collection_method' => ['required', Rule::in(['withheld', 'self_paid'])],
            'notes' => 'nullable|string|max:3000',
        ]);

        $contractValue = (float) $invoice->grand_total;
        $vendorCost = (float) ($data['vendor_cost'] ?? 0);
        $vendorTaxAmount = (float) ($data['vendor_tax_amount'] ?? 0);
        if ($data['package_type'] === 'direct') {
            $vendorCost = 0;
            $vendorTaxAmount = 0;
        }
        $operationalCost = (float) ($data['operational_cost'] ?? 0);
        $partnerFee = (float) ($data['partner_fee'] ?? 0);
        $company = CompanySetting::first();
        $incomeTaxRate = $company?->usesUmkmFinal()
            ? (float) $company->income_tax_rate
            : 0;
        $taxBase = (float) ($invoice->income_tax_base ?: $contractValue);
        $incomeTaxAmount = $taxBase * $incomeTaxRate / 100;
        $managementFee = $contractValue - $vendorCost;
        $netProfit = $managementFee - $operationalCost - $partnerFee - $incomeTaxAmount;

        if ($netProfit < 0) {
            throw ValidationException::withMessages([
                'contract_value' => 'Pembagian biaya melebihi nilai kontrak. Periksa biaya vendor, operasional, partner, dan pajak.',
            ]);
        }

        if ($vendorTaxAmount > $vendorCost) {
            throw ValidationException::withMessages([
                'vendor_tax_amount' => 'Potongan pajak vendor tidak boleh melebihi biaya vendor.',
            ]);
        }

        $data['vendor_cost'] = $vendorCost;
        $data['vendor_tax_amount'] = $vendorTaxAmount;
        $data['contract_value'] = $contractValue;
        $data['operational_cost'] = $operationalCost;
        $data['partner_fee'] = $partnerFee;
        $data['management_fee_amount'] = $managementFee;
        $data['income_tax_rate'] = $incomeTaxRate;
        $data['income_tax_amount'] = $incomeTaxAmount;
        $data['net_profit'] = $netProfit;

        if ($data['package_type'] === 'direct') {
            $data['vendor_name'] = null;
            $data['vendor_tax_id'] = null;
            $data['vendor_tax_status'] = null;
            $data['vendor_contact'] = null;
            $data['vendor_address'] = null;
        }

        $source->procurementPackage()->updateOrCreate([], $data);

        return redirect()
            ->route($source instanceof Project ? 'procurement-documents.packages.edit' : 'procurement-documents.invoice.settings', $source)
            ->with('success', 'Jenis paket SPJ dan pembagian biaya berhasil disimpan.');
    }

    public function uploadPackageFile(Request $request, ProcurementPackage $procurementPackage)
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(ProcurementPackageFile::CATEGORIES))],
            'title' => 'nullable|string|max:255',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,xlsx,xls,doc,docx|max:10240',
        ]);
        $file = $request->file('file');
        $path = $file->store(
            'procurement-packages/'.$procurementPackage->id,
            'local',
        );

        $procurementPackage->files()->create([
            'uploaded_by' => $request->user()->id,
            'category' => $data['category'],
            'title' => ($data['title'] ?? null) ?: ProcurementPackageFile::CATEGORIES[$data['category']],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
        ]);

        return back()->with('success', 'Dokumen pendukung vendor berhasil diunggah.');
    }

    public function downloadPackageFile(ProcurementPackageFile $procurementPackageFile)
    {
        abort_unless(Storage::disk('local')->exists($procurementPackageFile->file_path), 404);

        return Storage::disk('local')->download(
            $procurementPackageFile->file_path,
            $procurementPackageFile->original_name,
        );
    }

    public function destroyPackageFile(ProcurementPackageFile $procurementPackageFile)
    {
        Storage::disk('local')->delete($procurementPackageFile->file_path);
        $procurementPackageFile->delete();

        return back()->with('success', 'Dokumen pendukung vendor berhasil dihapus.');
    }

    public function taxDocuments()
    {
        return view('admin.procurement-documents.tax-documents', [
            'company' => CompanySetting::firstOrCreate([], [
                'company_name' => 'SIS.COM',
                'tax_status' => 'non_pkp',
                'income_tax_scheme' => 'umkm_final',
                'income_tax_rate' => 0.50,
                'pp55_active' => true,
            ]),
        ]);
    }

    public function updateTaxDocuments(Request $request)
    {
        $company = CompanySetting::firstOrCreate([], ['company_name' => 'SIS.COM']);
        $data = $request->validate([
            'tax_status' => ['required', Rule::in(['pkp', 'non_pkp'])],
            'income_tax_scheme' => ['required', Rule::in(['umkm_final', 'normal'])],
            'income_tax_rate' => 'required|numeric|min:0|max:100',
            'pp55_active' => 'nullable|boolean',
            'pp55_case_number' => 'nullable|string|max:100',
            'pp55_bpe_number' => 'nullable|string|max:100',
            'pp55_effective_date' => 'nullable|date',
            'pp55_certificate_number' => 'nullable|string|max:100',
            'pp55_certificate_date' => 'nullable|date',
            'pp55_notes' => 'nullable|string|max:2000',
            'pp55_document' => 'nullable|file|mimes:pdf|max:5120',
            'pp55_certificate_document' => 'nullable|file|mimes:pdf|max:5120',
        ]);

        $data['pp55_active'] = $request->boolean('pp55_active');
        $previousPaths = [];

        foreach (['pp55_document', 'pp55_certificate_document'] as $field) {
            if (!$request->hasFile($field)) {
                unset($data[$field]);
                continue;
            }

            $previousPaths[$field] = $company->{$field};
            $data[$field] = $request->file($field)->store('company/tax', 'local');
        }

        $company->update($data);

        foreach ($previousPaths as $field => $previousPath) {
            if ($previousPath && $previousPath !== $data[$field]) {
                Storage::disk('local')->delete($previousPath);
                Storage::disk('public')->delete($previousPath);
            }
        }

        return back()->with('success', 'Profil dan dokumen pajak rekanan berhasil diperbarui.');
    }

    public function downloadTaxDocument(string $kind)
    {
        $company = CompanySetting::firstOrFail();
        $field = match ($kind) {
            'bpe' => 'pp55_document',
            'certificate' => 'pp55_certificate_document',
            default => abort(404),
        };
        $path = $company->{$field};

        abort_unless($path, 404);

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path);
        }

        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->download($path);
    }

    public function create(Request $request)
    {
        $projects = Project::with('client')->latest()->get();
        $invoices = $this->selectableInvoices();
        $type = (string) $request->query('type');
        $type = array_key_exists($type, ProcurementDocument::TYPES) ? $type : 'quotation';
        $selectedProject = $request->filled('project_id')
            ? $projects->firstWhere('id', $request->integer('project_id'))
            : null;
        $selectedInvoice = $request->filled('invoice_id')
            ? $invoices->firstWhere('id', $request->integer('invoice_id'))
            : ($selectedProject ? $invoices->firstWhere('project_id', $selectedProject->id) : null);
        abort_if($request->filled('invoice_id') && !$selectedInvoice, 404);
        abort_if($selectedProject && $selectedInvoice && $selectedInvoice->project_id !== $selectedProject->id, 404);
        $selectedProject ??= $selectedInvoice?->project;
        $signerClient = $selectedProject?->client ?? $selectedInvoice?->client;
        $company = CompanySetting::first();

        return view('admin.procurement-documents.create', [
            'document' => new ProcurementDocument([
                'project_id' => $selectedProject?->id,
                'invoice_id' => $selectedInvoice?->id,
                'document_date' => ($type === 'delivery_note'
                    ? today()
                    : ($selectedInvoice?->invoice_date ?? $selectedInvoice?->created_at ?? today()))->toDateString(),
                'amount' => $selectedInvoice?->total_due
                    ?? $selectedProject?->budget
                    ?? 0,
                'school_signer_name' => $signerClient?->authorized_official_name,
                'school_signer_title' => $signerClient?->authorized_official_title,
                'provider_signer_name' => $company?->director_name,
                'provider_signer_title' => $company?->director_title,
                'status' => 'ready',
                'type' => $type,
                'transaction_method' => 'non_siplah',
                'provider_tax_status' => $selectedInvoice?->income_tax_scheme === 'umkm_final'
                    ? 'umkm_final'
                    : ($selectedInvoice?->provider_tax_status ?? $company?->tax_status),
                'tax_base' => $selectedInvoice?->income_tax_base ?? 0,
                'vat_amount' => $selectedInvoice?->vat ?? 0,
                'income_tax_amount' => $selectedInvoice?->income_tax_amount ?? 0,
            ]),
            'projects' => $projects,
            'invoices' => $invoices,
            'scopeInvoice' => $selectedInvoice?->load('items'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $document = DB::transaction(function () use ($data, $request) {
            $data = $this->applySourceData($data, null);
            $data['created_by'] = $request->user()->id;
            $data['document_number'] = ($data['document_number'] ?? null) ?: 'TEMP-'.Str::uuid();
            $document = ProcurementDocument::create($data);
            $document->assignAutomaticNumber();

            return $document;
        });
        $this->notifyClientWhenReady($document);

        return redirect()
            ->route('procurement-documents.show', $document)
            ->with('success', 'Dokumen rekanan berhasil dibuat.');
    }

    public function show(ProcurementDocument $procurementDocument)
    {
        $procurementDocument->load(['project.client', 'project.procurementPackage', 'invoice.items', 'invoice.client', 'invoice.procurementPackage', 'creator']);

        return view('admin.procurement-documents.show', [
            'document' => $procurementDocument,
        ]);
    }

    public function edit(Request $request, ProcurementDocument $procurementDocument)
    {
        $scopeInvoice = $procurementDocument->invoice?->load('items');
        if ($procurementDocument->project_id && $procurementDocument->type === 'handover'
            && !$procurementDocument->invoice_id && $request->filled('invoice_id')) {
            $scopeInvoice = $procurementDocument->project->invoices()->with('items')
                ->where('status', '!=', 'cancelled')
                ->findOrFail($request->integer('invoice_id'));
            $procurementDocument->invoice_id = $scopeInvoice->id;
        }

        return view('admin.procurement-documents.edit', [
            'document' => $procurementDocument,
            'projects' => Project::with('client')->latest()->get(),
            'invoices' => $this->selectableInvoices($procurementDocument->invoice_id),
            'scopeInvoice' => $scopeInvoice,
        ]);
    }

    public function update(Request $request, ProcurementDocument $procurementDocument)
    {
        $previousStatus = $procurementDocument->status;
        $data = $this->validatedData($request, $procurementDocument);
        DB::transaction(function () use ($data, $procurementDocument) {
            $data = $this->applySourceData($data, $procurementDocument);
            if (empty($data['document_number'])) {
                unset($data['document_number']);
            }

            $procurementDocument->update($data);
        });

        if ($previousStatus !== $procurementDocument->status) {
            $this->notifyClientWhenReady($procurementDocument);
        }

        return redirect()
            ->route('procurement-documents.show', $procurementDocument)
            ->with('success', 'Dokumen rekanan berhasil diperbarui.');
    }

    public function pdf(ProcurementDocument $procurementDocument)
    {
        $procurementDocument->load(['project.client', 'project.procurementPackage', 'invoice.items', 'invoice.client', 'invoice.procurementPackage']);
        $company = CompanySetting::first();

        return NumberedPdf::loadView('admin.procurement-documents.pdf', [
            'document' => $procurementDocument,
            'company' => $company,
        ])->setPaper('a4')->stream(
            Str::slug($procurementDocument->type_label.'-'.$procurementDocument->document_number).'.pdf'
        );
    }

    public function projectPackage(Project $project)
    {
        $project->load([
            'client',
            'procurementPackage',
            'invoices' => fn ($query) => $query
                ->with(['items', 'client'])
                ->withSum('payments as amount_paid', 'amount')
                ->where('status', '!=', 'cancelled')
                ->orderByDesc('invoice_date')
                ->orderByDesc('id'),
            'procurementDocuments' => fn ($query) =>
                $query->with(['invoice.items', 'invoice.client'])->orderBy('document_date')->orderBy('id'),
        ]);

        $packageInvoice = $project->invoices->first();

        if (!$packageInvoice) {
            return redirect()
                ->route('procurement-documents.index', ['project_id' => $project->id])
                ->with('error', 'Buat invoice project terlebih dahulu sebelum mencetak Paket SPJ.');
        }

        return $this->printPackage($project, $packageInvoice, $project->invoices, $project->procurementDocuments);
    }

    public function invoicePackage(Invoice $invoice)
    {
        $this->ensureStandaloneInvoice($invoice);
        $invoice->load(['client', 'items', 'procurementPackage'])->loadSum('payments as amount_paid', 'amount');
        $documents = $invoice->standaloneProcurementDocuments()->orderBy('document_date')->orderBy('id')->get();
        foreach ($documents as $document) {
            $document->setRelation('invoice', $invoice);
        }

        return $this->printPackage(null, $invoice, collect([$invoice]), $documents);
    }

    private function printPackage(?Project $project, Invoice $packageInvoice, $invoices, $documents)
    {
        $packageDate = $packageInvoice->invoice_date ?? $packageInvoice->created_at ?? now();
        $packageTitle = $project?->title ?? 'Invoice '.$packageInvoice->invoice_number;
        $recipient = $project?->client?->name ?? $packageInvoice->billingName() ?? $documents->first()?->recipientName();
        $procurementPackage = $project?->procurementPackage ?? $packageInvoice->procurementPackage;

        foreach ($documents as $document) {
            $document->setRelation('project', $project);
        }

        return NumberedPdf::loadView('admin.procurement-documents.package-pdf', [
            'company' => CompanySetting::first(),
            'packageTitle' => $packageTitle,
            'recipient' => $recipient,
            'procurementPackage' => $procurementPackage,
            'invoices' => $invoices,
            'documents' => $documents,
            'packageInvoice' => $packageInvoice,
            'packageDate' => $packageDate,
        ])->setPaper('a4')->stream('paket-spj-'.Str::slug($packageTitle).'.pdf');
    }

    public function generateProjectPackage(Request $request, Project $project)
    {
        $invoice = app(ProjectInvoiceSyncService::class)->primaryInvoice($project);

        if (!$invoice) {
            return redirect()
                ->route('projects.index')
                ->with('error', 'Buat invoice project terlebih dahulu sebelum membuat Paket SPJ.');
        }

        return $this->generatePackage($request, $project, $invoice);
    }

    public function generateInvoicePackage(Request $request, Invoice $invoice)
    {
        $this->ensureStandaloneInvoice($invoice);

        if ($invoice->status === 'cancelled' || blank($invoice->billingName())) {
            return back()->with('error', 'Gunakan invoice aktif dan isi nama penerima sebelum membuat satu paket dokumen SPJ.');
        }

        return $this->generatePackage($request, $invoice, $invoice);
    }

    private function generatePackage(Request $request, Project|Invoice $source, Invoice $invoice)
    {
        $project = $source instanceof Project ? $source : null;
        $company = CompanySetting::first();
        $client = $project?->client ?? $invoice->client;
        $taxRate = $company?->usesUmkmFinal() ? (float) $company->income_tax_rate : 0;
        $taxAmount = (float) ($invoice->income_tax_base ?: $invoice->grand_total) * $taxRate / 100;
        $documentDate = $invoice->invoice_date ?? $invoice->created_at ?? today();
        $metadata = $project ? null : [
            'recipient_name' => $invoice->billingName(),
            'recipient_address' => $invoice->billingAddress(),
            'invoice_reference' => $invoice->invoice_number,
        ];

        $created = DB::transaction(function () use ($request, $project, $source, $company, $invoice, $client, $taxRate, $taxAmount, $documentDate, $metadata) {
            $source->newQuery()->whereKey($source->id)->lockForUpdate()->firstOrFail();
            if (!$project) {
                $this->ensureStandaloneInvoice($invoice->refresh());
                abort_if($invoice->status === 'cancelled', 422, 'Pembuatan paket membutuhkan invoice aktif.');
            }

            $source->procurementPackage()->firstOrCreate([], [
                'package_type' => 'direct',
                'procurement_method' => 'non_siplah',
                'status' => 'documents',
                'contract_value' => $invoice->grand_total,
                'target_fee_percent' => 10,
                'income_tax_rate' => $taxRate,
                'income_tax_amount' => $taxAmount,
                'tax_collection_method' => $invoice->income_tax_withheld ? 'withheld' : 'self_paid',
                'management_fee_amount' => $invoice->grand_total,
                'net_profit' => (float) $invoice->grand_total - $taxAmount,
            ]);

            $created = 0;
            $types = ProcurementDocument::packageTypes($invoice->goodsItems()->exists());
            foreach (array_keys($types) as $type) {
                if ($source->procurementDocuments()->where('type', $type)->exists()) {
                    continue;
                }

                $document = ProcurementDocument::create([
                    'project_id' => $project?->id,
                    'invoice_id' => $invoice->id,
                    'created_by' => $request->user()->id,
                    'type' => $type,
                    'document_number' => 'TEMP-'.Str::uuid(),
                    'document_date' => ($type === 'delivery_note' ? today() : $documentDate)->toDateString(),
                    'status' => 'ready',
                    'subject' => $project?->title,
                    'amount' => $invoice->total_due,
                    'school_signer_name' => $client?->authorized_official_name,
                    'school_signer_title' => $client?->authorized_official_title,
                    'provider_signer_name' => $company?->director_name,
                    'provider_signer_title' => $company?->director_title,
                    'transaction_method' => 'non_siplah',
                    'provider_tax_status' => $invoice->income_tax_scheme === 'umkm_final' ? 'umkm_final' : $invoice->provider_tax_status,
                    'tax_base' => $invoice->income_tax_base ?? 0,
                    'vat_amount' => $invoice->vat ?? 0,
                    'income_tax_amount' => $invoice->income_tax_amount ?? 0,
                    'terms' => $this->defaultTerms($type),
                    'metadata' => $metadata,
                ]);
                $document->assignAutomaticNumber();
                $created++;
            }

            return $created;
        });

        return redirect()
            ->route('procurement-documents.index', $project ? ['project_id' => $project->id] : ['invoice_id' => $invoice->id])
            ->with('success', $created > 0
                ? $created.' dokumen pendukung SPJ berhasil dibuat.'
                : 'Semua jenis dokumen untuk sumber ini sudah tersedia.');
    }

    private function ensureStandaloneInvoice(Invoice $invoice): void
    {
        abort_if($invoice->project_id, 404, 'Invoice ini menggunakan Paket SPJ proyek.');
    }

    public function destroyInvoicePackage(Invoice $invoice)
    {
        $this->ensureStandaloneInvoice($invoice);

        [$signedPaths, $filePaths] = DB::transaction(function () use ($invoice) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->ensureStandaloneInvoice($invoice);
            $package = $invoice->procurementPackage;
            $signedPaths = $invoice->standaloneProcurementDocuments()->whereNotNull('signed_file_path')->pluck('signed_file_path')->all();
            $filePaths = $package ? $package->files()->pluck('file_path')->all() : [];

            $invoice->standaloneProcurementDocuments()->delete();
            $package?->delete();

            return [$signedPaths, $filePaths];
        });

        if ($signedPaths) {
            Storage::disk('public')->delete($signedPaths);
        }
        if ($filePaths) {
            Storage::disk('local')->delete($filePaths);
        }

        return to_route('procurement-documents.packages', ['source' => 'invoice'])
            ->with('success', 'Paket dan dokumen SPJ invoice berhasil dihapus.');
    }

    public function destroyProjectPackage(Project $project)
    {
        $documents = $project->procurementDocuments()->get();

        if ($documents->isEmpty()) {
            return back()->with('success', 'Paket SPJ project ini sudah kosong.');
        }

        $signedFilePaths = $documents
            ->pluck('signed_file_path')
            ->filter()
            ->values()
            ->all();
        $deletedCount = $documents->count();

        DB::transaction(function () use ($project) {
            $project->procurementDocuments()->delete();
        });

        if ($signedFilePaths !== []) {
            Storage::disk('public')->delete($signedFilePaths);
        }

        return back()->with(
            'success',
            $deletedCount.' dokumen dalam paket SPJ berhasil dihapus.',
        );
    }

    public function uploadSigned(Request $request, ProcurementDocument $procurementDocument)
    {
        $request->validate([
            'signed_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $previousPath = $procurementDocument->signed_file_path;
        $path = $request->file('signed_file')->store('procurement-documents/signed', 'public');

        $procurementDocument->update([
            'signed_file_path' => $path,
            'status' => $procurementDocument->status === 'paid' ? 'paid' : 'signed',
        ]);

        if ($previousPath && $previousPath !== $path) {
            Storage::disk('public')->delete($previousPath);
        }

        $this->notifyClientWhenReady($procurementDocument);

        return back()->with('success', 'Dokumen bertanda tangan berhasil diunggah.');
    }

    public function downloadSigned(ProcurementDocument $procurementDocument)
    {
        abort_unless(
            $procurementDocument->signed_file_path
                && Storage::disk('public')->exists($procurementDocument->signed_file_path),
            404,
        );

        return Storage::disk('public')->download(
            $procurementDocument->signed_file_path,
            'signed-'.basename($procurementDocument->signed_file_path),
        );
    }

    public function destroy(ProcurementDocument $procurementDocument)
    {
        $source = $procurementDocument->project_id
            ? ['project_id' => $procurementDocument->project_id]
            : ['invoice_id' => $procurementDocument->invoice_id];

        if ($procurementDocument->signed_file_path) {
            Storage::disk('public')->delete($procurementDocument->signed_file_path);
        }

        $procurementDocument->delete();

        return redirect()
            ->route('procurement-documents.index', $source)
            ->with('success', 'Dokumen rekanan berhasil dihapus.');
    }

    private function validatedData(
        Request $request,
        ?ProcurementDocument $document = null,
    ): array {
        $data = $request->validate([
            'project_id' => 'nullable|required_without:invoice_id|exists:projects,id',
            'invoice_id' => 'nullable|required_without:project_id|required_if:type,delivery_note|exists:invoices,id',
            'recipient_name' => 'nullable|string|max:255',
            'recipient_address' => 'nullable|string|max:1000',
            'delivery_address' => 'nullable|string|max:1000',
            'type' => ['required', Rule::in(array_keys(ProcurementDocument::TYPES))],
            'document_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('procurement_documents', 'document_number')->ignore($document),
            ],
            'document_date' => 'required|date',
            'status' => ['required', Rule::in(array_keys(ProcurementDocument::STATUSES))],
            'title' => 'nullable|string|max:255',
            'subject' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'work_start_date' => 'nullable|date',
            'work_end_date' => 'nullable|date|after_or_equal:work_start_date',
            'school_signer_name' => 'nullable|string|max:255',
            'school_signer_title' => 'nullable|string|max:255',
            'provider_signer_name' => 'nullable|string|max:255',
            'provider_signer_title' => 'nullable|string|max:255',
            'funding_source' => 'nullable|string|max:50',
            'transaction_method' => ['nullable', Rule::in(['siplah', 'non_siplah'])],
            'transaction_type' => ['nullable', Rule::in(['goods', 'services', 'rental', 'other'])],
            'provider_tax_status' => ['nullable', Rule::in(['pkp', 'non_pkp', 'umkm_final', 'other'])],
            'tax_base' => 'nullable|numeric|min:0',
            'vat_amount' => 'nullable|numeric|min:0',
            'income_tax_amount' => 'nullable|numeric|min:0',
            'terms' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        return $data;
    }

    private function selectableInvoices(?int $currentInvoiceId = null)
    {
        return Invoice::with(['client', 'project.client'])
            ->where(fn ($query) => $query->where('status', '!=', 'cancelled')->orWhere('id', $currentInvoiceId))
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get();
    }

    private function applySourceData(array $data, ?ProcurementDocument $document): array
    {
        $invoice = isset($data['invoice_id'])
            ? Invoice::with('client')->lockForUpdate()->findOrFail($data['invoice_id'])
            : null;
        $projectId = isset($data['project_id']) ? (int) $data['project_id'] : null;
        $metadata = $document?->metadata ?? [];

        if ($invoice && $projectId && $invoice->project_id !== $projectId) {
            throw ValidationException::withMessages(['invoice_id' => 'Invoice tidak terhubung dengan proyek yang dipilih.']);
        }

        $projectId ??= $invoice?->project_id;
        if ($document && ($projectId !== $document->project_id
            || (!$projectId && $invoice?->id !== $document->invoice_id))) {
            throw ValidationException::withMessages(['invoice_id' => 'Invoice sumber dokumen yang sudah disimpan tidak dapat diganti.']);
        }

        if ($invoice && $invoice->status === 'cancelled'
            && ($document?->invoice_id !== $invoice->id || $document?->type !== $data['type'])) {
            throw ValidationException::withMessages(['invoice_id' => 'Pilih invoice aktif untuk membuat dokumen.']);
        }

        if ($data['type'] === 'delivery_note' && !$invoice?->goodsItems()->exists()) {
            throw ValidationException::withMessages(['invoice_id' => 'Pilih invoice yang memiliki item berjenis Barang untuk Surat Jalan.']);
        }

        $project = $projectId ? Project::with('client')->findOrFail($projectId) : null;
        if (!$project) {
            $recipient = $document
                ? (($data['recipient_name'] ?? null) ?: ($metadata['recipient_name'] ?? $invoice?->billingName()))
                : ($invoice?->billingName() ?: ($data['recipient_name'] ?? null));
            if (blank($recipient)) {
                throw ValidationException::withMessages(['recipient_name' => 'Isi nama penerima untuk dokumen tanpa proyek.']);
            }

            $metadata['recipient_name'] = $recipient;
            $metadata['recipient_address'] = $document
                ? (($data['recipient_address'] ?? null) ?: ($metadata['recipient_address'] ?? $invoice?->billingAddress()))
                : ($invoice?->billingAddress() ?: ($data['recipient_address'] ?? null));
            $metadata['invoice_reference'] = $invoice?->invoice_number;
        } else {
            unset($metadata['recipient_name'], $metadata['recipient_address'], $metadata['invoice_reference']);
        }

        if ($data['type'] === 'delivery_note') {
            $metadata['delivery_address'] = $data['delivery_address'] ?? null;
        } else {
            unset($metadata['delivery_address']);
        }

        unset($data['recipient_name'], $data['recipient_address'], $data['delivery_address']);
        $data['project_id'] = $projectId;
        $data['invoice_id'] = $invoice?->id;
        $data['metadata'] = $metadata ?: null;

        $client = $project?->client ?? $invoice?->client;
        $company = CompanySetting::first();
        $data['school_signer_name'] = ($data['school_signer_name'] ?? null) ?: $client?->authorized_official_name;
        $data['school_signer_title'] = ($data['school_signer_title'] ?? null) ?: $client?->authorized_official_title;
        $data['provider_signer_name'] = ($data['provider_signer_name'] ?? null) ?: $company?->director_name;
        $data['provider_signer_title'] = ($data['provider_signer_title'] ?? null) ?: $company?->director_title;

        if ($invoice && !$document) {
            if ($data['type'] !== 'delivery_note') {
                $data['document_date'] = ($invoice->invoice_date ?? $invoice->created_at ?? now())->toDateString();
            }

            $data['amount'] = $invoice->total_due;
            $data['provider_tax_status'] = $invoice->income_tax_scheme === 'umkm_final' ? 'umkm_final' : $invoice->provider_tax_status;
            $data['tax_base'] = $invoice->income_tax_base ?? 0;
            $data['vat_amount'] = $invoice->vat ?? 0;
            $data['income_tax_amount'] = $invoice->income_tax_amount ?? 0;
        }

        if ($document) {
            $manualFields = $metadata['_manual_fields'] ?? [];
            $data['metadata']['_manual_fields'] = array_values(array_unique(array_merge(
                $manualFields,
                ['document_date', 'amount', 'provider_tax_status', 'tax_base', 'vat_amount', 'income_tax_amount', 'subject'],
            )));
        }

        return $data;
    }

    private function notifyClientWhenReady(ProcurementDocument $document): void
    {
        $clientId = $document->project_id !== null
            ? $document->project?->client_id
            : $document->invoice?->client_id;

        if (!$clientId || !in_array($document->status, ['ready', 'awaiting_signature', 'signed', 'paid', 'archived'], true)) {
            return;
        }

        $source = $document->project_id !== null
            ? $document->project?->title
            : 'Invoice '.$document->invoiceReference();

        Notification::create([
            'client_id' => $clientId,
            'title' => 'Dokumen Rekanan: '.$document->type_label,
            'message' => 'Dokumen '.$document->document_number.' untuk "'
                .$source.'" tersedia di portal client.',
        ]);
    }

    private function defaultTerms(string $type): ?string
    {
        return match ($type) {
            'quotation' => "Penawaran berlaku selama 30 hari sejak tanggal dokumen.\nPerubahan ruang lingkup dan biaya harus disepakati secara tertulis.",
            'negotiation_minutes' => "Harga akhir dan ruang lingkup mengikuti hasil kesepakatan para pihak.\nHasil negosiasi menjadi dasar penyusunan Surat Pesanan/SPK.",
            'purchase_order' => "Pekerjaan dilaksanakan sesuai ruang lingkup yang disepakati.\nPerubahan pekerjaan harus mendapat persetujuan tertulis para pihak.\nPembayaran dilakukan berdasarkan invoice dan dokumen serah terima.",
            'work_order' => "Pelaksana wajib menjalankan tugas sesuai ruang lingkup dan jadwal.\nHasil pelaksanaan dilaporkan kepada pihak sekolah.",
            'work_report' => "Laporan dilengkapi dokumentasi atau bukti hasil pekerjaan.\nCatatan pekerjaan lanjutan dicantumkan secara tertulis.",
            'handover' => "Pihak sekolah wajib memeriksa kesesuaian hasil pekerjaan sebelum menandatangani BAST.\nCatatan kekurangan atau perbaikan wajib dicantumkan pada dokumen.",
            'payment_request' => "Pembayaran mengikuti nilai invoice dan ketentuan pajak yang berlaku.\nBukti pembayaran disampaikan setelah transaksi diselesaikan.",
            'receipt' => "Kwitansi dinyatakan sah setelah pembayaran diterima dan dokumen ditandatangani.",
            default => null,
        };
    }
}
