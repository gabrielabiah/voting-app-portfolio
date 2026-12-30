<section id="voting-session" class="settings-section panel panel--flat settings-anchor">
    <div class="panel__body">
        <h2 class="settings-section__title">Voting session</h2>
        <p class="text-muted settings-section__intro">
            Control when voters can log in and cast ballots. While not open, the voter login screen shows a waiting message instead of the token form.
        </p>

        @php($status = $settings->voting_status)

        <div class="voting-session-status panel panel--flat">
            <p class="voting-session-status__label text-muted mb-0">Current status</p>
            <p class="voting-session-status__value">
                @if ($status === \App\Models\ElectionSetting::VOTING_ACTIVE)
                    <span class="tag tag--success">Open</span>
                    <span class="text-muted">Voters can log in and vote.</span>
                @elseif ($status === \App\Models\ElectionSetting::VOTING_CLOSED)
                    <span class="tag tag--danger">Closed</span>
                    <span class="text-muted">Voting has ended. The login form is hidden.</span>
                @else
                    <span class="tag">Not started</span>
                    <span class="text-muted">Waiting for you to open the session.</span>
                @endif
            </p>
        </div>

        <div class="voting-session-actions">
            @if ($status !== \App\Models\ElectionSetting::VOTING_ACTIVE)
                <form method="post" action="{{ route('admin.configuration.voting-session') }}">
                    @csrf
                    <input type="hidden" name="action" value="open">
                    <button type="submit" class="btn btn--primary">
                        {{ $status === \App\Models\ElectionSetting::VOTING_CLOSED ? 'Reopen voting session' : 'Open voting session' }}
                    </button>
                </form>
            @endif

            @if ($status === \App\Models\ElectionSetting::VOTING_ACTIVE)
                <form method="post" action="{{ route('admin.configuration.voting-session') }}" onsubmit="return confirm('Close voting for all devices? Anyone still on the ballot will be stopped.');">
                    @csrf
                    <input type="hidden" name="action" value="close">
                    <button type="submit" class="btn btn--danger">Close voting session</button>
                </form>
            @endif
        </div>

        @error('voting_session')<p class="text-danger">{{ $message }}</p>@enderror
    </div>
</section>
