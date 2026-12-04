@extends('layouts.app')
@section('title','User Management')
@section('content')
<div class="d-flex justify-content-end mb-3">
    <a class="btn btn-success" href="{{route('users.create')}}"><x-button-icon name="plus" />Add New Account</a>
</div>
<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">List of Users</div>
    <div class="table-responsive">
        <table data-table-tools class="table table-bordered table-hover align-middle mb-0 user-list-table">
            <thead><tr>
                <th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Phone</th><th>Assigned Building</th><th>Action</th>
            </tr></thead>
            <tbody>@forelse($users as $u)<tr>
                <td>{{$loop->iteration}}</td>
                <td class="fw-semibold">{{$u->name}}</td>
                <td>{{$u->email}}</td>
                <td>{{ucfirst($u->role)}}</td>
                <td>{{$u->phone ?: '—'}}</td>
                <td>{{$u->assigned_building ?: '—'}}</td>
                <td><a class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1" href="{{route('users.edit',$u)}}" aria-label="Edit {{$u->name}}"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg><span>Edit</span></a></td>
            </tr>@empty<tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr>@endforelse</tbody>
        </table>
    </div>
</div>
@endsection
