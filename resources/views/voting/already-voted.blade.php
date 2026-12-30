@extends('layouts.voter')

@section('title', 'Already voted')

@section('content')
    <div class="alert alert--warning">
        <strong>You already voted for this position.</strong>
        <p class="mb-0 mt-2 text-muted">{{ $positionName }}</p>
    </div>
    <a href="{{ route('vote.portal') }}" class="btn btn--primary mt-4">Continue</a>
@endsection
