@extends('layouts.app')
@section('title','Job Order Dashboard')
@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Search Job Orders</div>
    <div class="card-body"><form method="get" action="{{ route('jobs.index') }}" class="row g-3 align-items-end">
        <div class="col-sm-6 col-lg-3"><label class="form-label" for="maintenanceJoFrom">JO Date From</label><input class="form-control" id="maintenanceJoFrom" type="date" name="date_from" value="{{ request('date_from') }}"></div>
        <div class="col-sm-6 col-lg-3"><label class="form-label" for="maintenanceJoTo">JO Date To</label><input class="form-control" id="maintenanceJoTo" type="date" name="date_to" value="{{ request('date_to') }}"></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="maintenanceJoStatus">Status</label><select class="form-select" id="maintenanceJoStatus" name="status"><option value="">All statuses</option><option value="job_order" @selected(request('status')==='job_order')>Job Order</option><option value="completed" @selected(request('status')==='completed')>Completed</option></select></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="maintenanceJoLocation">Location</label><input class="form-control" id="maintenanceJoLocation" name="location" value="{{ request('location') }}" placeholder="Search location"></div>
        <div class="col-sm-6 col-lg-2 d-flex gap-2"><button class="btn btn-success flex-grow-1"><x-button-icon name="search" />Search</button><a class="btn btn-outline-secondary" href="{{ route('jobs.index') }}"><x-button-icon name="close" />Clear</a></div>
    </form></div>
</div>

<div class="card shadow-sm" id="maintenance-job-list"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>Job Order</th><th>JO Status</th><th>Location</th><th>Description</th><th>View Attachment</th><th>Maintenance Technician</th><th>View Attachment</th><th>Date Completed</th><th>Action</th></tr></thead>
    <tbody>@forelse($jobs as $job)
    @php
        $jobStatus = strtolower((string) $job->status);
        $jobIsCompleted = in_array($jobStatus, ['completed', 'verified'], true);
    @endphp
    <tr>
        <td>{{ $jobs->firstItem() + $loop->index }}</td>
        <td><strong>{{ $job->job_no }}</strong></td>
        <td><span class="badge badge-soft">{{ str($jobStatus)->replace('_',' ')->title() }}</span></td>
        <td>{{ $job->location }}</td>
        <td>{{ $job->description }}</td>
        <td>
            @if($job->photo_id)<button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#maintenanceImageModal" data-image-url="{{ route('evidence.show',$job->photo_id) }}" data-image-title="Complaint photo {{ $job->job_no }}"><x-button-icon name="photo" />View Attachment</button>
            @else<button type="button" class="btn btn-sm btn-outline-secondary" disabled><x-button-icon name="photo" />View Attachment</button>@endif
        </td>
        <td>@if($job->technician_type){{ str($job->technician_type)->title() }} Technician@elseif($job->assigned_technician && strcasecmp($job->assigned_technician,'Maintenance Technician')!==0){{ $job->assigned_technician }}@else<span class="text-muted">&mdash;</span>@endif</td>
        <td>
            @if($jobIsCompleted && $job->completion_evidence_id)<button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#maintenanceImageModal" data-image-url="{{ route('evidence.show',$job->completion_evidence_id) }}" data-image-title="Completion evidence {{ $job->job_no }}"><x-button-icon name="view" />View Attachment</button>
            @else<button type="button" class="btn btn-sm btn-outline-secondary" disabled><x-button-icon name="view" />View Attachment</button>@endif
        </td>
        <td>{{ $job->completed_at ? \Illuminate\Support\Carbon::parse($job->completed_at)->format('M d, Y') : '—' }}</td>
        <td>
            @if($jobIsCompleted)<button type="button" class="btn btn-sm btn-success" disabled><x-button-icon name="check" />Completed</button>
            @elseif($jobStatus==='cancelled')<button type="button" class="btn btn-sm btn-outline-danger" disabled><x-button-icon name="close" />Cancelled</button>
            @elseif((int)$job->assigned_to===auth()->id())<button type="button" class="btn btn-sm btn-success complete-job-button" data-bs-toggle="modal" data-bs-target="#completeJobModal" data-complete-url="{{ route('jobs.complete',$job->id) }}" data-job-reference="{{ $job->job_no }}"><x-button-icon name="check" />Complete</button>
            @else<button type="button" class="btn btn-sm btn-outline-secondary" disabled><x-button-icon name="check" />Complete</button>@endif
        </td>
    </tr>@empty<tr><td colspan="10" class="text-center py-4 text-muted">No assigned job orders found.</td></tr>@endforelse</tbody>
</table></div>
@if($jobs->hasPages())<div class="card-footer bg-white border-0 px-4 py-3">{{ $jobs->fragment('maintenance-job-list')->onEachSide(1)->links() }}</div>@endif
</div>

<div class="modal fade" id="completeJobModal" tabindex="-1" aria-labelledby="completeJobModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form id="completeJobForm" method="post" enctype="multipart/form-data">@csrf @method('PATCH')
            <div class="modal-header"><h2 class="modal-title fs-5" id="completeJobModalLabel">Complete Job Order</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label" for="jobDateCompleted">Date Completed</label><input class="form-control" id="jobDateCompleted" type="date" name="date_completed" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
                <div class="mb-3"><label class="form-label" for="jobActionTaken">Action Taken</label><textarea class="form-control" id="jobActionTaken" name="action_taken" rows="4" required></textarea></div>
                <div><label class="form-label" for="jobCompletionEvidence">Photo Evidence</label><input class="form-control" id="jobCompletionEvidence" type="file" name="evidence" accept="image/jpeg,image/png,image/webp" data-photo-evidence aria-describedby="jobCompletionEvidenceError" required><div class="form-text">JPG, PNG, or WebP &middot; maximum 5 MB.</div><div class="invalid-feedback" id="jobCompletionEvidenceError" aria-live="polite"></div></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><x-button-icon name="close" />Cancel</button><button class="btn btn-success"><x-button-icon name="check" />Complete Job Order</button></div>
        </form>
    </div></div>
</div>

<div class="modal fade" id="maintenanceImageModal" tabindex="-1" aria-labelledby="maintenanceImageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="maintenanceImageModalLabel">Photo</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body text-center"><img id="maintenanceImageModalImage" class="img-fluid rounded" alt=""></div>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded',()=>{
    const completeModal=document.getElementById('completeJobModal');
    completeModal.addEventListener('show.bs.modal',event=>{
        const button=event.relatedTarget;
        document.getElementById('completeJobForm').action=button.dataset.completeUrl;
        document.getElementById('completeJobModalLabel').textContent='Complete '+button.dataset.jobReference;
    });

    const imageModal=document.getElementById('maintenanceImageModal');
    const image=document.getElementById('maintenanceImageModalImage');
    const title=document.getElementById('maintenanceImageModalLabel');
    imageModal.addEventListener('show.bs.modal',event=>{
        const button=event.relatedTarget;
        image.src=button.dataset.imageUrl;
        image.alt=button.dataset.imageTitle;
        title.textContent=button.dataset.imageTitle;
    });
    imageModal.addEventListener('hidden.bs.modal',()=>{image.removeAttribute('src');});
});
</script>
@endsection
