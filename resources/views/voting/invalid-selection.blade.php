@extends('layouts.voter')

@section('title', 'Invalid selection')

@section('content')
    <div class="alert alert--danger">
        <strong>Invalid selection for this position.</strong>
    </div>
    <a href="{{ route('vote.portal') }}" class="btn btn--outline mt-4">Back</a>
@endsection
