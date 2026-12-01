@extends('layouts.app')

@section('title', config('app.name').": Staff Accounts")

@section('page-css')
    <style>
        .staff-avatar {
            width: 34px; height: 34px; flex-shrink: 0; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            background: #941e25; color: #fff; font-weight: 600; font-size: .85rem;
        }
        #staffTable td { vertical-align: middle; }
    </style>
@endsection

@section('content')
    @php
        $roleCounts = $staff->flatMap(fn ($u) => $u->roles->pluck('name'))->countBy();
    @endphp

    <div class="content-wrapper">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h4 class="fw-bold mb-1">Staff accounts</h4>
                <p class="text-muted mb-0">Portal users and the role that controls what they can manage.</p>
            </div>
            <a href="{{ route('user_index') }}" class="btn btn-outline-secondary"><i class="bx bx-group me-1"></i>All app users</a>
        </div>

        @include('partials.flash-alerts')

        <div class="row g-4">
            {{-- Staff list --}}
            <div class="col-xl-7">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="mb-0">Staff <span class="text-muted fw-normal">({{ $staff->count() }})</span></h5>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($roleCounts as $roleName => $count)
                                <span class="badge bg-label-secondary">{{ $roleName }} · {{ $count }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="staffTable">
                            <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Phone</th>
                                <th>Added</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($staff as $member)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="staff-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim((string) $member->name) ?: '?', 0, 1)) }}</span>
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-truncate">{{ $member->name }}</div>
                                                <small class="text-muted text-truncate d-block">{{ $member->email }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @foreach($member->roles as $role)
                                            <span class="badge bg-label-primary">{{ $role->name }}</span>
                                        @endforeach
                                    </td>
                                    <td class="text-nowrap">{{ $member->phone ?: '—' }}</td>
                                    <td class="text-nowrap">{{ \App\Helpers\Helper::DisplayDate($member->created_at) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-5">No staff accounts yet. Create one with the form.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Create form --}}
            <div class="col-xl-5">
                <div class="card border-0 shadow-sm" style="border-radius: 15px;">
                    <div class="card-header">
                        <h5 class="mb-1">Add a staff member</h5>
                        <small class="text-muted">They'll get a welcome email with their role and a link to set their password.</small>
                    </div>
                    <div class="card-body">
                        @if($errors->any())
                            <div class="alert alert-danger py-2">Please fix the highlighted fields.</div>
                        @endif

                        <form method="POST" action="{{ route('super-user.create') }}" novalidate>
                            @csrf
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="name">Full name</label>
                                    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required autocomplete="name">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="email">Email</label>
                                    <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autocomplete="email">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="phone">Phone</label>
                                    <input type="tel" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required autocomplete="tel">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="role">Role</label>
                                    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                        <option value="">Select role</option>
                                        @foreach($roles as $roleName)
                                            <option value="{{ $roleName }}" {{ old('role') === $roleName ? 'selected' : '' }}>{{ $roleName }}</option>
                                        @endforeach
                                    </select>
                                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    @if($roles->isEmpty())
                                        <small class="text-danger">No roles exist yet. Seed roles before adding staff.</small>
                                    @endif
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="gender">Gender</label>
                                    <select id="gender" name="gender" class="form-select @error('gender') is-invalid @enderror" required>
                                        <option value="">Select gender</option>
                                        @foreach(['Male', 'Female', 'Other'] as $g)
                                            <option value="{{ $g }}" {{ old('gender') === $g ? 'selected' : '' }}>{{ $g }}</option>
                                        @endforeach
                                    </select>
                                    @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="dob">Date of birth</label>
                                    <input type="date" id="dob" name="dob" class="form-control @error('dob') is-invalid @enderror" value="{{ old('dob') }}" max="{{ now()->toDateString() }}" required>
                                    @error('dob')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6"></div>

                                <div class="col-md-6">
                                    <label class="form-label" for="password">Password <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="6" autocomplete="new-password">
                                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@else<small class="text-muted">Leave empty and they'll choose their own from the email.</small>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="password_confirmation">Confirm password</label>
                                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password">
                                </div>
                            </div>

                            <div class="mt-4 d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary"><i class="bx bx-user-plus me-1"></i>Create staff account</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Existing account → staff --}}
                <div class="card border-0 shadow-sm mt-4" style="border-radius: 15px;" id="grant-access">
                    <div class="card-header">
                        <h5 class="mb-1">Grant access to an existing account</h5>
                        <small class="text-muted">For someone who already uses the mobile app. They keep their app account, sign in with their existing password, and get an email about their new access.</small>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('super-user.grant') }}" novalidate>
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label class="form-label" for="grant_email">Account email</label>
                                    <input type="email" id="grant_email" name="grant_email"
                                           class="form-control @error('grant_email') is-invalid @enderror"
                                           value="{{ old('grant_email', $errors->has('email') ? old('email') : '') }}" required>
                                    @error('grant_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label" for="grant_role">Role</label>
                                    <select id="grant_role" name="grant_role" class="form-select @error('grant_role') is-invalid @enderror" required>
                                        <option value="">Select role</option>
                                        @foreach($roles as $roleName)
                                            <option value="{{ $roleName }}" {{ old('grant_role', old('role')) === $roleName ? 'selected' : '' }}>{{ $roleName }}</option>
                                        @endforeach
                                    </select>
                                    @error('grant_role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="mt-3 d-flex justify-content-end">
                                <button type="submit" class="btn btn-outline-primary"><i class="bx bx-shield-plus me-1"></i>Grant access</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
