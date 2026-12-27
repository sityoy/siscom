@extends('layouts.admin')

@section('page-title', 'Dashboard')

@section('admin-content')
    <div class="sis-dashboard">
        <section class="sis-dashboard__welcome">
            <div>
                <span class="sis-dashboard__eyebrow">Ringkasan operasional</span>
                <h2>Selamat datang, {{ auth()->user()->name }}</h2>
                <p>Pantau kondisi bisnis dan tindak lanjut penting SIS.COM hari ini.</p>
            </div>
            <div class="sis-dashboard__date">
                <i class="far fa-calendar-alt" aria-hidden="true"></i>
                <time datetime="{{ now()->toIso8601String() }}">{{ now()->translatedFormat('l, d F Y') }}</time>
            </div>
        </section>

        @if($graceClients > 0 || $expiredClients > 0 || $expiringSoonClients > 0)
            <section class="sis-dashboard__alert" aria-label="Peringatan masa berlangganan">
                <span class="sis-dashboard__alert-icon"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></span>
                <div class="sis-dashboard__alert-copy">
                    <strong>Perlu tindak lanjut masa berlangganan</strong>
                    <p>
                        @if($expiredClients > 0)
                            {{ $expiredClients }} client telah kedaluwarsa.
                        @endif
                        @if($graceClients > 0)
                            {{ $graceClients }} client sedang dalam masa tenggang.
                        @endif
                        @if($expiringSoonClients > 0)
                            {{ $expiringSoonClients }} client akan berakhir dalam 7 hari.
                        @endif
                    </p>
                </div>
                <a href="{{ route('clients.index') }}" class="btn btn-outline-primary">
                    Tinjau client <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i>
                </a>
            </section>
        @endif

        <section class="sis-dashboard__metrics" aria-label="Ringkasan bisnis">
            <article class="sis-dashboard__metric sis-dashboard__metric--blue">
                <span class="sis-dashboard__metric-icon"><i class="fas fa-wallet" aria-hidden="true"></i></span>
                <div>
                    <p>Total pembayaran diterima</p>
                    <strong>Rp {{ number_format($totalIncome, 0, ',', '.') }}</strong>
                    <small>Akumulasi seluruh pembayaran</small>
                </div>
            </article>
            <article class="sis-dashboard__metric sis-dashboard__metric--cyan">
                <span class="sis-dashboard__metric-icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></span>
                <div>
                    <p>Pembayaran bulan ini</p>
                    <strong>Rp {{ number_format($currentMonthIncome, 0, ',', '.') }}</strong>
                    <small>{{ now()->translatedFormat('F Y') }}</small>
                </div>
            </article>
            <article class="sis-dashboard__metric sis-dashboard__metric--amber">
                <span class="sis-dashboard__metric-icon"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i></span>
                <div>
                    <p>Sisa tagihan</p>
                    <strong>Rp {{ number_format($pendingRevenue, 0, ',', '.') }}</strong>
                    <small>{{ $unpaidInvoices + $partialInvoices }} invoice belum lunas</small>
                </div>
            </article>
            <article class="sis-dashboard__metric sis-dashboard__metric--green">
                <span class="sis-dashboard__metric-icon"><i class="fas fa-building" aria-hidden="true"></i></span>
                <div>
                    <p>Total client</p>
                    <strong>{{ number_format($totalClients, 0, ',', '.') }}</strong>
                    <small>{{ number_format($activeClients, 0, ',', '.') }} berlangganan aktif</small>
                </div>
            </article>
        </section>

        <section class="sis-dashboard__subscription" aria-label="Status berlangganan client">
            <div class="sis-dashboard__section-heading">
                <div>
                    <h3>Status berlangganan</h3>
                    <p>Ringkasan masa aktif client</p>
                </div>
                <a href="{{ route('clients.index') }}">Lihat semua <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></a>
            </div>
            <div class="sis-dashboard__subscription-grid">
                <div class="sis-dashboard__subscription-item">
                    <span class="sis-dashboard__status-dot sis-dashboard__status-dot--green"></span>
                    <span>Aktif &gt; 7 hari</span>
                    <strong>{{ number_format(max(0, $activeClients - $expiringSoonClients), 0, ',', '.') }}</strong>
                </div>
                <div class="sis-dashboard__subscription-item">
                    <span class="sis-dashboard__status-dot sis-dashboard__status-dot--blue"></span>
                    <span>Berakhir ≤ 7 hari</span>
                    <strong>{{ number_format($expiringSoonClients, 0, ',', '.') }}</strong>
                </div>
                <div class="sis-dashboard__subscription-item">
                    <span class="sis-dashboard__status-dot sis-dashboard__status-dot--amber"></span>
                    <span>Masa tenggang</span>
                    <strong>{{ number_format($graceClients, 0, ',', '.') }}</strong>
                </div>
                <div class="sis-dashboard__subscription-item">
                    <span class="sis-dashboard__status-dot sis-dashboard__status-dot--red"></span>
                    <span>Kedaluwarsa</span>
                    <strong>{{ number_format($expiredClients, 0, ',', '.') }}</strong>
                </div>
            </div>
        </section>

        <div class="row">
            <div class="col-xl-8 mb-4">
                <section class="card sis-dashboard__card h-100">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Tren pembayaran</h3>
                            <p class="sis-dashboard__card-subtitle">Penerimaan berdasarkan tanggal pembayaran</p>
                        </div>
                        <span class="sis-dashboard__card-icon"><i class="fas fa-chart-bar" aria-hidden="true"></i></span>
                    </div>
                    <div class="card-body">
                        <div class="sis-dashboard__chart-wrap">
                            <canvas id="incomeChart"
                                    role="img"
                                    aria-label="Grafik tren pembayaran bulanan"
                                    data-payments="{{ $monthlyPayments->toJson() }}"></canvas>
                        </div>
                    </div>
                </section>
            </div>
            <div class="col-xl-4 mb-4">
                <section class="card sis-dashboard__card h-100">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Ringkasan pekerjaan</h3>
                            <p class="sis-dashboard__card-subtitle">Invoice, project, dan dukungan</p>
                        </div>
                        <span class="sis-dashboard__card-icon"><i class="fas fa-layer-group" aria-hidden="true"></i></span>
                    </div>
                    <div class="card-body sis-dashboard__operations">
                        <div class="sis-dashboard__operation">
                            <span><i class="fas fa-file-invoice text-primary" aria-hidden="true"></i> Invoice lunas</span>
                            <strong>{{ number_format($paidInvoices, 0, ',', '.') }}</strong>
                        </div>
                        <div class="sis-dashboard__operation">
                            <span><i class="fas fa-hourglass-half text-warning" aria-hidden="true"></i> Belum lunas</span>
                            <strong>{{ number_format($unpaidInvoices + $partialInvoices, 0, ',', '.') }}</strong>
                        </div>
                        <div class="sis-dashboard__operation">
                            <span><i class="fas fa-exclamation-circle text-danger" aria-hidden="true"></i> Terlambat</span>
                            <strong>{{ number_format($overdueInvoices, 0, ',', '.') }}</strong>
                        </div>
                        <div class="sis-dashboard__operation">
                            <span><i class="fas fa-project-diagram text-info" aria-hidden="true"></i> Project berjalan</span>
                            <strong>{{ number_format($progressProjects, 0, ',', '.') }}</strong>
                        </div>
                        <div class="sis-dashboard__operation">
                            <span><i class="fas fa-clipboard-list text-primary" aria-hidden="true"></i> Project menunggu</span>
                            <strong>{{ number_format($pendingProjects, 0, ',', '.') }}</strong>
                        </div>
                        <div class="sis-dashboard__operation">
                            <span><i class="fas fa-check-circle text-success" aria-hidden="true"></i> Project selesai</span>
                            <strong>{{ number_format($completedProjects, 0, ',', '.') }}</strong>
                        </div>
                        <div class="sis-dashboard__operation">
                            <span><i class="fas fa-inbox text-secondary" aria-hidden="true"></i> Tiket terbuka</span>
                            <strong>{{ number_format($openTickets, 0, ',', '.') }}</strong>
                        </div>
                        <div class="sis-dashboard__operation sis-dashboard__operation--total">
                            <span>Total project</span>
                            <strong>{{ number_format($totalProjects, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-7 mb-4">
                <section class="card sis-dashboard__card h-100">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Invoice terbaru</h3>
                            <p class="sis-dashboard__card-subtitle">Periksa status tagihan yang baru dibuat</p>
                        </div>
                        <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-outline-primary">Semua invoice</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover sis-dashboard__table">
                            <thead>
                                <tr>
                                    <th scope="col">Invoice</th>
                                    <th scope="col">Client</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($latestInvoices as $invoice)
                                    <tr>
                                        <td class="font-weight-bold">{{ $invoice->invoice_number }}</td>
                                        <td>{{ $invoice->recipientName() }}</td>
                                        <td>
                                            @php
                                                $invoiceStatus = match ($invoice->status) {
                                                    'paid' => ['Lunas', 'success'],
                                                    'partial' => ['Dibayar sebagian', 'info'],
                                                    'cancelled' => ['Dibatalkan', 'secondary'],
                                                    default => ['Belum lunas', 'warning'],
                                                };
                                            @endphp
                                            <span class="badge badge-{{ $invoiceStatus[1] }}">{{ $invoiceStatus[0] }}</span>
                                        </td>
                                        <td class="text-right text-nowrap">Rp {{ number_format($invoice->total_due, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="sis-dashboard__empty">Belum ada invoice.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="col-xl-5 mb-4">
                <section class="card sis-dashboard__card h-100">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Pembayaran terbaru</h3>
                            <p class="sis-dashboard__card-subtitle">Transaksi yang baru diterima</p>
                        </div>
                        <a href="{{ route('payments.index') }}" class="btn btn-sm btn-outline-primary">Semua pembayaran</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover sis-dashboard__table">
                            <thead>
                                <tr>
                                    <th scope="col">Invoice</th>
                                    <th scope="col">Tanggal</th>
                                    <th scope="col" class="text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($latestPayments as $payment)
                                    <tr>
                                        <td class="font-weight-bold">{{ $payment->invoice->invoice_number ?? 'Pembayaran' }}</td>
                                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($payment->payment_date)->translatedFormat('d M Y') }}</td>
                                        <td class="text-right text-nowrap">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="sis-dashboard__empty">Belum ada pembayaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-6 mb-4">
                <section class="card sis-dashboard__card h-100">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Client unggulan</h3>
                            <p class="sis-dashboard__card-subtitle">Berdasarkan nilai invoice</p>
                        </div>
                        <a href="{{ route('clients.index') }}" class="btn btn-sm btn-outline-primary">Daftar client</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover sis-dashboard__table">
                            <thead>
                                <tr>
                                    <th scope="col">Client</th>
                                    <th scope="col" class="text-center">Project</th>
                                    <th scope="col" class="text-right">Nilai invoice</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topClients as $client)
                                    <tr>
                                        <td class="font-weight-bold">{{ $client->name }}</td>
                                        <td class="text-center">{{ $client->projects_count }}</td>
                                        <td class="text-right text-nowrap">Rp {{ number_format($client->invoices_sum_grand_total ?? 0, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="sis-dashboard__empty">Belum ada data client.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="col-xl-6 mb-4">
                <section class="card sis-dashboard__card h-100">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Tiket dukungan terbaru</h3>
                            <p class="sis-dashboard__card-subtitle">Pantau permintaan bantuan client</p>
                        </div>
                        <a href="{{ route('admin.tickets.index') }}" class="btn btn-sm btn-outline-primary">Semua tiket</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover sis-dashboard__table">
                            <thead>
                                <tr>
                                    <th scope="col">Client</th>
                                    <th scope="col">Subjek</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($latestTickets as $ticket)
                                    <tr>
                                        <td>{{ $ticket->client->name ?? '-' }}</td>
                                        <td>{{ $ticket->subject }}</td>
                                        <td>
                                            @if($ticket->status === 'closed')
                                                <span class="badge badge-success">Selesai</span>
                                            @elseif($ticket->status === 'progress')
                                                <span class="badge badge-primary">Diproses</span>
                                            @else
                                                <span class="badge badge-warning">Terbuka</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="sis-dashboard__empty">Belum ada tiket dukungan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection

@section('js')
    @vite('resources/js/dashboard-chart.js')
@stop
