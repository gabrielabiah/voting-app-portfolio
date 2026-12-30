@extends('layouts.ec')

@section('title', 'Dashboard')

@section('content')
    <h1>EC dashboard</h1>
    <p class="text-muted mb-4">Tokens and participation.</p>
    <div class="stat-grid">
        <div class="results-stat-card">
            <span class="results-stat-card__label">Total Tokens</span>
            <span class="results-stat-card__value">{{ number_format($stats['total_voters']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--turnout">
            <span class="results-stat-card__label">Remaining</span>
            <span class="results-stat-card__value">{{ number_format($stats['total_remaining_tokens']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--verified">
            <span class="results-stat-card__label">Activated</span>
            <span class="results-stat-card__value">{{ number_format($stats['total_activated_tokens']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--votes">
            <span class="results-stat-card__label">Voted</span>
            <span class="results-stat-card__value">{{ number_format($stats['total_voted_tokens']) }}</span>
        </div>
    </div>

    @include('partials.dashboard-metrics', ['metrics' => $metrics])
@endsection
