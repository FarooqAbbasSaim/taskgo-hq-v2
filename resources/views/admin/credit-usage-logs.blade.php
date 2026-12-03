@extends('layouts.vertical', ['title' => $title ?? 'Credit Usage'])

@section('content')
    <div class="row mt-4">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h4 class="mb-0">Credit Usage</h4>
                    <div class="text-muted small">Pharmacy credit deductions and HQ top-ups / balance changes.</div>
                </div>
            </div>

            @if(!config('features.credit_usage_log'))
                <div class="alert alert-warning">This page is disabled.</div>
            @endif

            @if(!empty($error))
                <div class="alert alert-danger">{{ $error }}</div>
            @endif

            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.credit-usage-logs') }}" class="row g-2 align-items-end mb-3">
                        <div class="col-12 col-md-2">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select">
                                <option value="">All</option>
                                @php $type = $filters['type'] ?? '' @endphp
                                @foreach(($types ?? []) as $opt)
                                    <option value="{{ $opt }}" {{ $type === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label">Source</label>
                            <select name="source" class="form-select">
                                <option value="">All</option>
                                @php $source = $filters['source'] ?? '' @endphp
                                <option value="crm" {{ $source === 'crm' ? 'selected' : '' }}>crm</option>
                                <option value="hq" {{ $source === 'hq' ? 'selected' : '' }}>hq</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label">Billing user ID</label>
                            <input type="number" min="1" class="form-control" name="billing_user_id" value="{{ $filters['billing_user_id'] ?? '' }}" placeholder="e.g. 10">
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label">Email contains</label>
                            <input type="text" class="form-control" name="email" value="{{ $filters['email'] ?? '' }}" placeholder="pharmacy@example.com">
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label">From</label>
                            <input type="date" class="form-control" name="from" value="{{ $filters['from'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label">To</label>
                            <input type="date" class="form-control" name="to" value="{{ $filters['to'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-1">
                            <label class="form-label">Per page</label>
                            <input type="number" min="1" max="200" class="form-control" name="per_page" value="{{ $filters['per_page'] ?? 50 }}">
                        </div>
                        <div class="col-12 col-md-1 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                        </div>
                        <div class="col-12">
                            <a href="{{ route('admin.credit-usage-logs') }}" class="btn btn-light btn-sm">Reset filters</a>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="white-space:nowrap;">Time</th>
                                    <th>Billing user</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Before</th>
                                    <th>After</th>
                                    <th>Source</th>
                                    <th>Actor</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($logs ?? collect()) as $row)
                                    <tr>
                                        <td style="white-space:nowrap;">{{ $row['created_at'] ?? '' }}</td>
                                        <td>
                                            @if(!empty($row['billing_user_id']))
                                                <div>ID: {{ $row['billing_user_id'] }}</div>
                                                @if(!empty($row['billing_email']))
                                                    <div class="text-muted small">{{ $row['billing_email'] }}</div>
                                                @endif
                                                @if(!empty($row['billing_name']))
                                                    <div class="text-muted small">{{ $row['billing_name'] }}</div>
                                                @endif
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-secondary">{{ $row['type'] ?? '' }}</span></td>
                                        <td class="{{ $row['amount_class'] ?? '' }}" style="white-space:nowrap; font-weight:600;">
                                            {{ $row['amount_label'] ?? '' }}
                                        </td>
                                        <td style="white-space:nowrap;">{{ $row['balance_before'] ?? '—' }}</td>
                                        <td style="white-space:nowrap;">{{ $row['balance_after'] ?? '—' }}</td>
                                        <td>{{ $row['source'] ?? '—' }}</td>
                                        <td>
                                            @if(!empty($row['actor_user_id']))
                                                <div class="small">ID: {{ $row['actor_user_id'] }}</div>
                                                @if(!empty($row['actor_email']))
                                                    <div class="text-muted small">{{ $row['actor_email'] }}</div>
                                                @endif
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-muted small" style="max-width: 240px;">
                                            {{ $row['meta_summary'] ?? '—' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">No credit usage logs found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($logs instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $logs->hasPages())
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-muted small">
                                Showing {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }}
                            </div>
                            <div>
                                {{ $logs->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
