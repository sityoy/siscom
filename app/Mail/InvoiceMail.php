<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Support\NumberedPdf;
use App\Models\CompanySetting;

class InvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public $invoice;

    public function __construct(
        Invoice $invoice
    )
    {
        $this->invoice = $invoice;
    }

    public function build()
    {
        $this->invoice->loadMissing(['client.user', 'project', 'items']);
        $company = CompanySetting::first();

        $pdf = NumberedPdf::loadView(

            'admin.invoices.pdf',

            [
                'invoice' => $this->invoice,
                'company' => $company,
                'language' => 'id',
            ]

        );

        return $this->subject(
                'Invoice Baru - SIS.COM'
            )
            ->view('emails.invoice')

            ->attachData(

                $pdf->output(),

                'invoice-' .
                $this->invoice->invoice_number .
                '.pdf'

            );
    }


}
