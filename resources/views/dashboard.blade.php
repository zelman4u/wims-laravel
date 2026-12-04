@extends('layouts.app')
@section('title','Dashboard')
@section('content')
<div class="row g-3 mb-4">
    @foreach($stats as $label=>$value)
        <div class="col-sm-6 col-xl-3">
            <div class="card stat shadow-sm"><div class="card-body"><small class="text-muted">{{ $label }}</small><div class="display-6">{{ $value }}</div></div></div>
        </div>
    @endforeach
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">Recent maintenance complaints</div>
    <div class="table-responsive">
        <table data-table-tools class="table mb-0">
            <thead><tr><th>Job Order</th><th>Issue</th><th>Priority</th><th>Status</th><th>Submitted</th></tr></thead>
            <tbody>
                @forelse($recent as $r)
                    @php
                        $status = strtolower((string) $r->status);
                        $statusClass = match($status) {
                            'submitted' => 'badge-status-submitted',
                            'under_review' => 'badge-status-review',
                            'approved' => 'badge-status-approved',
                            'in_progress' => 'badge-status-progress',
                            'completed', 'closed' => 'badge-status-completed',
                            'rejected', 'cancelled' => 'badge-status-cancelled',
                            default => 'badge-status-default',
                        };
                    @endphp
                    <tr>
                        <td>{{ $r->complaint_no }}</td>
                        <td>{{ $r->title }}</td>
                        <td>{{ str($r->priority)->title() }}</td>
                        <td><span class="badge {{ $statusClass }}">{{ $status === 'submitted' ? 'Ongoing' : str($status)->replace('_',' ')->title() }}</span></td>
                        <td>{{ $r->created_at }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No maintenance complaints yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
