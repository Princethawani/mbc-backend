@extends('layouts.app')

@section('title', config('app.name').": Payments")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        #paymentsTable td { vertical-align: middle; }
        #paymentsTable .amount { font-variant-numeric: tabular-nums; }
    </style>
@endsection

@section('content')
    @php
        $statusOf    = fn ($p) => strtolower((string) $p->status);
        $successful  = $payments->filter(fn ($p) => $statusOf($p) === 'success');
        $pending     = $payments->filter(fn ($p) => $statusOf($p) === 'pending');
        $failed      = $payments->filter(fn ($p) => $statusOf($p) === 'failed');
        $revenue     = $successful->sum(fn ($p) => (float) $p->amount);
        $successRate = $payments->count() ? round($successful->count() / $payments->count() * 100, 1) : 0;
        $methods     = $payments->pluck('paymentMethod')->filter()->unique()->sort()->values();

        $statusBadge = [
            'success' => ['bg-label-success', 'bx-check-circle', 'Success'],
            'pending' => ['bg-label-warning', 'bx-time-five',    'Pending'],
            'failed'  => ['bg-label-danger',  'bx-x-circle',     'Failed'],
        ];
    @endphp

    <div class="content-wrapper">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <h4 class="fw-bold mb-1">Payments</h4>
                <p class="text-muted mb-0">Every subscription payment attempt across all channels.</p>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', [
                    'label' => 'Revenue collected', 'icon' => 'bx-wallet',
                    'value' => 'MWK ' . number_format($revenue, 2),
                    'sub'   => 'From ' . number_format($successful->count()) . ' successful payments',
                ])
            </div>
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', [
                    'label' => 'Transactions', 'icon' => 'bx-receipt',
                    'value' => number_format($payments->count()),
                    'sub'   => $successRate . '% success rate',
                ])
            </div>
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', [
                    'label' => 'Pending', 'icon' => 'bx-time-five', 'tone' => 'warning',
                    'value' => number_format($pending->count()),
                    'sub'   => 'Awaiting provider confirmation',
                ])
            </div>
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', [
                    'label' => 'Failed', 'icon' => 'bx-error-circle', 'tone' => 'danger',
                    'value' => number_format($failed->count()),
                    'sub'   => 'MWK ' . number_format($failed->sum(fn ($p) => (float) $p->amount), 2) . ' not collected',
                ])
            </div>
        </div>

        <div class="card border-0 shadow-sm" style="border-radius: 15px;">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <h5 class="mb-0">Transactions</h5>
                <div class="d-flex flex-wrap gap-2">
                    <select id="statusFilter" class="form-select form-select-sm" style="min-width: 150px;" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <option value="success">Success</option>
                        <option value="pending">Pending</option>
                        <option value="failed">Failed</option>
                    </select>
                    <select id="methodFilter" class="form-select form-select-sm" style="min-width: 170px;" aria-label="Filter by payment method">
                        <option value="">All methods</option>
                        @foreach($methods as $method)
                            <option value="{{ $method }}">{{ $method }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="card-datatable table-responsive">
                <table class="table table-hover border-top mb-0" id="paymentsTable">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Location</th>
                        <th>Method</th>
                        <th>Account</th>
                        <th>Plan</th>
                        <th class="text-end">Amount (MWK)</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($payments as $payment)
                        @php
                            $status = $statusOf($payment);
                            [$badgeClass, $badgeIcon, $badgeText] = $statusBadge[$status] ?? ['bg-label-secondary', 'bx-help-circle', ucfirst($status ?: 'Unknown')];
                            $location = collect([$payment->city, $payment->country])->filter()->implode(', ');
                        @endphp
                        <tr>
                            <td data-order="{{ $payment->paymentDate }}">
                                {{ $payment->paymentDate ? \Carbon\Carbon::parse($payment->paymentDate)->format('d M Y') : '—' }}
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $payment->name ?: '—' }}</div>
                                <small class="text-muted">{{ $payment->phone }}</small>
                            </td>
                            <td>{{ $location ?: '—' }}</td>
                            <td data-search="{{ $payment->paymentMethod }}">
                                <span class="badge bg-label-primary">{{ $payment->paymentMethod ?: '—' }}</span>
                            </td>
                            <td>{{ $payment->source_account ?: '—' }}</td>
                            <td>{{ trim((string) $payment->duration) ?: '—' }}</td>
                            <td class="text-end amount" data-order="{{ (float) $payment->amount }}">
                                {{ number_format((float) $payment->amount, 2) }}
                            </td>
                            <td data-search="{{ $status }}">
                                <span class="badge {{ $badgeClass }}"><i class="bx {{ $badgeIcon }} me-1"></i>{{ $badgeText }}</span>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{ asset('') }}cms/vendor/libs/datatables/jquery.dataTables.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables-responsive/datatables.responsive.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js"></script>
@endsection

@section('page-js')
    <script>
        $(function () {
            const escapeRegex = s => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const table = $('#paymentsTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 25,
                language: {
                    search: '',
                    searchPlaceholder: 'Search name, phone, account…',
                    emptyTable: 'No payments recorded yet.',
                    zeroRecords: 'No payments match your filters.'
                }
            });

            const exactFilter = (column) => function () {
                const value = this.value;
                table.column(column).search(value ? '^' + escapeRegex(value) + '$' : '', true, false).draw();
            };
            $('#methodFilter').on('change', exactFilter(3));
            $('#statusFilter').on('change', exactFilter(7));
        });
    </script>
@endsection
