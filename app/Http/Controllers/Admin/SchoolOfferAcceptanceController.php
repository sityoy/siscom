<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolOffer;
use App\Support\SchoolOfferPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SchoolOfferAcceptanceController extends Controller
{
    private const BASES = [
        'bulan' => 'Per bulan', 'semester' => 'Per semester', 'tahun' => 'Per tahun', 'kesepakatan' => 'Sesuai kesepakatan',
    ];

    public function show(SchoolOffer $offer): View
    {
        abort_unless($offer->letter_number, 404);

        return view('admin.school-registrations.offer-acceptance', [
            'offer' => $offer,
            'packages' => $this->offeredPackages($offer),
            'modules' => $this->portalModules(),
            'bases' => self::BASES,
            'websiteFeatures' => $this->offeredWebsiteFeatures($offer),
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
            $package = $request->input('package');
            $includesCbt = in_array($package, SchoolOfferPricing::WITH_CBT, true);
            $hasServiceFee = in_array($package, ['portal', 'pilihan', 'lengkap'], true);
            $website = $package === 'website' || $request->boolean('include_website');
            $websiteFeatures = $this->offeredWebsiteFeatures($offer);
            $data = $request->validate([
                'package' => ['required', Rule::in(array_keys($packages))],
                'accepted_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$offer->letter_date->toDateString(), 'before_or_equal:'.today()->toDateString()],
                'basis' => [Rule::excludeIf(! $hasServiceFee), 'required', Rule::in(array_keys(self::BASES))],
                'amount' => [Rule::excludeIf(! $hasServiceFee), 'required', 'integer', 'min:0', 'max:9999999999999'],
                'cbt_rate' => [Rule::excludeIf(! $includesCbt), 'required', 'integer', 'min:0', 'max:9999999999999'],
                'units' => [Rule::excludeIf(! $includesCbt), 'required', 'integer', 'min:1', 'max:100000'],
                'modules' => [Rule::excludeIf($package !== 'pilihan'), 'required', 'array', 'min:1', 'max:3'],
                'modules.*' => ['distinct', Rule::in(array_keys($portalModules))],
                'include_website' => ['sometimes', 'boolean', Rule::prohibitedIf(! isset($packages['website']))],
                'website_fee' => [Rule::excludeIf(! $website), 'required', 'integer', 'min:0', 'max:9999999999999'],
                'website_features' => [Rule::excludeIf(! $website), 'required', 'array', 'min:1'],
                'website_features.*' => ['required', 'distinct', Rule::in(array_keys($websiteFeatures))],
                'note' => ['nullable', 'string', 'max:1000'],
            ], [
                'modules.required' => 'Pilih minimal 1 modul yang disepakati.',
                'modules.max' => 'Pilih maksimal 3 modul yang disepakati.',
                'cbt_rate.required' => 'Isi tarif CBT per siswa.',
                'units.required' => 'Isi jumlah siswa untuk paket CBT.',
                'website_features.required' => 'Pilih minimal satu fitur Website Sekolah yang disepakati.',
            ]);

            $moduleCodes = $package === 'pilihan'
                ? ['cbt', ...array_values($data['modules'])]
                : (SchoolRegistrationController::INCLUDED_MODULES[$package] ?? []);
            $rate = $includesCbt ? (int) $data['cbt_rate'] : null;
            $units = $includesCbt ? (int) $data['units'] : null;
            $cbtSubtotal = SchoolOfferPricing::cbtSubtotal($rate, $units);
            $fee = $hasServiceFee ? (int) $data['amount'] : null;
            $websiteFee = $website ? (int) $data['website_fee'] : null;
            $total = $package === 'website'
                ? $websiteFee
                : SchoolOfferPricing::packageTotal($package, $cbtSubtotal, $fee) + ($websiteFee ?? 0);
            $offer->forceFill([
                'accepted_on' => $data['accepted_on'],
                'accepted_by' => $request->user()->id,
                'acceptance' => [
                    'package' => $data['package'],
                    'package_name' => $packages[$data['package']][0],
                    'modules' => $moduleCodes,
                    'module_names' => array_map(fn ($code) => SchoolRegistrationController::MODULES[$code], $moduleCodes),
                    'basis' => $data['basis'] ?? ($includesCbt ? 'siswa' : 'sekali'),
                    'basis_label' => $hasServiceFee ? self::BASES[$data['basis']] : ($includesCbt ? 'Per siswa' : 'Sekali bayar'),
                    'amount' => $fee,
                    'cbt_rate' => $rate,
                    'units' => $units,
                    'cbt_subtotal' => $cbtSubtotal,
                    'website_fee' => $websiteFee,
                    'website_features' => $website ? array_values($data['website_features']) : [],
                    'website_feature_names' => $website ? array_map(fn ($code) => $websiteFeatures[$code], $data['website_features']) : [],
                    'total' => $total,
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
            ? array_diff_key($packages, ['website' => true])
            : array_intersect_key($packages, array_flip($offer->proposal_details['packages']));
    }

    private function offeredWebsiteFeatures(SchoolOffer $offer): array
    {
        return array_intersect_key(SchoolProposalController::WEBSITE_FEATURES,
            array_flip($offer->proposal_details['website_features'] ?? []));
    }

    private function portalModules(): array
    {
        return array_diff_key(SchoolRegistrationController::MODULES, ['cbt' => true]);
    }
}
