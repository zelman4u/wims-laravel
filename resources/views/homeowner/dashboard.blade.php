@extends('layouts.app')
@section('title','Homeowner Dashboard')
@section('content')
<div class="row g-3 mb-4">
    @foreach([
        ['Total Available Funds', $availableFunds, 'Community collections less activity expenses', $availableFunds < 0 ? 'text-danger' : 'text-success'],
        ['Activity Expenses', $activityCosts, 'Total community activity costs', 'text-danger'],
        ['Total Amount Fund Collected', $collected, 'All paid Homeowners Fee', 'text-success'],
        ['Pending Homeowner Fee', $pendingFees, 'Your unpaid and overdue Homeowners Fee', 'text-warning'],
    ] as [$label, $amount, $description, $color])
        <div class="col-sm-6 col-xl-3"><div class="card stat shadow-sm h-100"><div class="card-body">
            <small class="text-muted">{{ $label }}</small>
            <div class="h2 mb-1 {{ $color }}">₱{{ number_format($amount,2) }}</div>
            <div class="small text-muted">{{ $description }}</div>
        </div></div></div>
    @endforeach
</div>

@foreach([
    ['My Submitted Complaints', $submittedComplaints, false, 'No submitted homeowner complaints yet.'],
    ['My Maintenance Complaints', $maintenanceComplaints, true, 'No maintenance complaints yet.'],
] as [$heading, $records, $maintenance, $emptyMessage])
@php
    $searchName = $maintenance ? 'maintenance_search' : 'submitted_search';
    $searchValue = $maintenance ? $maintenanceSearch : $submittedSearch;
    $otherSearchName = $maintenance ? 'submitted_search' : 'maintenance_search';
    $otherSearchValue = $maintenance ? $submittedSearch : $maintenanceSearch;
    $otherPageName = $maintenance ? 'submitted_page' : 'maintenance_page';
@endphp
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">{{ $heading }}</span>
        <span class="small text-muted">{{ number_format($records->total()) }} total</span>
    </div>
    <form method="get" action="{{ route('dashboard') }}" class="card-body border-bottom">
        <input type="hidden" name="{{ $otherSearchName }}" value="{{ $otherSearchValue }}">
        <input type="hidden" name="{{ $otherPageName }}" value="{{ max(1,(int)request($otherPageName,1)) }}">
        <label for="{{ $searchName }}" class="form-label">Search {{ $heading }}</label>
        <div class="d-flex flex-wrap gap-2">
            <input type="search" id="{{ $searchName }}" name="{{ $searchName }}" value="{{ $searchValue }}" maxlength="255" class="form-control flex-grow-1 w-auto" placeholder="Reference, issue, or location">
            <button class="btn btn-success" type="submit"><x-button-icon name="search" />Search</button>
            <a class="btn btn-outline-secondary" href="{{ route('dashboard', [$otherSearchName => $otherSearchValue, $otherPageName => max(1,(int)request($otherPageName,1))]) }}"><x-button-icon name="close" />Clear</a>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th scope="col">#</th><th>Job Order</th><th>Issue</th><th>Location</th>@if($maintenance)<th>Priority</th>@endif<th>Status</th><th>Submitted</th></tr></thead>
            <tbody>
            @forelse($records as $record)
                @php
                    $status = strtolower((string) $record->status);
                    if ($maintenance && $record->job_status) {
                        $status = in_array($record->job_status, ['completed','verified']) ? 'completed' : $record->job_status;
                    }
                    $statusClass = match($status) {
                        'submitted' => 'badge-status-submitted',
                        'under_review' => 'badge-status-review',
                        'approved' => 'badge-status-approved',
                        'assigned', 'accepted', 'in_progress', 'on_hold' => 'badge-status-progress',
                        'completed', 'closed' => 'badge-status-completed',
                        'rejected', 'cancelled' => 'badge-status-cancelled',
                        default => 'badge-status-default',
                    };
                @endphp
                <tr>
                    <td>{{ $records->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">{{ $record->complaint_no }}</td>
                    <td>{{ $record->title }}</td><td>{{ $record->location }}</td>
                    @if($maintenance)<td>{{ str($record->priority)->title() }}</td>@endif
                    <td><span class="badge {{ $statusClass }}">{{ $status === 'submitted' ? 'Ongoing' : str($status)->replace('_',' ')->title() }}</span></td>
                    <td class="text-nowrap">{{ $record->created_at }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $maintenance ? 7 : 6 }}" class="text-center text-muted py-4">{{ $searchValue !== '' ? 'No complaints match your search.' : $emptyMessage }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">
        <div class="small text-muted mb-2">Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }} · 10 rows per page</div>
        @if($records->hasPages()){{ $records->links() }}@endif
    </div>
</div>
@endforeach
@endsection
