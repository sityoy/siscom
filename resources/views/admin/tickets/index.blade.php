@extends('layouts.admin')

@section('page-title', 'Tiket Dukungan')

@section('admin-content')

<div class="card">
    <div class="card-header">
        <div>
            <h4 class="mb-1 font-weight-bold">Tiket Dukungan Client</h4>
            <small class="text-muted">Tinjau kendala, balasan, dan status tindak lanjut.</small>
        </div>
    </div>

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-hover sis-tickets-table">

                <thead>

                    <tr>

                        <th>Client dan Project</th>
                        <th>Subjek</th>
                        <th>Status</th>
                        <th>Balasan</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($tickets as $ticket)

                        <tr>

                            <td>
                                <strong class="d-block">{{ $ticket->client->name ?? '-' }}</strong>
                                <small class="text-muted">{{ $ticket->project?->title ?? 'Tanpa project' }}</small>
                            </td>

                            <td>

                                <strong>

                                    {{ $ticket->subject }}

                                </strong>

                            </td>

                            <td>

                                @if($ticket->status == 'open')

                                    <span class="badge badge-danger">Baru</span>

                                @elseif($ticket->status == 'progress')

                                    <span class="badge badge-warning">Diproses</span>

                                @else

                                    <span class="badge badge-success">Selesai</span>

                                @endif

                            </td>

                            <td>

                            <span class="badge badge-light">{{ $ticket->messages->count() }}</span>

                            </td>

                            <td>

                                {{ $ticket->created_at->format('d M Y') }}

                            </td>

                            <td>

                                <a href="{{ route('admin.tickets.show', $ticket->id) }}"
                                   class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-arrow-right mr-1" aria-hidden="true"></i> Lihat tiket
                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6" class="py-0">
                                <div class="sis-empty-state">
                                    <span class="sis-empty-state__icon"><i class="fas fa-inbox" aria-hidden="true"></i></span>
                                    <h5>Belum ada tiket dukungan</h5>
                                    <p>Tiket dari client akan muncul di sini saat diterima.</p>
                                </div>
                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    @include('layouts.partials.pagination', ['paginator' => $tickets])

</div>

@endsection
