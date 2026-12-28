@extends('layouts.admin')

@section('page-title', 'Notifikasi')

@section('admin-content')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-1 font-weight-bold">Pusat Notifikasi</h4>
            <small class="text-muted">Riwayat aktivitas invoice, pembayaran, dan tiket dukungan.</small>
        </div>
        <span class="badge badge-primary sis-notification-count">
            <i class="fas fa-bell mr-1" aria-hidden="true"></i> {{ $unreadCount }} belum dibaca
        </span>
    </div>

    <div class="card-body">

        @forelse($notifications as $notification)
            @php
                $category = str_contains($notification->title, 'Ticket') || str_contains($notification->title, 'Tiket')
                    ? 'Tiket'
                    : (str_contains($notification->title, 'Pembayaran')
                        ? 'Pembayaran'
                        : (str_contains($notification->title, 'Invoice') ? 'Invoice' : 'Umum'));
                $categoryIcon = match ($category) {
                    'Tiket' => 'fa-ticket-alt',
                    'Pembayaran' => 'fa-money-bill-wave',
                    'Invoice' => 'fa-file-invoice',
                    default => 'fa-bell',
                };
            @endphp
            <article class="sis-notification-item {{ !$notification->is_read ? 'sis-notification-item--unread' : '' }}">
                <span class="sis-notification-item__icon">
                    <i class="fas {{ $categoryIcon }}" aria-hidden="true"></i>
                </span>
                <div class="sis-notification-item__content">
                    <div class="sis-notification-item__heading">
                        <div>
                            <strong>{{ $notification->title }}</strong>
                            <span class="badge badge-light ml-2">{{ $category }}</span>
                        </div>
                        <time class="text-muted" datetime="{{ $notification->created_at->toIso8601String() }}">
                            {{ $notification->created_at->format($notification->created_at->isToday() ? 'd M Y H:i' : 'd/m/Y H:i') }}
                        </time>
                    </div>
                    <p>{{ $notification->message }}</p>
                </div>
                <form action="{{ route('admin.notifications.destroy', $notification) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" aria-label="Hapus notifikasi">
                        <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Hapus
                    </button>
                </form>
            </article>
        @empty
            <div class="sis-empty-state">
                <span class="sis-empty-state__icon"><i class="far fa-bell-slash" aria-hidden="true"></i></span>
                <h5>Belum ada notifikasi</h5>
                <p>Notifikasi aktivitas sistem akan muncul di sini.</p>
            </div>
        @endforelse

        <div class="sis-notification-footer">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Kembali ke Dashboard
            </a>
        </div>

        <div class="mt-4">
            @include('layouts.partials.pagination', ['paginator' => $notifications])
        </div>
    </div>
</div>

@endsection
