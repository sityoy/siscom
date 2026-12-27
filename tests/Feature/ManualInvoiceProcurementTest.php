<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\ProcurementDocument;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectInvoiceSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManualInvoiceProcurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_only_procurement_documents_are_available_to_the_linked_client(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create()->assignRole(Role::create(['name' => 'super_admin']));
        $clientRole = Role::create(['name' => 'client']);
        $clientUser = User::factory()->create()->assignRole($clientRole);
        $client = Client::create([
            'user_id' => $clientUser->id,
            'name' => 'Sekolah Invoice Langsung',
            'email' => 'sekolah@example.test',
        ]);
        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-CLIENT-LANGSUNG',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'invoice_type' => 'general',
            'status' => 'unpaid',
            'subtotal' => 100000,
            'grand_total' => 100000,
        ]);
        $this->actingAs($admin)
            ->post(route('procurement-documents.store'), [
                'invoice_id' => $invoice->id,
                'type' => 'quotation',
                'document_date' => '2026-12-01',
                'status' => 'ready',
                'amount' => 1,
            ])
            ->assertSessionHasNoErrors();
        $document = ProcurementDocument::sole();

        $this->assertDatabaseHas('notifications', [
            'client_id' => $client->id,
            'title' => 'Dokumen Rekanan: Surat Penawaran',
        ]);

        $this->actingAs($clientUser)
            ->get(route('client.procurement-documents.index'))
            ->assertOk()
            ->assertSee($document->document_number);
        $this->get(route('client.procurement-documents.pdf', $document))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->post(route('client.procurement-documents.signed.upload', $document), [
            'signed_file' => UploadedFile::fake()->create('signed.pdf', 25, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $this->assertSame('signed', $document->fresh()->status);
        $this->assertDatabaseHas('admin_notifications', [
            'message' => 'Sekolah Invoice Langsung mengunggah dokumen bertanda tangan 001/SPH/SIS/XII/2026.',
        ]);

        $otherClientUser = User::factory()->create()->assignRole($clientRole);
        Client::create([
            'user_id' => $otherClientUser->id,
            'name' => 'Sekolah Lain',
            'email' => 'lain@example.test',
        ]);

        $this->actingAs($otherClientUser)
            ->get(route('client.procurement-documents.index'))
            ->assertDontSee($document->document_number);
        $this->get(route('client.procurement-documents.pdf', $document))->assertForbidden();
    }

    public function test_an_invoice_with_a_manual_recipient_can_create_delivery_note_and_full_vendor_package(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create()->assignRole(Role::create(['name' => 'super_admin']));
        $invoice = $this->createInvoice('INV-MANUAL-SPJ', 'Sekolah Penerima Manual');
        $settings = route('procurement-documents.invoice.settings', $invoice);
        $create = route('procurement-documents.create', ['type' => 'delivery_note', 'invoice_id' => $invoice->id]);

        $this->actingAs($admin)->get($create)->assertOk()
            ->assertSee('Sekolah Penerima Manual')->assertSee('SSD 256 GB');
        $this->get(route('invoices.index'))->assertOk()->assertSee($settings);
        $this->get(route('procurement-documents.packages', ['source' => 'invoice']))
            ->assertOk()->assertSee('Sekolah Penerima Manual')->assertSee('Buat Surat Jalan');

        $this->post(route('procurement-documents.store'), [
            'invoice_id' => $invoice->id, 'type' => 'delivery_note', 'document_date' => '2026-12-09',
            'status' => 'ready', 'amount' => 1, 'recipient_name' => 'Penerima yang salah',
        ])->assertSessionHasNoErrors();
        $delivery = ProcurementDocument::sole();
        $this->assertNull($delivery->project_id);
        $this->assertSame('Sekolah Penerima Manual', $delivery->recipientName());
        $this->assertSame('Alamat manual invoice', $delivery->deliveryAddress());
        $this->assertSame('1250000.00', $delivery->amount);
        $this->assertDatabaseCount('notifications', 0);
        $this->get(route('procurement-documents.show', $delivery))->assertOk()->assertSee('SSD 256 GB');
        $this->get(route('procurement-documents.pdf', $delivery))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->put(route('procurement-documents.invoice.settings.update', $invoice), [
            'package_type' => 'third_party', 'procurement_method' => 'non_siplah',
            'status' => 'documents', 'vendor_name' => 'Vendor Contoh',
            'contract_value' => 1, 'vendor_cost' => 1000000, 'target_fee_percent' => 10,
            'tax_collection_method' => 'self_paid',
        ])->assertSessionHasNoErrors()->assertRedirect($settings);
        $package = $invoice->procurementPackage()->firstOrFail();
        $this->assertNull($package->project_id);
        $this->assertSame('1250000.00', $package->contract_value);
        $this->post(route('procurement-documents.packages.files.store', $package), [
            'category' => 'delivery_note',
            'file' => UploadedFile::fake()->create('surat-jalan.pdf', 25, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $file = $package->files()->sole();
        $this->get(route('procurement-documents.packages.files.download', $file))->assertDownload('surat-jalan.pdf');

        $generate = route('procurement-documents.invoice.generate', $invoice);
        $this->post($generate)->assertSessionHas('success');
        $this->post($generate)->assertSessionHas('success');
        $this->assertSame($delivery->id, $invoice->standaloneProcurementDocuments()->where('type', 'delivery_note')->sole()->id);
        $this->assertSame(count(ProcurementDocument::TYPES), $invoice->standaloneProcurementDocuments()->count());
        $this->get(route('procurement-documents.invoice.pdf', $invoice))->assertOk()->assertHeader('content-type', 'application/pdf');

        $invoice->update(['grand_total' => 1500000]);
        app(ProjectInvoiceSyncService::class)->syncAfterInvoiceSaved($invoice);
        $this->assertSame('1500000.00', $package->fresh()->contract_value);
        $this->assertSame('2026-12-09', $delivery->fresh()->document_date->toDateString());

        $invoice->update(['status' => 'cancelled']);
        $this->get(route('procurement-documents.packages', ['source' => 'invoice']))->assertOk()
            ->assertSee('INV-MANUAL-SPJ')->assertDontSee('Lengkapi Paket');
        $this->delete(route('invoices.destroy', $invoice))->assertSessionHas('error');
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
        $this->delete(route('procurement-documents.invoice.destroy', $invoice))->assertSessionHas('success');
        Storage::disk('local')->assertMissing($file->file_path);
        $this->assertFalse($invoice->standaloneProcurementDocuments()->exists());
        $this->assertFalse($invoice->procurementPackage()->exists());
    }

    public function test_missing_recipient_and_conflicting_project_cannot_save_incorrect_documents(): void
    {
        $admin = User::factory()->create()->assignRole(Role::create(['name' => 'super_admin']));
        $invoice = $this->createInvoice('INV-BELUM-ADA-NAMA', null);
        $client = Client::create(['name' => 'Proyek Lain']);
        $project = Project::create(['client_id' => $client->id, 'title' => 'Proyek Lain', 'status' => 'pending', 'budget' => 1000]);
        $data = [
            'invoice_id' => $invoice->id, 'type' => 'delivery_note',
            'document_date' => '2026-12-09', 'status' => 'ready', 'amount' => 0,
        ];

        $this->actingAs($admin)->post(route('procurement-documents.store'), $data)
            ->assertSessionHasErrors('recipient_name');
        $this->post(route('procurement-documents.store'), $data + ['project_id' => $project->id])
            ->assertSessionHasErrors('invoice_id');
        $this->post(route('procurement-documents.store'), $data + ['recipient_name' => 'Penerima di Dokumen'])
            ->assertSessionHasNoErrors();
        $document = ProcurementDocument::sole();
        $this->assertSame('Penerima di Dokumen', $document->recipientName());
        $other = $this->createInvoice('INV-SUMBER-LAIN', 'Penerima Lain');
        $this->put(route('procurement-documents.update', $document), array_replace($data, ['invoice_id' => $other->id]))
            ->assertSessionHasErrors('invoice_id');
        $this->assertSame($invoice->id, $document->fresh()->invoice_id);
    }

    private function createInvoice(string $number, ?string $recipient): Invoice
    {
        $invoice = Invoice::create([
            'invoice_number' => $number, 'invoice_date' => '2026-12-01', 'due_date' => '2026-12-10',
            'invoice_type' => 'general', 'status' => 'unpaid',
            'manual_client_name' => $recipient, 'manual_client_address' => 'Alamat manual invoice',
            'subtotal' => 1250000, 'grand_total' => 1250000,
        ]);
        $invoice->items()->create([
            'description' => 'Laptop Lenovo', 'item_type' => 'goods', 'specification' => 'SSD 256 GB',
            'qty' => 1, 'unit' => 'Unit', 'price' => 1250000, 'total' => 1250000,
        ]);

        return $invoice;
    }
}
