@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <h1>Dashboard</h1>
    <p class="text-muted mb-4">Overview of the election.</p>
    <div class="stat-grid">
        <div class="results-stat-card">
            <span class="results-stat-card__label">Total Tokens</span>
            <span class="results-stat-card__value">{{ number_format($stats['total_voters']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--verified">
            <span class="results-stat-card__label">Verified Tokens</span>
            <span class="results-stat-card__value">{{ number_format($stats['tokens_verified']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--votes">
            <span class="results-stat-card__label">Votes Cast</span>
            <span class="results-stat-card__value">{{ number_format($stats['total_votes']) }}</span>
        </div>
        <div class="results-stat-card">
            <span class="results-stat-card__label">Candidates</span>
            <span class="results-stat-card__value">{{ number_format($stats['total_candidates']) }}</span>
        </div>
    </div>

    @include('partials.dashboard-metrics', [
        'metrics' => $metrics,
        'showPositionChart' => true,
    ])
@endsection
