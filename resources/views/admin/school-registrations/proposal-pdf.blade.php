<!doctype html><html lang="id"><head><meta charset="utf-8"><title>{{ $principal ? 'Penawaran Layanan Digital Sekolah' : 'Proposal Layanan Digital Sekolah' }}</title>
<style>
@page{margin:12mm 16mm}body{font:9.5pt/1.34 "DejaVu Sans",sans-serif;color:#19263b}
.letterhead,.prices,.catalog-grid{width:100%;border-collapse:collapse}.letterhead{border-bottom:2pt solid #24446f;margin-bottom:9pt}
.letterhead td{padding-bottom:6pt}.letterhead img{width:85pt}.letterhead-info{font-size:8pt}.letterhead-name{font-size:15pt;font-weight:bold;color:#24446f}
h1{font-size:16pt;margin:10pt 0}h2{font-size:11pt;color:#24446f;margin:8pt 0 4pt;page-break-after:avoid}p{margin:5pt 0}ul{margin:4pt 0 6pt;padding-left:17pt}li{margin:0 0 2pt}
.prices td,.prices th,.catalog-grid td,.catalog-grid th{border:0.7pt solid #9aacc1;padding:5pt;text-align:left;vertical-align:top}
.prices th,.catalog-grid th{background:#eaf0f6}
.catalog-grid td,.catalog-grid th{padding:3pt 5pt}
.prices tr,.catalog-grid tr,.letterhead{page-break-inside:avoid}
.prices thead,.catalog-grid thead{display:table-header-group}
.proposal-contact{page-break-after:avoid}
.catalog-start{page-break-before:always;margin-top:0;color:#19263b}
.catalog-grid td:first-child{width:30%}
.offer-document{font-size:9.25pt;line-height:1.18}
.offer-document .letterhead{border-bottom:3pt solid #1269b9;margin:0}
.offer-document .letterhead td{padding:1pt 0 9pt}.offer-document .letterhead img{max-width:120pt;width:95%}
.offer-document .letterhead-info{font-size:9pt}.offer-document .letterhead-name{font-size:22pt;color:#0a3e8c;line-height:1.22;margin-bottom:6pt}
.offer-document .letterhead-tagline{font-size:12pt;font-weight:bold;color:#1484d0}
.offer-document .letterhead-services{color:#4b586c}
.offer-date{text-align:right;margin:4pt 0 0}
.offer-metadata{border-collapse:collapse;width:100%;margin:0 0 12pt}
.offer-metadata td{padding:0}.offer-metadata td:first-child{width:70pt}
.offer-recipient{margin:0 0 12pt}
.offer-document p{margin-top:2pt;margin-bottom:2pt;overflow-wrap:break-word}
.offer-document .offer-recipient{margin-bottom:12pt}
.offer-footer{position:fixed;bottom:-8mm;left:0;right:0;font-size:8.5pt;text-align:left}
.offer-document .prices td,.offer-document .prices th{padding:3pt 5pt;overflow-wrap:break-word}
.offer-document h2{color:#19263b;margin:6pt 0 3pt}
.offer-document .offer-modules{margin-top:12pt}
.offer-signature{border-collapse:collapse;width:100%;margin-top:9pt;text-align:center;page-break-inside:avoid}
.offer-signature td{vertical-align:middle}
.offer-approval{margin:3pt 0;min-height:30pt}
.offer-signature-name{overflow-wrap:break-word}
.offer-verification{font-size:8pt}
</style></head><body @if($principal) class="offer-document" @endif>
@php
    $placeDate = ($company?->city ?: 'Jakarta').', '.\Carbon\Carbon::parse($data['date'])->locale('id')->translatedFormat('d F Y');
    $issuer = [$principal ? 'Hormat kami,' : 'Dibuat oleh,', $company?->director_title ?: 'Direktur', $company?->director_name, $company?->legal_name ?: 'PT SITYOY IT SOLUTIONS'];
@endphp
@if($principal)
    <footer class="offer-footer"><strong>Kontak penawaran</strong> &nbsp; WhatsApp {{ $company?->company_phone ?: '0813-8320-5359' }} &bull; Email {{ $company?->company_email ?: 'sityoyitsolutions@gmail.com' }}</footer>
@endif
@include('admin.procurement-documents._company-letterhead')
@if($principal)
    <p class="offer-date">{{ $placeDate }}</p>
    <table class="offer-metadata">
        <tr><td>Nomor</td><td>: {{ $data['letter_number'] ?? 'DRAF' }}</td></tr>
        <tr><td>Lampiran</td><td>: 1 berkas</td></tr>
        <tr><td>Perihal</td><td>: Penawaran Layanan Digital Sekolah</td></tr>
    </table>
    <p class="offer-recipient">Kepada Yth.<br>Kepala Sekolah<br><strong>{{ $data['school'] }}</strong></p>
    <p>Dengan hormat,</p>
    <p>Kami menawarkan layanan pengelolaan sekolah dan ujian berbasis komputer. Sekolah dapat memilih layanan sesuai kebutuhan operasional, jumlah bidang yang terlibat, dan agenda ujian.</p>
@else
    <h1>Proposal Layanan Digital Sekolah</h1>
    @if(!empty($data['letter_number']))<p>Nomor surat {{ $data['letter_number'] }}</p>@endif
    <p>Kepada Yth.<br>{{ $data['title'] }}<br><strong>{{ $data['school'] }}</strong></p>
    <p>Kami menawarkan layanan pengelolaan sekolah dan ujian berbasis komputer. Sekolah dapat memilih layanan sesuai kebutuhan operasional, jumlah bidang yang terlibat, dan agenda ujian.</p>
@endif
<h2>Pilihan layanan dan harga penawaran</h2>
<table class="prices"><thead><tr><th>Paket</th><th style="width:64%">Tarif dan dasar penghitungan</th></tr></thead><tbody>
@php
    $cbtRate = $data['cbt_rate'] ?? null;
    $students = $data['cbt_units'] ?? null;
    $cbtSubtotal = \App\Support\SchoolOfferPricing::cbtSubtotal($cbtRate, $students);
    $formatRupiah = \App\Support\SchoolOfferPricing::rupiah(...);
@endphp
@foreach($packages as $key => [$name])
    @php
        $includesCbt = in_array($key, \App\Support\SchoolOfferPricing::WITH_CBT, true);
        $fee = $data['prices'][$key] ?? null;
        $total = \App\Support\SchoolOfferPricing::packageTotal($key, $cbtSubtotal, $fee);
    @endphp
    <tr>
        <td><strong>{{ $name }}</strong></td>
        <td>
            @if($includesCbt)
                @if($cbtSubtotal !== null)
                    CBT: {{ number_format($students, 0, ',', '.') }} siswa × {{ $formatRupiah($cbtRate) }} = {{ $formatRupiah($cbtSubtotal) }}
                @else
                    CBT: {{ $cbtRate !== null ? $formatRupiah($cbtRate).'/siswa' : 'tarif per siswa menyusul' }}
                    @if($students) · {{ number_format($students, 0, ',', '.') }} siswa @endif
                @endif
                @if($key !== 'cbt')<br>@endif
            @endif
            @if($key !== 'cbt')
                {{ \App\Support\SchoolOfferPricing::SERVICE_LABELS[$key] }}:
                {{ $fee === null ? 'menyusul' : $formatRupiah($fee) }}
                ({{ $key === 'website' ? 'sekali bayar' : 'per '.$data['period'] }})
            @endif
            @if($includesCbt && $key !== 'cbt' && $total !== null)
                <br><strong>Total {{ $formatRupiah($total) }}</strong>
            @endif
        </td>
    </tr>
@endforeach
</tbody></table>
@if(!empty($data['cbt_note']))
    <p><strong>Ketentuan tarif CBT</strong><br>{{ $data['cbt_note'] }}</p>
@endif
@if(isset($packages['website']))
    <p>Website Sekolah dapat dipilih sebagai layanan tersendiri atau ditambahkan ke paket yang disepakati.</p>
@endif
@if(isset($packages['pilihan']))
    <h2 class="offer-modules">Modul untuk paket CBT + Modul Pilihan</h2>
    <p>{{ implode(', ', $selectedModules) }}.</p>
    <p>Pilih minimal 1 dan maksimal 3 modul portal. {{ $moduleNotice }}</p>
@endif
@if($principal)
<p>Mohon sampaikan pilihan paket dan periode kepada tim SIS untuk penyusunan dokumen kerja sama dan invoice. Harga yang masih kosong dibahas sebelum kesepakatan.</p>
@include('admin.school-registrations.offer-signature')
@include('admin.school-registrations.proposal-catalog')
@else
<h2>Konfirmasi penawaran</h2><p>Sampaikan pilihan paket, periode, NPSN, dan kontak penanggung jawab sekolah kepada tim SIS. Kami akan mengonfirmasi harga dan menyiapkan dokumen kerja sama serta invoice.</p>
@include('admin.school-registrations.proposal-catalog')
<p class="proposal-contact"><strong>Kontak penawaran</strong> &nbsp; WhatsApp 0813-8320-5359 &bull; Email sityoyitsolutions@gmail.com</p>
@include('pdf.signatures', [
    'placeDate' => $placeDate,
    'issuer' => $issuer,
    'recipient' => ['Disetujui oleh,', $data['title'], $data['signer'] ?? null, $data['school']],
    'issuerArtwork' => $approvalImages,
    'issuerVerification' => $verification,
])
@endif
</body></html>
