@extends('layouts.app')

@section('title', config('app.name').": Users")

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        #usersTable td { vertical-align: middle; }
        .user-avatar {
            width: 36px; height: 36px; flex-shrink: 0; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            background: #941e25; color: #fff; font-weight: 600;
        }
    </style>
@endsection

@section('content')
    @php
        $statusBadge = [
            'active'   => 'bg-label-success',
            'inactive' => 'bg-label-warning',
            'deleted'  => 'bg-label-danger',
        ];
        $statusFilter = '<select name="status" class="form-select" style="max-width: 180px;" aria-label="Filter by status" onchange="this.form.submit()">'
            . '<option value="">All statuses</option>';
        foreach ($statuses as $s) {
            $statusFilter .= '<option value="' . e($s) . '"' . ($status === $s ? ' selected' : '') . '>' . e(ucfirst($s)) . '</option>';
        }
        $statusFilter .= '</select>';
    @endphp

    <div class="content-wrapper">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h4 class="fw-bold mb-1">Users</h4>
                <p class="text-muted mb-0">Everyone registered on the app, newest first.</p>
            </div>
            <a href="{{ route('super-user') }}" class="btn btn-outline-primary"><i class="bx bx-shield-quarter me-1"></i>Manage staff</a>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', ['label' => 'Total users', 'icon' => 'bx-group', 'value' => number_format($stats['total'])])
            </div>
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', ['label' => 'New this month', 'icon' => 'bx-user-plus', 'tone' => 'success', 'value' => number_format($stats['thisMonth']), 'sub' => 'Since ' . now()->startOfMonth()->format('d M')])
            </div>
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', ['label' => 'Active accounts', 'icon' => 'bx-user-check', 'tone' => 'secondary', 'value' => number_format($stats['active'])])
            </div>
            <div class="col-sm-6 col-xl-3">
                @include('partials.stat-card', ['label' => 'Staff', 'icon' => 'bx-shield-quarter', 'tone' => 'secondary', 'value' => number_format($stats['staff']), 'sub' => 'Accounts with a portal role'])
            </div>
        </div>

        @include('partials.index-search', [
            'action' => route('user_index'), 'search' => $search, 'placeholder' => 'Search name, email or phone…',
            'paginator' => $users, 'noun' => 'user', 'filters' => $statusFilter,
        ])

        <div class="card border-0 shadow-sm" style="border-radius: 15px;">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="usersTable">
                    <thead>
                    <tr>
                        <th>User</th>
                        <th>Phone</th>
                        <th>Gender</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Registered</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($users as $user)
                        @php
                            $userStatus = strtolower((string) $user->status);
                            $location = collect([$user->city, $user->country])->filter()->implode(', ');
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="user-avatar" aria-hidden="true">
                                        {{ mb_strtoupper(mb_substr(trim((string) $user->name) ?: '?', 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-truncate">
                                            {{ $user->name ?: '—' }}
                                            @foreach($user->roles as $role)
                                                <span class="badge bg-label-primary ms-1">{{ $role->name }}</span>
                                            @endforeach
                                        </div>
                                        <small class="text-muted text-truncate d-block">{{ $user->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap">{{ $user->phone ?: '—' }}</td>
                            <td>{{ $user->gender ? ucfirst($user->gender) : '—' }}</td>
                            <td>{{ $location ?: '—' }}</td>
                            <td>
                                @if($userStatus)
                                    <span class="badge {{ $statusBadge[$userStatus] ?? 'bg-label-secondary' }}">{{ ucfirst($userStatus) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-nowrap" title="{{ $user->created_at }}">
                                {{ \App\Helpers\Helper::DisplayDate($user->created_at) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bx bx-user-x d-block mb-2" style="font-size: 2.5rem;"></i>
                                {{ request()->query() ? 'No users match your filters.' : 'No users have registered yet.' }}
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $users->links() }}
        </div>
    </div>
@endsection
