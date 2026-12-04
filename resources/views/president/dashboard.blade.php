@extends('layouts.app')
@section('title','President Dashboard')
@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card stat shadow-sm h-100"><div class="card-body"><small class="text-muted">Homeowner Complaints</small><div class="display-6">{{ number_format($complaintCount) }}</div><div class="small text-muted">Latest complaints shown below</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card stat shadow-sm h-100"><div class="card-body"><small class="text-muted">Total Amount Fund Collected</small><div class="h2 mb-0">₱{{ number_format($collected,2) }}</div><div class="small text-muted">Paid Homeowners Fee</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card stat shadow-sm h-100"><div class="card-body"><small class="text-muted">Activity Expenses</small><div class="h2 mb-0 text-danger">₱{{ number_format($activityCosts,2) }}</div><div class="small text-muted">Automatically deducted</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card stat shadow-sm h-100"><div class="card-body"><small class="text-muted">Available Funds</small><div class="h2 mb-0 {{ $availableFunds<0?'text-danger':'text-success' }}">₱{{ number_format($availableFunds,2) }}</div><div class="small text-muted">Collected less activity costs</div></div></div></div>
</div>

<div class="d-flex justify-content-end mb-3">
    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createActivityModal"><x-button-icon name="plus" />Create Activity</button>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center"><span class="fw-semibold">Homeowner Complaints</span><a class="btn btn-sm btn-outline-success" href="{{ route('neighbourhood-complaints.index') }}"><x-button-icon name="view" />View all</a></div>
    <div class="table-responsive"><table data-table-tools class="table align-middle mb-0">
        <thead><tr><th scope="col">#</th><th>Job Order</th><th>Requester</th><th>Location</th><th>Status</th><th>Complaint Photo</th><th>Completion Evidence</th><th>Action</th></tr></thead>
        <tbody>@forelse($complaints as $complaint)
            @php($isCompleted=in_array(strtolower((string)$complaint->status),['completed','resolved'],true))
            <tr>
                <td data-row-number>{{ $loop->iteration }}</td><td><strong>{{ $complaint->complaint_no }}</strong></td><td>{{ $complaint->requester }}</td><td>{{ $complaint->location }}</td>
                <td><span class="badge {{ $isCompleted?'badge-status-completed':'badge-status-submitted' }}">{{ $isCompleted?'Completed':'Ongoing' }}</span></td>
                <td>@if($complaint->evidence_id)<button type="button" class="btn btn-sm btn-outline-success president-evidence-button" data-bs-toggle="modal" data-bs-target="#presidentEvidenceModal" data-image-url="{{ route('evidence.show',$complaint->evidence_id) }}" data-image-title="Photo evidence {{ $complaint->complaint_no }}"><x-button-icon name="photo" />View Attachment</button>@else<span class="text-muted">—</span>@endif</td>
                <td>@if($isCompleted && $complaint->completion_evidence_id)<button type="button" class="btn btn-sm btn-outline-success president-evidence-button" data-bs-toggle="modal" data-bs-target="#presidentEvidenceModal" data-image-url="{{ route('evidence.show',$complaint->completion_evidence_id) }}" data-image-title="Completion evidence {{ $complaint->complaint_no }}"><x-button-icon name="view" />View Attachment</button>@else<button class="btn btn-sm btn-outline-secondary" disabled><x-button-icon name="view" />View Attachment</button>@endif</td>
                <td>@if($isCompleted)<button class="btn btn-sm btn-success" disabled><x-button-icon name="check" />Completed</button>@else<button type="button" class="btn btn-sm btn-success president-complete-button" data-bs-toggle="modal" data-bs-target="#presidentCompleteModal" data-complete-url="{{ route('neighbourhood-complaints.complete',$complaint->id) }}" data-reference="{{ $complaint->complaint_no }}"><x-button-icon name="check" />Complete</button>@endif</td>
            </tr>
        @empty<tr><td colspan="8" class="text-center py-4 text-muted">No homeowner complaints found.</td></tr>@endforelse</tbody>
    </table></div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Homeowners Fee Not Yet Paid</div>
    <div class="table-responsive"><table data-table-tools class="table align-middle mb-0">
        <thead><tr><th scope="col">#</th><th>Homeowner</th><th>Unit</th><th>Billing Month</th><th>Amount</th><th>Due Date</th><th>Status</th></tr></thead>
        <tbody>@forelse($unpaidFees as $fee)<tr><td data-row-number>{{ $loop->iteration }}</td><td>{{ $fee->homeowner }}</td><td>{{ $fee->unit_no?:'—' }}</td><td>{{ \Illuminate\Support\Carbon::parse($fee->billing_month)->format('F Y') }}</td><td>₱{{ number_format($fee->amount,2) }}</td><td>{{ \Illuminate\Support\Carbon::parse($fee->due_date)->format('M d, Y') }}</td><td><span class="badge {{ strtolower((string)$fee->status)==='overdue'?'badge-status-cancelled':'badge-status-review' }}">{{ str($fee->status)->title() }}</span></td></tr>
        @empty<tr><td colspan="7" class="text-center py-4 text-muted">All recorded Homeowners Fee entries are paid or waived.</td></tr>@endforelse</tbody>
    </table></div>
</div>

<div class="card shadow-sm mb-4"><div class="card-header bg-white fw-semibold">Recent Activities</div><div class="table-responsive"><table data-table-tools class="table align-middle mb-0">
        <thead><tr><th scope="col">#</th><th>Date</th><th>Activity</th><th>Description</th><th>Created By</th><th class="text-end">Cost</th></tr></thead>
        <tbody>@forelse($activities as $activity)<tr><td data-row-number>{{ $loop->iteration }}</td><td>{{ \Illuminate\Support\Carbon::parse($activity->activity_date)->format('M d, Y') }}</td><td class="fw-semibold">{{ $activity->title }}</td><td>{{ $activity->description?:'—' }}</td><td>{{ $activity->created_by_name }}</td><td class="text-end text-danger">−₱{{ number_format($activity->cost,2) }}</td></tr>
        @empty<tr><td colspan="6" class="text-center py-4 text-muted">No activities recorded yet.</td></tr>@endforelse</tbody>
    </table></div></div>

<div class="modal fade" id="createActivityModal" tabindex="-1" aria-labelledby="createActivityModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <form method="post" action="{{ route('president.activities.store') }}">@csrf<input type="hidden" name="form_type" value="president_activity">
        <div class="modal-header"><div><h2 class="modal-title fs-5" id="createActivityModalTitle">Create Activity</h2><p class="small text-muted mb-0">The activity cost will be deducted from available funds.</p></div><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-12"><label class="form-label" for="activityTitle">Activity</label><input class="form-control" id="activityTitle" name="title" value="{{ old('title') }}" required></div>
            <div class="col-md-6"><label class="form-label" for="activityDate">Activity Date</label><input class="form-control" id="activityDate" type="date" name="activity_date" value="{{ old('activity_date',now()->toDateString()) }}" required></div>
            <div class="col-md-6"><label class="form-label" for="activityCost">Cost</label><input class="form-control" id="activityCost" type="number" name="cost" min="0.01" max="{{ max(0,$availableFunds) }}" step="0.01" value="{{ old('cost') }}" required><div class="form-text">Available: ₱{{ number_format($availableFunds,2) }}</div></div>
            <div class="col-12"><label class="form-label" for="activityDescription">Description</label><textarea class="form-control" id="activityDescription" name="description" rows="4">{{ old('description') }}</textarea></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><x-button-icon name="close" />Cancel</button><button class="btn btn-success" @disabled($availableFunds<=0)><x-button-icon name="plus" />Create Activity &amp; Deduct Cost</button></div>
    </form>
</div></div></div>
<div class="modal fade" id="presidentEvidenceModal" tabindex="-1" aria-labelledby="presidentEvidenceTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="presidentEvidenceTitle">Photo Evidence</h2><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body text-center"><img id="presidentEvidenceImage" class="img-fluid rounded" alt=""></div></div></div></div>
<div class="modal fade" id="presidentCompleteModal" tabindex="-1" aria-labelledby="presidentCompleteTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="presidentCompleteForm" method="post" enctype="multipart/form-data">@csrf @method('PATCH')<div class="modal-header"><h2 class="modal-title fs-5" id="presidentCompleteTitle">Complete Complaint</h2><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label" for="presidentResolutionNotes">Resolution Notes</label><textarea class="form-control" id="presidentResolutionNotes" name="review_notes" rows="4" maxlength="2000" placeholder="Describe how the complaint was resolved"></textarea></div><div><label class="form-label" for="presidentCompletionEvidence">Photo Evidence</label><input class="form-control" id="presidentCompletionEvidence" type="file" name="evidence" accept="image/jpeg,image/png,image/webp" data-photo-evidence aria-describedby="presidentCompletionEvidenceError" required><div class="form-text">JPG, PNG, or WebP &middot; maximum 5 MB.</div><div class="invalid-feedback" id="presidentCompletionEvidenceError" aria-live="polite"></div></div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><x-button-icon name="close" />Cancel</button><button class="btn btn-success"><x-button-icon name="check" />Mark Completed</button></div></form></div></div></div>

<script>
document.addEventListener('DOMContentLoaded',()=>{
    @if($errors->any() && old('form_type')==='president_activity')
    bootstrap.Modal.getOrCreateInstance(document.getElementById('createActivityModal')).show();
    @endif
    document.querySelectorAll('.president-evidence-button').forEach(button=>button.addEventListener('click',()=>{const image=document.getElementById('presidentEvidenceImage');image.src=button.dataset.imageUrl;image.alt=button.dataset.imageTitle;document.getElementById('presidentEvidenceTitle').textContent=button.dataset.imageTitle;}));
    document.getElementById('presidentEvidenceModal').addEventListener('hidden.bs.modal',()=>document.getElementById('presidentEvidenceImage').removeAttribute('src'));
    document.querySelectorAll('.president-complete-button').forEach(button=>button.addEventListener('click',()=>{document.getElementById('presidentCompleteForm').action=button.dataset.completeUrl;document.getElementById('presidentCompleteTitle').textContent='Complete '+button.dataset.reference;}));
});
</script>
@endsection
