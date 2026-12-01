<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Services\InvoiceApprovalArtwork;
use App\Support\SchoolCbtPricing;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SchoolProposalController extends Controller
{
    public const PACKAGES = [
        'portal' => ['Portal Sekolah', 'Absensi siswa dan guru, keuangan, sarana dan prasarana, kesiswaan, kurikulum, dan perpustakaan.'],
        'cbt' => ['CBT Sekolah', 'Bank soal, penjadwalan ujian, akun peserta, pemantauan pelaksanaan, dan koreksi hasil ujian.'],
        'pilihan' => ['CBT + Modul Pilihan', 'Layanan CBT dengan modul portal yang dipilih sekolah.'],
        'lengkap' => ['Portal Sekolah + CBT', 'Seluruh modul Portal Sekolah serta layanan ujian CBT untuk sekolah.'],
    ];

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
            'packages' => self::PACKAGES,
            'formats' => self::FORMATS,
            'signatureModes' => Invoice::COMPANY_SIGNATURE_MODES,
            'cbtBases' => SchoolCbtPricing::BASES,
            'modules' => array_diff_key(SchoolRegistrationController::MODULES, ['cbt'=>true]),
        ]);
    }

    public function pdf(Request $request, InvoiceApprovalArtwork $artwork)
    {
        $modules = array_diff_key(SchoolRegistrationController::MODULES, ['cbt'=>true]);
        $data = $request->validate([
            'school' => self::VERIFY_FIELDS['school'],
            'date' => self::VERIFY_FIELDS['date'],
            'proposal_format' => ['sometimes', 'required', Rule::in(array_keys(self::FORMATS))],
            'company_signature_mode' => ['sometimes', 'required', Rule::in(array_keys(Invoice::COMPANY_SIGNATURE_MODES))],
            'signer' => 'exclude_if:proposal_format,principal|nullable|string|max:100',
            'title' => 'exclude_if:proposal_format,principal|required|string|max:80',
            'period'=>'required|in:bulan,semester,tahun', 'packages'=>'required|array|min:1',
            'packages.*'=>['required','distinct',Rule::in(array_keys(self::PACKAGES))],
            'prices'=>'nullable|array:portal,cbt,pilihan,lengkap','prices.*'=>'nullable|integer|min:0|max:9999999999999',
            'cbt_basis'=>['nullable',Rule::in(array_keys(SchoolCbtPricing::BASES))],
            'cbt_units'=>'nullable|integer|min:1|max:100000',
            'cbt_note'=>'nullable|string|max:500',
            'modules'=>'nullable|array', 'modules.*'=>['distinct',Rule::in(array_keys($modules))],
        ]);
        $principal = ($data['proposal_format'] ?? 'standard') === 'principal';
        $signatureMode = $data['company_signature_mode'] ?? 'blank';
        $approvalImages = $signatureMode === 'artwork' && $artwork->exists() ? $artwork->images() : [];
        if ($signatureMode === 'artwork' && ! isset($approvalImages['signature'], $approvalImages['stamp'])) {
            throw ValidationException::withMessages([
                'company_signature_mode' => 'Unggah tanda tangan dan stempel PT di Pengaturan Perusahaan terlebih dahulu.',
            ]);
        }

        $company = CompanySetting::first();
        $verification = $signatureMode === 'blank' ? null : $this->verification($data);
        $logo = $company?->logo ? storage_path('app/public/'.$company->logo) : '';
        return Pdf::loadView('admin.school-registrations.proposal-pdf', [
            'data'=>$data, 'packages'=>array_intersect_key(self::PACKAGES, array_flip($data['packages'])),
            'modules'=>$modules,
            'selectedModules'=>array_intersect_key($modules, array_flip($data['modules'] ?? [])),
            'details'=>self::DETAILS, 'cbtDetails'=>self::CBT_DETAILS, 'cbtBases'=>SchoolCbtPricing::BASES,
            'company'=>$company, 'logoPath'=>is_file($logo) ? $logo : public_path('logo/siscombg2.png'),
            'principal' => $principal, 'approvalImages' => $approvalImages, 'verification' => $verification,
        ])->setPaper('a4')->download('Proposal-Layanan-Sekolah.pdf');
    }

    private function verification(array $data): array
    {
        $reference = strtoupper(substr(hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)), 0, 16));
        $path = URL::signedRoute('school-proposal.verify', [
            'date' => $data['date'],
            'reference' => $reference,
            'school' => $data['school'],
        ], absolute: false);
        $url = rtrim(config('app.url'), '/').$path;
        $qr = base64_encode((new Writer(new GDLibRenderer(400)))->writeString($url));

        return ['url' => $url, 'qr' => $qr, 'reference' => $reference];
    }

    public function verify(Request $request): Response
    {
        $data = $request->validate(self::VERIFY_FIELDS);

        return response()->view('proposals.verify', $data)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
