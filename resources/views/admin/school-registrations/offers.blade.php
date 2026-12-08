@extends('layouts.admin')
@section('page-title', 'Surat Penawaran Sekolah')
@section('admin-content')
    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    <div class="d-flex flex-wrap justify-content-between mb-3" style="gap: .5rem">
        <nav class="btn-group" aria-label="Status surat">
            <a class="btn {{ $archived ? 'btn-outline-primary' : 'btn-primary' }}" href="{{ route('school-registrations.offers.index') }}"
               @unless($archived) aria-current="page" @endunless>Surat aktif</a>
            <a class="btn {{ $archived ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('school-registrations.offers.index', ['arsip' => 1]) }}"
               @if($archived) aria-current="page" @endif>Arsip</a>
        </nav>
        <a class="btn btn-outline-primary" href="{{ route('school-registrations.proposal', ['format' => 'penawaran']) }}">Buat surat baru</a>
    </div>

    <section class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th scope="col">Nomor surat</th>
                        <th scope="col">Sekolah tujuan</th>
                        <th scope="col">Tanggal surat</th>
                        @if($archived)<th scope="col">Tanggal arsip</th>@endif
                        <th scope="col">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($offers as $offer)
                        <tr>
                            <th scope="row">{{ $offer->letter_number }}</th>
                            <td>{{ $offer->school }}</td>
                            <td>{{ $offer->letter_date->locale('id')->translatedFormat('d F Y') }}</td>
                            @if($archived)<td>{{ $offer->archived_at->locale('id')->translatedFormat('d F Y') }}</td>@endif
                            <td>
                                <div class="d-flex flex-wrap" style="gap: .35rem">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('school-registrations.offers.download', [$offer, 'pdf']) }}">PDF</a>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('school-registrations.offers.download', [$offer, 'docx']) }}">Word</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('school-registrations.offers.download', [$offer, 'print']) }}" target="_blank" rel="noopener">Cetak</a>
                                    @if($offer->accepted_on || ! $archived)
                                        <a class="btn btn-sm {{ $offer->accepted_on ? 'btn-outline-success' : 'btn-outline-primary' }}"
                                            href="{{ route('school-registrations.offers.acceptance', $offer) }}">{{ $offer->accepted_on ? 'Lihat kesepakatan' : 'Catat kesepakatan' }}</a>
                                    @endif
                                    @unless($archived)
                                        <form method="post" action="{{ route('school-registrations.offers.archive', $offer) }}"
                                              onsubmit="return confirm('Pindahkan surat ini ke arsip?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus ke arsip</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $archived ? 5 : 4 }}" class="text-muted text-center py-4">Belum ada surat {{ $archived ? 'di arsip' : 'yang aktif' }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($offers->hasPages())
            <div class="card-footer">{{ $offers->links() }}</div>
        @endif
    </section>
@endsection
