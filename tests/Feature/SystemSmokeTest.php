<?php

namespace Tests\Feature;

use App\Jobs\SendInvoiceWhatsAppReminder;
use App\Models\AdminNotification;
use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceWhatsAppReminder;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\ProcurementDocument;
use App\Models\ProcurementPackage;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\InvoiceReminderMessageService;
use App\Support\JobTitleTranslator;
use App\Support\NumberedPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $clientUser;

    private Client $client;

    private Project $project;

    private Invoice $invoice;

    private Payment $payment;

    private Ticket $ticket;

    private ProcurementDocument $document;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'super_admin']);
        Role::create(['name' => 'client']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');

        $this->clientUser = User::factory()->create();
        $this->clientUser->assignRole('client');

        $this->client = Client::create([
            'user_id' => $this->clientUser->id,
            'name' => 'SMK Pengujian SIS.COM',
            'company' => 'Yayasan Pengujian',
            'email' => 'client-smoke@example.test',
            'phone' => '6281234567890',
            'address' => 'Jakarta',
            'authorized_official_name' => 'Kepala Sekolah Pengujian',
            'authorized_official_title' => 'Kepala Sekolah',
            'package_name' => 'Standard',
            'package_price' => 1500000,
            'subscription_start' => '2026-11-01',
            'subscription_end' => '2027-10-31',
            'grace_period_days' => 7,
        ]);

        $this->project = Project::create([
            'client_id' => $this->client->id,
            'title' => 'Sistem Informasi Sekolah',
            'description' => 'Data lengkap untuk pengujian seluruh halaman.',
            'budget' => 5000000,
            'late_fee_active' => true,
            'late_fee_per_month' => 100000,
            'deadline' => '2026-12-31',
            'status' => 'progress',
            'progress' => 50,
        ]);

        $this->invoice = Invoice::create([
            'client_id' => $this->client->id,
            'project_id' => $this->project->id,
            'invoice_number' => '#INV-SMOKE-001',
            'invoice_date' => '2026-11-16',
            'subtotal' => 5000000,
            'vat_percent' => 0,
            'vat' => 0,
            'service_fee' => 0,
            'cashback' => 5,
            'grand_total' => 5000000,
            'due_date' => '2026-11-30',
            'status' => 'partial',
            'invoice_type' => 'project',
        ]);

        InvoiceItem::create([
            'invoice_id' => $this->invoice->id,
            'description' => 'Pengembangan sistem sekolah',
            'item_type' => 'service',
            'qty' => 1,
            'unit' => 'Paket',
            'price' => 5000000,
            'total' => 5000000,
            'duration' => 12,
            'duration_type' => 'Bulan',
            'start_date' => '2026-11-16',
            'end_date' => '2027-11-15',
        ]);

        $this->payment = Payment::create([
            'invoice_id' => $this->invoice->id,
            'amount' => 1000000,
            'payment_date' => '2026-11-16',
            'payment_method' => 'Transfer Bank',
            'notes' => 'Pembayaran pengujian',
        ]);

        $this->ticket = Ticket::create([
            'client_id' => $this->client->id,
            'project_id' => $this->project->id,
            'subject' => 'Pengujian tiket dukungan',
            'message' => 'Mohon dilakukan pemeriksaan sistem.',
            'status' => 'open',
        ]);

        TicketMessage::create([
            'ticket_id' => $this->ticket->id,
            'sender_type' => 'client',
            'sender_name' => $this->clientUser->name,
            'message' => 'Pesan pengujian dari client.',
        ]);

        Notification::create([
            'client_id' => $this->client->id,
            'title' => 'Notifikasi pengujian',
            'message' => 'Isi notifikasi pengujian.',
        ]);

        AdminNotification::create([
            'title' => 'Notifikasi admin pengujian',
            'message' => 'Isi notifikasi admin pengujian.',
            'is_read' => false,
        ]);

        CompanySetting::create([
            'company_name' => 'SIS.COM',
            'legal_name' => 'PT SITYOY IT SOLUTIONS',
            'company_email' => 'sityoyitsolutions@gmail.com',
            'company_phone' => '081383205359',
            'company_address' => 'Tangerang, Banten',
            'tax_status' => 'non_pkp',
            'income_tax_scheme' => 'umkm_final',
            'income_tax_rate' => 0.50,
            'pp55_active' => true,
            'director_name' => 'Tio Irfan Antoni, S.Kom.',
            'director_title' => 'Direktur',
            'city' => 'Tangerang',
        ]);

        ProcurementPackage::create([
            'project_id' => $this->project->id,
            'package_type' => 'direct',
            'procurement_method' => 'non_siplah',
            'status' => 'documents',
            'contract_value' => 5000000,
        ]);

        $this->document = ProcurementDocument::create([
            'project_id' => $this->project->id,
            'invoice_id' => $this->invoice->id,
            'created_by' => $this->admin->id,
            'type' => 'quotation',
            'document_number' => '001/SPH/SIS/XI/2026',
            'document_date' => '2026-11-16',
            'status' => 'ready',
            'amount' => 5000000,
            'school_signer_name' => 'Kepala Sekolah Pengujian',
            'school_signer_title' => 'Kepala Sekolah',
            'provider_signer_name' => 'Tio Irfan Antoni, S.Kom.',
            'provider_signer_title' => 'Direktur',
        ]);
    }

    public function test_all_primary_admin_pages_have_no_server_error(): void
    {
        $this->actingAs($this->admin);

        $routes = [
            'dashboard' => route('admin.dashboard'),
            'users' => route('users.index'),
            'users.create' => route('users.create'),
            'users.edit' => route('users.edit', $this->admin),
            'clients' => route('clients.index'),
            'clients.create' => route('clients.create'),
            'clients.edit' => route('clients.edit', $this->client),
            'projects' => route('projects.index'),
            'projects.create' => route('projects.create'),
            'projects.edit' => route('projects.edit', $this->project),
            'project.files' => route('project.files', $this->project),
            'invoices' => route('invoices.index'),
            'invoices.create' => route('invoices.create'),
            'invoices.edit' => route('invoices.edit', $this->invoice),
            'invoices.pdf.id' => route('invoices.pdf', [$this->invoice, 'lang' => 'id']),
            'invoices.pdf.en' => route('invoices.pdf', [$this->invoice, 'lang' => 'en']),
            'invoice.view' => route('invoice.view', $this->invoice),
            'payments' => route('payments.index'),
            'payments.create' => route('payments.create'),
            'payments.edit' => route('payments.edit', $this->payment),
            'payments.export' => route('payments.export'),
            'notifications' => route('admin.notifications'),
            'settings' => route('settings.index'),
            'tickets' => route('admin.tickets.index'),
            'tickets.show' => route('admin.tickets.show', $this->ticket),
            'procurement-documents' => route('procurement-documents.index'),
            'procurement-documents.type' => route('procurement-documents.type', 'quotation'),
            'procurement-packages.direct' => route('procurement-documents.packages', ['mode' => 'direct']),
            'procurement-packages.third-party' => route('procurement-documents.packages', ['mode' => 'third_party']),
            'procurement-packages.edit' => route('procurement-documents.packages.edit', $this->project),
            'procurement-tax-documents' => route('procurement-documents.tax-documents'),
            'procurement-documents.create' => route('procurement-documents.create'),
            'procurement-documents.package' => route('procurement-documents.package', $this->project),
            'procurement-documents.show' => route('procurement-documents.show', $this->document),
            'procurement-documents.edit' => route('procurement-documents.edit', $this->document),
            'procurement-documents.pdf' => route('procurement-documents.pdf', $this->document),
        ];

        $this->assertRoutesDoNotReturnServerErrors($routes);
    }

    public function test_client_company_name_matches_the_length_supported_by_documents(): void
    {
        $this->actingAs($this->admin);
        $newUser = User::factory()->create();
        $company = 'Yayasan Pengujian Dokumen';
        $longCompany = str_repeat('a', 256);

        $this->post(route('clients.store'), ['user_id' => $newUser->id, 'company' => $longCompany])
            ->assertSessionHasErrors('company');
        $this->assertDatabaseMissing('clients', ['user_id' => $newUser->id]);

        $this->put(route('clients.update', $this->client), [
            'user_id' => $this->clientUser->id,
            'company' => $longCompany,
        ])->assertSessionHasErrors('company');
        $this->assertSame('Yayasan Pengujian', $this->client->fresh()->company);

        $this->put(route('clients.update', $this->client), [
            'user_id' => $this->clientUser->id,
            'company' => $company,
        ])->assertSessionHasNoErrors();
        $this->assertSame($company, $this->client->fresh()->company);
    }

    public function test_all_primary_client_pages_have_no_server_error(): void
    {
        $this->actingAs($this->clientUser);

        $routes = [
            'dashboard' => route('client.dashboard'),
            'projects' => route('client.projects'),
            'projects.show' => route('client.projects.show', $this->project),
            'project.files' => route('client.project.files', $this->project),
            'invoices' => route('client.invoices'),
            'invoices.pdf' => route('client.invoices.pdf', $this->invoice),
            'payments' => route('client.payments'),
            'procurement-documents' => route('client.procurement-documents.index'),
            'procurement-documents.pdf' => route('client.procurement-documents.pdf', $this->document),
            'profile' => route('client.profile'),
            'notifications' => route('client.notifications'),
            'tickets' => route('client.tickets.index'),
            'tickets.create' => route('client.tickets.create'),
            'tickets.show' => route('client.tickets.show', $this->ticket),
        ];

        $this->assertRoutesDoNotReturnServerErrors($routes);
    }

    public function test_visible_sidebar_links_open_for_each_role(): void
    {
        $this->attachPortalSchoolsDatabase();
        Role::create(['name' => 'admin']);
        $staff = User::factory()->create()->assignRole('admin');
        foreach ([$this->admin, $staff, $this->clientUser] as $actor) {
            $this->actingAs($actor);
            $collect = function (array $items) use (&$collect, $actor): array {
                $urls = [];
                foreach ($items as $item) {
                    if (isset($item['can']) && $actor->cannot($item['can'])) {
                        continue;
                    }
                    if (isset($item['submenu'])) {
                        $urls += $collect($item['submenu']);
                    } elseif (isset($item['route'])) {
                        $urls[$item['text']] = route($item['route']);
                    } elseif (isset($item['url']) && $item['url'] !== 'logout') {
                        $urls[$item['text']] = url($item['url']);
                    }
                }

                return $urls;
            };
            $this->assertRoutesDoNotReturnServerErrors($collect(config('adminlte.menu')));
        }
    }

    public function test_invoice_without_client_supports_a_blank_or_manual_recipient_and_payment(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8));
        Mail::fake();
        Queue::fake();
        $this->actingAs($this->admin)->get(route('invoices.create'))
            ->assertOk()->assertSee('Tanpa akun atau isi manual')
            ->assertSee('name="manual_client_name"', false);
        $data = [
            'client_id' => '',
            'invoice_type' => 'general',
            'invoice_number' => 'INV-RECIPIENT-MANUAL',
            'invoice_date' => '2026-12-08',
            'due_date' => '2026-12-15',
            'status' => 'unpaid',
            'vat_percent' => 0,
            'description' => ['Jasa konsultasi'],
            'qty' => [1],
            'item_type' => ['service'],
            'unit' => ['Paket'],
            'price' => [500000],
            'client_signature_mode' => 'received',
        ];
        $notifications = Notification::count();
        $this->post(route('invoices.store'), array_replace($data, ['invoice_type' => 'renewal']))
            ->assertSessionHasErrors('client_id');
        $this->post(route('invoices.store'), $data)->assertRedirect(route('invoices.index'));
        $invoice = Invoice::where('invoice_number', $data['invoice_number'])->sole();
        $this->assertNull($invoice->client_id);
        $this->assertNull($invoice->billingName());
        $this->get(route('invoices.pdf', [$invoice, 'lang' => 'en']))->assertOk();
        $this->get(route('agreements.create', $invoice))->assertRedirect(route('invoices.edit', $invoice));

        $receiver = [
            'manual_client_name' => 'CV Klien Manual',
            'manual_client_address' => 'Jakarta Selatan',
            'manual_client_email' => 'manual-recipient@example.test',
        ];
        $this->put(route('invoices.update', $invoice), $data + $receiver)
            ->assertRedirect(route('invoices.index'));
        $invoice->refresh();
        $this->assertNull($invoice->client_id);
        $this->assertSame($receiver['manual_client_name'], $invoice->billingName());
        $this->get(route('invoices.index'))->assertOk()->assertSee($receiver['manual_client_name']);
        $this->get(route('invoices.edit', $invoice))->assertOk()->assertSee($receiver['manual_client_email']);
        $this->get(route('agreements.create', $invoice))->assertOk()->assertSee($receiver['manual_client_name']);
        $this->get(route('capital.index'))->assertOk()->assertSee($receiver['manual_client_name']);
        foreach (['id', 'en'] as $language) {
            $pdf = view('admin.invoices.pdf', [
                'invoice' => $invoice, 'company' => CompanySetting::firstOrFail(), 'language' => $language,
            ])->render();
            foreach ($receiver as $value) {
                $this->assertStringContainsString($value, $pdf);
            }
        }
        $this->get(route('payments.create', ['invoice_id' => $invoice->id]))->assertOk()->assertSee($receiver['manual_client_name']);
        $this->post(route('payments.store'), [
            'invoice_id' => $invoice->id, 'payment_date' => '2026-12-08', 'payment_method' => 'Cash', 'amount' => '500.000',
        ])->assertRedirect(route('payments.index'));
        $payment = $invoice->payments()->sole();
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->get(route('payments.receipt', $payment))->assertOk();
        $this->assertSame($notifications, Notification::count());
        Mail::assertNothingSent();
        Queue::assertNothingPushed();

        $this->actingAs($this->clientUser);
        $this->get(route('client.invoices'))->assertOk()->assertDontSee($data['invoice_number']);
        $this->get(route('client.invoices.pdf', $invoice))->assertStatus(403);
        $this->get(route('client.payments.receipt', $payment))->assertNotFound();
        $this->get(URL::temporarySignedRoute('invoice.whatsapp.pdf', now()->addHour(), ['invoice' => $invoice]))
            ->assertNotFound();
    }

    public function test_scheduled_reminder_is_skipped_after_an_invoice_switches_to_manual_recipient(): void
    {
        Http::fake();
        $reminder = InvoiceWhatsAppReminder::create([
            'invoice_id' => $this->invoice->id,
            'phone' => $this->client->phone,
            'reminder_date' => today(),
            'scheduled_at' => now(),
            'status' => 'pending',
        ]);
        $this->invoice->update([
            'client_id' => null, 'manual_client_name' => 'Penerima Pengganti',
        ]);

        (new SendInvoiceWhatsAppReminder($reminder->id))->handle(app(InvoiceReminderMessageService::class));

        $this->assertSame('skipped', $reminder->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_final_payment_locks_only_its_invoice_even_for_a_later_payment_date(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 24));
        $other = $this->invoice->replicate()->fill(['invoice_number' => 'INV-OPEN']);
        $other->save();
        $this->invoice->update(['late_fee_active' => true, 'late_fee_per_month' => 100000]);
        $data = ['invoice_id' => $this->invoice->id, 'payment_date' => '2026-11-24', 'amount' => '4000000'];
        $this->actingAs($this->admin)->get(route('payments.create'))
            ->assertOk()->assertSeeText($this->invoice->invoice_number);
        $this->post(route('payments.store'), array_replace($data, ['amount' => '4000001']))
            ->assertSessionHasErrors('amount');
        $this->post(route('payments.store'), $data)->assertRedirect(route('payments.index'));
        $this->assertSame('paid', $this->invoice->fresh()->status);
        $this->get(route('payments.create'))->assertOk()
            ->assertDontSeeText($this->invoice->invoice_number)->assertSeeText('INV-OPEN');

        $latePayment = array_replace($data, ['amount' => '100000', 'payment_date' => '2027-01-01']);
        $this->post(route('payments.store'), $latePayment)->assertSessionHasErrors('invoice_id');
        $this->assertEquals(5000000, $this->invoice->payments()->sum('amount'));

        $otherPayment = $other->payments()->create(['payment_date' => '2026-11-24', 'amount' => 100000]);
        $this->put(route('payments.update', $otherPayment), $latePayment)->assertSessionHasErrors('invoice_id');
        $this->assertEquals($other->id, $otherPayment->fresh()->invoice_id);

        $this->get(route('payments.edit', $this->payment))->assertOk()->assertSeeText($this->invoice->invoice_number);
        $this->delete(route('payments.destroy', $this->payment))->assertRedirect();
        $this->assertSame('partial', $this->invoice->fresh()->status);
        $this->get(route('payments.create'))->assertOk()->assertSeeText($this->invoice->invoice_number);
    }

    public function test_manual_invoice_can_be_paid_without_a_project_or_proof(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 24));
        $data = [
            'client_id' => $this->client->id,
            'invoice_type' => 'general',
            'invoice_number' => 'INV-MANUAL',
            'invoice_date' => '2026-11-16',
            'due_date' => '2026-11-30',
            'status' => 'unpaid',
            'description' => ['Layanan manual'],
            'qty' => [1],
            'item_type' => ['service'],
            'unit' => ['Paket'],
            'price' => [1000000],
            'income_tax_withheld' => true,
        ];
        $this->actingAs($this->admin)->post(route('invoices.store'), $data)->assertRedirect(route('invoices.index'));
        $invoice = Invoice::where('invoice_number', $data['invoice_number'])->sole();
        $this->assertNull($invoice->project_id);
        $this->assertSame(995000.0, $invoice->net_receivable);

        $create = route('payments.create', ['invoice_id' => $invoice->id]);
        $this->get(route('invoices.index'))->assertOk()->assertSee('Catat pembayaran untuk invoice yang baru dibuat.')->assertSee($create);
        $this->get(route('invoices.edit', $invoice))->assertOk()->assertSee('Tambah Pembayaran')->assertSee($create);
        $html = $this->get($create)->assertOk()->assertSee('Tanpa proyek')->getContent();
        $this->assertMatchesRegularExpression('~<option value="'.$invoice->id.'"[^>]*\bselected\b~s', $html);
        $this->assertMatchesRegularExpression('~<input type="file" id="payment-proof"[^>]*>~', $html);
        $this->assertDoesNotMatchRegularExpression('~<input type="file" id="payment-proof"[^>]*\brequired\b~', $html);

        $payment = ['invoice_id' => $invoice->id, 'payment_date' => '2026-11-24', 'payment_method' => 'Cash'];
        $this->post(route('payments.store'), $payment + ['amount' => '400.000'])->assertRedirect(route('payments.index'));
        $invoice->refresh();
        $receipt = $invoice->payments()->sole();
        $this->assertSame('partial', $invoice->status);
        $this->assertNull($receipt->proof);
        $this->assertSame(595000.0, $invoice->outstandingBalance($invoice->recordedPaymentsTotal()));
        $this->assertStringContainsString('SISA TAGIHAN: Rp 595.000', app(InvoiceReminderMessageService::class)->build($invoice, 'https://example.test/invoice'));
        $this->assertStringContainsString('Rp 595.000', view('admin.invoices.pdf', [
            'invoice' => $invoice, 'company' => CompanySetting::firstOrFail(),
        ])->render());
        $this->get(route('payments.receipt', $receipt))->assertOk();

        $this->post(route('payments.store'), $payment + ['amount' => '595.000'])->assertRedirect(route('payments.index'));
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->get(route('invoices.index'))->assertOk()->assertSee('Invoice sudah lunas.')->assertDontSee($create);
        $this->get($create)->assertRedirect(route('payments.create'));
        $this->post(route('payments.store'), $payment + ['amount' => '1'])->assertSessionHasErrors('invoice_id');
        $this->assertSame(2, $invoice->payments()->count());
    }

    public function test_manual_invoice_can_continue_directly_to_payment_on_creation(): void
    {
        $this->actingAs($this->admin)->get(route('invoices.create', ['type' => 'general']))
            ->assertOk()->assertSee('Buat Invoice & Tambah Pembayaran');

        $data = [
            'client_id' => $this->client->id,
            'invoice_type' => 'general',
            'invoice_number' => 'INV-MANUAL-LANJUT',
            'invoice_date' => '2026-11-16',
            'due_date' => '2026-11-30',
            'status' => 'unpaid',
            'continue_to_payment' => 1,
            'description' => ['Layanan manual'],
            'qty' => [1],
            'item_type' => ['service'],
            'unit' => ['Paket'],
            'price' => [1000000],
        ];
        $this->post(route('invoices.store'), array_replace($data, ['price' => [0]]))
            ->assertSessionHasErrors(['continue_to_payment' => 'Tidak ada sisa tagihan.']);
        $this->post(route('invoices.store'), array_replace($data, ['status' => 'cancelled']))
            ->assertSessionHasErrors(['continue_to_payment' => 'Invoice dibatalkan.']);
        $this->assertDatabaseMissing('invoices', ['invoice_number' => $data['invoice_number']]);

        $response = $this->post(route('invoices.store'), $data);
        $invoice = Invoice::where('invoice_number', $data['invoice_number'])->sole();
        $this->assertNull($invoice->project_id);
        $create = route('payments.create', ['invoice_id' => $invoice->id]);
        $response->assertRedirect($create);
        $html = $this->get($create)->assertOk()->assertSee('Tambah Pembayaran')->assertSee('Tanpa proyek')->getContent();
        $this->assertMatchesRegularExpression('~<option value="'.$invoice->id.'"[^>]*\bselected\b~s', $html);
    }

    public function test_paid_manual_invoice_can_record_received_settlement_once(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 27));
        $data = [
            'client_id' => $this->client->id,
            'invoice_type' => 'general',
            'invoice_number' => 'INV-MANUAL-LUNAS',
            'invoice_date' => '2026-11-27',
            'due_date' => '2026-11-28',
            'status' => 'paid',
            'continue_to_payment' => 1,
            'income_tax_withheld' => 1,
            'late_fee_active' => 1,
            'late_fee_per_month' => 100000,
            'description' => ['Barang'],
            'qty' => [1],
            'item_type' => ['goods'],
            'unit' => ['Pcs'],
            'price' => [140704],
        ];
        $response = $this->actingAs($this->admin)->post(route('invoices.store'), $data);
        $invoice = Invoice::where('invoice_number', 'INV-MANUAL-LUNAS')->sole();
        $paidAt = $invoice->paid_at->toDateString();
        $this->assertSame(140000.48, round($invoice->net_receivable, 2));
        $create = route('payments.create', ['invoice_id' => $invoice->id]);
        $response->assertRedirect($create);

        $this->get(route('invoices.index'))->assertOk()->assertSee('Catat Pelunasan')->assertSee($create);
        $this->get(route('invoices.edit', $invoice))->assertOk()->assertSee('Catat Pelunasan');
        $this->get(route('payments.create'))->assertOk()->assertSee('Lunas, pembayaran belum tercatat');
        $this->get($create)->assertOk()->assertSee('Saya sudah menerima pembayaran sebesar tagihan bersih.');

        $form = ['invoice_id' => $invoice->id, 'payment_date' => '2026-11-27', 'amount' => '140.000'];
        $this->from($create)->post(route('payments.store'), $form)->assertSessionHasErrors('confirm_received');
        $form += ['confirm_received' => 1];
        $this->post(route('payments.store'), array_replace($form, ['amount' => '139.999']))
            ->assertSessionHasErrors('amount');
        $this->assertSame(0, $invoice->payments()->count());

        $this->post(route('payments.store'), $form)->assertRedirect(route('payments.index'));
        $payment = $invoice->payments()->sole();
        $this->assertTrue($payment->recorded_settlement);
        $this->assertEquals(140000, $payment->amount);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->get(route('payments.receipt', $payment))->assertOk();
        $this->get(route('payments.create'))->assertOk()->assertDontSee('INV-MANUAL-LUNAS');
        $this->post(route('payments.store'), $form)->assertSessionHasErrors('invoice_id');
        $this->assertSame(1, $invoice->payments()->count());

        unset($form['confirm_received']);
        $this->put(route('payments.update', $payment), array_replace($form, ['invoice_id' => $this->invoice->id]))
            ->assertSessionHasErrors('invoice_id');
        $this->put(route('payments.update', $payment), array_replace($form, ['payment_date' => '2026-11-29']))
            ->assertRedirect(route('payments.index'));
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame($paidAt, $invoice->fresh()->paid_at->toDateString());
        $this->assertEquals(140000, $payment->fresh()->amount);
    }

    public function test_cancelled_invoices_reject_new_payments_and_keep_their_status(): void
    {
        $invoice = $this->invoice;
        $invoice->update(['status' => 'cancelled']);
        $this->actingAs($this->admin)->get(route('payments.create'))->assertDontSee($invoice->invoice_number);
        $this->post(route('payments.store'), [
            'invoice_id' => $invoice->id, 'payment_date' => '2026-11-24', 'amount' => '1',
        ])->assertSessionHasErrors('invoice_id');
        $this->delete(route('payments.destroy', $this->payment))->assertRedirect();
        $this->assertSame('cancelled', $invoice->fresh()->status);
    }

    public function test_paid_invoice_can_be_edited_with_its_original_payment(): void
    {
        $invoice = $this->invoice;
        $price = 5000000.50;
        $invoice->update([
            'subtotal' => $price,
            'grand_total' => $price,
            'cashback' => 5.25,
            'status' => 'paid',
            'paid_at' => '2026-11-20',
        ]);
        $invoice->items()->firstOrFail()->update(['price' => $price, 'total' => $price]);
        $this->payment->update(['amount' => $price, 'payment_date' => '2026-11-20']);

        $this->actingAs($this->admin)->get(route('invoices.index'))
            ->assertOk()->assertSee('Edit Invoice')->assertSee(route('invoices.edit', $invoice));
        $edit = $this->get(route('invoices.edit', $invoice))
            ->assertOk()->assertSee('Invoice ini sudah lunas dan tetap dapat diedit.');
        $this->assertMatchesRegularExpression('/step="0.01" value="5000000\.50?"/', $edit->getContent());

        $this->put(route('invoices.update', $invoice), [
            'project_id' => $this->project->id,
            'invoice_type' => 'project',
            'invoice_number' => $invoice->invoice_number,
            'invoice_date' => '2026-11-16',
            'due_date' => '2026-11-30',
            'status' => 'paid',
            'vat_percent' => 0,
            'cashback' => 5.25,
            'notes' => 'Catatan invoice telah diperbarui.',
            'description' => ['Rincian jasa setelah koreksi'],
            'qty' => [1],
            'item_type' => ['service'],
            'price' => [$price],
            'unit' => ['Paket'],
        ])->assertSessionHasNoErrors()->assertRedirect(route('invoices.index'));

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('2026-11-20', $invoice->paid_at->toDateString());
        $this->assertSame('Catatan invoice telah diperbarui.', $invoice->notes);
        $this->assertSame('Rincian jasa setelah koreksi', $invoice->items()->sole()->description);
        $this->assertEquals($price, $invoice->grand_total);
        $this->assertEquals($price, $this->payment->fresh()->amount);
        $this->assertSame($this->payment->id, $invoice->payments()->sole()->id);
    }

    public function test_legacy_invoice_backfill_only_restores_manual_invoices_without_current_totals(): void
    {
        $legacy = $this->client->invoices()->create(['invoice_number' => 'INV-OLD-MANUAL', 'status' => 'unpaid']);
        $intentionalZero = $this->client->invoices()->create(['invoice_number' => 'INV-ZERO', 'status' => 'unpaid']);
        $intentionalZero->items()->create(['description' => 'Layanan gratis', 'qty' => 1, 'price' => 0, 'total' => 0]);
        DB::table('invoices')->whereIn('id', [$legacy->id, $intentionalZero->id, $this->invoice->id])
            ->update(['amount' => 1250000]);

        $migration = require database_path('migrations/2026_11_27_000020_sync_legacy_manual_invoice_amounts.php');
        $migration->up();
        $migration->up();

        $this->assertSame('1250000.00', $legacy->fresh()->grand_total);
        $this->assertSame('1250000.00', $legacy->fresh()->subtotal);
        $this->assertSame('0.00', $intentionalZero->fresh()->grand_total);
        $this->assertSame('5000000.00', $this->invoice->fresh()->grand_total);
        $this->actingAs($this->admin)->get(route('payments.create'))->assertOk()
            ->assertSee('INV-OLD-MANUAL')->assertDontSee('INV-ZERO');
    }

    public function test_settled_legacy_invoices_cannot_receive_a_new_payment(): void
    {
        $this->actingAs($this->admin);
        $data = ['invoice_id' => $this->invoice->id, 'payment_date' => '2026-11-24', 'amount' => '1'];
        $this->invoice->update(['status' => 'paid']);
        $this->post(route('payments.store'), $data)->assertSessionHasErrors('invoice_id');

        $this->invoice->update(['status' => 'partial', 'grand_total' => $this->payment->amount]);
        $this->get(route('payments.create'))->assertOk()->assertSeeText('Tidak ada invoice dengan sisa tagihan');
        $this->post(route('payments.store'), $data)->assertSessionHasErrors('invoice_id');
        $this->assertSame(1, $this->invoice->payments()->count());
    }

    public function test_manual_invoice_backfill_restores_missing_totals_from_consistent_items(): void
    {
        $invoices = collect([
            'INV-ITEM-MANUAL' => ['subtotal' => 0, 'status' => 'unpaid'],
            'INV-ITEM-MATCH' => ['subtotal' => 1250000, 'status' => 'partial'],
            'INV-ITEM-AMBIGUOUS' => ['subtotal' => 1000000, 'status' => 'unpaid'],
            'INV-ITEM-CANCELLED' => ['subtotal' => 0, 'status' => 'cancelled'],
            'INV-ITEM-TAXED' => ['subtotal' => 0, 'status' => 'unpaid', 'vat_percent' => 11],
        ])->map(function ($fields, $number) {
            $invoice = $this->client->invoices()->create($fields + ['invoice_number' => $number, 'vat_percent' => 0]);
            $invoice->items()->create(['description' => 'Layanan', 'qty' => 2, 'price' => 625000, 'total' => 1250000]);

            return $invoice;
        });

        $migration = require database_path('migrations/2026_11_27_000021_restore_manual_invoice_totals_from_items.php');
        $migration->up();
        $migration->up();

        $this->assertSame('1250000.00', $invoices['INV-ITEM-MANUAL']->fresh()->grand_total);
        $this->assertSame('1250000.00', $invoices['INV-ITEM-MATCH']->fresh()->grand_total);
        $this->assertSame('0.00', $invoices['INV-ITEM-AMBIGUOUS']->fresh()->grand_total);
        $this->assertSame('0.00', $invoices['INV-ITEM-CANCELLED']->fresh()->grand_total);
        $this->assertSame('0.00', $invoices['INV-ITEM-TAXED']->fresh()->grand_total);
        $this->actingAs($this->admin)->get(route('payments.create'))->assertOk()
            ->assertSee('INV-ITEM-MANUAL')->assertDontSee('INV-ITEM-AMBIGUOUS')->assertDontSee('INV-ITEM-CANCELLED');
    }

    public function test_approval_and_addons_preserve_existing_school_modules(): void
    {
        $this->attachPortalSchoolsDatabase();
        $school = DB::table('db_portalsiscom.schools');
        $school->insert(['id'=>1,'name'=>'Sekolah Uji','code'=>'sis-uji','npsn'=>'12345678',
            'active'=>false,'modules'=>'','requested_package'=>'pilihan','requested_modules'=>'keuangan']);
        $this->actingAs($this->admin)->get(route('school-registrations.index'))->assertOk()
            ->assertSeeText('CBT + modul pilihan')
            ->assertSee('data-module-max="3"', false)
            ->assertSeeText('maksimal 3 modul total');
        $approval = route('school-registrations.approve', 1);
        $approvalData = ['npsn'=>'12345678','until_date'=>today()->addMonth()->toDateString()];
        $this->post($approval, $approvalData + ['modules'=>['keuangan']])->assertSessionHasErrors('modules');
        $this->post($approval, $approvalData + ['modules'=>['cbt']])->assertSessionHasErrors('modules');
        $this->post($approval, $approvalData + ['modules'=>['cbt','keuangan','guru','absensi']])->assertSessionHasErrors('modules');
        $this->post($approval, $approvalData + ['modules'=>['cbt','keuangan']])->assertSessionHasNoErrors();
        $this->post(route('school-registrations.modules'), ['code'=>'sis-uji','npsn'=>'12345678','modules'=>['guru','cbt']])
            ->assertSessionHasNoErrors();
        $this->assertSame('cbt,keuangan,guru', $school->value('modules'));
        $this->post(route('school-registrations.modules'), ['code'=>'sis-uji','npsn'=>'12345679','modules'=>['sarpras']])
            ->assertSessionHasErrors('code');
        $this->assertSame('cbt,keuangan,guru', $school->value('modules'));
        $this->post(route('school-registrations.modules'), [
            'code'=>'sis-uji','npsn'=>'12345678','modules'=>['absensi'],
        ])->assertSessionHasErrors('modules');
        $services = route('school-registrations.services', 1);
        $currentModules = 'cbt,keuangan,guru';
        $this->patch($services, [
            'current_modules'=>$currentModules,'modules'=>['cbt','keuangan','guru','absensi'],
        ])->assertSessionHasErrors('modules');
        $this->patch($services, ['current_modules'=>$currentModules,'modules'=>[]])
            ->assertSessionHasErrors('modules');
        $this->patch($services, ['current_modules'=>$currentModules,'modules'=>['cbt','keuangan','guru']])
            ->assertSessionHasNoErrors();
        $fullModules = array_keys(\App\Http\Controllers\Admin\SchoolRegistrationController::MODULES);
        $this->patch($services, ['current_modules'=>$currentModules,'modules'=>$fullModules])
            ->assertSessionHasNoErrors();
        $this->assertSame(implode(',', $fullModules), $school->value('modules'));
        $link = route('school-registrations.link');
        $linkData = [
            'user_id' => $this->clientUser->id,
            'npsn' => '87654321',
            'name' => 'Sekolah Baru',
            'until_date' => today()->addMonth()->toDateString(),
        ];
        $this->post($link, $linkData + ['modules' => ['absensi', 'guru', 'keuangan', 'cbt']])
            ->assertSessionHasErrors('modules');
        $this->post($link, $linkData + ['modules' => []])->assertSessionHasErrors('modules');
        $this->post($link, $linkData + ['modules' => $fullModules])->assertSessionHasNoErrors();
        $this->assertSame(
            implode(',', $fullModules),
            DB::table('db_portalsiscom.schools')->where('npsn', '87654321')->value('modules'),
        );
    }

    public function test_portal_and_complete_packages_keep_their_full_module_sets(): void
    {
        $this->attachPortalSchoolsDatabase();
        DB::table('db_portalsiscom.schools')->insert([
            ['id'=>1,'name'=>'Portal','code'=>'sis-portal','npsn'=>'12345678','active'=>false,'requested_package'=>'portal'],
            ['id'=>2,'name'=>'Lengkap','code'=>'sis-lengkap','npsn'=>'87654321','active'=>false,'requested_package'=>'lengkap'],
        ]);
        $endpoint = fn (int $id) => route('school-registrations.approve', $id);
        $approvalData = ['until_date'=>today()->addMonth()->toDateString()];
        $modules = \App\Http\Controllers\Admin\SchoolRegistrationController::MODULES;
        $portalModules = array_values(array_diff(array_keys($modules), ['cbt']));

        $this->actingAs($this->admin)->post($endpoint(1), $approvalData + [
            'npsn'=>'12345678',
            'modules'=>array_slice($portalModules, 0, 3),
        ])->assertSessionHasErrors('modules');
        $this->post($endpoint(1), $approvalData + [
            'npsn'=>'12345678',
            'modules'=>$portalModules,
        ])->assertSessionHasNoErrors();
        $this->assertSame(
            implode(',', $portalModules),
            DB::table('db_portalsiscom.schools')->where('id', 1)->value('modules'),
        );

        $this->post($endpoint(2), $approvalData + [
            'npsn'=>'87654321',
            'modules'=>$portalModules,
        ])->assertSessionHasErrors('modules');
        $this->post($endpoint(2), $approvalData + [
            'npsn'=>'87654321',
            'modules'=>array_keys($modules),
        ])->assertSessionHasNoErrors();
        $this->assertSame(
            implode(',', array_keys($modules)),
            DB::table('db_portalsiscom.schools')->where('id', 2)->value('modules'),
        );
    }

    public function test_completed_project_clears_deadline_in_admin_and_client_views(): void
    {
        $this->project->update(['deadline'=>'2024-04-12','progress'=>100,'status'=>'progress']);
        $this->actingAs($this->admin)->get(route('projects.index'))->assertOk()
            ->assertSeeText('Selesai')->assertDontSeeText('12 Apr 2024');
        $this->actingAs($this->clientUser)->get(route('client.projects'))->assertOk()
            ->assertSeeText('Selesai')->assertDontSeeText('12 Apr 2024');
        $this->get(route('client.projects.show', $this->project))->assertOk()
            ->assertSeeText('Selesai')->assertDontSeeText('12 Apr 2024');
        $this->project->update(['progress'=>90]);
        $this->get(route('client.projects.show', $this->project))->assertSeeText('12 Apr 2024');
    }

    public function test_project_status_is_saved_and_cancelled_projects_are_not_shown_as_in_progress(): void
    {
        $data = [
            'client_id' => $this->client->id,
            'title' => 'Proyek dibatalkan',
            'status' => 'cancelled',
            'progress' => 40,
            'budget' => 1000000,
            'late_fee_active' => 0,
        ];

        $this->actingAs($this->admin)
            ->post(route('projects.store'), $data)
            ->assertRedirect(route('projects.index'));

        $project = Project::where('title', $data['title'])->sole();
        $this->assertSame('cancelled', $project->status);
        $this->assertSame(40, $project->progress);
        $this->assertFalse($project->isComplete());

        $this->actingAs($this->clientUser)->get(route('client.projects'))
            ->assertOk()->assertSeeText('Dibatalkan');
        $this->get(route('client.projects.show', $project))
            ->assertOk()->assertSeeText('Dibatalkan')->assertSeeText('Lihat semua (0)');

        $this->actingAs($this->admin)
            ->put(route('projects.update', $project), array_replace($data, [
                'status' => 'pending',
                'progress' => 40,
            ]))
            ->assertRedirect(route('projects.index'));
        $this->assertSame('progress', $project->fresh()->status);

        $this->actingAs($this->admin)
            ->put(route('projects.update', $project), array_replace($data, [
                'status' => 'completed',
                'progress' => 40,
            ]))
            ->assertRedirect(route('projects.index'));

        $this->assertSame('completed', $project->fresh()->status);
        $this->assertSame(100, $project->fresh()->progress);
    }

    public function test_salary_plan_uses_cash_received_less_capital_and_can_be_adjusted(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 24));
        $this->actingAs($this->admin)->post(route('capital.store'), [
            'invoice_id'=>$this->invoice->id, 'source'=>'Modal jasa', 'amount'=>200000, 'contribution_date'=>'2026-11-20',
        ])->assertSessionHasNoErrors();
        $url = route('salary.store', $this->invoice);
        $this->post($url, ['recipient'=>'Teknisi','mode'=>'percent','value'=>25])->assertSessionHasNoErrors();
        $this->post($url, ['recipient'=>'Operator','mode'=>'fixed','value'=>150000])->assertSessionHasNoErrors();
        $this->get(route('salary.show', $this->invoice))
            ->assertOk()->assertSeeText('Rp 450.000')->assertSeeText('Kembali ke Modal Usaha')
            ->assertSeeText('Yayasan Pengujian')->assertDontSeeText('SMK Pengujian SIS.COM');
        $this->post($url, ['recipient'=>'Operator','mode'=>'fixed','value'=>700000])->assertSessionHasErrors('value');
        $this->post($url, ['recipient'=>'Operator','mode'=>'fixed','value'=>100000])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('salary_allocations', 2);
        $this->get(route('salary.show', $this->invoice))->assertSeeText('Rp 500.000');
        $technician = DB::table('salary_allocations')->where('recipient', 'Teknisi')->first();
        $this->get(route('salary.edit', [$this->invoice, $technician->id]))
            ->assertOk()->assertSeeText('Edit alokasi gaji')->assertSee('value="25.00"', false);
        $this->put(route('salary.update', [$this->invoice, $technician->id]), [
            'allocated_on'=>'2026-11-24', 'recipient'=>'Teknisi', 'mode'=>'percent', 'value'=>25,
        ])->assertRedirect(route('salary.show', $this->invoice))->assertSessionHasNoErrors();
        $this->get(route('salary.slip', [$this->invoice, $technician->id]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('salary.invoice-slips', $this->invoice))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('salary.archive', ['month'=>'2026-11', 'invoice_id'=>$this->invoice->id]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $report = route('capital.index', ['invoice_id'=>$this->invoice->id, 'month'=>'2026-11']);
        $this->get($report)->assertOk()
            ->assertViewHas('cashInTotal', '1000000.00')->assertViewHas('expenseTotal', '200000.00')
            ->assertViewHas('netTotal', '500000.00')->assertViewHas('salaryTotal', '300000.00')
            ->assertViewHas('invoiceBalances', fn ($rows) => $rows->first()['difference'] === '500000.00');
        $allocation = DB::table('salary_allocations')->where('recipient','Operator')->value('id');
        $this->delete(route('salary.destroy', [$this->invoice,$allocation]))->assertRedirect();
        $this->get($report)->assertViewHas('netTotal', '600000.00');
        $this->actingAs($this->clientUser)->get(route('salary.show', $this->invoice))->assertForbidden();
    }

    public function test_admin_can_download_school_proposal_with_manual_and_blank_prices(): void
    {
        $this->actingAs($this->admin)->get(route('school-registrations.proposal'))->assertOk()
            ->assertSee('data-module-max="2"', false)
            ->assertSeeText('CBT dihitung sebagai 1 modul.');
        $data = ['school'=>'Sekolah Uji', 'title'=>'Kepala Sekolah', 'date'=>'2026-11-24',
            'period'=>'semester','packages'=>['cbt','pilihan'],'prices'=>['cbt'=>1500000], 'modules'=>['guru']];
        $this->post(route('school-registrations.proposal.pdf'),$data)->assertOk()->assertDownload('Proposal-Layanan-Sekolah.pdf');
        $this->post(route('school-registrations.proposal.pdf'),array_replace($data,['prices'=>['cbt'=>-1]]))->assertSessionHasErrors('prices.cbt');
        $this->actingAs($this->clientUser)->post(route('school-registrations.proposal.pdf'),$data)->assertForbidden();
    }

    public function test_proposal_validates_selected_modules_and_exports_editable_word_with_saved_school(): void
    {
        $client = $this->invoice->client;
        $client->update(['company' => 'SMK Uji & Teknologi']);
        $data = ['client_id' => $client->id, 'school' => 'Nama dari permintaan',
            'proposal_format' => 'principal', 'proposal_token' => (string) \Illuminate\Support\Str::uuid(),
            'date' => '2026-12-02', 'period' => 'semester', 'packages' => ['pilihan']];
        $endpoint = route('school-registrations.proposal.pdf');
        $this->actingAs($this->admin)->post($endpoint, $data)->assertSessionHasErrors('modules');
        $this->post($endpoint, $data + ['modules' => ['absensi', 'guru', 'keuangan']])->assertSessionHasErrors('modules');
        $this->post($endpoint, $data + ['modules' => ['absensi', 'guru', 'keuangan', 'sarpras']])->assertSessionHasErrors('modules');
        $this->post($endpoint, $data + ['modules' => ['guru', 'guru']])->assertSessionHasErrors('modules.0');
        $response = $this->post($endpoint, $data + ['modules' => ['guru', 'keuangan'], 'output' => 'docx'])
            ->assertOk()->assertDownload('Proposal-Layanan-Sekolah.docx');
        $path = tempnam(sys_get_temp_dir(), 'sis-proposal-test-');
        try {
            file_put_contents($path, $response->streamedContent());
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $document = $zip->getFromName('word/document.xml');
            $this->assertNotFalse(simplexml_load_string($document));
            $this->assertStringContainsString('SMK Uji &amp; Teknologi', $document);
            $this->assertStringContainsString('001/SIS/XII/2026', $document);
            $this->assertStringNotContainsString('Nama dari permintaan', $document);
            $this->assertNotFalse($zip->getFromName('word/media/image1.png'));
            $zip->close();
        } finally {
            unlink($path);
        }
        $this->post($endpoint, $data + ['modules' => ['guru', 'keuangan'], 'output' => 'print'])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertDatabaseCount('school_proposal_letters', 1);
    }

    public function test_proposal_number_sequence_is_unique_per_year_and_reused_for_each_format(): void
    {
        $endpoint = route('school-registrations.proposal.pdf');
        $proposalToken = (string) \Illuminate\Support\Str::uuid();
        $data = [
            'school' => 'Sekolah Nomor Uji',
            'title' => 'Kepala Sekolah',
            'date' => '2026-12-28',
            'period' => 'semester',
            'packages' => ['portal'],
            'proposal_token' => $proposalToken,
        ];

        $this->actingAs($this->admin)
            ->post($endpoint, $data + ['output' => 'docx'])
            ->assertDownload('Proposal-Layanan-Sekolah.docx');
        $this->post($endpoint, $data + ['output' => 'pdf'])
            ->assertDownload('Proposal-Layanan-Sekolah.pdf');
        $this->assertDatabaseHas('school_proposal_letters', [
            'proposal_token' => $proposalToken,
            'letter_number' => '001/SIS/XII/2026',
        ]);
        $this->assertDatabaseCount('school_proposal_letters', 1);

        $this->post($endpoint, array_replace($data, [
            'proposal_token' => (string) \Illuminate\Support\Str::uuid(),
            'date' => '2026-12-29',
            'output' => 'pdf',
        ]))->assertDownload('Proposal-Layanan-Sekolah.pdf');
        $this->assertDatabaseHas('school_proposal_letters', [
            'letter_number' => '002/SIS/XII/2026',
        ]);

        $this->post($endpoint, array_replace($data, [
            'proposal_token' => (string) \Illuminate\Support\Str::uuid(),
            'date' => '2027-01-01',
            'output' => 'pdf',
        ]))->assertDownload('Proposal-Layanan-Sekolah.pdf');
        $this->assertDatabaseHas('school_proposal_letters', [
            'letter_number' => '001/SIS/I/2027',
        ]);
    }

    public function test_principal_proposal_uses_school_as_recipient_and_can_verify_issuer_qr(): void
    {
        Storage::fake('local');
        $document = [];
        \Illuminate\Support\Facades\View::composer('admin.school-registrations.proposal-pdf', function ($view) use (&$document) {
            $document = $view->getData();
        });
        $endpoint = route('school-registrations.proposal.pdf');
        $data = ['school' => 'SMK Uji & Teknologi', 'date' => '2026-12-01', 'period' => 'semester', 'packages' => ['cbt']];
        $this->actingAs($this->admin)->get(route('school-registrations.proposal'))
            ->assertOk()->assertSee('Opsi 1')->assertSee('Opsi 2')->assertSee('QR verifikasi saja');
        $this->post($endpoint, $data)->assertSessionHasErrors('title');
        $this->post($endpoint, $data + ['title' => 'Kepala Sekolah', 'signer' => 'Penandatangan Uji'])
            ->assertDownload('Proposal-Layanan-Sekolah.pdf');
        $html = view()->file(resource_path('views/admin/school-registrations/proposal-pdf.blade.php'), $document)->render();
        $this->assertStringContainsString('Penandatangan Uji', $html);
        $this->assertStringContainsString('Disetujui oleh,', $html);

        $principal = $data + ['proposal_format' => 'principal'];
        $this->post($endpoint, $principal + ['company_signature_mode' => 'artwork'])->assertSessionHasErrors('company_signature_mode');
        $this->post($endpoint, $principal + ['company_signature_mode' => 'qr', 'title' => 'Jabatan Rahasia', 'signer' => 'Nama Rahasia'])
            ->assertDownload('Proposal-Layanan-Sekolah.pdf');
        $this->assertArrayNotHasKey('title', $document['data']);
        $this->assertArrayNotHasKey('signer', $document['data']);
        $this->assertTrue($document['principal']);
        $html = view()->file(resource_path('views/admin/school-registrations/proposal-pdf.blade.php'), $document)->render();
        $this->assertStringContainsString('Kepada Yth.<br>Kepala Sekolah<br><strong>SMK Uji &amp; Teknologi</strong>', $html);
        $this->assertStringNotContainsString('Disetujui oleh,', $html);
        $this->assertStringNotContainsString('Nama Rahasia', $html);
        $this->assertSame([], $document['approvalImages']);
        $url = $document['verification']['url'];
        $reference = $document['verification']['reference'];

        Storage::disk('local')->put('company/invoice-approval.json', json_encode([
            'signature' => 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('tanda-tangan.png')->getContent()),
            'stamp' => 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('stempel.png')->getContent()),
        ]));
        $this->post($endpoint, $principal + ['company_signature_mode' => 'artwork'])->assertDownload('Proposal-Layanan-Sekolah.pdf');
        $this->assertArrayHasKey('signature', $document['approvalImages']);
        $this->assertArrayHasKey('stamp', $document['approvalImages']);
        $this->assertNotNull($document['verification']);

        $this->app['auth']->forgetGuards();
        $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee($data['school'])->assertSee($reference)->assertSee('01 Desember 2026');
        $this->get(str_replace('2026-12-01', '2026-12-02', $url))->assertForbidden();
        $this->get(route('school-proposal.verify'))->assertForbidden();
    }

    public function test_payment_accepts_indonesian_currency_format(): void
    {
        $this->actingAs($this->admin)
            ->post(route('payments.store'), [
                'invoice_id' => $this->invoice->id,
                'amount' => '896.500,39',
                'payment_date' => '2026-11-16',
                'payment_method' => 'Transfer Bank',
                'notes' => 'Pembayaran dengan format Indonesia',
            ])
            ->assertRedirect(route('payments.index'));

        $payment = Payment::query()
            ->where('notes', 'Pembayaran dengan format Indonesia')
            ->firstOrFail();

        $this->assertEqualsWithDelta(896500.39, (float) $payment->amount, 0.001);

        $this->actingAs($this->admin)
            ->put(route('payments.update', $payment), [
                'invoice_id' => $this->invoice->id,
                'amount' => '1.000.000,50',
                'payment_date' => '2026-11-16',
                'payment_method' => 'Transfer Bank',
                'notes' => 'Pembayaran diperbarui',
            ])
            ->assertRedirect(route('payments.index'));

        $this->assertEqualsWithDelta(1000000.50, (float) $payment->fresh()->amount, 0.001);
    }

    public function test_invoice_pdf_numbers_each_page_using_the_document_language(): void
    {
        foreach (range(1, 50) as $row) {
            $this->invoice->items()->create([
                'description' => "Barang pengujian $row",
                'item_type' => 'goods',
                'qty' => 1,
                'unit' => 'Pcs',
                'price' => 10000,
                'total' => 10000,
            ]);
        }

        $invoice = $this->invoice->load('items', 'client.user', 'project');
        $company = CompanySetting::first();

        foreach (['id' => 'Halaman %d dari %d', 'en' => 'Page %d of %d'] as $language => $format) {
            $pdf = NumberedPdf::loadView('admin.invoices.pdf', compact('invoice', 'company', 'language'));
            $content = $pdf->output(['compress' => false]);
            $pages = $pdf->getDomPDF()->getCanvas()->get_page_count();

            $this->assertGreaterThan(1, $pages);
            preg_match_all('/(?:Halaman \d+ dari \d+|Page \d+ of \d+)/', $content, $labels);
            $this->assertSame(
                array_map(fn (int $page) => sprintf($format, $page, $pages), range(1, $pages)),
                $labels[0],
            );
        }
    }

    public function test_invoice_pdf_translates_indonesian_signer_titles_to_english(): void
    {
        $this->invoice->update(['client_signature_mode' => null]);
        $invoice = $this->invoice->load(['client.user', 'project', 'items']);
        $company = CompanySetting::firstOrFail();

        $indonesianHtml = view('admin.invoices.pdf', [
            'invoice' => $invoice,
            'company' => $company,
            'language' => 'id',
        ])->render();

        $englishHtml = view('admin.invoices.pdf', [
            'invoice' => $invoice,
            'company' => $company,
            'language' => 'en',
        ])->render();

        $this->assertStringContainsString('<strong>Kepala Sekolah</strong>', $indonesianHtml);
        $this->assertStringContainsString('<strong>Direktur</strong>', $indonesianHtml);
        $this->assertStringContainsString('<strong>Principal</strong>', $englishHtml);
        $this->assertStringContainsString('<strong>Director</strong>', $englishHtml);
        $this->assertStringContainsString('Issued by,', $englishHtml);
        $this->assertStringContainsString('Approved by,', $englishHtml);
        $this->assertMatchesRegularExpression('~DITAGIHKAN KEPADA</div>\s+<strong>Yayasan Pengujian</strong>~', $indonesianHtml);
        $this->assertMatchesRegularExpression('~BILL TO</div>\s+<strong>Yayasan Pengujian</strong>~', $englishHtml);
        $this->assertMatchesRegularExpression('~<strong>Kepala Sekolah</strong>\s*<br>\s+Yayasan Pengujian\s+<div~', $indonesianHtml);
        $this->assertMatchesRegularExpression('~<strong>Principal</strong>\s*<br>\s+Yayasan Pengujian\s+<div~', $englishHtml);
        $this->assertStringContainsString('<span class="signer-name">Kepala Sekolah Pengujian</span>', $englishHtml);

        $issuedByPosition = strpos($englishHtml, 'Issued by,');
        $approvedByPosition = strpos($englishHtml, 'Approved by,');

        $this->assertIsInt($issuedByPosition);
        $this->assertIsInt($approvedByPosition);
        $this->assertLessThan($approvedByPosition, $issuedByPosition);

        $invoice->client->company = '  ';
        $fallbackHtml = view('admin.invoices.pdf', [
            'invoice' => $invoice,
            'company' => $company,
            'language' => 'en',
        ])->render();

        $this->assertMatchesRegularExpression('~BILL TO</div>\s+<strong>SMK Pengujian SIS\.COM</strong>~', $fallbackHtml);
        $this->assertMatchesRegularExpression('~<strong>Principal</strong>\s*<br>\s*<div class="signature-space">~', $fallbackHtml);
        $this->assertStringContainsString('<span class="signer-name">Kepala Sekolah Pengujian</span>', $fallbackHtml);
    }

    public function test_payment_instructions_follow_bank_account_status(): void
    {
        $company = CompanySetting::firstOrFail();
        $invoice = $this->invoice;
        $pdf = fn () => view('admin.invoices.pdf', ['invoice' => $invoice, 'company' => $company->fresh()])->render();
        $message = fn () => app(InvoiceReminderMessageService::class)->build($invoice, 'https://example.test/invoice');
        $data = [
            'bank_name' => 'Bank Pembayaran',
            'account_number' => '000-321-001',
            'account_holder' => 'Pemilik Rekening Uji',
        ];
        $this->actingAs($this->admin)->post(route('settings.bank-accounts.store'), $data)
            ->assertSessionHas('success');
        $account = $company->bankAccounts()->sole();
        $this->assertTrue($account->is_active);
        $this->get(route('settings.index'))->assertOk()->assertSee($data['account_number'])->assertSee('Nonaktifkan');
        $this->post(route('settings.bank-accounts.store'), $data)->assertSessionHasErrorsIn('bankAccount', 'account_number');
        $this->assertSame(1, $company->bankAccounts()->count());
        $this->assertStringContainsString('<table class="banks">', $pdf());
        $this->assertStringContainsString($data['account_number'], $pdf());
        $this->assertStringContainsString('Bank Pembayaran: 000-321-001 (a/n Pemilik Rekening Uji)', $message());

        $status = route('settings.bank-accounts.status', $account);
        $this->actingAs($this->clientUser)->patch($status, ['is_active' => 0])->assertForbidden();
        $this->actingAs($this->admin)->patch($status, ['is_active' => 0])->assertSessionHas('success');
        $this->assertFalse($account->refresh()->is_active);
        $this->get(route('settings.index'))->assertOk()->assertSee($data['account_number'])->assertSee('Aktifkan kembali');
        $this->assertStringNotContainsString($data['account_number'], $pdf());
        $this->assertStringNotContainsString($data['account_number'], $message());
        $this->assertStringContainsString('Silakan hubungi admin untuk informasi rekening.', $message());

        $data['account_holder'] = 'Pemilik Baru';
        $this->put(route('settings.bank-accounts.update', $account), $data)->assertSessionHas('success');
        $this->assertFalse($account->refresh()->is_active);
        $this->patch($status, ['is_active' => 1])->assertSessionHas('success');
        $this->assertStringContainsString('Pemilik Baru', $pdf());
        $this->assertStringContainsString('000-321-001 (a/n Pemilik Baru)', $message());
    }

    public function test_monthly_bank_costs_use_actual_debits_and_keep_the_reserve_out_of_income(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 27));
        $company = CompanySetting::firstOrFail();
        $account = $company->bankAccounts()->create([
            'bank_name' => 'Bank Jakarta',
            'account_number' => '000-456-321',
            'account_holder' => 'Usaha Pengujian',
        ]);
        $settings = route('settings.bank-accounts.update', $account);
        $feeForm = route('settings.index', ['rekening_biaya' => $account->id]);
        $feeUrl = route('settings.bank-accounts.fees.store', $account);
        $report = route('capital.index', ['month' => '2026-11']);

        $this->actingAs($this->admin)->put($settings, [
            'bank_name' => $account->bank_name,
            'account_number' => $account->account_number,
            'account_holder' => $account->account_holder,
            'product_label' => 'Tabungan Bisnis · Platinum',
            'monthly_admin_fee' => '22.000',
            'minimum_balance' => '250.000',
        ])->assertSessionHasNoErrors();
        $this->get($feeForm)->assertOk()->assertSeeText('Tabungan Bisnis · Platinum')->assertSeeText('Rp 250.000');
        $this->get($report)->assertOk()->assertViewHas('bankFeeTotal', '0.00')->assertViewHas('netTotal', '1000000.00');

        $this->from($feeForm)->post($feeUrl, ['debited_on' => '2026-11-28', 'amount' => '22.000'])
            ->assertSessionHasErrorsIn('bankFee', 'debited_on');
        $this->post($feeUrl, ['debited_on' => '2026-10-31', 'amount' => '22.000'])->assertSessionHas('success');
        $this->post($feeUrl, ['debited_on' => '2026-11-25', 'amount' => '22.000'])->assertSessionHas('success');
        $this->post($feeUrl, ['debited_on' => '2026-11-26', 'amount' => '23.000'])->assertSessionHas('success');
        $this->assertSame(2, $account->administrationFees()->count());
        $fee = $account->administrationFees()->where('period', '2026-11')->sole();
        $this->get(route('settings.index', ['biaya' => $fee->id]))->assertOk()->assertSee('2026-11-26');
        $this->post($feeUrl, ['period' => '2026-11', 'debited_on' => '2026-10-25', 'amount' => '23.000'])
            ->assertSessionHasErrorsIn('bankFee', 'debited_on');

        $this->get($report)->assertOk()->assertViewHas('bankFeeTotal', '23000.00')
            ->assertViewHas('cashInTotal', '1000000.00')->assertViewHas('expenseTotal', '0.00')
            ->assertViewHas('netTotal', '977000.00');
        $this->get(route('capital.index'))->assertOk()->assertViewHas('bankFeeTotal', '45000.00');
        $this->get(route('capital.index', ['month' => '2026-11', 'invoice_id' => $this->invoice->id]))
            ->assertOk()->assertViewHas('bankFeeTotal', '0.00')->assertViewHas('netTotal', '1000000.00');

        $this->patch(route('settings.bank-accounts.status', $account), ['is_active' => 0])->assertSessionHas('success');
        $this->get($report)->assertOk()->assertViewHas('bankFeeTotal', '23000.00');
        $this->delete(route('settings.bank-accounts.fees.void', [$account, $fee]))->assertSessionHas('success');
        $this->get($report)->assertOk()->assertViewHas('bankFeeTotal', '0.00');
        $this->assertNotNull($fee->fresh()->voided_at);
        $this->actingAs($this->clientUser)->post($feeUrl, ['debited_on' => '2026-11-26', 'amount' => '22.000'])->assertForbidden();
    }

    public function test_migrating_legacy_bank_accounts_keeps_numbers_and_status_on_retry(): void
    {
        $company = CompanySetting::firstOrFail();
        DB::table('company_settings')->where('id', $company->id)->update([
            'bank_jakarta' => '001-22-001',
            'bank_jakarta_name' => 'Pemilik Rekening Lama',
            'bank_mandiri' => '001-33-002',
            'bank_bca' => '',
        ]);

        $migration = require database_path('migrations/2026_11_27_000018_create_payment_bank_accounts_table.php');
        $migration->down();
        $migration->up();

        $accounts = $company->bankAccounts()->get();
        $this->assertSame(['001-22-001', '001-33-002'], $accounts->pluck('account_number')->all());
        $this->assertSame('Pemilik Rekening Lama', $accounts->first()->account_holder);
        $this->assertTrue($accounts->first()->is_active);
        $accounts->first()->update(['is_active' => false]);

        $migration->up();
        $this->assertSame(2, $company->bankAccounts()->count());
        $this->assertSame(['001-33-002'], $company->activeBankAccounts()->pluck('account_number')->all());
    }

    public function test_invoice_signature_can_be_enabled_per_invoice(): void
    {
        $data = [
            'client_id' => $this->client->id,
            'invoice_type' => 'general',
            'invoice_number' => '#INV-SIGNATURE',
            'invoice_date' => '2026-11-16',
            'due_date' => '2026-12-16',
            'status' => 'unpaid',
            'vat_percent' => 0,
            'description' => ['Layanan CBT'],
            'qty' => [1],
            'price' => [3225000],
            'item_type' => ['service'],
            'unit' => ['Paket'],
        ];

        $this->actingAs($this->admin)->post(route('invoices.store'), $data)
            ->assertRedirect(route('invoices.index'));
        $invoice = Invoice::where('invoice_number', $data['invoice_number'])->firstOrFail();
        $company = CompanySetting::firstOrFail();

        $this->assertSame('none', $invoice->client_signature_mode);
        $html = view('admin.invoices.pdf', compact('invoice', 'company'))->render();
        $this->assertStringContainsString('Dibuat oleh,', $html);
        $this->assertStringNotContainsString('Kepala Sekolah Pengujian', $html);

        $this->put(route('invoices.update', $invoice), $data + ['client_signature_mode' => 'received'])
            ->assertRedirect(route('invoices.index'));
        $invoice->refresh();
        $this->assertSame('received', $invoice->client_signature_mode);
        $html = view('admin.invoices.pdf', compact('invoice', 'company'))->render();
        $this->assertStringContainsString('Diterima oleh,', $html);
        $this->assertStringContainsString('Kepala Sekolah Pengujian', $html);
        $this->assertStringNotContainsString('Disetujui oleh,', $html);

        $this->put(route('invoices.update', $invoice), $data + ['client_signature_mode' => 'invalid'])
            ->assertSessionHasErrors('client_signature_mode');
        $this->assertSame('received', $invoice->fresh()->client_signature_mode);
    }

    public function test_invoice_company_approval_supports_private_artwork_and_revocable_verification(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $upload = route('settings.invoice-artwork.store');
        $images = [
            'signature' => UploadedFile::fake()->image('signature.png', 120, 80),
            'stamp' => UploadedFile::fake()->image('stamp.png', 80, 80),
        ];
        $this->actingAs($this->clientUser)->post($upload, $images)->assertForbidden();

        $invoice = $this->invoice;
        $update = route('invoices.update', $invoice);
        $data = [
            'client_id' => $invoice->client_id,
            'invoice_type' => 'general',
            'invoice_number' => $invoice->invoice_number,
            'invoice_date' => '2026-11-16',
            'due_date' => '2026-12-16',
            'status' => 'unpaid',
            'vat_percent' => 0,
            'description' => ['Layanan CBT'],
            'qty' => [1],
            'price' => [3225000],
            'item_type' => ['service'],
            'unit' => ['Paket'],
        ];
        $company = CompanySetting::firstOrFail();
        $render = fn () => view('admin.invoices.pdf', ['invoice' => $invoice, 'company' => $company])->render();

        $this->actingAs($this->admin)->put($update, $data + ['company_signature_mode' => 'artwork'])
            ->assertSessionHasErrors('company_signature_mode');
        $this->assertNull($invoice->fresh()->verification_code);

        $this->post($upload, $images)->assertSessionHas('success');
        Storage::disk('local')->assertExists('company/invoice-approval.json');
        Storage::disk('public')->assertMissing('company/invoice-approval.json');
        $this->get(route('settings.index'))->assertOk()->assertSee('Tanda Tangan dan Stempel Invoice');

        $this->put($update, $data + ['company_signature_mode' => 'artwork'])->assertRedirect(route('invoices.index'));
        $invoice->refresh();
        $link = $invoice->verificationUrl();
        $this->assertNotNull($link);
        $html = $render();
        $this->assertStringContainsString('class="signature-image" src="data:image/png;base64,', $html);
        $this->assertStringContainsString('class="stamp-image" src="data:image/png;base64,', $html);
        $this->assertStringContainsString($link, $html);
        $this->get(route('invoices.pdf', $invoice))->assertOk();

        $this->app['auth']->forgetGuards();
        $this->get($link)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Invoice tercatat di SIS.COM')->assertSee($invoice->invoice_number)
            ->assertSee('Rp 3.225.000')->assertDontSee($this->client->email);

        $this->actingAs($this->admin)->put($update, $data + ['company_signature_mode' => 'qr'])
            ->assertRedirect(route('invoices.index'));
        $invoice->refresh();
        $newLink = $invoice->verificationUrl();
        $this->assertNotNull($newLink);
        $this->assertNotSame($link, $newLink);
        $this->get($link)->assertNotFound();
        $this->assertStringContainsString($newLink, $render());
        $this->assertStringNotContainsString('class="stamp-image"', $render());

        $invoice->update(['status' => 'cancelled']);
        $this->get($newLink)->assertOk()->assertSee('Invoice dibatalkan');
        $this->assertNull($invoice->verificationUrl());
        $this->put($update, $data + ['company_signature_mode' => 'blank'])->assertRedirect(route('invoices.index'));
        $this->assertNull($invoice->fresh()->verification_code);
        $this->get($newLink)->assertNotFound();
    }

    public function test_payment_receipt_downloads_for_admin_and_the_paying_client_only(): void
    {
        $this->invoice->update(['client_signature_mode' => 'approved']);
        $receiptNumber = 'NP-'.str_pad((string) $this->payment->id, 6, '0', STR_PAD_LEFT);
        $filename = "nota-pembayaran-{$receiptNumber}.pdf";

        $this->actingAs($this->admin)->get(route('payments.index'))
            ->assertOk()->assertSee(route('payments.receipt', $this->payment));
        $this->get(route('payments.receipt', $this->payment))->assertOk()->assertDownload($filename);

        $this->actingAs($this->clientUser)->get(route('client.payments'))
            ->assertOk()->assertSee(route('client.payments.receipt', $this->payment));
        $this->get(route('client.payments.receipt', $this->payment))->assertOk()->assertDownload($filename);

        $anotherUser = User::factory()->create()->assignRole('client');
        Client::create(['user_id' => $anotherUser->id, 'name' => 'Sekolah Lain']);
        $this->actingAs($anotherUser)->get(route('client.payments.receipt', $this->payment))->assertNotFound();

        $html = view('payments.receipt', [
            'payment' => $this->payment,
            'company' => CompanySetting::firstOrFail(),
            'receiptNumber' => $receiptNumber,
        ])->render();
        $this->assertStringContainsString('Rp 1.000.000', $html);
        $this->assertStringContainsString('Yayasan Pengujian', $html);
        $this->assertStringContainsString('Tio Irfan Antoni, S.Kom.', $html);
        $this->assertStringNotContainsString('Kepala Sekolah Pengujian', $html);
    }

    public function test_common_company_and_school_job_titles_are_translated(): void
    {
        $translations = [
            'Manajer' => 'Manager',
            'Manajer Operasional' => 'Operations Manager',
            'Manajer Keuangan' => 'Finance Manager',
            'Manajer Proyek' => 'Project Manager',
            'Komisaris Utama' => 'President Commissioner',
            'Direktur Operasional' => 'Operations Director',
            'Kepala Divisi' => 'Division Head',
            'Kepala Cabang' => 'Branch Manager',
            'Kepala Tata Usaha' => 'Head of Administration',
            'Wakasek Kurikulum' => 'Vice Principal for Curriculum',
            'Wakasek Kesiswaan' => 'Vice Principal for Student Affairs',
            'Operator Sekolah' => 'School Operator',
            'Pelanggan' => 'Customer',
            'Perwakilan Client' => 'Client Representative',
            'Pejabat Pembuat Komitmen' => 'Commitment-Making Officer',
        ];

        foreach ($translations as $indonesian => $english) {
            $this->assertSame(
                $english,
                JobTitleTranslator::translate($indonesian, 'en'),
            );
        }

        $this->assertSame(
            'Jabatan Khusus Sekolah',
            JobTitleTranslator::translate('Jabatan Khusus Sekolah', 'en'),
        );
    }

    private function attachPortalSchoolsDatabase(): void
    {
        if (! collect(DB::select('PRAGMA database_list'))->contains('name', 'db_portalsiscom')) {
            DB::statement("ATTACH DATABASE ':memory:' AS db_portalsiscom");
        }

        DB::statement('CREATE TABLE IF NOT EXISTS db_portalsiscom.schools (
            id INTEGER PRIMARY KEY, code TEXT, npsn TEXT, name TEXT, contact TEXT,
            requested_package TEXT, requested_modules TEXT, active INTEGER, until_date TEXT,
            modules TEXT, siscom_user_id INTEGER, cbt_status TEXT
        )');
    }

    /**
     * @param  array<string, string>  $routes
     */
    private function assertRoutesDoNotReturnServerErrors(array $routes): void
    {
        $failures = [];

        foreach ($routes as $name => $url) {
            $response = $this->get($url);

            if (! $response->isSuccessful()) {
                $exception = $response->exception;
                $failures[] = sprintf(
                    '%s [%d]: %s',
                    $name,
                    $response->getStatusCode(),
                    $exception?->getMessage() ?? 'Server error tanpa detail exception',
                );
            }
        }

        $this->assertSame([], $failures, implode(PHP_EOL, $failures));
    }
}
