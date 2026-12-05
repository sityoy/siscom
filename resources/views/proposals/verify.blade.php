<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Proposal | SIS.COM</title>
    <style>
        body { margin: 0; background: #eef3f9; color: #172840; font: 1rem/1.55 system-ui, sans-serif; }
        main { box-sizing: border-box; width: min(38rem, calc(100% - 2rem)); margin: 7vh auto; padding: clamp(1.1rem, 4vw, 1.7rem); border-radius: 14px; background: #fff; border: 1px solid #ccd9e8; }
        header { color: #17498f; font-size: .85rem; font-weight: 700; }
        h1 { margin: .4rem 0 1rem; font-size: clamp(1.4rem, 5vw, 2rem); }
        dt { margin-top: .8rem; color: #465c76; }
        dd { margin: 0; font-weight: 650; overflow-wrap: anywhere; }
    </style>
</head>
<body>
<main>
    <header>PT SITYOY IT SOLUTIONS</header>
    <h1>{{ $issuedOffer ? ($issuedOffer->archived_at ? 'Surat penawaran diarsipkan' : 'Surat penawaran terverifikasi') : 'QR proposal terverifikasi' }}</h1>
    <dl>
        @if($issuedOffer)<dt>Nomor surat</dt><dd>{{ $issuedOffer->letter_number }}</dd>@endif
        <dt>Sekolah tujuan</dt><dd>{{ $school }}</dd>
        <dt>Tanggal proposal</dt><dd>{{ \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d F Y') }}</dd>
        <dt>Referensi</dt><dd>{{ $reference }}</dd>
    </dl>
    <p>Cocokkan sekolah tujuan, tanggal, dan referensi dengan proposal yang Anda terima.</p>
</main>
</body>
</html>
