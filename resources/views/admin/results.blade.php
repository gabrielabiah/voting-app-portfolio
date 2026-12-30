@extends('layouts.admin')

@section('title', 'Results')

@section('content')
    @include('partials.results-page-header')

    @include('partials.election-results', [
        'results' => $results,
        'feedUrl' => route('admin.results.feed'),
    ])
@endsection
