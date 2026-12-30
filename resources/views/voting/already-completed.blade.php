@extends('layouts.voter')

@section('title', 'Vote already submitted')

@section('content')
    <div class="voter-page-center">
        <div class="voter-thank-you-card voter-thank-you-card--info panel panel--flat text-center">
            <div class="voter-thank-you-card__icon voter-thank-you-card__icon--info" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>
                </svg>
            </div>
            <h1 class="voter-thank-you-card__title">Vote already submitted</h1>
            <p class="voter-thank-you-card__message">Your vote has already been recorded with this token.</p>
            <p class="voter-thank-you-card__redirect">
                You cannot vote again. Redirecting to voter login in <strong id="already-completed-countdown">5</strong> seconds…
            </p>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const countdown = document.getElementById('already-completed-countdown');
            let seconds = 5;

            const timer = window.setInterval(function () {
                seconds -= 1;

                if (countdown) {
                    countdown.textContent = String(seconds);
                }

                if (seconds <= 0) {
                    window.clearInterval(timer);
                }
            }, 1000);

            window.setTimeout(function () {
                window.location.href = @json(route('vote.login'));
            }, 5000);
        })();
    </script>
    <noscript>
        <meta http-equiv="refresh" content="5;url={{ route('vote.login') }}">
    </noscript>
@endpush
