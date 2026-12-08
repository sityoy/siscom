<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceHandover;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvoiceHandoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_and_print_a_handover_for_an_invoice_with_a_manual_recipient(): void
    {
        $admin = User::factory()->create()->assignRole(Role::create(['name' => 'super_admin']));
        $invoice = Invoice::create([
            'manual_client_name' => 'PT Penerima Manual',
            'manual_client_address' => 'Alamat penerima',
            'invoice_number' => 'INV-BAST-01',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'invoice_type' => 'general',
            'status' => 'unpaid',
            'subtotal' => 500000,
            'grand_total' => 500000,
        ]);
        $item = $invoice->items()->create([
            'description' => 'Penyewaan platform ujian',
            'specification' => 'Akses pelaporan sekolah',
            'qty' => 2,
            'unit' => 'Lisensi',
            'price' => 250000,
            'total' => 500000,
            'duration' => 2,
            'duration_type' => 'Bulan',
            'start_date' => '2026-12-04',
            'end_date' => '2027-02-03',
        ]);
        $form = route('invoices.handover.edit', $invoice);
        $save = route('invoices.handover.update', $invoice);
        $pdf = route('invoices.handover.pdf', $invoice);

        $this->actingAs($admin)->get(route('invoices.index'))->assertOk()->assertSee($form);
        $this->get($form)->assertOk()
            ->assertSee('PT Penerima Manual')
            ->assertSee('Penyewaan platform ujian')
            ->assertSee('Akses pelaporan sekolah')
            ->assertSee('2 Lisensi')
            ->assertSee('Durasi 2 Bulan')
            ->assertSee('04/12/2026–03/02/2027');
        $this->get($pdf)->assertNotFound();
        $this->put($save, ['handover_date' => '2026-12-04'])->assertSessionHasErrors('location');

        $data = [
            'handover_date' => '2026-12-04',
            'location' => 'Jakarta',
            'recipient_name' => 'PT Penerima Hasil',
            'notes' => 'Pemeriksaan bersama selesai.',
        ];
        $this->put($save, $data)->assertSessionHasNoErrors()->assertRedirect($form);
        $handover = InvoiceHandover::sole();
        $this->put($save, array_replace($data, ['location' => 'Tangerang']))->assertRedirect($form);
        $this->assertSame('Tangerang', $handover->fresh()->location);
        $this->assertSame($handover->number, $handover->fresh()->number);
        $this->assertDatabaseCount('invoice_handovers', 1);

        $item->update(['description' => 'Penyewaan platform CBT']);
        $this->get($form)->assertOk()->assertSee('Penyewaan platform CBT');
        $this->get($pdf)->assertOk()->assertHeader('content-type', 'application/pdf');

        $invoice->update(['status' => 'cancelled']);
        $this->put($save, $data)->assertRedirect(route('invoices.index'));
        $this->assertSame('Tangerang', $handover->fresh()->location);

        $client = User::factory()->create()->assignRole(Role::create(['name' => 'client']));
        $this->actingAs($client)->get($pdf)->assertForbidden();
        $this->get($form)->assertForbidden();
    }
}
