<section id="ballot" class="settings-section panel panel--flat settings-anchor">
    <div class="panel__body">
        <h2 class="settings-section__title">Ballot configuration</h2>
        <p class="text-muted settings-section__intro">
            Control ballot layout, nominee name size, and how many each voter may select.
        </p>

        <form method="post" action="{{ route('admin.configuration.store') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="candidates_per_screen">Nominees per row on screen</label>
                <input
                    type="number"
                    name="candidates_per_screen"
                    id="candidates_per_screen"
                    class="form-control"
                    min="1"
                    max="50"
                    value="{{ old('candidates_per_screen', $settings->candidates_per_screen) }}"
                    required
                >
                <p class="text-muted field-hint">
                    How many nominee cards fit across one row on the ballot screen.
                </p>
                @error('candidates_per_screen')<p class="text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="min_selections">Minimum selections</label>
                <input
                    type="number"
                    name="min_selections"
                    id="min_selections"
                    class="form-control"
                    min="1"
                    max="50"
                    value="{{ old('min_selections', $settings->min_selections) }}"
                    required
                >
                <p class="text-muted field-hint">
                    The fewest nominees a voter must select before submitting.
                </p>
                @error('min_selections')<p class="text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="candidate_name_font_size">Candidate name size (rem)</label>
                <input
                    type="number"
                    name="candidate_name_font_size"
                    id="candidate_name_font_size"
                    class="form-control"
                    min="0.75"
                    max="3"
                    step="0.05"
                    value="{{ old('candidate_name_font_size', $settings->candidate_name_font_size ?? 1.25) }}"
                    required
                >
                <p class="text-muted field-hint">
                    Text size for nominee names on the ballot screen (for example, 1.25).
                </p>
                @error('candidate_name_font_size')<p class="text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="max_selections">Maximum selections</label>
                <input
                    type="number"
                    name="max_selections"
                    id="max_selections"
                    class="form-control"
                    min="1"
                    max="50"
                    value="{{ old('max_selections', $settings->max_selections) }}"
                    required
                >
                <p class="text-muted field-hint">
                    The most nominees a voter may select on one screen.
                </p>
                @error('max_selections')<p class="text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="qualifying_seats">Qualifying seats (results line)</label>
                <input
                    type="number"
                    name="qualifying_seats"
                    id="qualifying_seats"
                    class="form-control"
                    min="1"
                    max="{{ max(1, min(50, $maxCandidatesPerPosition ?: 50)) }}"
                    value="{{ old('qualifying_seats', $settings->qualifying_seats ?? $settings->max_selections) }}"
                    required
                >
                <p class="text-muted field-hint">
                    Draw a red separator on live results after this many top candidates (for example, 1 shows only the leader above the line, 3 shows the top three).
                    @if ($maxCandidatesPerPosition > 0)
                        Cannot exceed {{ $maxCandidatesPerPosition }} (most candidates on any position).
                    @endif
                </p>
                @error('qualifying_seats')<p class="text-danger">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="btn btn--primary">Save ballot settings</button>
        </form>
    </div>
</section>
