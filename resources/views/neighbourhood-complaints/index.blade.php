@extends('layouts.app')
@section('title','Homeowner Complaints')
@section('content')
@unless(auth()->user()->hasRole('president'))
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Submit a homeowner complaint</div>
    <div class="card-body"><form method="post" action="{{ route('neighbourhood-complaints.store') }}" enctype="multipart/form-data" class="row g-3">@csrf
        <div class="col-md-6"><label class="form-label" for="neighbourLocation">Location</label><input class="form-control" id="neighbourLocation" name="location" value="{{ old('location') }}" required></div>
        <div class="col-md-6"><label class="form-label" for="neighbourEvidence">Photo evidence</label><input class="form-control" id="neighbourEvidence" type="file" name="evidence" accept="image/jpeg,image/png,image/webp" data-photo-evidence aria-describedby="neighbourEvidenceError"><div class="form-text">JPG, PNG, or WebP &middot; maximum 5 MB.</div><div class="invalid-feedback" id="neighbourEvidenceError" aria-live="polite"></div></div>
        <div class="col-12"><label class="form-label" for="neighbourDescription">Description</label><textarea class="form-control" id="neighbourDescription" name="description" rows="3" required>{{ old('description') }}</textarea></div>
        <div><button class="btn btn-success"><x-button-icon name="send" />Submit complaint</button></div>
    </form></div>
</div>
@endunless

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Search Homeowner Complaints</div>
    <div class="card-body"><form method="get" action="{{ route('neighbourhood-complaints.index') }}" class="row g-3 align-items-end">
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="neighbourDateFrom">Submitted From</label><input class="form-control" id="neighbourDateFrom" type="date" name="date_from" value="{{ request('date_from') }}"></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="neighbourDateTo">Submitted To</label><input class="form-control" id="neighbourDateTo" type="date" name="date_to" value="{{ request('date_to') }}"></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="neighbourLocationFilter">Location</label><input class="form-control" id="neighbourLocationFilter" name="location" value="{{ request('location') }}" placeholder="Search location"></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="neighbourRequesterFilter">Requester</label><select class="form-select" id="neighbourRequesterFilter" name="requester_id"><option value="">All requesters</option>@foreach($requesters as $requester)<option value="{{ $requester->id }}" @selected((string)request('requester_id')===(string)$requester->id)>{{ $requester->name }}</option>@endforeach</select></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="neighbourStatusFilter">Status</label><select class="form-select" id="neighbourStatusFilter" name="status"><option value="">All statuses</option><option value="submitted" @selected(request('status')==='submitted')>Ongoing</option><option value="completed" @selected(request('status')==='completed')>Completed</option></select></div>
        <div class="col-sm-6 col-xl-2 d-flex gap-2"><button class="btn btn-success flex-grow-1"><x-button-icon name="search" />Search</button><a class="btn btn-outline-secondary" href="{{ route('neighbourhood-complaints.index') }}"><x-button-icon name="close" />Clear</a></div>
    </form></div>
</div>

<div class="card shadow-sm" id="neighbourhood-complaints-list"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>Reference</th><th>Requester</th><th>Location</th><th>Details</th><th>Complaint Photo</th><th>Completion Evidence</th><th>Status</th>@if(auth()->user()->hasRole('president'))<th>Action</th>@endif</tr></thead>
    <tbody>@forelse($complaints as $c)
    @php($isCompleted=in_array(strtolower((string)$c->status),['completed','resolved'],true))
    <tr>
        <td>{{ $complaints->firstItem() + $loop->index }}</td>
        <td><strong>{{ $c->complaint_no }}</strong></td>
        <td>{{ $c->requester }}</td>
        <td>{{ $c->location }}</td>
        <td><button type="button" class="btn btn-sm btn-outline-secondary neighbour-details-button" data-bs-toggle="modal" data-bs-target="#neighbourDetailsModal" data-reference="{{ $c->complaint_no }}" data-requester="{{ $c->requester }}" data-location="{{ $c->location }}" data-description="{{ $c->description }}" data-status="{{ $isCompleted?'Completed':'Ongoing' }}" data-notes="{{ $c->review_notes }}"><x-button-icon name="save" />Details</button></td>
        <td>@if($c->evidence_id)<button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#neighbourEvidenceModal" data-image-url="{{ route('evidence.show',$c->evidence_id) }}" data-image-title="Photo evidence {{ $c->complaint_no }}"><x-button-icon name="photo" />View Attachment</button>@else<span class="text-muted">&mdash;</span>@endif</td>
        <td>@if($isCompleted && $c->completion_evidence_id)<button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#neighbourEvidenceModal" data-image-url="{{ route('evidence.show',$c->completion_evidence_id) }}" data-image-title="Completion evidence {{ $c->complaint_no }}"><x-button-icon name="view" />View Attachment</button>@else<button class="btn btn-sm btn-outline-secondary" disabled><x-button-icon name="view" />View Attachment</button>@endif</td>
        <td><span class="badge {{ $isCompleted?'badge-status-completed':'badge-status-submitted' }}">{{ $isCompleted?'Completed':'Ongoing' }}</span></td>
        @if(auth()->user()->hasRole('president'))<td>@if($isCompleted)<button class="btn btn-sm btn-success" disabled><x-button-icon name="check" />Completed</button>@else<button type="button" class="btn btn-sm btn-success neighbour-complete-button" data-bs-toggle="modal" data-bs-target="#neighbourCompleteModal" data-complete-url="{{ route('neighbourhood-complaints.complete',$c->id) }}" data-reference="{{ $c->complaint_no }}"><x-button-icon name="check" />Complete</button>@endif</td>@endif
    </tr>@empty<tr><td colspan="{{ auth()->user()->hasRole('president')?9:8 }}" class="text-center py-4 text-muted">No homeowner complaints found.</td></tr>@endforelse</tbody>
</table></div>
@if($complaints->hasPages())<div class="card-footer bg-white border-0 px-4 py-3">{{ $complaints->fragment('neighbourhood-complaints-list')->onEachSide(1)->links() }}</div>@endif
</div>

<div class="modal fade" id="neighbourDetailsModal" tabindex="-1" aria-labelledby="neighbourDetailsModalLabel" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="neighbourDetailsModalLabel">Complaint Details</h2><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><dl class="row mb-0"><dt class="col-sm-4">Requester</dt><dd class="col-sm-8" id="neighbourDetailRequester"></dd><dt class="col-sm-4">Location</dt><dd class="col-sm-8" id="neighbourDetailLocation"></dd><dt class="col-sm-4">Status</dt><dd class="col-sm-8" id="neighbourDetailStatus"></dd><dt class="col-sm-4">Description</dt><dd class="col-sm-8" id="neighbourDetailDescription"></dd><dt class="col-sm-4">Resolution Notes</dt><dd class="col-sm-8" id="neighbourDetailNotes"></dd></dl></div></div></div></div>
@if(auth()->user()->hasRole('president'))
<div class="modal fade" id="neighbourCompleteModal" tabindex="-1" aria-labelledby="neighbourCompleteModalLabel" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="neighbourCompleteForm" method="post" enctype="multipart/form-data">@csrf @method('PATCH')<div class="modal-header"><h2 class="modal-title fs-5" id="neighbourCompleteModalLabel">Complete Complaint</h2><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label" for="neighbourResolutionNotes">Resolution Notes</label><textarea class="form-control" id="neighbourResolutionNotes" name="review_notes" rows="4" maxlength="2000" placeholder="Describe how the complaint was resolved"></textarea></div><div><label class="form-label" for="neighbourCompletionEvidence">Photo Evidence</label><input class="form-control" id="neighbourCompletionEvidence" type="file" name="evidence" accept="image/jpeg,image/png,image/webp" data-photo-evidence aria-describedby="neighbourCompletionEvidenceError" required><div class="form-text">JPG, PNG, or WebP &middot; maximum 5 MB.</div><div class="invalid-feedback" id="neighbourCompletionEvidenceError" aria-live="polite"></div></div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><x-button-icon name="close" />Cancel</button><button class="btn btn-success"><x-button-icon name="check" />Mark Completed</button></div></form></div></div></div>
@endif
<div class="modal fade" id="neighbourEvidenceModal" tabindex="-1" aria-labelledby="neighbourEvidenceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h2 class="modal-title fs-5" id="neighbourEvidenceModalLabel">Photo</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body text-center"><img id="neighbourEvidenceModalImage" class="img-fluid rounded" alt=""></div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    document.querySelectorAll('.neighbour-details-button').forEach(button=>button.addEventListener('click',()=>{
        document.getElementById('neighbourDetailsModalLabel').textContent='Complaint '+button.dataset.reference;
        document.getElementById('neighbourDetailRequester').textContent=button.dataset.requester;
        document.getElementById('neighbourDetailLocation').textContent=button.dataset.location;
        document.getElementById('neighbourDetailStatus').textContent=button.dataset.status;
        document.getElementById('neighbourDetailDescription').textContent=button.dataset.description;
        document.getElementById('neighbourDetailNotes').textContent=button.dataset.notes||'—';
    }));
    document.querySelectorAll('.neighbour-complete-button').forEach(button=>button.addEventListener('click',()=>{
        document.getElementById('neighbourCompleteForm').action=button.dataset.completeUrl;
        document.getElementById('neighbourCompleteModalLabel').textContent='Complete '+button.dataset.reference;
    }));
    const modal=document.getElementById('neighbourEvidenceModal');
    const image=document.getElementById('neighbourEvidenceModalImage');
    const title=document.getElementById('neighbourEvidenceModalLabel');
    modal.addEventListener('show.bs.modal',event=>{
        const button=event.relatedTarget;
        image.src=button.dataset.imageUrl;
        image.alt=button.dataset.imageTitle;
        title.textContent=button.dataset.imageTitle;
    });
    modal.addEventListener('hidden.bs.modal',()=>{image.removeAttribute('src');});
});
</script>
@endsection
