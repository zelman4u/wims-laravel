@extends('layouts.app')
@section('title','Edit Account')
@section('content')
@include('users._form',['formAction'=>route('users.update',$account),'formMethod'=>'PATCH','submitLabel'=>'Save Changes'])
@endsection
