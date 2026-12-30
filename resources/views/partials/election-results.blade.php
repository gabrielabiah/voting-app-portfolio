@php
    $stats = $results['stats'];
    $positions = $results['positions'];
    $recentVotes = $results['recentVotes'];
@endphp

<div
    id="election-results"
    class="results-dashboard"
    data-live-results-feed="{{ $feedUrl }}"
    data-live-results-interval="3000"
>
    <aside class="results-dashboard__stats no-print">
        <div class="results-stat-card">
            <span class="results-stat-card__label">Total Voters</span>
            <span class="results-stat-card__value" id="stat-total-voters">{{ number_format($stats['total_voters']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--verified">
            <span class="results-stat-card__label">Verified Voters</span>
            <span class="results-stat-card__value" id="stat-verified-voters">{{ number_format($stats['verified_voters']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--votes">
            <span class="results-stat-card__label">Voters Who Voted</span>
            <span class="results-stat-card__value" id="stat-votes-cast">{{ number_format($stats['votes_cast']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--selections">
            <span class="results-stat-card__label">Total Selections</span>
            <span class="results-stat-card__value" id="stat-total-selections">{{ number_format($stats['total_vote_rows']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--max-votes">
            <span class="results-stat-card__label">Max Votes Per Voter</span>
            <span class="results-stat-card__value" id="stat-max-votes-per-voter">{{ number_format($stats['max_selections_per_voter']) }}</span>
        </div>
        <div class="results-stat-card results-stat-card--turnout">
            <span class="results-stat-card__label">Turnout</span>
            <span class="results-stat-card__value" id="stat-turnout">{{ $stats['turnout_formatted'] }}</span>
        </div>

        <div class="results-panel results-verification-card">
            <h3 class="results-panel__title">Voter Verification Progress</h3>
            <div
                class="results-verification-bar"
                role="progressbar"
                aria-valuenow="{{ $stats['verification_progress'] }}"
                aria-valuemin="0"
                aria-valuemax="100"
            >
                <div class="results-verification-bar__fill" id="verification-bar-fill" style="width: {{ $stats['verification_progress'] }}%">
                    <span class="results-verification-bar__label" id="verification-bar-label">{{ $stats['verification_progress_formatted'] }}</span>
                </div>
            </div>
            <p class="results-verification-card__meta" id="verification-meta">{{ $stats['verification_label'] }}</p>
        </div>
    </aside>

    <main class="results-dashboard__live">
        <div class="results-panel results-panel--live">
            <h2 class="results-panel__title">Candidates Results</h2>

            <div id="live-positions">
                @foreach ($positions as $position)
                    <section class="results-position" data-position-id="{{ $position['id'] }}">
                        <h3 class="results-position__title">{{ strtoupper($position['name']) }}</h3>

                        @foreach ($position['candidates'] as $candidate)
                            <div @class(['results-candidate', 'results-candidate--tied' => $candidate['is_tied'], 'results-candidate--qualifying-divider' => $candidate['is_qualifying_divider']]) data-candidate-id="{{ $candidate['id'] }}">
                                <div class="results-candidate__header">
                                    <div class="results-candidate__identity">
                                        @if ($candidate['picture_url'])
                                            <img src="{{ $candidate['picture_url'] }}" alt="" class="results-candidate__photo">
                                        @else
                                            <div class="results-candidate__photo results-candidate__photo--placeholder" aria-hidden="true">
                                                {{ strtoupper(substr($candidate['name'], 0, 1)) }}
                                            </div>
                                        @endif
                                        <span class="results-candidate__name">
                                            {{ strtoupper($candidate['name']) }}
                                            @if ($candidate['is_tied'])
                                                <span class="tag tag--tie">Tied</span>
                                            @endif
                                        </span>
                                    </div>
                                    <span class="results-candidate__vote-count">{{ $candidate['vote_count_label'] }}</span>
                                    <span class="results-candidate__support">{{ $candidate['support_label'] }}</span>
                                </div>
                                <div
                                    class="results-candidate__bar"
                                    role="progressbar"
                                    aria-valuenow="{{ $candidate['percentage'] }}"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-label="{{ $candidate['name'] }} voter support"
                                >
                                    <div class="results-candidate__bar-fill" style="width: {{ $candidate['percentage'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </section>
                @endforeach
            </div>
        </div>
    </main>

    <aside class="results-dashboard__recent no-print">
        <div class="results-panel results-panel--recent">
            <h2 class="results-panel__title">Recent Votes</h2>
            <ul class="results-recent-list" id="recent-votes-list">
                @forelse ($recentVotes as $vote)
                    <li class="results-recent-list__item">
                        <code class="results-recent-list__token">{{ $vote['ref_number'] }}</code>
                        <time class="results-recent-list__time" @if (! empty($vote['voted_at_iso'])) datetime="{{ $vote['voted_at_iso'] }}" @endif>{{ $vote['voted_at'] }}</time>
                    </li>
                @empty
                    <li class="results-recent-list__empty">No votes have been cast yet.</li>
                @endforelse
            </ul>
        </div>
    </aside>
</div>
