@extends('layouts.app')
@section('title','Add New Account')
@section('content')
@include('users._form',['account'=>null,'formAction'=>route('users.store'),'formMethod'=>'POST','submitLabel'=>'Create Account'])
@endsection
