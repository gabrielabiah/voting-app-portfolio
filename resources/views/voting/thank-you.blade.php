@extends('layouts.voter')

@section('title', 'Thank you')

@section('content')
    <div class="voter-page-center">
        <div class="voter-thank-you-card voter-thank-you-card--success panel panel--flat text-center">
            <div class="voter-thank-you-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 6L9 17l-5-5"/>
                </svg>
            </div>
            <h1 class="voter-thank-you-card__title">Thank You for Voting</h1>
            <p class="voter-thank-you-card__message">Your vote has been successfully recorded.</p>
            <p class="voter-thank-you-card__redirect">
                Redirecting to voter login in <strong id="thank-you-countdown">5</strong> seconds…
            </p>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const countdown = document.getElementById('thank-you-countdown');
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
