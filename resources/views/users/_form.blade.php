<form method="post" action="{{$formAction}}">
    @csrf
    @if($formMethod!=='POST') @method($formMethod) @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Account Information</div>
        <div class="card-body"><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Name:</label><input class="form-control" id="name" name="name" value="{{old('name',$account->name??'')}}" required></div>
            <div class="col-md-6"><label class="form-label" for="email">Email:</label><input class="form-control" id="email" type="email" name="email" value="{{old('email',$account->email??'')}}" placeholder="name@example.com" required></div>
            <div class="col-md-6"><label class="form-label" for="password">{{$account?'New Password:':'Password:'}}</label><input class="form-control" id="password" type="password" name="password" minlength="8" @required(!$account)>@if($account)<div class="form-text">Leave blank to keep the current password.</div>@endif</div>
            <div class="col-md-6"><label class="form-label" for="role">Role:</label><select class="form-select" id="role" name="role" required>@foreach(['admin','president','homeowner','maintenance','inventory'] as $role)<option value="{{$role}}" @selected(old('role',$account->role??'admin')===$role)>{{ucfirst($role)}}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="phone">Phone:</label><input class="form-control" id="phone" name="phone" value="{{old('phone',$account->phone??'')}}"></div>
            <div class="col-md-6"><label class="form-label" for="unit_no">Unit #:</label><input class="form-control" id="unit_no" name="unit_no" value="{{old('unit_no',$account->unit_no??'')}}"></div>
            @if(auth()->user()->hasRole('admin'))<div class="col-md-6"><label class="form-label" for="room_id">Assigned Building / Floor / Room:</label><select class="form-select" id="room_id" name="room_id"><option value="">Not assigned</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((string)old('room_id',$account->room_id??'')===(string)$room->id)>{{ $room->building_name }} · Floor {{ $room->floor_number }} · Room {{ $room->room_no }}</option>@endforeach</select></div>@endif
        </div></div>
    </div>
    <div class="d-flex gap-2"><button class="btn btn-success"><x-button-icon name="save" />{{$submitLabel}}</button><a class="btn btn-outline-secondary" href="{{route('users.index')}}"><x-button-icon name="close" />Cancel</a></div>
</form>
