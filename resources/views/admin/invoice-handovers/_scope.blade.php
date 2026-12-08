<h3 class="section-title h6 mt-3">{{ $heading ?? 'Ruang Lingkup Serah Terima' }}</h3>
<div class="table-responsive">
    <table class="table table-sm detail-table">
        <thead>
            <tr>
                <th scope="col" width="8%">No.</th>
                <th scope="col">Barang, jasa, atau pekerjaan</th>
                <th scope="col" width="48%">Rincian</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        @if($category = $item->goodsCategory())
                            <div><strong>{{ $category }}</strong></div>
                        @endif
                        {{ $item->description }}
                    </td>
                    <td>
                        @foreach($item->workDetails() as $detail)
                            <div>{!! nl2br(e($detail)) !!}</div>
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr><td colspan="3">{{ $emptyMessage ?? 'Belum ada item pada invoice.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
