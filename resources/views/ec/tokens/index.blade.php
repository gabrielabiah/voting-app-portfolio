@extends('layouts.ec')

@section('title', 'Tokens')

@section('content')
    <h1>Tokens</h1>

    @if ($errors->any())
        <div class="alert alert--danger">{{ $errors->first() }}</div>
    @endif

    <div class="candidates-page">
        <div class="candidates-page__layout">
            <aside class="candidates-page__form">
                <h2 class="candidates-page__section-title">Verify token</h2>
                <div class="panel panel--flat">
                    <div class="panel__body">
                        <p class="text-muted settings-section__intro">
                            Enter a token number to mark it verified and ready for voting. The PIN is already assigned when the token was created.
                        </p>
                        <form method="post" action="{{ route('ec.tokens.verify') }}">
                            @csrf
                            <div class="form-group">
                                <label class="form-label" for="token_number">Token number</label>
                                <input type="text" name="token_number" id="token_number" class="form-control" value="{{ old('token_number') }}" required autofocus>
                            </div>
                            <button type="submit" class="btn btn--primary btn--block">Verify token</button>
                        </form>
                    </div>
                </div>
            </aside>

            <section class="candidates-page__table">
                <h2 class="candidates-page__section-title">All tokens</h2>

                <div class="token-toolbar">
                    <div class="token-toolbar__left">
                        <div class="token-toolbar__search">
                            <label class="sr-only" for="ec-token-search">Search tokens</label>
                            <input type="search" id="ec-token-search" class="form-control" placeholder="Search" autocomplete="off">
                        </div>
                    </div>
                    <p class="token-toolbar__summary" id="ec-token-results-summary">
                        Showing {{ number_format($tokens->count()) }} token{{ $tokens->count() === 1 ? '' : 's' }}
                    </p>
                </div>

                @php
                    $sortLink = function (string $column, string $label) use ($sort, $direction) {
                        $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
                        $url = route('ec.tokens.index', ['sort' => $column, 'direction' => $nextDirection]);
                        $indicator = $sort === $column ? ($direction === 'asc' ? ' ↑' : ' ↓') : '';

                        return '<a href="'.e($url).'" class="table-sort-link">'.$label.$indicator.'</a>';
                    };
                @endphp

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{!! $sortLink('id', '#') !!}</th>
                                <th>{!! $sortLink('ref_number', 'Token') !!}</th>
                                <th>{!! $sortLink('activation_code', 'PIN') !!}</th>
                                <th>{!! $sortLink('activated', 'Verified') !!}</th>
                                <th>{!! $sortLink('has_voted', 'Voted') !!}</th>
                            </tr>
                        </thead>
                        <tbody
                            id="ec-tokens-tbody"
                            data-live-feed="{{ route('ec.tokens.feed', request()->only(['sort', 'direction'])) }}"
                            data-live-type="ec-tokens"
                            data-live-interval="3000"
                        >
                            @forelse ($tokens as $token)
                                <tr class="token-row" data-search-text="{{ strtolower($token->ref_number.' '.($token->activation_code ?? '')) }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td><code style="font-size: 0.85em;">{{ $token->ref_number }}</code></td>
                                    <td><code style="font-size: 0.85em;">{{ $token->activation_code }}</code></td>
                                    <td>{{ $token->activated ? 'Yes' : 'No' }}</td>
                                    <td>{{ $token->has_voted ? 'Yes' : 'No' }}</td>
                                </tr>
                            @empty
                                <tr id="ec-token-empty-row">
                                    <td colspan="5" class="text-muted">No tokens registered yet.</td>
                                </tr>
                            @endforelse
                            <tr id="ec-token-no-results-row" hidden>
                                <td colspan="5" class="text-muted">No tokens match your search.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const search = document.getElementById('ec-token-search');
            const tbody = document.getElementById('ec-tokens-tbody');
            const noResults = document.getElementById('ec-token-no-results-row');

            if (!search || !tbody) {
                return;
            }

            const filterRows = () => {
                const query = search.value.trim().toLowerCase();
                let visible = 0;

                tbody.querySelectorAll('.token-row').forEach((row) => {
                    const text = row.dataset.searchText ?? '';
                    const show = query === '' || text.includes(query);
                    row.hidden = !show;
                    if (show) {
                        visible++;
                    }
                });

                if (noResults) {
                    noResults.hidden = visible > 0 || tbody.querySelectorAll('.token-row').length === 0;
                }
            };

            search.addEventListener('input', filterRows);
            document.addEventListener('ec-tokens:updated', filterRows);
        })();
    </script>
@endpush
