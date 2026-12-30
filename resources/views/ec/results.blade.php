@extends('layouts.ec')

@section('title', 'Results')

@section('content')
    @include('partials.results-page-header')

    @include('partials.election-results', [
        'results' => $results,
        'feedUrl' => route('ec.results.feed'),
    ])
@endsection
