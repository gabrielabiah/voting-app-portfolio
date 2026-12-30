@extends($layout)

@section('title', 'Check token')

@section('content')
    <div class="token-lookup-page">
        <header class="token-lookup-page__header">
            <h1>Check token</h1>
            <p class="text-muted">Look up a token by number to see its verification and voting status.</p>
        </header>

        @if ($errors->any())
            <div class="alert alert--danger token-lookup-page__alert">{{ $errors->first() }}</div>
        @endif

        <div class="panel panel--flat token-lookup">
        <div class="panel__body">
            <form method="post" action="{{ route($lookupRoute) }}" class="token-lookup__search">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="token_number">Token number</label>
                    <input
                        type="text"
                        name="token_number"
                        id="token_number"
                        class="form-control"
                        value="{{ old('token_number', $tokenNumber) }}"
                        required
                        autofocus
                        autocomplete="off"
                    >
                </div>
                <button type="submit" class="btn btn--primary">Check status</button>
            </form>

            @if ($token)
                <div class="token-lookup__result">
                    <h2 class="token-lookup__result-title">Token status</h2>
                    <dl class="token-lookup__status-list">
                        <div class="token-lookup__status-row">
                            <dt>Token</dt>
                            <dd><code>{{ $token->ref_number }}</code></dd>
                        </div>
                        <div class="token-lookup__status-row">
                            <dt>Verified</dt>
                            <dd>
                                <span @class(['token-lookup__badge', 'token-lookup__badge--yes' => $token->activated, 'token-lookup__badge--no' => ! $token->activated])>
                                    {{ $token->activated ? 'Yes' : 'No' }}
                                </span>
                            </dd>
                        </div>
                        <div class="token-lookup__status-row">
                            <dt>Voted</dt>
                            <dd>
                                <span @class(['token-lookup__badge', 'token-lookup__badge--yes' => $token->has_voted, 'token-lookup__badge--no' => ! $token->has_voted])>
                                    {{ $token->has_voted ? 'Yes' : 'No' }}
                                </span>
                            </dd>
                        </div>
                    </dl>

                    @if ($token->has_voted)
                        <p class="text-muted token-lookup__note">This token has already been used to vote. No further action can be taken.</p>
                    @elseif ($token->activated)
                        <p class="text-muted token-lookup__note">This token is verified and ready for voting.</p>
                    @elseif (! $token->activation_code)
                        <p class="text-muted token-lookup__note">This token does not have a PIN yet. Contact an administrator before verifying.</p>
                    @elseif ($canVerify)
                        <form method="post" action="{{ route($verifyRoute) }}" class="token-lookup__verify">
                            @csrf
                            <input type="hidden" name="token_number" value="{{ $token->ref_number }}">
                            <input type="hidden" name="return_to" value="lookup">
                            <button type="submit" class="btn btn--success">Verify token</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
    </div>
@endsection
