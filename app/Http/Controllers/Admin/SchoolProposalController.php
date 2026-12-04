<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\SchoolOffer;
use App\Services\InvoiceApprovalArtwork;
use App\Services\ProposalWordDocument;
use App\Support\SchoolOfferPricing;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SchoolProposalController extends Controller
{
    public const PACKAGES = [
        'portal' => ['Portal Sekolah', 'Absensi siswa dan guru, keuangan, sarana dan prasarana, kesiswaan, kurikulum, dan perpustakaan.'],
        'cbt' => ['CBT Sekolah', 'Bank soal, penjadwalan ujian, akun peserta, pemantauan pelaksanaan, dan koreksi hasil ujian.'],
        'pilihan' => ['CBT + Modul Pilihan', 'Layanan CBT dengan modul portal yang dipilih sekolah.'],
        'lengkap' => ['Portal Sekolah + CBT', 'Seluruh modul Portal Sekolah serta layanan ujian CBT untuk sekolah.'],
        'website' => ['Website Sekolah', 'Pembuatan website resmi sekolah sesuai halaman dan fitur yang dipilih.'],
    ];

    public const WEBSITE_FEATURES = [
        'profil' => 'Profil dan informasi sekolah',
        'berita' => 'Berita dan pengumuman',
        'galeri' => 'Galeri kegiatan',
        'penerimaan' => 'Informasi penerimaan murid baru',
        'kontak' => 'Kontak dan lokasi',
        'tautan' => 'Tautan menuju layanan Portal atau CBT sekolah yang dipilih',
    ];

    public const MODULE_NOTICE = 'Apabila diperlukan penambahan atau perubahan modul, silakan menghubungi tim Sityoy IT Solutions.';

    private const MONTHS = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    private const FORMATS = [
        'standard' => 'Opsi 1 · Proposal dengan tanda tangan PT dan sekolah',
        'principal' => 'Opsi 2 · Penawaran kepada Kepala Sekolah, tanda tangan PT saja',
    ];

    private const VERIFY_FIELDS = [
        'school' => 'required|string|max:150',
        'date' => 'required|date_format:Y-m-d',
        'reference' => 'required|regex:/^[A-F0-9]{16}$/',
    ];

    private const DETAILS = [
        'absensi' => 'Impor data siswa, kartu barcode, dan riwayat jam masuk serta pulang.',
        'guru' => 'Absensi guru melalui ponsel dengan titik dan radius yang ditetapkan sekolah.',
        'keuangan' => 'Pembayaran sekolah per kategori, pencatatan pengeluaran, setoran, dan rekap per periode.',
        'sarpras' => 'Inventaris per lokasi, pencatatan sumber dana, stok habis pakai, dan peminjaman barang.',
        'kesiswaan' => 'Catatan siswa, status tindak lanjut, serta pencatatan ketidakhadiran tanpa keterangan.',
        'kurikulum' => 'Program mengajar per guru, kelas, mata pelajaran, dan semester.',
        'perpustakaan' => 'Katalog, stok buku, peminjaman guru dan siswa, serta pemberitahuan jatuh tempo.',
    ];

    private const CBT_DETAILS = [
        'Pengelolaan peserta, kelas, mata pelajaran, serta akun panitia dan guru.',
        'Penjadwalan sesi ujian reguler dan susulan, bank soal, serta pelaksanaan ujian.',
        'Pemantauan peserta, koreksi jawaban, dan rekap hasil sesuai hak akses.',
    ];

    public function form()
    {
        return view('admin.school-registrations.proposal', [
            'submissionToken' => (string) Str::uuid(),
            'packages' => self::PACKAGES,
            'clients' => Client::query()->orderByRaw("COALESCE(NULLIF(company, ''), name)")
                ->get(['id', 'company', 'name', 'authorized_official_name', 'authorized_official_title']),
            'moduleNotice' => self::MODULE_NOTICE,
            'formats' => self::FORMATS,
            'signatureModes' => Invoice::COMPANY_SIGNATURE_MODES,
            'websiteFeatures' => self::WEBSITE_FEATURES,
            'modules' => array_diff_key(SchoolRegistrationController::MODULES, ['cbt'=>true]),
        ]);
    }

    public function pdf(Request $request, InvoiceApprovalArtwork $artwork, ProposalWordDocument $word): Response|StreamedResponse|RedirectResponse
    {
        $clientId = $request->validate(['client_id' => 'nullable|integer|exists:clients,id'])['client_id'] ?? null;
        if ($clientId) {
            $client = Client::query()->findOrFail($clientId);
            $request->merge([
                'school' => $client->signatureCompanyName(),
                'title' => $request->input('title') ?: ($client->authorized_official_title ?: 'Kepala Sekolah'),
                'signer' => $request->input('signer') ?: $client->authorized_official_name,
            ]);
        }
        $modules = array_diff_key(SchoolRegistrationController::MODULES, ['cbt'=>true]);
        $data = $request->validate([
            'school' => self::VERIFY_FIELDS['school'],
            'date' => self::VERIFY_FIELDS['date'],
            'output' => ['nullable', Rule::in(['pdf', 'print', 'docx', 'finalize'])],
            'submission_token' => 'required_if:output,finalize|nullable|uuid',
            'letter_number' => 'exclude_if:proposal_format,principal|nullable|string|max:80',
            'proposal_format' => ['sometimes', 'required', Rule::in(array_keys(self::FORMATS))],
            'company_signature_mode' => ['sometimes', 'required', Rule::in(array_keys(Invoice::COMPANY_SIGNATURE_MODES))],
            'signer' => 'exclude_if:proposal_format,principal|nullable|string|max:100',
            'title' => 'exclude_if:proposal_format,principal|required|string|max:80',
            'period'=>'required|in:bulan,semester,tahun', 'packages'=>'required|array|min:1',
            'packages.*'=>['required','distinct',Rule::in(array_keys(self::PACKAGES))],
            'prices' => ['nullable', 'array:'.implode(',', array_keys(self::PACKAGES))],
            'prices.*' => 'nullable|integer|min:0|max:9999999999999',
            'cbt_rate' => 'nullable|integer|min:0|max:9999999999999',
            'cbt_units' => 'nullable|integer|min:1|max:100000',
            'website_features' => [
                Rule::excludeIf(fn () => ! in_array('website', (array) $request->input('packages'), true)),
                'required', 'array', 'min:1',
            ],
            'website_features.*' => ['required', 'distinct', Rule::in(array_keys(self::WEBSITE_FEATURES))],
            'cbt_note'=>'nullable|string|max:500',
            'modules' => [Rule::requiredIf(fn () => in_array('pilihan', (array) $request->input('packages'), true)), 'nullable', 'array', 'min:1', 'max:3'],
            'modules.*' => ['required', 'distinct', Rule::in(array_keys($modules))],
        ], [
            'website_features.required' => 'Pilih minimal satu fitur Website Sekolah.',
            'modules.required' => 'Pilih minimal 1 modul untuk paket CBT + Modul Pilihan.',
            'modules.min' => 'Pilih minimal 1 modul.',
            'modules.max' => 'Pilih maksimal 3 modul. '.self::MODULE_NOTICE,
        ]);
        if (array_intersect($data['packages'], SchoolOfferPricing::WITH_CBT)) {
            $legacyRate = $request->input('cbt_basis', 'siswa') === 'siswa' ? ($data['prices']['cbt'] ?? null) : null;
            $data['cbt_rate'] = $data['cbt_rate'] ?? $legacyRate;
        } else {
            unset($data['cbt_rate'], $data['cbt_units'], $data['cbt_note']);
        }
        unset($data['prices']['cbt']);

        $output = $data['output'] ?? 'pdf';
        $token = $data['submission_token'] ?? null;
        unset($data['output'], $data['submission_token']);
        $principal = ($data['proposal_format'] ?? 'standard') === 'principal';
        if ($output === 'finalize' && ! $principal) {
            throw ValidationException::withMessages(['proposal_format' => 'Pilih format surat penawaran untuk menerbitkan nomor surat.']);
        }
        $signatureMode = $data['company_signature_mode'] ?? 'blank';
        $approvalImages = $signatureMode === 'artwork' && $artwork->exists() ? $artwork->images() : [];
        if ($signatureMode === 'artwork' && ! isset($approvalImages['signature'], $approvalImages['stamp'])) {
            throw ValidationException::withMessages([
                'company_signature_mode' => 'Unggah tanda tangan dan stempel PT di Pengaturan Perusahaan terlebih dahulu.',
            ]);
        }

        $company = CompanySetting::first();
        $verification = $principal || $signatureMode === 'blank' ? null : $this->verification($data);
        $logo = $company?->logo ? storage_path('app/public/'.$company->logo) : '';
        $document = [
            'data'=>$data, 'clientId'=>$clientId, 'packages'=>array_intersect_key(self::PACKAGES, array_flip($data['packages'])),
            'modules'=>$modules,
            'selectedModules'=>array_intersect_key($modules, array_flip($data['modules'] ?? [])),
            'details'=>self::DETAILS, 'cbtDetails'=>self::CBT_DETAILS,
            'selectedWebsiteFeatures' => array_intersect_key(self::WEBSITE_FEATURES, array_flip($data['website_features'] ?? [])),
            'company'=>$company, 'logoPath'=>is_file($logo) ? $logo : public_path($principal ? 'logo/sis-penawaran.png' : 'logo/siscombg2.png'),
            'principal' => $principal, 'approvalImages' => $principal ? [] : $approvalImages, 'verification' => $verification,
            'moduleNotice' => self::MODULE_NOTICE,
        ];
        if ($output === 'finalize') {
            return $this->finalizeOffer($document, $word, $token, $request->user()->id, $approvalImages);
        }

        $filename = 'Proposal-Layanan-Sekolah';
        if ($output === 'docx') {
            $contents = $word->render(view('admin.school-registrations.proposal-pdf', $document)->render(), $document['logoPath']);

            return response()->streamDownload(fn () => print($contents), $filename.'.docx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'Cache-Control' => 'private, no-store',
            ]);
        }
        $pdf = Pdf::loadView('admin.school-registrations.proposal-pdf', $document)->setPaper('a4');

        return $output === 'print' ? $pdf->stream($filename.'.pdf') : $pdf->download($filename.'.pdf');
    }

    private function finalizeOffer(array $document, ProposalWordDocument $word, string $token, int $user, array $approvalImages): RedirectResponse
    {
        $offer = DB::transaction(function () use ($document, $word, $token, $user, $approvalImages) {
            $data = $document['data'];
            $offer = SchoolOffer::query()->createOrFirst(['submission_token' => $token], [
                'school' => $data['school'],
                'letter_date' => $data['date'],
                'created_by' => $user,
            ]);
            $offer = SchoolOffer::query()->select('id', 'letter_number', 'archived_at', 'created_by')
                ->lockForUpdate()->findOrFail($offer->id);
            abort_unless($offer->created_by === $user, 403);
            if ($offer->letter_number !== null) {
                return $offer;
            }

            $date = CarbonImmutable::parse($data['date']);
            DB::table('school_offer_sequences')->insertOrIgnore(['year' => $date->year, 'last_number' => 0]);
            $sequence = DB::table('school_offer_sequences')->where('year', $date->year);
            $number = $sequence->lockForUpdate()->first()->last_number + 1;
            $data['letter_number'] = sprintf('%03d/SPW/SIS/%s/%d', $number, self::MONTHS[$date->month], $date->year);

            $document['data'] = $data;
            $document['approvalImages'] = $approvalImages;
            if (($data['company_signature_mode'] ?? 'blank') !== 'blank') {
                $document['verification'] = $this->verification($data, $token);
            }
            $html = view('admin.school-registrations.proposal-pdf', $document)->render();
            $pdf = Pdf::loadHTML($html)->setPaper('a4')->output();
            $docx = $word->render($html, $document['logoPath']);

            $offer->forceFill([
                'letter_number' => $data['letter_number'],
                'client_id' => $document['clientId'],
                'proposal_details' => [
                    'packages' => array_keys($document['packages']),
                    'modules' => array_keys($document['selectedModules']),
                    'website_features' => array_keys($document['selectedWebsiteFeatures']),
                    'cbt_rate' => $data['cbt_rate'] ?? null,
                    'cbt_units' => $data['cbt_units'] ?? null,
                    'prices' => array_intersect_key($data['prices'] ?? [], $document['packages']),
                    'period' => $data['period'],
                ],
                'pdf_content' => base64_encode($pdf),
                'docx_content' => base64_encode($docx),
            ])->save();
            $sequence->update(['last_number' => $number]);

            return $offer;
        }, attempts: 3);

        return redirect()->route('school-registrations.offers.index', $offer->archived_at ? ['arsip' => 1] : [])
            ->with('success', 'Surat '.$offer->letter_number.' tersimpan.');
    }

    public function offers(Request $request)
    {
        $archived = $request->boolean('arsip');
        $offers = SchoolOffer::query()->whereNotNull('letter_number')
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->latest('id')->paginate(20, ['id', 'letter_number', 'school', 'letter_date', 'archived_at', 'accepted_on'])->withQueryString();

        return view('admin.school-registrations.offers', compact('offers', 'archived'));
    }

    public function downloadOffer(int $offer, string $format): Response
    {
        $word = $format === 'docx';
        $column = $word ? 'docx_content' : 'pdf_content';
        $document = SchoolOffer::query()->whereNotNull('letter_number')->findOrFail($offer, ['letter_number', $column]);
        $filename = 'Surat-Penawaran-'.str_replace('/', '-', $document->letter_number).($word ? '.docx' : '.pdf');

        return response(base64_decode($document->getAttribute($column)), 200, [
            'Content-Type' => $word ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/pdf',
            'Content-Disposition' => ($format === 'print' ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function archiveOffer(Request $request, int $offer): RedirectResponse
    {
        $query = SchoolOffer::query()->whereKey($offer)->whereNotNull('letter_number');
        abort_unless($query->exists(), 404);
        $query->whereNull('archived_at')->update([
            'archived_at' => now(),
            'archived_by' => $request->user()->id,
        ]);

        return redirect()->route('school-registrations.offers.index', ['arsip' => 1])
            ->with('success', 'Surat dipindahkan ke arsip. Dokumen PDF dan Word tetap dapat diunduh.');
    }

    private function verification(array $data, ?string $offer = null): array
    {
        $reference = strtoupper(substr(hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)), 0, 16));
        $parameters = [
            'date' => $data['date'],
            'reference' => $reference,
            'school' => $data['school'],
        ];
        if ($offer !== null) {
            $parameters['offer'] = $offer;
        }
        $path = URL::signedRoute('school-proposal.verify', $parameters, absolute: false);
        $url = rtrim(config('app.url'), '/').$path;
        $qr = base64_encode((new Writer(new GDLibRenderer(400)))->writeString($url));

        return ['url' => $url, 'qr' => $qr, 'reference' => $reference];
    }

    public function verify(Request $request): Response
    {
        $data = $request->validate(self::VERIFY_FIELDS + ['offer' => 'sometimes|required|uuid']);
        $data['issuedOffer'] = isset($data['offer'])
            ? SchoolOffer::query()->where('submission_token', $data['offer'])->whereNotNull('letter_number')
                ->firstOrFail(['letter_number', 'archived_at'])
            : null;

        return response()->view('proposals.verify', $data)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
