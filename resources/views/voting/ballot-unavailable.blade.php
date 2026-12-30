@extends('layouts.voter')

@section('title', 'Ballot unavailable')

@section('content')
    <div class="voter-page-center">
        <div class="voter-thank-you-card panel panel--flat text-center">
            <h1 class="voter-thank-you-card__title">Ballot not ready</h1>
            <p class="voter-thank-you-card__message">No voting positions have been set up yet. Please contact an election official.</p>
            <p class="voter-thank-you-card__redirect">
                Redirecting to voter login in <strong>5</strong> seconds…
            </p>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.setTimeout(function () {
            window.location.href = @json(route('vote.login'));
        }, 5000);
    </script>
    <noscript>
        <meta http-equiv="refresh" content="5;url={{ route('vote.login') }}">
    </noscript>
@endpush
