@php
    $parties = $recipient ? [$issuer, $recipient] : [$issuer];
    $issuerSigned = !empty($issuerArtwork);
@endphp
<table style="margin-top:18pt;width:100%;table-layout:fixed;border-collapse:collapse;page-break-inside:avoid;color:#19263b;text-align:center;font-size:9pt;line-height:1.5">
    @if($placeDate)
    <tr>
        @unless($recipient)<td style="width:60%"></td>@endunless
        <td style="width:40%;padding:0 5pt 2pt">{{ $placeDate }}</td>
        @if($recipient)<td style="width:20%"></td><td style="width:40%"></td>@endif
    </tr>
    @endif
    <tr>
        @unless($recipient)<td style="width:60%"></td>@endunless
        @foreach($parties as $party)
            @unless($loop->first)<td></td>@endunless
            <td style="vertical-align:top;padding:1pt 5pt 0;overflow-wrap:break-word">
                {{ $party[0] }}<br>
                <strong>{{ $party[1] }}</strong><br>
                {{ $party[3] }}
            </td>
        @endforeach
    </tr>
    @if($issuerSigned)
        <tr>
            @unless($recipient)<td></td>@endunless
            <td style="height:48pt">
                <img src="{{ $issuerArtwork['signature'] }}" alt="Tanda tangan PT" style="max-height:48pt;max-width:85pt;vertical-align:middle">
                <img src="{{ $issuerArtwork['stamp'] }}" alt="Stempel PT" style="max-height:48pt;max-width:55pt;vertical-align:middle">
            </td>
            @if($recipient)<td colspan="2"></td>@endif
        </tr>
    @elseif(empty($issuerVerification) || $recipient)
        <tr><td colspan="{{ $recipient ? 3 : 2 }}" style="height:48pt"></td></tr>
    @endif
    <tr>
        @unless($recipient)<td></td>@endunless
        @foreach($parties as $party)
            @unless($loop->first)<td></td>@endunless
            <td style="vertical-align:top;padding:0 5pt">
                <strong style="text-decoration:underline">{{ $party[2] ?: '(...................................)' }}</strong>
            </td>
        @endforeach
    </tr>
    @if(!empty($issuerVerification))
        <tr>
            @unless($recipient)<td></td>@endunless
            <td style="padding-top:6pt;vertical-align:top">
                <a href="{{ $issuerVerification['url'] }}" style="color:#17498f;text-decoration:none">
                    <img src="data:image/png;base64,{{ $issuerVerification['qr'] }}" alt="QR verifikasi proposal" style="width:80pt;height:80pt"><br>
                    <strong>Verifikasi proposal</strong>
                </a><br>
                <span style="font-size:8pt">{{ $issuerVerification['reference'] }}</span>
            </td>
            @if($recipient)<td colspan="2"></td>@endif
        </tr>
    @endif
</table>
