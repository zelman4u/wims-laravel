@extends('layouts.app')
@section('title','Job Orders')
@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Search Job Orders</div>
    <div class="card-body"><form method="get" action="{{ route('jobs.index') }}" class="row g-3 align-items-end">
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="jobDateFrom">Date From</label><input class="form-control" id="jobDateFrom" type="date" name="date_from" value="{{ request('date_from') }}"></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="jobDateTo">Date To</label><input class="form-control" id="jobDateTo" type="date" name="date_to" value="{{ request('date_to') }}"></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="jobStatusFilter">Status</label><select class="form-select" id="jobStatusFilter" name="status"><option value="">All statuses</option><option value="job_order" @selected(request('status')==='job_order')>Job Order</option><option value="completed" @selected(request('status')==='completed')>Completed</option></select></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="jobRequesterFilter">Requester</label><select class="form-select" id="jobRequesterFilter" name="requester_id"><option value="">All requesters</option>@foreach($requesters as $requester)<option value="{{ $requester->id }}" @selected((string)request('requester_id')===(string)$requester->id)>{{ $requester->name }}</option>@endforeach</select></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="jobLocationFilter">Location</label><input class="form-control" id="jobLocationFilter" name="location" value="{{ request('location') }}" placeholder="Search location"></div>
        <div class="col-sm-6 col-xl-2 d-flex gap-2"><button class="btn btn-success flex-grow-1"><x-button-icon name="search" />Search</button><a class="btn btn-outline-secondary" href="{{ route('jobs.index') }}"><x-button-icon name="close" />Clear</a></div>
    </form></div>
</div>
<div class="card shadow-sm" id="job-orders-list"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>Job Order #</th><th>Requester</th><th>Location</th><th>Description</th><th>Photo</th><th>Action</th><th>Job Order</th><th>JO Status</th><th>Maintenance Technician</th><th>View Attachment</th></tr></thead>
    <tbody>@forelse($complaints as $c)<tr>
        <td>{{ $complaints->firstItem() + $loop->index }}</td>
        <td><strong>{{ $c->complaint_no }}</strong></td>
        <td>{{ $c->requester }}</td>
        <td>{{ $c->location }}</td>
        <td>{{ $c->description }}</td>
        <td>
            @if($c->photo_id)
                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#jobImageModal" data-image-url="{{ route('evidence.show',$c->photo_id) }}" data-image-title="Complaint photo {{ $c->complaint_no }}"><x-button-icon name="photo" />View Attachment</button>
            @else
                <button type="button" class="btn btn-sm btn-outline-secondary" disabled><x-button-icon name="photo" />View Attachment</button>
            @endif
        </td>
        <td>
            @if(auth()->user()->hasRole('admin','president') && !$c->job_id)
                <button type="button" class="btn btn-sm btn-success create-job-button" data-bs-toggle="modal" data-bs-target="#createJobModal" data-complaint-id="{{ $c->id }}" data-complaint-reference="{{ $c->complaint_no }}" data-complaint-location="{{ $c->location }}"><x-button-icon name="plus" />Create Job Order</button>
            @else
                <button type="button" class="btn btn-sm btn-outline-secondary" disabled><x-button-icon name="plus" />Create Job Order</button>
            @endif
        </td>
        <td>
            @if($c->job_id)
                <button type="button" class="btn btn-sm btn-link px-0 text-decoration-none update-job-button" data-bs-toggle="modal" data-bs-target="#updateJobModal" data-update-url="{{ route('jobs.update',$c->job_id) }}" data-job-reference="{{ $c->job_no }}" data-job-status="{{ $c->job_status }}"><x-button-icon name="edit" />{{ $c->job_no }}</button>
            @else
                <span class="text-muted">&mdash;</span>
            @endif
        </td>
        <td>@if($c->job_status)<span class="badge badge-soft">{{ str($c->job_status)->replace('_',' ')->title() }}</span>@else<span class="text-muted">&mdash;</span>@endif</td>
        <td>
            @if($c->technician_type)
                {{ str($c->technician_type)->title() }} Technician
            @elseif($c->assigned_technician && strcasecmp($c->assigned_technician,'Maintenance Technician')!==0)
                {{ $c->assigned_technician }}
            @else
                <span class="text-muted">&mdash;</span>
            @endif
        </td>
        <td>
            @if($c->status==='completed' && in_array($c->job_status,['completed','verified'],true) && $c->completion_evidence_id)
                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#jobImageModal" data-image-url="{{ route('evidence.show',$c->completion_evidence_id) }}" data-image-title="Completion evidence {{ $c->job_no }}"><x-button-icon name="view" />View Attachment</button>
            @else
                <button type="button" class="btn btn-sm btn-outline-secondary" disabled><x-button-icon name="view" />View Attachment</button>
            @endif
        </td>
    </tr>@empty<tr><td colspan="11" class="text-center py-4 text-muted">No maintenance complaints found.</td></tr>@endforelse</tbody>
</table></div>
@if($complaints->hasPages())<div class="card-footer bg-white border-0 px-4 py-3">{{ $complaints->fragment('job-orders-list')->onEachSide(1)->links() }}</div>@endif
</div>

@if(auth()->user()->hasRole('admin','president'))
<div class="modal fade" id="createJobModal" tabindex="-1" aria-labelledby="createJobModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="post" action="{{ route('jobs.store') }}">@csrf
            <div class="modal-header"><h2 class="modal-title fs-5" id="createJobModalLabel">Create Job Order</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <input type="hidden" id="jobComplaintId" name="complaint_id">
                <div class="alert alert-light border"><strong id="jobComplaintReference"></strong><br><span id="jobComplaintLocation" class="text-muted"></span></div>
                <div class="mb-3"><label class="form-label" for="jobInstructions">Instructions</label><textarea class="form-control" id="jobInstructions" name="instructions" rows="3" required></textarea></div>
                <div class="mb-3"><label class="form-label" for="jobTechnicianType">Technician</label><select class="form-select" id="jobTechnicianType" name="technician_type" required><option value="">Select technician</option><option value="aircon">Aircon Technician</option><option value="plumbing">Plumbing Technician</option><option value="electrical">Electrical Technician</option></select></div>
                <div><label class="form-label" for="jobScheduledDate">Target Date / Schedule</label><input class="form-control" id="jobScheduledDate" type="date" name="scheduled_date" min="{{ now()->toDateString() }}" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><x-button-icon name="close" />Cancel</button><button class="btn btn-success"><x-button-icon name="plus" />Create Job Order</button></div>
        </form>
    </div></div>
</div>
@endif

<div class="modal fade" id="updateJobModal" tabindex="-1" aria-labelledby="updateJobModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form id="updateJobForm" method="post" enctype="multipart/form-data">@csrf @method('PATCH')
            <div class="modal-header"><h2 class="modal-title fs-5" id="updateJobModalLabel">Update Job Order</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label" for="updateJobStatus">Status</label><select class="form-select" id="updateJobStatus" name="status" required>@foreach(['accepted','in_progress','on_hold','completed'] as $status)<option value="{{ $status }}">{{ str($status)->replace('_',' ')->title() }}</option>@endforeach @if(auth()->user()->hasRole('admin','president'))<option value="verified">Verified</option><option value="cancelled">Cancelled</option>@endif</select></div>
                <div class="mb-3"><label class="form-label" for="updateJobNotes">Completion Notes</label><textarea class="form-control" id="updateJobNotes" name="completion_notes" rows="3"></textarea></div>
                <div><label class="form-label" for="updateJobEvidence">Completion Photo</label><input class="form-control" id="updateJobEvidence" type="file" name="evidence" accept="image/jpeg,image/png,image/webp" data-photo-evidence aria-describedby="updateJobEvidenceError"><div class="form-text">Required when marking the job Completed. Maximum 5 MB.</div><div class="invalid-feedback" id="updateJobEvidenceError" aria-live="polite"></div></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><x-button-icon name="close" />Cancel</button><button class="btn btn-success"><x-button-icon name="save" />Save Update</button></div>
        </form>
    </div></div>
</div>

<div class="modal fade" id="jobImageModal" tabindex="-1" aria-labelledby="jobImageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="jobImageModalLabel">Photo</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body text-center"><img id="jobImageModalImage" class="img-fluid rounded" alt=""></div>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded',()=>{
    const createModal=document.getElementById('createJobModal');
    if(createModal)createModal.addEventListener('show.bs.modal',event=>{
        const button=event.relatedTarget;
        document.getElementById('jobComplaintId').value=button.dataset.complaintId;
        document.getElementById('jobComplaintReference').textContent=button.dataset.complaintReference;
        document.getElementById('jobComplaintLocation').textContent=button.dataset.complaintLocation;
    });

    const updateModal=document.getElementById('updateJobModal');
    const updateForm=document.getElementById('updateJobForm');
    const updateStatus=document.getElementById('updateJobStatus');
    const updateEvidence=document.getElementById('updateJobEvidence');
    const syncEvidence=()=>{updateEvidence.required=updateStatus.value==='completed';};
    updateModal.addEventListener('show.bs.modal',event=>{
        const button=event.relatedTarget;
        updateForm.action=button.dataset.updateUrl;
        updateStatus.value=button.dataset.jobStatus;
        document.getElementById('updateJobModalLabel').textContent='Update '+button.dataset.jobReference;
        syncEvidence();
    });
    updateStatus.addEventListener('change',syncEvidence);

    const imageModal=document.getElementById('jobImageModal');
    const image=document.getElementById('jobImageModalImage');
    const imageTitle=document.getElementById('jobImageModalLabel');
    imageModal.addEventListener('show.bs.modal',event=>{
        const button=event.relatedTarget;
        image.src=button.dataset.imageUrl;
        image.alt=button.dataset.imageTitle;
        imageTitle.textContent=button.dataset.imageTitle;
    });
    imageModal.addEventListener('hidden.bs.modal',()=>{image.removeAttribute('src');});
});
</script>
@endsection
