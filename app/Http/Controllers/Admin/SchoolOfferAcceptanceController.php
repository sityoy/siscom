<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolOffer;
use App\Support\SchoolCbtPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SchoolOfferAcceptanceController extends Controller
{
    private const PERIODS = ['bulan' => 'Per bulan', 'semester' => 'Per semester', 'tahun' => 'Per tahun'];

    public function show(SchoolOffer $offer): View
    {
        abort_unless($offer->letter_number, 404);

        return view('admin.school-registrations.offer-acceptance', [
            'offer' => $offer,
            'packages' => $this->offeredPackages($offer),
            'modules' => $this->portalModules(),
            'bases' => SchoolCbtPricing::BASES + self::PERIODS,
            'cbtBases' => array_keys(SchoolCbtPricing::BASES),
        ]);
    }

    public function store(Request $request, SchoolOffer $offer): RedirectResponse
    {
        DB::transaction(function () use ($request, $offer): void {
            $offer = SchoolOffer::query()->select(['id', 'letter_number', 'letter_date', 'archived_at', 'proposal_details', 'accepted_on'])
                ->lockForUpdate()->findOrFail($offer->id);
            abort_unless($offer->letter_number, 404);
            if ($offer->accepted_on !== null) {
                return;
            }
            if ($offer->archived_at !== null) {
                throw ValidationException::withMessages(['package' => 'Kesepakatan hanya dapat dicatat dari surat aktif.']);
            }

            $packages = $this->offeredPackages($offer);
            $portalModules = $this->portalModules();
            $chosenModules = $request->input('package') === 'pilihan';
            $bases = $request->input('package') === 'cbt'
                ? SchoolCbtPricing::BASES : self::PERIODS + ['kesepakatan' => SchoolCbtPricing::BASES['kesepakatan']];
            $data = $request->validate([
                'package' => ['required', Rule::in(array_keys($packages))],
                'accepted_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$offer->letter_date->toDateString(), 'before_or_equal:'.today()->toDateString()],
                'basis' => ['required', Rule::in(array_keys($bases))],
                'amount' => ['required', 'integer', 'min:0', 'max:9999999999999'],
                'units' => ['exclude_unless:basis,siswa,ujian', 'required', 'integer', 'min:1', 'max:100000'],
                'modules' => [Rule::excludeIf(! $chosenModules), 'required', 'array', 'min:1', 'max:3'],
                'modules.*' => ['distinct', Rule::in(array_keys($portalModules))],
                'note' => ['nullable', 'string', 'max:1000'],
            ], [
                'modules.required' => 'Pilih minimal 1 modul yang disepakati.',
                'modules.max' => 'Pilih maksimal 3 modul yang disepakati.',
            ]);

            $moduleCodes = $data['package'] === 'pilihan'
                ? ['cbt', ...array_values($data['modules'])]
                : SchoolRegistrationController::INCLUDED_MODULES[$data['package']];
            $offer->forceFill([
                'accepted_on' => $data['accepted_on'],
                'accepted_by' => $request->user()->id,
                'acceptance' => [
                    'package' => $data['package'],
                    'package_name' => $packages[$data['package']][0],
                    'modules' => $moduleCodes,
                    'module_names' => array_map(fn ($code) => SchoolRegistrationController::MODULES[$code], $moduleCodes),
                    'basis' => $data['basis'],
                    'basis_label' => $bases[$data['basis']],
                    'amount' => (int) $data['amount'],
                    'units' => isset($data['units']) ? (int) $data['units'] : null,
                    'note' => $data['note'] ?? null,
                ],
            ])->save();
        }, 3);

        return to_route('school-registrations.offers.acceptance', $offer)->with('success', 'Kesepakatan tersimpan.');
    }

    private function offeredPackages(SchoolOffer $offer): array
    {
        $packages = SchoolProposalController::PACKAGES;

        return $offer->proposal_details === null
            ? $packages
            : array_intersect_key($packages, array_flip($offer->proposal_details['packages']));
    }

    private function portalModules(): array
    {
        return array_diff_key(SchoolRegistrationController::MODULES, ['cbt' => true]);
    }
}
