<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Services\DeliveryNoteNumbering;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeliveryNoteController extends Controller
{
    public function show(Invoice $invoice): View
    {
        $invoice->load(['client', 'items', 'deliveryNote:id,invoice_id,number,shipped_on,shipment']);

        return view('admin.invoices.delivery-note', compact('invoice'));
    }

    public function store(Request $request, Invoice $invoice, DeliveryNoteNumbering $numbering): RedirectResponse
    {
        $note = DB::transaction(function () use ($request, $invoice, $numbering): DeliveryNote {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $existing = $invoice->deliveryNote()->first(['id', 'number']);
            if ($existing) {
                return $existing;
            }
            if ($invoice->status === 'cancelled') {
                throw ValidationException::withMessages(['item_ids' => 'Surat Jalan hanya dapat diterbitkan untuk invoice yang masih berlaku.']);
            }

            $data = $request->validate([
                'shipped_on' => ['required', 'date_format:Y-m-d'],
                'recipient' => ['required', 'string', 'max:160'],
                'address' => ['required', 'string', 'max:1000'],
                'shipment_reference' => ['nullable', 'string', 'max:160'],
                'notes' => ['nullable', 'string', 'max:500'],
                'item_ids' => ['required', 'array', 'min:1'],
                'item_ids.*' => ['required', 'integer', 'distinct'],
            ], ['item_ids.required' => 'Centang barang yang dikirim.']);
            $items = $invoice->items()->whereKey($data['item_ids'])->orderBy('id')
                ->get(['id', 'description', 'item_type', 'specification', 'qty', 'unit']);
            if ($items->count() !== count($data['item_ids']) || $items->contains(fn ($item) => ! $item->isShippable())) {
                throw ValidationException::withMessages(['item_ids' => 'Pilih item pengiriman dari invoice ini.']);
            }

            $date = CarbonImmutable::parse($data['shipped_on']);
            $number = $numbering->issue($date);

            $company = CompanySetting::first();
            $companyLogo = $company?->logo ? storage_path('app/public/'.$company->logo) : '';
            $logoPath = is_file($companyLogo) ? $companyLogo : public_path('logo/sis-penawaran.png');
            $shipment = [
                'invoice_number' => $invoice->invoice_number,
                'recipient' => $data['recipient'],
                'address' => $data['address'],
                'shipment_reference' => $data['shipment_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'items' => $items->map->only(['description', 'specification', 'qty', 'unit'])->all(),
            ];
            $pdf = Pdf::loadView('admin.invoices.delivery-note-pdf', compact('number', 'date', 'shipment', 'company', 'logoPath'))
                ->setPaper('a4')->output();

            $note = $invoice->deliveryNote()->create([
                'client_id' => $invoice->client_id,
                'issued_by' => $request->user()->id,
                'number' => $number,
                'shipped_on' => $data['shipped_on'],
                'shipment' => $shipment,
                'pdf_content' => base64_encode($pdf),
            ]);

            return $note;
        }, 3);

        return to_route('invoices.delivery-note.show', $invoice)->with('success', 'Surat Jalan '.$note->number.' tersimpan.');
    }

    public function destroy(Invoice $invoice, int $note, DeliveryNoteNumbering $numbering): RedirectResponse
    {
        DB::transaction(function () use ($invoice, $note, $numbering): void {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $numbering->delete($invoice->deliveryNote()->findOrFail($note, ['id', 'number', 'shipped_on']));
        }, 3);

        return to_route('invoices.delivery-note.show', $invoice)->with('success', 'Surat Jalan dihapus permanen. Surat Jalan baru dapat diterbitkan dari invoice ini.');
    }

    public function pdf(Request $request, Invoice $invoice): Response
    {
        $note = $invoice->deliveryNote()->firstOrFail(['id', 'number', 'pdf_content']);

        return $this->document($note, $request->boolean('cetak'));
    }

    public function clientPdf(Request $request, Invoice $invoice): Response
    {
        $clientId = $request->user()->client?->id;
        abort_unless($clientId && (int) $invoice->client_id === $clientId, 403);
        $note = $invoice->deliveryNote()->where('client_id', $clientId)->firstOrFail(['id', 'number', 'pdf_content']);

        return $this->document($note, false);
    }

    private function document(DeliveryNote $note, bool $print): Response
    {
        $filename = 'Surat-Jalan-'.str_replace('/', '-', $note->number).'.pdf';

        return response(base64_decode($note->pdf_content), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($print ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
