<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\InvoiceHandover;
use App\Services\ProjectInvoiceSyncService;
use App\Support\JobTitleTranslator;
use App\Support\NumberedPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceHandoverController extends Controller
{
    public function edit(Invoice $invoice, ProjectInvoiceSyncService $projectInvoices)
    {
        $invoice->load(['client', 'project', 'items', 'handover']);

        if (!$invoice->handover) {
            $document = $invoice->procurementDocuments()->where('type', 'handover')
                ->where('project_id', $invoice->project_id)->latest('id')->first();

            if ($document) {
                return to_route('procurement-documents.show', $document);
            }
        }

        if (!$invoice->handover && $invoice->project) {
            if ($invoice->status === 'cancelled') {
                return $this->cancelledInvoice();
            }

            if ($projectInvoices->primaryInvoice($invoice->project)?->is($invoice)) {
                $unlinked = $invoice->project->procurementDocuments()->where('type', 'handover')
                    ->whereNull('invoice_id')->latest('id')->first();

                if ($unlinked) {
                    return to_route('procurement-documents.edit', [
                        'procurementDocument' => $unlinked,
                        'invoice_id' => $invoice->id,
                    ]);
                }
            }

            return to_route('procurement-documents.create', [
                'type' => 'handover',
                'project_id' => $invoice->project_id,
                'invoice_id' => $invoice->id,
            ]);
        }

        if (!$invoice->handover && $invoice->status === 'cancelled') {
            return $this->cancelledInvoice();
        }

        $company = CompanySetting::first();
        $handover = $invoice->handover ?? new InvoiceHandover([
            'handover_date' => today(),
            'location' => $company?->city,
            'recipient_name' => $invoice->billingName(),
            'recipient_address' => $invoice->billingAddress(),
            'recipient_signer' => $invoice->client?->authorized_official_name,
            'recipient_title' => JobTitleTranslator::translate($invoice->client?->authorized_official_title, 'id'),
            'provider_signer' => $company?->director_name,
            'provider_title' => JobTitleTranslator::translate($company?->director_title, 'id'),
        ]);

        return view('admin.invoice-handovers.form', compact('invoice', 'handover'));
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'handover_date' => ['required', 'date_format:Y-m-d'],
            'location' => ['required', 'string', 'max:255'],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'recipient_address' => ['nullable', 'string', 'max:255'],
            'recipient_signer' => ['nullable', 'string', 'max:255'],
            'recipient_title' => ['nullable', 'string', 'max:255'],
            'provider_signer' => ['nullable', 'string', 'max:255'],
            'provider_title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        return DB::transaction(function () use ($invoice, $data) {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($lockedInvoice->status === 'cancelled') {
                return $this->cancelledInvoice();
            }

            if ($lockedInvoice->project_id && !$lockedInvoice->handover()->exists()) {
                return to_route('invoices.handover.edit', $lockedInvoice);
            }

            $lockedInvoice->handover()->updateOrCreate([], $data);

            return to_route('invoices.handover.edit', $lockedInvoice)
                ->with('success', 'Berita Acara Serah Terima berhasil disimpan.');
        });
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['items', 'handover']);
        abort_unless($invoice->handover, 404);
        $handover = $invoice->handover;

        return NumberedPdf::loadView('admin.invoice-handovers.pdf', [
            'invoice' => $invoice,
            'handover' => $handover,
            'company' => CompanySetting::first(),
        ])->setPaper('a4')->stream('BAST-'.str_replace('/', '-', $handover->number).'.pdf');
    }

    private function cancelledInvoice(): RedirectResponse
    {
        return to_route('invoices.index')
            ->with('error', 'Invoice yang dibatalkan tidak dapat dipakai untuk membuat atau mengubah BAST.');
    }
}
