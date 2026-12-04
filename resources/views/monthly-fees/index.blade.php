@extends('layouts.app')
@section('title','Homeowners Fee')
@section('content')
@if(auth()->user()->hasRole('president'))
<div class="alert alert-info">Submitted GCash references awaiting approval appear first. Verify the payment received against the reference and fee amount, then select Approve Payment to mark the fee paid.</div>
@if(!$presidentBuilding)<div class="alert alert-warning">Your President account is not assigned to a building. Ask an administrator to assign your building before creating or viewing building fees.</div>@endif
@elseif(auth()->user()->hasRole('homeowner'))
<div class="alert alert-info">After paying the full fee through GCash, submit its reference number below. Your fee remains unpaid until the President approves the payment.</div>
@endif
@if(auth()->user()->hasRole('admin','president'))
<div class="card shadow-sm mb-4"><div class="card-header bg-white fw-semibold">Create Homeowners Fee</div><div class="card-body">
    <form method="post" action="{{route('monthly-fees.store')}}" class="row g-3">@csrf
        @if(auth()->user()->hasRole('president'))
        <div class="col-md-4"><label class="form-label">Homeowners</label><div class="form-control bg-light">All homeowners in {{ $presidentBuilding?->name ?? 'your building' }}</div><div class="form-text">Only homeowners assigned to this building will owe the amount. Existing entries for this month are preserved.</div></div>
        @else
        <div class="col-md-4"><label class="form-label" for="monthlyFeeHomeowner">Homeowner</label><select class="form-select" id="monthlyFeeHomeowner" name="user_id" required><option value="">Select homeowner</option>@foreach($homeowners as $u)<option value="{{ $u->id }}" @selected((string)old('user_id')===(string)$u->id)>{{ $u->name }} — {{ $u->unit_no }}</option>@endforeach</select></div>
        @endif
        <div class="col-md-2"><label class="form-label">Billing month</label><input class="form-control" type="month" name="billing_month" value="{{old('billing_month',now()->format('Y-m'))}}" required></div>
        <div class="col-md-2"><label class="form-label">Amount</label><input class="form-control" type="number" name="amount" min="0" step="0.01" value="{{old('amount')}}" required></div>
        <div class="col-md-2"><label class="form-label">Due date</label><input class="form-control" type="date" name="due_date" value="{{old('due_date')}}" required></div>
        <div class="col-md-2"><label class="form-label">Notes</label><input class="form-control" name="notes" value="{{old('notes')}}"></div>
        <div><button class="btn btn-success"><x-button-icon name="plus" />Create due</button></div>
    </form>
</div></div>
@endif
<div class="card shadow-sm"><div class="table-responsive"><table data-table-tools class="table align-middle mb-0">
    <thead><tr><th>Month</th><th>Homeowner</th><th>Unit</th><th>Amount</th><th>Due</th><th>Status</th><th>GCash Payment</th><th>Action</th></tr></thead>
    <tbody>@forelse($fees as $f)<tr><td>{{\Illuminate\Support\Carbon::parse($f->billing_month)->format('F Y')}}</td><td>{{$f->homeowner}}</td><td>{{$f->unit_no??'—'}}</td><td>{{number_format($f->amount,2)}}</td><td>{{$f->due_date}}</td><td><span class="badge badge-soft">{{ucfirst($f->status)}}</span></td>
        <td>
            @if($f->gcash_reference)
                <div class="font-monospace">{{ $f->gcash_reference }}</div>
                <div class="small text-muted">Submitted: {{ $f->payment_submitted_at }}</div>
                @if($f->payment_approved_at)
                    <span class="badge badge-status-completed">Approved</span>
                @else
                    <span class="badge badge-status-review">Awaiting President approval</span>
                @endif
            @elseif(auth()->user()->hasRole('homeowner') && in_array($f->status,['unpaid','overdue']))
                <form id="fee-payment-{{ $f->id }}" method="post" action="{{ route('monthly-fees.payment',$f->id) }}">@csrf
                    <!-- <label class="form-label small" for="reference-{{ $f->id }}"></label> -->
                    <input id="reference-{{ $f->id }}" class="form-control form-control-sm mb-2" name="gcash_reference" inputmode="numeric" pattern="[0-9]+" maxlength="64" required>

                </form>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>        @if(auth()->user()->hasRole('admin','president'))<td>@if(!$f->gcash_reference)<form method="post" action="{{route('monthly-fees.update',$f->id)}}" class="d-flex gap-1">@csrf @method('PATCH')<select class="form-select form-select-sm" name="status">@foreach(['unpaid','paid','overdue','waived'] as $s)<option value="{{$s}}" @selected($f->status===$s)>{{ucfirst($s)}}</option>@endforeach</select><button class="btn btn-sm btn-outline-success"><x-button-icon name="save" />Save</button></form>@elseif(auth()->user()->hasRole('president') && !$f->payment_approved_at && in_array($f->status,['unpaid','overdue']))
<form method="post" action="{{ route('monthly-fees.approve',$f->id) }}">@csrf
    <button type="submit" class="btn btn-sm btn-success text-nowrap"><x-button-icon name="check" />Approve Payment</button>
</form>
@else<span class="text-muted">President approval workflow</span>@endif</td>@else<td>@if(!$f->gcash_reference && in_array($f->status,['unpaid','overdue']))<button type="submit" form="fee-payment-{{ $f->id }}" class="btn btn-sm btn-success text-nowrap"><x-button-icon name="send" />Submit Reference</button>@else<span class="text-muted">—</span>@endif</td>@endif
    </tr>@empty<tr><td colspan="8" class="text-center py-4 text-muted">No Homeowners Fee entries found.</td></tr>@endforelse</tbody>
</table></div></div>
@endsection
