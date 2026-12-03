<table class="offer-signature">
    <tr>
        <td style="width:60%">
            @if($verification)
                <a class="offer-verification" href="{{ $verification['url'] }}">
                    <img src="data:image/png;base64,{{ $verification['qr'] }}" alt="QR verifikasi surat" width="78" height="78"><br>
                    <strong>Verifikasi surat penawaran</strong>
                </a><br>
                <span class="offer-verification">{{ $verification['reference'] }}</span>
            @endif
        </td>
        <td>
            {{ $issuer[0] }}<br>
            {{ $issuer[3] }}<br>
            <strong>{{ $issuer[1] }}</strong>
            <div class="offer-approval">
                @if($approvalImages)
                    <img src="{{ $approvalImages['signature'] }}" alt="Tanda tangan PT" style="max-height:40pt;max-width:75pt;vertical-align:middle">
                    <img src="{{ $approvalImages['stamp'] }}" alt="Stempel PT" style="max-height:40pt;max-width:50pt;vertical-align:middle">
                @endif
            </div>
            <div class="offer-signature-name"><strong>{{ $issuer[2] ?: '(...................................)' }}</strong></div>
        </td>
    </tr>
</table>
