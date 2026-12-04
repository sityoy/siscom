@php
    $catalogModules = match (true) {
        isset($packages['portal']), isset($packages['lengkap']) => $modules,
        isset($packages['pilihan']) => $selectedModules,
        default => [],
    };
    $includesCbt = isset($packages['cbt']) || isset($packages['pilihan']) || isset($packages['lengkap']);
@endphp
<h1 class="catalog-start">Katalog Layanan Digital Sekolah</h1>
<p>{{ $data['school'] }}</p>
<table class="catalog-grid">
    <thead><tr><th>Layanan</th><th>Fitur</th></tr></thead>
    <tbody>
        @if($includesCbt)
            <tr>
                <td><strong>CBT Sekolah</strong></td>
                <td>@foreach($cbtDetails as $detail){{ $detail }}@unless($loop->last)<br>@endunless @endforeach</td>
            </tr>
        @endif
        @foreach($catalogModules as $module => $label)
            <tr><td><strong>{{ $label }}</strong></td><td>{{ $details[$module] }}</td></tr>
        @endforeach
    </tbody>
</table>
@if(isset($packages['pilihan']))
    <h2>Modul pilihan dalam penawaran</h2>
    <p>Pilih minimal 1 dan maksimal 3 modul portal. CBT Sekolah sudah termasuk dalam paket.</p>
    <p><strong>Modul yang ditawarkan</strong><br>{{ implode(', ', $selectedModules) }}.</p>
    <p>Modul final, dasar tarif, dan nominal dicatat saat kesepakatan dikonfirmasi.</p>
@endif
