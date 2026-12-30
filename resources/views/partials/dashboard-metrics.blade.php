<div class="dashboard-metrics">
    <div class="dashboard-metrics__grid">
        <section class="results-panel dashboard-metrics__panel">
            <h2 class="results-panel__title">Token status</h2>
            <p class="dashboard-metrics__subtitle">How tokens move from issued to voted.</p>

            <div class="metric-stacked-bar" role="img" aria-label="Token status breakdown">
                @foreach ($metrics['token_status']['segments'] as $segment)
                    @if ($segment['percent'] > 0)
                        <div
                            class="metric-stacked-bar__segment metric-stacked-bar__segment--{{ $segment['color'] }}"
                            style="width: {{ $segment['percent'] }}%"
                            title="{{ $segment['label'] }}: {{ number_format($segment['count']) }}"
                        ></div>
                    @endif
                @endforeach
            </div>

            <ul class="metric-legend">
                @foreach ($metrics['token_status']['segments'] as $segment)
                    <li class="metric-legend__item">
                        <span class="metric-legend__swatch metric-legend__swatch--{{ $segment['color'] }}"></span>
                        <span class="metric-legend__label">{{ $segment['label'] }}</span>
                        <span class="metric-legend__value">{{ number_format($segment['count']) }} ({{ number_format($segment['percent'], 2) }}%)</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="results-panel dashboard-metrics__panel">
            <h2 class="results-panel__title">Participation</h2>
            <p class="dashboard-metrics__subtitle">Verification and turnout across all tokens.</p>

            <div class="dashboard-metric-progress">
                <div class="dashboard-metric-progress__header">
                    <span>Verification rate</span>
                    <strong>{{ $metrics['participation']['verification_label'] }}</strong>
                </div>
                <div class="results-verification-bar" role="progressbar" aria-valuenow="{{ $metrics['participation']['verification_percent'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="results-verification-bar__fill" style="width: {{ $metrics['participation']['verification_percent'] }}%">
                        <span class="results-verification-bar__label">{{ $metrics['participation']['verification_label'] }}</span>
                    </div>
                </div>
                <p class="dashboard-metric-progress__meta">{{ $metrics['participation']['verified_summary'] }}</p>
            </div>

            <div class="dashboard-metric-progress">
                <div class="dashboard-metric-progress__header">
                    <span>Turnout rate</span>
                    <strong>{{ $metrics['participation']['turnout_label'] }}</strong>
                </div>
                <div class="dashboard-metric-progress__track dashboard-metric-progress__track--turnout" role="progressbar" aria-valuenow="{{ $metrics['participation']['turnout_percent'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="dashboard-metric-progress__fill" style="width: {{ $metrics['participation']['turnout_percent'] }}%"></div>
                </div>
                <p class="dashboard-metric-progress__meta">{{ $metrics['participation']['voted_summary'] }}</p>
            </div>
        </section>

        <section class="results-panel dashboard-metrics__panel dashboard-metrics__panel--wide">
            <h2 class="results-panel__title">Voting activity</h2>
            <p class="dashboard-metrics__subtitle">Votes completed by hour.</p>

            @if (count($metrics['voting_activity']['buckets']) === 0)
                <p class="dashboard-metrics__empty">No votes recorded yet.</p>
            @else
                <div class="metric-column-chart">
                    @foreach ($metrics['voting_activity']['buckets'] as $bucket)
                        <div class="metric-column-chart__item">
                            <span class="metric-column-chart__count">{{ $bucket['count'] }}</span>
                            <div class="metric-column-chart__bar-wrap">
                                <div class="metric-column-chart__bar" style="height: {{ $bucket['height_percent'] }}%"></div>
                            </div>
                            <span class="metric-column-chart__label">{{ $bucket['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="results-panel dashboard-metrics__panel">
            <h2 class="results-panel__title">Leading candidates</h2>
            <p class="dashboard-metrics__subtitle">Top five by votes received.</p>

            @if (count($metrics['top_candidates']) === 0)
                <p class="dashboard-metrics__empty">No candidate votes yet.</p>
            @else
                <div class="metric-h-bars">
                    @foreach ($metrics['top_candidates'] as $candidate)
                        <div class="metric-h-bar">
                            <div class="metric-h-bar__meta">
                                <span class="metric-h-bar__name">{{ $candidate['name'] }}</span>
                                <span class="metric-h-bar__position">{{ $candidate['position'] }}</span>
                            </div>
                            <div class="metric-h-bar__row">
                                <div class="metric-h-bar__track">
                                    <div class="metric-h-bar__fill" style="width: {{ $candidate['width_percent'] }}%"></div>
                                </div>
                                <span class="metric-h-bar__value">{{ number_format($candidate['votes']) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($showPositionChart ?? false)
            <section class="results-panel dashboard-metrics__panel">
                <h2 class="results-panel__title">Votes by position</h2>
                <p class="dashboard-metrics__subtitle">Total vote rows per position.</p>

                @if (count($metrics['votes_by_position']) === 0)
                    <p class="dashboard-metrics__empty">No position votes yet.</p>
                @else
                    <div class="metric-h-bars">
                        @foreach ($metrics['votes_by_position'] as $position)
                            <div class="metric-h-bar">
                                <div class="metric-h-bar__meta">
                                    <span class="metric-h-bar__name">{{ $position['name'] }}</span>
                                </div>
                                <div class="metric-h-bar__row">
                                    <div class="metric-h-bar__track">
                                        <div class="metric-h-bar__fill metric-h-bar__fill--position" style="width: {{ $position['width_percent'] }}%"></div>
                                    </div>
                                    <span class="metric-h-bar__value">{{ number_format($position['votes']) }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </div>
</div>
