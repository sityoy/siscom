<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\CompanySetting;
use App\Models\ProcurementDocument;
use App\Support\NumberedPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProcurementDocumentController extends Controller
{
    public function index()
    {
        $client = auth()->user()->client;
        abort_unless($client, 403);

        $documents = ProcurementDocument::with(['project', 'invoice'])
            ->where(function ($query) use ($client): void {
                $query->where(function ($projectDocuments) use ($client): void {
                    $projectDocuments->whereNotNull('project_id')
                        ->whereHas('project', fn ($project) => $project->where('client_id', $client->id));
                })->orWhere(function ($invoiceDocuments) use ($client): void {
                    $invoiceDocuments->whereNull('project_id')
                        ->whereHas('invoice', fn ($invoice) => $invoice->where('client_id', $client->id));
                });
            })
            ->whereNot('status', 'draft')
            ->latest('document_date')
            ->paginate(\App\Support\Pagination::perPage());

        return view('clients.procurement-documents.index', compact('documents'));
    }

    public function pdf(ProcurementDocument $procurementDocument)
    {
        $this->authorizeDocument($procurementDocument);
        $procurementDocument->load(['project.client', 'project.procurementPackage', 'invoice.items', 'invoice.client']);

        return NumberedPdf::loadView('admin.procurement-documents.pdf', [
            'document' => $procurementDocument,
            'company' => CompanySetting::first(),
        ])->setPaper('a4')->stream(
            Str::slug($procurementDocument->type_label.'-'.$procurementDocument->document_number).'.pdf'
        );
    }

    public function downloadSigned(ProcurementDocument $procurementDocument)
    {
        $this->authorizeDocument($procurementDocument);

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

    public function uploadSigned(Request $request, ProcurementDocument $procurementDocument)
    {
        $this->authorizeDocument($procurementDocument);

        abort_unless(
            in_array($procurementDocument->status, ['ready', 'awaiting_signature', 'signed'], true),
            422,
            'Dokumen ini tidak sedang menunggu tanda tangan.',
        );

        $request->validate([
            'signed_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $previousPath = $procurementDocument->signed_file_path;
        $path = $request->file('signed_file')->store('procurement-documents/signed', 'public');

        $procurementDocument->update([
            'signed_file_path' => $path,
            'status' => 'signed',
        ]);

        if ($previousPath && $previousPath !== $path) {
            Storage::disk('public')->delete($previousPath);
        }

        $clientName = ($procurementDocument->project_id !== null
            ? $procurementDocument->project?->client?->name
            : $procurementDocument->invoice?->client?->name)
            ?? $procurementDocument->recipientName();

        AdminNotification::create([
            'title' => 'Dokumen Rekanan Ditandatangani',
            'message' => $clientName
                .' mengunggah dokumen bertanda tangan '
                .$procurementDocument->document_number.'.',
        ]);

        return back()->with('success', 'Dokumen bertanda tangan berhasil dikirim ke SIS.COM.');
    }

    private function authorizeDocument(ProcurementDocument $document): void
    {
        $client = auth()->user()->client;
        $ownedByClient = $client && ($document->project_id !== null
            ? $document->project()->where('client_id', $client->id)->exists()
            : $document->invoice()->where('client_id', $client->id)->exists());

        abort_unless(
            $client
                && $document->status !== 'draft'
                && $ownedByClient,
            403,
        );
    }
}
