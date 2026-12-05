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
        @if(isset($packages['website']))
            <tr>
                <td><strong>Website Sekolah</strong></td>
                <td>{{ implode(', ', $selectedWebsiteFeatures) }}.</td>
            </tr>
        @endif
        @foreach($catalogModules as $module => $label)
            <tr><td><strong>{{ $label }}</strong></td><td>{{ $details[$module] }}</td></tr>
        @endforeach
    </tbody>
</table>
@if(isset($packages['pilihan']))
    <p><strong>Modul pilihan dalam penawaran</strong><br>{{ implode(', ', $selectedModules) }}.</p>
@endif
