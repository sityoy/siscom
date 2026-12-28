<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\SalaryAllocation;
use App\Support\NumberedPdf;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalaryAllocationController extends Controller
{
    private function breakdown(Invoice $invoice): array
    {
        $payments = BigDecimal::of((string) $invoice->payments()->whereDate('payment_date', '<=', today())->sum('amount'));
        $capital = $invoice->capitalContributions()->whereNull('voided_at')->whereDate('contribution_date', '<=', today())->sum('amount');
        $profit = $payments->minus((string) $capital);
        $base = BigDecimal::max('0', $profit);
        $remaining = $base;
        $rows = $invoice->salaryAllocations()->orderBy('recipient')->get();
        foreach ($rows as $row) {
            $row->amount = $row->allocatedAmount($profit);
            $remaining = $remaining->minus($row->amount);
        }

        return compact('payments', 'capital', 'profit', 'base', 'remaining', 'rows');
    }

    public function show(Invoice $invoice): View
    {
        return $this->salaryView($invoice);
    }

    public function edit(Invoice $invoice, SalaryAllocation $allocation): View
    {
        abort_unless((int) $allocation->invoice_id === (int) $invoice->id, 404);

        return $this->salaryView($invoice, $allocation);
    }

    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $this->validatedAllocation($request);
        DB::transaction(function () use ($invoice, $data) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            DB::table('salary_allocations')->updateOrInsert(
                ['invoice_id' => $invoice->id, 'recipient' => $data['recipient']],
                $this->allocationAttributes($data)
            );
            $this->ensureAllocationsFit($invoice);
        }, 3);

        return back()->with('success', 'Pembagian gaji tersimpan.');
    }

    public function update(Request $request, Invoice $invoice, SalaryAllocation $allocation): RedirectResponse
    {
        $data = $this->validatedAllocation($request);
        DB::transaction(function () use ($invoice, $allocation, $data) {
            $lockedInvoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $lockedAllocation = SalaryAllocation::query()
                ->where('invoice_id', $lockedInvoice->id)
                ->whereKey($allocation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $duplicateRecipient = SalaryAllocation::query()
                ->where('invoice_id', $lockedInvoice->id)
                ->where('recipient', $data['recipient'])
                ->where('id', '!=', $lockedAllocation->id)
                ->exists();

            if ($duplicateRecipient) {
                throw ValidationException::withMessages([
                    'recipient' => 'Penerima tersebut sudah memiliki alokasi pada invoice ini.',
                ]);
            }

            DB::table('salary_allocations')
                ->where('invoice_id', $lockedInvoice->id)
                ->where('id', $lockedAllocation->id)
                ->update($this->allocationAttributes($data));

            $this->ensureAllocationsFit($lockedInvoice);
        }, 3);

        return to_route('salary.show', $invoice)->with('success', 'Pembagian gaji berhasil diperbarui.');
    }

    public function slip(Invoice $invoice, SalaryAllocation $allocation): Response
    {
        abort_unless((int) $allocation->invoice_id === (int) $invoice->id, 404);

        $breakdown = $this->breakdown($invoice);
        $allocation = $breakdown['rows']->firstWhere('id', $allocation->id);
        abort_unless($allocation, 404);

        return $this->downloadSlips([$this->slipData($invoice, $allocation)], 'slip-gaji-'.$allocation->id.'.pdf');
    }

    public function invoiceSlips(Invoice $invoice): Response
    {
        $rows = $this->breakdown($invoice)['rows'];
        $slips = $rows->map(fn (SalaryAllocation $allocation) => $this->slipData($invoice, $allocation))->all();

        return $this->downloadSlips($slips, "slip-gaji-invoice-{$invoice->id}.pdf");
    }

    public function archive(Request $request): Response
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
        ]);
        $monthStart = isset($filters['month']) ? Carbon::createFromFormat('!Y-m', $filters['month']) : null;
        $today = today()->toDateString();
        $salaryPeriod = static function ($query) use ($monthStart): void {
            if ($monthStart) {
                $query->whereBetween('allocated_on', [
                    $monthStart->toDateString(),
                    $monthStart->copy()->endOfMonth()->toDateString(),
                ]);
            }
        };

        $invoices = Invoice::query()
            ->select(['id', 'client_id', 'manual_client_name', 'invoice_number'])
            ->when($filters['invoice_id'] ?? null, fn ($query, $invoiceId) => $query->whereKey($invoiceId))
            ->with(['client:id,company,name'])
            ->withWhereHas('salaryAllocations', function ($query) use ($salaryPeriod): void {
                $salaryPeriod($query);
                $query->orderBy('recipient');
            })
            ->withSum(['payments as salary_receipts' => fn ($query) => $query->whereDate('payment_date', '<=', $today)], 'amount')
            ->withSum(['capitalContributions as salary_capital' => fn ($query) => $query
                ->whereNull('voided_at')->whereDate('contribution_date', '<=', $today)], 'amount')
            ->orderBy('invoice_number')
            ->get();

        $slips = [];
        foreach ($invoices as $invoice) {
            $profit = BigDecimal::of((string) ($invoice->salary_receipts ?? 0))
                ->minus((string) ($invoice->salary_capital ?? 0));

            foreach ($invoice->salaryAllocations as $allocation) {
                $allocation->amount = $allocation->allocatedAmount($profit);
                $slips[] = $this->slipData($invoice, $allocation);
            }
        }

        $filename = 'arsip-slip-gaji'
            .(isset($filters['month']) ? '-'.$filters['month'] : '-semua-periode')
            .(isset($filters['invoice_id']) ? '-invoice-'.$filters['invoice_id'] : '')
            .'.pdf';

        return $this->downloadSlips($slips, $filename);
    }

    public function destroy(Invoice $invoice, int $allocation): RedirectResponse
    {
        DB::transaction(function () use ($invoice, $allocation) {
            Invoice::lockForUpdate()->findOrFail($invoice->id);
            abort_unless(DB::table('salary_allocations')->where('invoice_id', $invoice->id)->where('id', $allocation)->delete(), 404);
        });
        return back()->with('success', 'Alokasi gaji dihapus.');
    }

    private function salaryView(Invoice $invoice, ?SalaryAllocation $editing = null): View
    {
        return view('admin.capital.salary', [
            'editing' => $editing,
            'invoice' => $invoice,
        ] + $this->breakdown($invoice));
    }

    private function slipData(Invoice $invoice, SalaryAllocation $allocation): array
    {
        return [
            'allocation' => $allocation,
            'amount' => $allocation->amount,
            'invoice' => $invoice,
            'slipNumber' => 'SG-'.str_pad((string) $allocation->id, 6, '0', STR_PAD_LEFT),
        ];
    }

    private function downloadSlips(array $slips, string $filename): Response
    {
        return NumberedPdf::loadView('admin.capital.salary-slip', [
            'company' => CompanySetting::query()->first(),
            'slips' => $slips,
        ])->setPaper('a5')->download($filename);
    }

    private function validatedAllocation(Request $request): array
    {
        return $request->validate([
            'allocated_on' => 'sometimes|required|date_format:Y-m-d|before_or_equal:today',
            'recipient' => 'required|string|max:100',
            'mode' => 'required|in:percent,fixed',
            'value' => ['required','numeric','decimal:0,2','min:0.01',
                $request->input('mode') === 'percent' ? 'max:100' : 'max:9999999999999.99'],
        ]);
    }

    private function allocationAttributes(array $data): array
    {
        return [
            'mode' => $data['mode'],
            'value' => $data['value'],
            'allocated_on' => $data['allocated_on'] ?? today()->toDateString(),
        ];
    }

    private function ensureAllocationsFit(Invoice $invoice): void
    {
        $result = $this->breakdown($invoice);
        $percentTotal = BigDecimal::of('0');

        foreach ($result['rows']->where('mode', 'percent') as $row) {
            $percentTotal = $percentTotal->plus((string) $row->value);
        }

        if ($result['remaining']->isNegative() || $percentTotal->isGreaterThan(100)) {
            throw ValidationException::withMessages([
                'value' => 'Total pembagian melebihi laba tersedia atau 100%.',
            ]);
        }
    }
}
