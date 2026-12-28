<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Client\ClientProjectController;
use App\Http\Controllers\Client\ClientProfileController;
use App\Http\Controllers\Admin\ProjectFileController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Client\TicketController as ClientTicketController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Client\NotificationController as ClientNotificationController;
use App\Http\Controllers\Admin\CompanySettingController;
use App\Http\Controllers\Admin\PaymentBankAccountController;
use App\Http\Controllers\Admin\InvoiceApprovalArtworkController;
use App\Http\Controllers\InvoiceVerificationController;
use App\Http\Controllers\Admin\CapitalContributionController;
use App\Http\Controllers\Admin\AgreementController;
use App\Http\Controllers\Admin\InvoiceHandoverController;
use App\Http\Controllers\Admin\SchoolRegistrationController;
use App\Http\Controllers\Admin\SchoolProposalController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\PaymentReceiptController;

Route::get('/portal-sekolah', [\App\Http\Controllers\PortalLoginController::class, 'choose'])
    ->middleware('throttle:30,1')->name('portal-login.choose');
Route::post('/portal-sekolah', [\App\Http\Controllers\PortalLoginController::class, 'issue'])
    ->middleware(['auth','role:client','throttle:20,1'])->name('portal-login.issue');

Route::prefix('admin/pendaftaran-sekolah')->name('school-registrations.')
    ->middleware(['auth', 'role:super_admin'])->group(function () {
        Route::get('/', [SchoolRegistrationController::class, 'index'])->name('index');
        Route::post('/tambah-modul', [SchoolRegistrationController::class, 'addModules'])->name('modules');
        Route::get('/proposal', [SchoolProposalController::class, 'form'])->name('proposal');
        Route::post('/proposal', [SchoolProposalController::class, 'pdf'])->name('proposal.pdf');
        Route::post('/tambah-cbt', [SchoolRegistrationController::class, 'addCbt'])->name('cbt');
        Route::post('/hubungkan', [SchoolRegistrationController::class, 'link'])->name('link');
        Route::patch('/{school}/layanan', [SchoolRegistrationController::class, 'updateServices'])
            ->whereNumber('school')->name('services');
        Route::patch('/{school}/perpanjang', [SchoolRegistrationController::class, 'renew'])
            ->whereNumber('school')->name('renew');
        Route::post('/{school}/aktifkan', [SchoolRegistrationController::class, 'approve'])
            ->whereNumber('school')->name('approve');
    });

Route::redirect('/', '/login');

Route::get('/verifikasi-proposal', [SchoolProposalController::class, 'verify'])
    ->middleware(['signed:relative', 'throttle:30,1'])
    ->name('school-proposal.verify');

Route::get(
    '/invoice/{invoice}/whatsapp-pdf',
    [App\Http\Controllers\Admin\InvoiceController::class, 'whatsappPdf']
)->middleware('signed')->name('invoice.whatsapp.pdf');

Route::get('/verifikasi-invoice/{code}', [InvoiceVerificationController::class, 'show'])
    ->where('code', '[a-f0-9]{40}')
    ->middleware('throttle:30,1')
    ->name('invoice.verify');

Route::post('/admin/settings/invoice-artwork', [InvoiceApprovalArtworkController::class, 'store'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('settings.invoice-artwork.store');

Route::get('/dashboard', DashboardRedirectController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
Route::resource(
    '/admin/users',
    App\Http\Controllers\Admin\UserController::class
)->middleware([
    'auth',
    'role:super_admin'
])->except(['show'])->names('users');

Route::resource(
    '/admin/clients',
    App\Http\Controllers\Admin\ClientController::class
)->middleware([
    'auth',
    'role:super_admin'
])->except(['show'])->names('clients');

Route::post(
    '/admin/clients/{client}/renew',
    [App\Http\Controllers\Admin\ClientController::class, 'renew']
)->middleware([
    'auth',
    'role:super_admin'
])->name('clients.renew');

Route::resource(
    '/admin/projects',
    App\Http\Controllers\Admin\ProjectController::class
)->middleware([
    'auth',
    'role:super_admin'
])->except(['show'])->names('projects');

Route::resource(
    '/admin/invoices',
    App\Http\Controllers\Admin\InvoiceController::class
)->middleware([
    'auth',
    'role:super_admin'
])->except(['show'])->names('invoices');

Route::prefix('admin')->middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('invoices/{invoice}/berita-acara', [InvoiceHandoverController::class, 'edit'])->name('invoices.handover.edit');
    Route::put('invoices/{invoice}/berita-acara', [InvoiceHandoverController::class, 'update'])->name('invoices.handover.update');
    Route::get('invoices/{invoice}/berita-acara/pdf', [InvoiceHandoverController::class, 'pdf'])->name('invoices.handover.pdf');

    Route::get('mou', [AgreementController::class, 'index'])->name('agreements.index');
    Route::get('invoices/{invoice}/mou', [AgreementController::class, 'create'])->name('agreements.create');
    Route::post('invoices/{invoice}/mou', [AgreementController::class, 'store'])->name('agreements.store');
    Route::get('mou/{agreement}', [AgreementController::class, 'show'])->name('agreements.show');
    Route::put('mou/{agreement}', [AgreementController::class, 'update'])->name('agreements.update');
    Route::delete('mou/{agreement}', [AgreementController::class, 'destroy'])->name('agreements.destroy');
    Route::post('mou/{agreement}/finalize', [AgreementController::class, 'finalize'])->name('agreements.finalize');
    Route::get('mou/{agreement}/pdf', [AgreementController::class, 'pdf'])->name('agreements.pdf');
});

Route::get(
    '/admin/payments/export',
    [App\Http\Controllers\Admin\PaymentController::class, 'export']
)->middleware([
    'auth',
    'role:super_admin'
])->name('payments.export');

Route::get('/admin/payments/{payment}/receipt', [PaymentReceiptController::class, 'admin'])
    ->middleware(['auth', 'role:super_admin'])->name('payments.receipt');

Route::resource(
    '/admin/payments',
    App\Http\Controllers\Admin\PaymentController::class
)->middleware([
    'auth',
    'role:super_admin'
])->except(['show'])->names('payments');

Route::prefix('admin/modal-usaha/invoice/{invoice}/gaji')->middleware(['auth','role:super_admin'])
    ->controller(\App\Http\Controllers\Admin\SalaryAllocationController::class)->group(function () {
        Route::get('/', 'show')->name('salary.show');
        Route::post('/', 'store')->name('salary.store');
        Route::get('/slip', 'invoiceSlips')->name('salary.invoice-slips');
        Route::get('/{allocation}/edit', 'edit')->whereNumber('allocation')->name('salary.edit');
        Route::put('/{allocation}', 'update')->whereNumber('allocation')->name('salary.update');
        Route::get('/{allocation}/slip', 'slip')->whereNumber('allocation')->name('salary.slip');
        Route::delete('/{allocation}', 'destroy')->whereNumber('allocation')->name('salary.destroy');
    });

Route::get('/admin/modal-usaha/arsip-gaji', [\App\Http\Controllers\Admin\SalaryAllocationController::class, 'archive'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('salary.archive');

Route::resource('/admin/modal-usaha', CapitalContributionController::class)
    ->parameters(['modal-usaha' => 'contribution'])
    ->only(['index', 'store', 'edit', 'update', 'destroy'])
    ->middleware(['auth', 'role:super_admin'])
    ->names('capital');

Route::get(
    '/admin/invoices/{invoice}/pdf',
    [App\Http\Controllers\Admin\InvoiceController::class, 'pdf']
)->middleware([
    'auth',
    'role:super_admin'
])->name('invoices.pdf');

Route::get(
    '/admin/projects/{project}/files',
    [App\Http\Controllers\Admin\ProjectFileController::class, 'index']
)->middleware([
    'auth',
    'role:super_admin'
])->name('project.files');

Route::post(
    '/admin/projects/{project}/files',
    [App\Http\Controllers\Admin\ProjectFileController::class, 'store']
)->middleware([
    'auth',
    'role:super_admin'
])->name('project.files.store');

Route::delete(
    '/admin/project-files/{file}',
    [ProjectFileController::class, 'destroy']
)->middleware([
    'auth',
    'role:super_admin'
])->name('project.files.delete');

/*
|--------------------------------------------------------------------------
| CLIENT AREA
|--------------------------------------------------------------------------
*/

Route::prefix('client')
    ->middleware([
        'auth',
        'role:client'
    ])
    ->group(function () {

        // Dashboard
        Route::get(
            '/dashboard',
            [App\Http\Controllers\Client\DashboardController::class, 'index']
        )->name('client.dashboard');

        // Projects
        Route::get(
            '/projects',
            [App\Http\Controllers\Client\ProjectController::class, 'index']
        )->name('client.projects');

        Route::get(
            '/projects/{project}',
            [ClientProjectController::class, 'show']
        )->name('client.projects.show');

        Route::get(
            '/projects/{project}/files',
            [App\Http\Controllers\Client\ProjectFileController::class, 'index']
        )->name('client.project.files');

        // Invoices
        Route::get(
            '/invoices',
            [App\Http\Controllers\Client\InvoiceController::class, 'index']
        )->name('client.invoices');

        Route::get(
            '/invoices/{invoice}/pdf',
            [App\Http\Controllers\Client\InvoiceController::class, 'pdf']
        )->name('client.invoices.pdf');

        Route::get('/mou', [App\Http\Controllers\Client\AgreementController::class, 'index'])->name('client.agreements.index');
        Route::get('/mou/{agreementId}', [App\Http\Controllers\Client\AgreementController::class, 'show'])->whereNumber('agreementId')->name('client.agreements.show');
        Route::get('/mou/{agreementId}/pdf', [App\Http\Controllers\Client\AgreementController::class, 'pdf'])->whereNumber('agreementId')->name('client.agreements.pdf');

        // Payments
        Route::get(
            '/payments',
            [App\Http\Controllers\Client\PaymentController::class, 'index']
        )->name('client.payments');

        Route::get('/payments/{payment}/receipt', [PaymentReceiptController::class, 'client'])
            ->name('client.payments.receipt');

        Route::get(
            '/procurement-documents',
            [App\Http\Controllers\Client\ProcurementDocumentController::class, 'index']
        )->name('client.procurement-documents.index');

        Route::get(
            '/procurement-documents/{procurementDocument}/pdf',
            [App\Http\Controllers\Client\ProcurementDocumentController::class, 'pdf']
        )->name('client.procurement-documents.pdf');

        Route::get(
            '/procurement-documents/{procurementDocument}/signed',
            [App\Http\Controllers\Client\ProcurementDocumentController::class, 'downloadSigned']
        )->name('client.procurement-documents.signed');

        Route::post(
            '/procurement-documents/{procurementDocument}/signed',
            [App\Http\Controllers\Client\ProcurementDocumentController::class, 'uploadSigned']
        )->name('client.procurement-documents.signed.upload');

        // Profile
        Route::get(
            '/profile',
            [ClientProfileController::class, 'index']
        )->name('client.profile');

        Route::put(
            '/profile/update',
            [ClientProfileController::class, 'update']
        )->name('client.profile.update');

        // Notifications
        Route::get(
            '/notifications',
            [ClientNotificationController::class, 'index']
        )->name('client.notifications');

        // Tickets
        Route::get(
            '/tickets',
            [ClientTicketController::class, 'index']
        )->name('client.tickets.index');

        Route::get(
            '/tickets/create',
            [ClientTicketController::class, 'create']
        )->name('client.tickets.create');

        Route::post(
            '/tickets/store',
            [ClientTicketController::class, 'store']
        )->name('client.tickets.store');

        Route::get(
            '/tickets/{ticket}',
            [ClientTicketController::class, 'show']
        )->name('client.tickets.show');

        Route::post(
            '/tickets/{ticket}/reply',
            [ClientTicketController::class, 'reply']
        )->name('client.tickets.reply');

    });


/*
|--------------------------------------------------------------------------
| ADMIN AREA
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->middleware([
        'auth',
        'role:super_admin|admin'
    ])
    ->group(function () {

        // Dashboard
        Route::get(
            '/dashboard',
            [App\Http\Controllers\Admin\DashboardController::class, 'index']
        )->name('admin.dashboard');

        // Notifications
        Route::get(
            '/notifications',
            [AdminNotificationController::class, 'index']
        )->name('admin.notifications');

        // Settings
        Route::get(
            '/settings',
            [CompanySettingController::class, 'edit']
        )->name('settings.index');

        Route::put(
            '/settings',
            [CompanySettingController::class, 'update']
        )->name('settings.update');

        Route::post('/settings/bank-accounts', [PaymentBankAccountController::class, 'store'])
            ->name('settings.bank-accounts.store');
        Route::put('/settings/bank-accounts/{bankAccount}', [PaymentBankAccountController::class, 'update'])
            ->name('settings.bank-accounts.update');
        Route::patch('/settings/bank-accounts/{bankAccount}/status', [PaymentBankAccountController::class, 'setStatus'])
            ->name('settings.bank-accounts.status');
        Route::post('/settings/bank-accounts/{bankAccount}/fees', [PaymentBankAccountController::class, 'storeFee'])
            ->name('settings.bank-accounts.fees.store');
        Route::delete('/settings/bank-accounts/{bankAccount}/fees/{fee}', [PaymentBankAccountController::class, 'voidFee'])
            ->whereNumber('fee')->name('settings.bank-accounts.fees.void');

        // Tickets
        Route::get(
            '/tickets',
            [AdminTicketController::class, 'index']
        )->name('admin.tickets.index');

        Route::get(
            '/tickets/{ticket}',
            [AdminTicketController::class, 'show']
        )->name('admin.tickets.show');

        Route::put(
            '/tickets/{ticket}/status',
            [AdminTicketController::class, 'updateStatus']
        )->name('admin.tickets.status');

        Route::post(
            '/tickets/{ticket}/reply',
            [AdminTicketController::class, 'reply']
        )->name('admin.tickets.reply');

        Route::get(
            '/invoice/{invoice}/download',
            [App\Http\Controllers\Admin\InvoiceController::class, 'pdf']
        )->name('invoice.download');

        Route::get(
            '/invoice/{invoice}/view',
            [App\Http\Controllers\Admin\InvoiceController::class, 'viewPdf']
        )->name('invoice.view');

        Route::delete(
            '/notifications/{notification}',
            [AdminNotificationController::class, 'destroy']
        )->name(
            'admin.notifications.destroy'
        );

        Route::get(
            '/procurement-documents',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'index']
        )->name('procurement-documents.index');

        Route::get(
            '/procurement-documents/type/{type}',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'index']
        )->name('procurement-documents.type');

        Route::get(
            '/procurement-packages',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'packages']
        )->name('procurement-documents.packages');

        Route::get(
            '/procurement-packages/{project}/edit',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'editPackage']
        )->name('procurement-documents.packages.edit');

        Route::put(
            '/procurement-packages/{project}',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'updatePackage']
        )->name('procurement-documents.packages.update');

        Route::prefix('procurement-packages/invoice/{invoice}')
            ->name('procurement-documents.invoice.')
            ->controller(App\Http\Controllers\Admin\ProcurementDocumentController::class)
            ->group(function () {
                Route::get('/edit', 'editInvoicePackage')->name('settings');
                Route::put('/', 'updateInvoicePackage')->name('settings.update');
                Route::get('/pdf', 'invoicePackage')->name('pdf');
                Route::post('/generate', 'generateInvoicePackage')->name('generate');
                Route::delete('/', 'destroyInvoicePackage')->name('destroy');
            });

        Route::post(
            '/procurement-packages/{procurementPackage}/files',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'uploadPackageFile']
        )->name('procurement-documents.packages.files.store');

        Route::get(
            '/procurement-package-files/{procurementPackageFile}',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'downloadPackageFile']
        )->name('procurement-documents.packages.files.download');

        Route::delete(
            '/procurement-package-files/{procurementPackageFile}',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'destroyPackageFile']
        )->name('procurement-documents.packages.files.destroy');

        Route::get(
            '/procurement-tax-documents',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'taxDocuments']
        )->name('procurement-documents.tax-documents');

        Route::put(
            '/procurement-tax-documents',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'updateTaxDocuments']
        )->name('procurement-documents.tax-documents.update');

        Route::get(
            '/procurement-tax-documents/{kind}/download',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'downloadTaxDocument']
        )->name('procurement-documents.tax-documents.download');

        Route::get(
            '/procurement-documents/create',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'create']
        )->name('procurement-documents.create');

        Route::post(
            '/procurement-documents',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'store']
        )->name('procurement-documents.store');

        Route::get(
            '/procurement-documents/project/{project}/package',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'projectPackage']
        )->name('procurement-documents.package');

        Route::post(
            '/procurement-documents/project/{project}/generate',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'generateProjectPackage']
        )->name('procurement-documents.generate');

        Route::delete(
            '/procurement-documents/project/{project}/package',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'destroyProjectPackage']
        )->name('procurement-documents.package.destroy');

        Route::get(
            '/procurement-documents/{procurementDocument}',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'show']
        )->name('procurement-documents.show');

        Route::get(
            '/procurement-documents/{procurementDocument}/edit',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'edit']
        )->name('procurement-documents.edit');

        Route::put(
            '/procurement-documents/{procurementDocument}',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'update']
        )->name('procurement-documents.update');

        Route::delete(
            '/procurement-documents/{procurementDocument}',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'destroy']
        )->name('procurement-documents.destroy');

        Route::get(
            '/procurement-documents/{procurementDocument}/pdf',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'pdf']
        )->name('procurement-documents.pdf');

        Route::post(
            '/procurement-documents/{procurementDocument}/signed',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'uploadSigned']
        )->name('procurement-documents.signed.upload');

        Route::get(
            '/procurement-documents/{procurementDocument}/signed',
            [App\Http\Controllers\Admin\ProcurementDocumentController::class, 'downloadSigned']
        )->name('procurement-documents.signed.download');


    });




require __DIR__.'/auth.php';
