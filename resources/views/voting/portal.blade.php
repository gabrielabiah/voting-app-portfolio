@extends('layouts.voter')

@section('title', 'Vote — '.$currentPosition->name)

@section('content')
    <div class="ballot-intro">
        <p class="eyebrow">Ballot</p>
        <h1>Candidates</h1>
    </div>

    @if ($errors->any())
        <div class="alert alert--danger">{{ $errors->first() }}</div>
    @endif

    @if ($candidates->isEmpty())
        <div class="alert alert--warning">No candidates for this position yet.</div>
    @else
        <form method="post" action="{{ route('vote.portal.store') }}" id="ballot-form">
            @csrf
            <p class="ballot-counter" id="ballot-counter">
                Selected 0 of {{ $settings->max_selections }} (minimum {{ $settings->min_selections }})
            </p>
            <div
                class="ballot-grid"
                style="--ballot-cols: {{ $settings->candidates_per_screen }}; --ballot-name-size: {{ $settings->candidate_name_font_size ?? 1.25 }}rem"
                data-cols="{{ $settings->candidates_per_screen }}"
                data-min="{{ $settings->min_selections }}"
                data-max="{{ $settings->max_selections }}"
            >
                @foreach ($candidates as $candidate)
                    <label class="ballot-option">
                        <input
                            type="checkbox"
                            name="candidates[]"
                            value="{{ $candidate->id }}"
                            class="sr-only ballot-checkbox"
                            @checked(in_array($candidate->id, old('candidates', [])))
                        >
                        <div class="ballot-option__media">
                            @if ($candidate->picture)
                                <img src="{{ asset('storage/uploads/'.$candidate->picture) }}" alt="">
                            @else
                                <div class="ballot-option__placeholder">{{ \Illuminate\Support\Str::substr($candidate->name, 0, 1) }}</div>
                            @endif
                            <span class="ballot-option__badge" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 6L9 17l-5-5"/>
                                </svg>
                            </span>
                        </div>
                        <div class="ballot-option__body">
                            <p class="ballot-option__name">{{ $candidate->name }}</p>
                        </div>
                    </label>
                @endforeach
            </div>
            <div class="ballot-actions">
                <button type="button" class="btn btn--primary btn--ballot" id="ballot-submit" disabled>Submit Vote</button>
            </div>
        </form>

        <div class="modal ballot-confirm-modal" id="ballot-confirm-modal" aria-hidden="true">
            <div class="modal__backdrop" data-ballot-modal-close aria-label="Close"></div>
            <div class="modal__dialog ballot-confirm-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="ballot-confirm-title">
                <div class="ballot-confirm-modal__accent" aria-hidden="true"></div>
                <div class="modal__header ballot-confirm-modal__header">
                    <h2 id="ballot-confirm-title">Confirm your vote</h2>
                    <button type="button" class="modal__close" data-ballot-modal-close aria-label="Close">&times;</button>
                </div>
                <div class="modal__body ballot-confirm-modal__body">
                    <p class="confirm-modal__message">Are you sure you want to submit your vote?</p>
                    <p class="confirm-modal__hint">Once submitted, your vote cannot be changed.</p>
                </div>
                <div class="modal__footer ballot-confirm-modal__footer">
                    <button type="button" class="btn ballot-confirm-modal__btn-cancel" data-ballot-modal-close>Cancel</button>
                    <button type="button" class="btn ballot-confirm-modal__btn-submit" id="ballot-confirm-submit">Submit Vote</button>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            const grid = document.querySelector('.ballot-grid');
            const form = document.getElementById('ballot-form');
            const submit = document.getElementById('ballot-submit');
            const counter = document.getElementById('ballot-counter');
            const modal = document.getElementById('ballot-confirm-modal');
            const confirmSubmit = document.getElementById('ballot-confirm-submit');

            if (!grid || !form || !submit || !counter || !modal || !confirmSubmit) {
                return;
            }

            const min = Number(grid.dataset.min || 1);
            const max = Number(grid.dataset.max || 1);
            const checkboxes = Array.from(grid.querySelectorAll('.ballot-checkbox'));
            let confirmedSubmit = false;

            function selectedCount() {
                return checkboxes.filter((input) => input.checked).length;
            }

            function updateState() {
                const count = selectedCount();

                counter.textContent = `Selected ${count} of ${max} (minimum ${min})`;
                submit.disabled = count < min || count > max;

                checkboxes.forEach((input) => {
                    const label = input.closest('.ballot-option');
                    const atMax = count >= max && !input.checked;

                    if (label) {
                        label.classList.toggle('ballot-option--disabled', atMax);
                    }

                    input.disabled = atMax;
                });
            }

            function openModal() {
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                confirmSubmit.focus();
            }

            function closeModal() {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                submit.focus();
            }

            checkboxes.forEach((input) => {
                input.addEventListener('change', updateState);
            });

            submit.addEventListener('click', function () {
                const count = selectedCount();

                if (count < min || count > max) {
                    window.alert(`Please select between ${min} and ${max} nominee(s).`);
                    return;
                }

                openModal();
            });

            confirmSubmit.addEventListener('click', function () {
                confirmedSubmit = true;
                form.submit();
            });

            document.querySelectorAll('[data-ballot-modal-close]').forEach((button) => {
                button.addEventListener('click', closeModal);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                    closeModal();
                }
            });

            form.addEventListener('submit', function (event) {
                const count = selectedCount();

                if (count < min || count > max) {
                    event.preventDefault();
                    window.alert(`Please select between ${min} and ${max} nominee(s).`);
                    return;
                }

                if (!confirmedSubmit) {
                    event.preventDefault();
                    openModal();
                }
            });

            updateState();
        })();
    </script>
@endpush
