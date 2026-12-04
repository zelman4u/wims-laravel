@extends('layouts.app')
@section('title','Maintenance Complaints')
@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Submit a complaint</div>
    <div class="card-body"><form method="post" action="{{ route('complaints.store') }}" enctype="multipart/form-data" class="row g-3">@csrf
        <div class="col-md-6"><label class="form-label" for="location">Location</label><input class="form-control" id="location" name="location" value="{{ old('location') }}" required></div>
        <div class="col-md-6"><label class="form-label" for="complaintEvidence">Photo evidence</label><input class="form-control" id="complaintEvidence" type="file" name="evidence" accept="image/jpeg,image/png,image/webp" data-photo-evidence aria-describedby="complaintEvidenceError"><div class="form-text">JPG, PNG, or WebP &middot; maximum 5 MB.</div><div class="invalid-feedback" id="complaintEvidenceError" aria-live="polite"></div></div>
        <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3" required>{{ old('description') }}</textarea></div>
        <div><button class="btn btn-success"><x-button-icon name="send" />Submit complaint</button></div>
    </form></div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Search Maintenance Complaints</div>
    <div class="card-body"><form method="get" action="{{ route('complaints.index') }}" class="row g-3 align-items-end">
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="complaintDateFrom">Submitted From</label><input class="form-control" id="complaintDateFrom" type="date" name="date_from" value="{{ request('date_from') }}"></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="complaintDateTo">Submitted To</label><input class="form-control" id="complaintDateTo" type="date" name="date_to" value="{{ request('date_to') }}"></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="complaintLocationFilter">Location</label><input class="form-control" id="complaintLocationFilter" name="location" value="{{ request('location') }}" placeholder="Search location"></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="complaintRequesterFilter">Requester</label><select class="form-select" id="complaintRequesterFilter" name="requester_id"><option value="">All requesters</option>@foreach($requesters as $requester)<option value="{{ $requester->id }}" @selected((string)request('requester_id')===(string)$requester->id)>{{ $requester->name }}</option>@endforeach</select></div>
        <div class="col-sm-6 col-xl-2"><label class="form-label" for="complaintStatusFilter">Status</label><select class="form-select" id="complaintStatusFilter" name="status"><option value="">All statuses</option><option value="submitted" @selected(request('status')==='submitted')>Ongoing</option><option value="job_order" @selected(request('status')==='job_order')>Job Order</option><option value="completed" @selected(request('status')==='completed')>Completed</option></select></div>
        <div class="col-sm-6 col-xl-2 d-flex gap-2"><button class="btn btn-success flex-grow-1"><x-button-icon name="search" />Search</button><a class="btn btn-outline-secondary" href="{{ route('complaints.index') }}"><x-button-icon name="close" />Clear</a></div>
    </form></div>
</div>

<div class="card shadow-sm" id="complaints-list"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>Reference</th><th>Requester</th><th>Location</th><th>Description</th><th>Photo</th><th>Status</th><th>View Attachment</th></tr></thead>
    <tbody>@forelse($complaints as $c)
    @php($jobIsCompleted = in_array(strtolower((string) $c->job_status), ['completed', 'verified'], true))
    @php($reference = $c->job_id && ! $jobIsCompleted ? preg_replace('/^MC-/i', 'JO-', $c->complaint_no) : $c->complaint_no)
    <tr>
        <td>{{ $complaints->firstItem() + $loop->index }}</td>
        <td><strong>{{ $reference }}</strong></td>
        <td>{{ $c->requester }}</td>
        <td>{{ $c->location }}</td>
        <td>{{ $c->description }}</td>
        <td>@if($c->photo_id)<button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#evidenceModal" data-image-url="{{ route('evidence.show',$c->photo_id) }}" data-image-title="Complaint photo {{ $c->complaint_no }}"><x-button-icon name="photo" />View Attachment</button>@else<span class="text-muted">&mdash;</span>@endif</td>
        <td>
            <span class="badge {{ $c->job_id ? 'badge-soft' : 'badge-submitted' }}">{{ $jobIsCompleted ? 'Completed' : ($c->job_id ? 'Job Order' : 'Ongoing') }}</span>
        </td>
        <td>
            @if($jobIsCompleted && $c->completion_evidence_id)
                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#evidenceModal" data-image-url="{{ route('evidence.show',$c->completion_evidence_id) }}" data-image-title="Completion evidence {{ $c->complaint_no }}"><x-button-icon name="view" />View Attachment</button>
            @else
                <button type="button" class="btn btn-sm btn-outline-secondary" disabled><x-button-icon name="view" />View Attachment</button>
            @endif
        </td>
    </tr>@empty<tr><td colspan="8" class="text-center py-4 text-muted">No complaints found.</td></tr>@endforelse</tbody>
</table></div>
@if($complaints->hasPages())<div class="card-footer bg-white border-0 px-4 py-3">{{ $complaints->fragment('complaints-list')->onEachSide(1)->links() }}</div>@endif
</div>

<div class="modal fade" id="evidenceModal" tabindex="-1" aria-labelledby="evidenceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h2 class="modal-title fs-5" id="evidenceModalLabel">Photo</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body text-center"><img id="evidenceModalImage" class="img-fluid rounded" alt=""></div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const modal=document.getElementById('evidenceModal');
    const image=document.getElementById('evidenceModalImage');
    const title=document.getElementById('evidenceModalLabel');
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
