@extends('layouts.app')

@section('title', 'Change Password')

@section('content')
<div class="row">
    <div class="col-lg-7 col-xl-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <p class="text-muted mb-4">Enter your current password, then choose a new password with at least eight characters.</p>
                <form method="post" action="{{ route('password.change.update') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Current password</label>
                        <input class="form-control" id="current_password" type="password" name="current_password" autocomplete="current-password" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">New password</label>
                        <input class="form-control" id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password_confirmation">Confirm new password</label>
                        <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
                    </div>
                    <button class="btn btn-success" type="submit"><x-button-icon name="check" />Update password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
