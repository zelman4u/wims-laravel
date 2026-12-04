@extends('layouts.app')
@section('title', 'Announcements')
@section('content')
@if(auth()->user()->hasRole('admin','president'))
<div class="card shadow-sm mb-4"><div class="card-header bg-white fw-semibold">Publish Announcement</div><div class="card-body"><form method="post" action="{{ route('announcements.store') }}" class="row g-3">@csrf
    @if(auth()->user()->hasRole('president'))<div class="col-12"><div class="alert alert-info mb-0">This announcement will be visible only to homeowners in <strong>{{ $building?->name ?? 'your assigned building' }}</strong>.</div></div>@else
    <div class="col-md-5"><label class="form-label" for="announcementBuilding">Audience</label><select class="form-select" id="announcementBuilding" name="building_id"><option value="">All buildings</option>@foreach($buildings as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>@endif
    <div class="col-md-7"><label class="form-label" for="announcementTitle">Title</label><input class="form-control" id="announcementTitle" name="title" required></div>
    <div class="col-12"><label class="form-label" for="announcementMessage">Message</label><textarea class="form-control" id="announcementMessage" name="message" rows="4" required></textarea></div><div><button class="btn btn-success"><x-button-icon name="send" />Publish</button></div>
</form></div></div>
@endif
<div class="card shadow-sm"><div class="card-header bg-white fw-semibold">Announcements</div><div class="list-group list-group-flush">@forelse($announcements as $announcement)<article class="list-group-item"><div class="d-flex justify-content-between gap-3"><h2 class="h6 mb-1">{{ $announcement->title }}</h2><small class="text-muted text-nowrap">{{ $announcement->created_at }}</small></div><p class="mb-2" style="white-space:pre-line">{{ $announcement->message }}</p><small class="text-muted">{{ $announcement->building_name ?: 'All buildings' }} · {{ $announcement->author }}</small></article>@empty<div class="list-group-item text-muted">No announcements available.</div>@endforelse</div></div>
@endsection
