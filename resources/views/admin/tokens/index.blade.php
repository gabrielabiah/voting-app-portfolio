@extends('layouts.admin')

@section('title', 'Tokens')

@section('content')
    <h1>Tokens</h1>

    @if ($errors->any() && ! old('_modal'))
        <div class="alert alert--danger">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('admin.tokens.bulk-destroy') }}" id="bulk-actions-form">
        @csrf
    </form>

    <div class="token-toolbar">
        <div class="token-toolbar__left">
            <div class="token-toolbar__search">
                <label class="sr-only" for="token-search">Search tokens</label>
                <input
                    type="search"
                    id="token-search"
                    class="form-control"
                    placeholder="Search"
                    autocomplete="off"
                >
            </div>
            <div class="token-toolbar__actions">
            <div class="dropdown" data-dropdown>
                <button type="button" class="btn btn--primary btn--sm dropdown__toggle" data-dropdown-toggle aria-expanded="false">
                    Actions
                </button>
                <div class="dropdown__menu" data-dropdown-menu hidden>
                    <button type="button" class="dropdown__item" data-modal-open="add">Add token</button>
                    <button type="button" class="dropdown__item" data-modal-open="import">Bulk import</button>
                    <button type="button" class="dropdown__item" data-modal-open="generate">Auto-generate</button>
                    <button type="button" class="dropdown__item" data-modal-open="verify">Verify token</button>
                    <button type="button" class="dropdown__item" id="verify-all-btn" @disabled($verifyAllEligibleCount === 0)>Verify all tokens</button>
                    <button type="button" class="dropdown__item" id="unverify-all-btn" @disabled($unverifyAllEligibleCount === 0)>Unverify all tokens</button>
                    <a href="{{ route('admin.tokens.export', request()->only(['sort', 'direction'])) }}" class="dropdown__item" id="export-all-btn">Export Excel</a>
                    <a href="{{ route('admin.tokens.export-cards', request()->only(['sort', 'direction'])) }}" class="dropdown__item" id="export-cards-all-btn">Export PDF cards</a>
                </div>
            </div>
            <div class="dropdown" data-dropdown>
                <button type="button" class="btn btn--outline btn--sm dropdown__toggle" data-dropdown-toggle aria-expanded="false" id="selected-menu-toggle">
                    Selected
                </button>
                <div class="dropdown__menu" data-dropdown-menu hidden>
                    <button type="button" class="dropdown__item" id="bulk-verify-btn" disabled>Verify selected</button>
                    <button type="button" class="dropdown__item" id="bulk-unverify-btn" disabled>Unverify selected</button>
                    <button type="button" class="dropdown__item" id="export-selected-btn" disabled>Export Excel (selected)</button>
                    <button type="button" class="dropdown__item" id="export-cards-selected-btn" disabled>Export PDF cards (selected)</button>
                    <button type="button" class="dropdown__item dropdown__item--danger" id="bulk-delete-btn" disabled>Delete selected</button>
                </div>
            </div>
        </div>
        </div>
        <p class="token-toolbar__summary" id="token-results-summary">
            Showing {{ number_format($tokens->count()) }} token{{ $tokens->count() === 1 ? '' : 's' }}
        </p>
    </div>

    @php
        $sortLink = function (string $column, string $label) use ($sort, $direction) {
            $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
            $url = route('admin.tokens.index', [
                'sort' => $column,
                'direction' => $nextDirection,
            ]);

            $indicator = '';
            if ($sort === $column) {
                $indicator = $direction === 'asc' ? ' ↑' : ' ↓';
            }

            return '<a href="'.e($url).'" class="table-sort-link">'.$label.$indicator.'</a>';
        };
    @endphp

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 2.5rem;">
                        <input type="checkbox" id="select-all-tokens" class="token-select-all" aria-label="Select all tokens">
                    </th>
                    <th>{!! $sortLink('id', '#') !!}</th>
                    <th>{!! $sortLink('ref_number', 'Token') !!}</th>
                    <th>{!! $sortLink('activation_code', 'PIN') !!}</th>
                    <th>{!! $sortLink('activated', 'Verified') !!}</th>
                    <th>{!! $sortLink('has_voted', 'Voted') !!}</th>
                    <th class="table-actions">Actions</th>
                </tr>
            </thead>
            <tbody
                id="admin-tokens-tbody"
                data-live-feed="{{ route('admin.tokens.feed', request()->only(['sort', 'direction'])) }}"
                data-live-type="admin-tokens"
                data-live-interval="3000"
                data-csrf-token="{{ csrf_token() }}"
            >
                @forelse ($tokens as $token)
                    <tr class="token-row" data-search-text="{{ strtolower($token->ref_number.' '.($token->activation_code ?? '')) }}">
                        <td>
                            <input type="checkbox" name="token_ids[]" value="{{ $token->id }}" form="bulk-actions-form" class="token-select" aria-label="Select token {{ $token->ref_number }}">
                        </td>
                        <td>{{ $loop->iteration }}</td>
                        <td><code style="font-size: 0.85em;">{{ $token->ref_number }}</code></td>
                        <td>
                            @if ($token->activation_code)
                                <code style="font-size: 0.85em;">{{ $token->activation_code }}</code>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>{{ $token->activated ? 'Yes' : 'No' }}</td>
                        <td>{{ $token->has_voted ? 'Yes' : 'No' }}</td>
                        <td class="table-actions">
                            <div class="cell-flex">
                                @if (! $token->has_voted)
                                    <form action="{{ route('admin.tokens.reactivate', $token) }}" method="post" class="inline-form" onsubmit="return confirm('Generate a new PIN for this token?');">
                                        @csrf
                                        <button type="submit" class="btn btn--warning btn--sm">New PIN</button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.tokens.destroy', $token) }}" method="post" class="inline-form" onsubmit="return confirm('Delete this token?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger btn--sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr id="token-empty-row">
                        <td colspan="7" class="text-muted">No tokens registered yet.</td>
                    </tr>
                @endforelse
                <tr id="token-no-results-row" hidden>
                    <td colspan="7" class="text-muted">No tokens match your search.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="modal" id="modal-add" aria-hidden="true">
        <div class="modal__dialog" role="dialog" aria-labelledby="modal-add-title">
            <div class="modal__header">
                <h2 id="modal-add-title">Add token</h2>
                <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
            </div>
            <form method="post" action="{{ route('admin.tokens.store') }}">
                @csrf
                <input type="hidden" name="_modal" value="add">
                <div class="modal__body">
                    @if ($errors->any() && old('_modal') === 'add')
                        <div class="alert alert--danger">{{ $errors->first() }}</div>
                    @endif
                    <div class="form-group">
                        <label class="form-label" for="add_token_number">Token number</label>
                        <input type="text" name="token_number" id="add_token_number" class="form-control" value="{{ old('_modal') === 'add' ? old('token_number') : '' }}" required>
                    </div>
                </div>
                <div class="modal__footer">
                    <button type="button" class="btn btn--outline" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn--primary">Add token</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="modal-import" aria-hidden="true">
        <div class="modal__dialog" role="dialog" aria-labelledby="modal-import-title">
            <div class="modal__header">
                <h2 id="modal-import-title">Bulk import</h2>
                <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
            </div>
            <form method="post" action="{{ route('admin.tokens.import') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_modal" value="import">
                <div class="modal__body">
                    @if ($errors->any() && old('_modal') === 'import')
                        <div class="alert alert--danger">{{ $errors->first() }}</div>
                    @endif
                    <div class="form-group">
                        <label class="form-label" for="import_file">Excel or CSV file</label>
                        <input type="file" name="import_file" id="import_file" class="form-control" accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv">
                        <p class="text-muted field-hint">
                            Upload a spreadsheet with <strong>Token</strong> and <strong>PIN</strong> columns. Tokens with a PIN are imported as verified and ready to vote. Duplicates already in the system are skipped.
                        </p>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="token_list">Or paste token numbers</label>
                        <textarea name="token_list" id="token_list" class="form-control" rows="6" placeholder="One token per line, or separated by commas">{{ old('_modal') === 'import' ? old('token_list') : '' }}</textarea>
                        <p class="text-muted field-hint">Paste-only imports create tokens without a PIN; verify them later from the token list.</p>
                    </div>
                </div>
                <div class="modal__footer">
                    <button type="button" class="btn btn--outline" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn--primary">Import tokens</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="modal-generate" aria-hidden="true">
        <div class="modal__dialog" role="dialog" aria-labelledby="modal-generate-title">
            <div class="modal__header">
                <h2 id="modal-generate-title">Auto-generate tokens</h2>
                <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
            </div>
            <form method="post" action="{{ route('admin.tokens.generate') }}">
                @csrf
                <input type="hidden" name="_modal" value="generate">
                <div class="modal__body">
                    @if ($errors->any() && old('_modal') === 'generate')
                        <div class="alert alert--danger">{{ $errors->first() }}</div>
                    @endif
                    <div class="form-group">
                        <label class="form-label" for="token_count">Number of tokens</label>
                        <input type="number" name="token_count" id="token_count" class="form-control" min="1" max="1000" value="{{ old('_modal') === 'generate' ? old('token_count', 10) : 10 }}" required>
                    </div>
                    <p class="text-muted field-hint">
                        Token length is set in
                        <a href="{{ route('admin.configuration.index') }}#tokens">Settings → Tokens</a>
                        (currently {{ \App\Models\ElectionSetting::current()->token_length ?? 6 }} characters).
                    </p>
                    <div class="form-group">
                        <label class="form-label" for="token_type">Token format</label>
                        <select name="token_type" id="token_type" class="form-control" required>
                            <option value="numeric" @selected(old('_modal') === 'generate' ? old('token_type', 'numeric') === 'numeric' : true)>Numbers only</option>
                            <option value="alphanumeric" @selected(old('_modal') === 'generate' && old('token_type') === 'alphanumeric')>Letters and numbers</option>
                        </select>
                    </div>
                </div>
                <div class="modal__footer">
                    <button type="button" class="btn btn--outline" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn--primary">Generate tokens</button>
                </div>
            </form>
        </div>
    </div>

    <form method="post" action="{{ route('admin.tokens.verify-all') }}" id="verify-all-form" hidden>
        @csrf
    </form>

    <form method="post" action="{{ route('admin.tokens.unverify-all') }}" id="unverify-all-form" hidden>
        @csrf
    </form>

    <div class="modal" id="modal-bulk-verify-confirm" aria-hidden="true">
        <div class="modal__dialog" role="dialog" aria-labelledby="modal-bulk-verify-confirm-title">
            <div class="modal__header">
                <h2 id="modal-bulk-verify-confirm-title">Verify selected tokens</h2>
                <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
            </div>
            <div class="modal__body">
                <p class="confirm-modal__message" id="bulk-verify-confirm-message">
                    Mark <strong id="bulk-verify-confirm-count">0</strong> selected token(s) as verified and ready for voting?
                </p>
                <p class="text-muted confirm-modal__hint">Tokens that are already verified, voted, or missing a PIN will be skipped.</p>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" data-modal-close>Cancel</button>
                <button type="button" class="btn btn--success" id="bulk-verify-confirm-btn">Verify tokens</button>
            </div>
        </div>
    </div>

    <div class="modal" id="modal-bulk-unverify-confirm" aria-hidden="true">
        <div class="modal__dialog" role="dialog" aria-labelledby="modal-bulk-unverify-confirm-title">
            <div class="modal__header">
                <h2 id="modal-bulk-unverify-confirm-title">Unverify selected tokens</h2>
                <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
            </div>
            <div class="modal__body">
                <p class="confirm-modal__message" id="bulk-unverify-confirm-message">
                    Mark <strong id="bulk-unverify-confirm-count">0</strong> selected token(s) as not verified?
                </p>
                <p class="text-muted confirm-modal__hint">Tokens that are not verified or have already voted will be skipped.</p>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" data-modal-close>Cancel</button>
                <button type="button" class="btn btn--warning" id="bulk-unverify-confirm-btn">Unverify tokens</button>
            </div>
        </div>
    </div>

    <div class="modal" id="modal-verify-all-confirm" aria-hidden="true">
        <div class="modal__dialog" role="dialog" aria-labelledby="modal-verify-all-confirm-title">
            <div class="modal__header">
                <h2 id="modal-verify-all-confirm-title">Verify all tokens</h2>
                <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
            </div>
            <div class="modal__body">
                <p class="confirm-modal__message">
                    Mark <strong>{{ number_format($verifyAllEligibleCount) }}</strong> unverified token(s) as ready for voting?
                </p>
                <p class="text-muted confirm-modal__hint">Tokens that already voted or are missing a PIN will be skipped. Tokens that are already verified are ignored.</p>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" data-modal-close>Cancel</button>
                <button type="button" class="btn btn--success" id="verify-all-confirm-btn">Verify all tokens</button>
            </div>
        </div>
    </div>

    <div class="modal" id="modal-unverify-all-confirm" aria-hidden="true">
        <div class="modal__dialog" role="dialog" aria-labelledby="modal-unverify-all-confirm-title">
            <div class="modal__header">
                <h2 id="modal-unverify-all-confirm-title">Unverify all tokens</h2>
                <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
            </div>
            <div class="modal__body">
                <p class="confirm-modal__message">
                    Mark <strong>{{ number_format($unverifyAllEligibleCount) }}</strong> verified token(s) as not verified?
                </p>
                <p class="text-muted confirm-modal__hint">Tokens that have already voted will be skipped. Voters logged in with these tokens will need to be verified again before voting.</p>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" data-modal-close>Cancel</button>
                <button type="button" class="btn btn--warning" id="unverify-all-confirm-btn">Unverify all tokens</button>
            </div>
        </div>
    </div>

    <div class="modal" id="modal-bulk-delete-confirm" aria-hidden="true">
        <div class="modal__dialog" role="dialog" aria-labelledby="modal-bulk-delete-confirm-title">
            <div class="modal__header">
                <h2 id="modal-bulk-delete-confirm-title">Delete selected tokens</h2>
                <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
            </div>
            <div class="modal__body">
                <p class="confirm-modal__message" id="bulk-delete-confirm-message">
                    Permanently delete <strong id="bulk-delete-confirm-count">0</strong> selected token(s)? This cannot be undone.
                </p>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" data-modal-close>Cancel</button>
                <button type="button" class="btn btn--danger" id="bulk-delete-confirm-btn">Delete tokens</button>
            </div>
        </div>
    </div>

    <div class="modal" id="modal-verify" aria-hidden="true">
        <div class="modal__dialog" role="dialog" aria-labelledby="modal-verify-title">
            <div class="modal__header">
                <h2 id="modal-verify-title">Verify token</h2>
                <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
            </div>
            <form method="post" action="{{ route('admin.tokens.verify') }}">
                @csrf
                <input type="hidden" name="_modal" value="verify">
                <div class="modal__body">
                    @if ($errors->any() && old('_modal') === 'verify')
                        <div class="alert alert--danger">{{ $errors->first() }}</div>
                    @endif
                    <div class="form-group">
                        <label class="form-label" for="verify_token_number">Token number</label>
                        <input type="text" name="token_number" id="verify_token_number" class="form-control" value="{{ old('_modal') === 'verify' ? old('token_number') : '' }}" required>
                    </div>
                </div>
                <div class="modal__footer">
                    <button type="button" class="btn btn--outline" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn--success">Verify token</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const modals = Array.from(document.querySelectorAll('.modal'));
            let activeModal = null;

            function openModal(name) {
                const modal = document.getElementById('modal-' + name);
                if (!modal) {
                    return;
                }

                closeModal();
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                activeModal = modal;

                const focusTarget = modal.querySelector('input, textarea, select, button');
                if (focusTarget) {
                    focusTarget.focus();
                }
            }

            function closeModal() {
                modals.forEach((modal) => {
                    modal.classList.remove('is-open');
                    modal.setAttribute('aria-hidden', 'true');
                });
                activeModal = null;
            }

            function closeAllDropdowns() {
                document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
                    const menu = dropdown.querySelector('[data-dropdown-menu]');
                    const toggle = dropdown.querySelector('[data-dropdown-toggle]');

                    if (menu) {
                        menu.hidden = true;
                    }

                    if (toggle) {
                        toggle.setAttribute('aria-expanded', 'false');
                    }

                    dropdown.classList.remove('is-open');
                });
            }

            document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
                const toggle = dropdown.querySelector('[data-dropdown-toggle]');
                const menu = dropdown.querySelector('[data-dropdown-menu]');

                if (!toggle || !menu) {
                    return;
                }

                toggle.addEventListener('click', function (event) {
                    event.stopPropagation();
                    const willOpen = menu.hidden;
                    closeAllDropdowns();

                    if (willOpen) {
                        menu.hidden = false;
                        toggle.setAttribute('aria-expanded', 'true');
                        dropdown.classList.add('is-open');
                    }
                });
            });

            document.addEventListener('click', closeAllDropdowns);

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeAllDropdowns();
                }
            });

            document.querySelectorAll('[data-modal-open]').forEach((button) => {
                button.addEventListener('click', function () {
                    closeAllDropdowns();
                    openModal(button.dataset.modalOpen);
                });
            });

            document.querySelectorAll('[data-modal-close]').forEach((button) => {
                button.addEventListener('click', closeModal);
            });

            modals.forEach((modal) => {
                modal.addEventListener('click', function (event) {
                    if (event.target === modal) {
                        closeModal();
                    }
                });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && activeModal) {
                    closeModal();
                }
            });

            const modalToOpen = @json(old('_modal'));
            if (modalToOpen) {
                openModal(modalToOpen);
            }

            const searchInput = document.getElementById('token-search');
            const tokenTableBody = document.getElementById('admin-tokens-tbody');
            function noResultsRow() {
                return document.getElementById('token-no-results-row');
            }
            const resultsSummary = document.getElementById('token-results-summary');
            const exportAllBtn = document.getElementById('export-all-btn');
            const exportCardsAllBtn = document.getElementById('export-cards-all-btn');
            const selectAll = document.getElementById('select-all-tokens');
            const bulkVerifyBtn = document.getElementById('bulk-verify-btn');
            const bulkUnverifyBtn = document.getElementById('bulk-unverify-btn');
            const bulkDeleteBtn = document.getElementById('bulk-delete-btn');
            const exportSelectedBtn = document.getElementById('export-selected-btn');
            const exportCardsSelectedBtn = document.getElementById('export-cards-selected-btn');
            const selectedMenuToggle = document.getElementById('selected-menu-toggle');
            const exportBaseUrl = @json(route('admin.tokens.export', request()->only(['sort', 'direction'])));
            const exportCardsBaseUrl = @json(route('admin.tokens.export-cards', request()->only(['sort', 'direction'])));
            const bulkVerifyUrl = @json(route('admin.tokens.bulk-verify'));
            const bulkUnverifyUrl = @json(route('admin.tokens.bulk-unverify'));
            const bulkDeleteUrl = @json(route('admin.tokens.bulk-destroy'));
            const bulkActionsForm = document.getElementById('bulk-actions-form');
            const verifyAllBtn = document.getElementById('verify-all-btn');
            const unverifyAllBtn = document.getElementById('unverify-all-btn');
            const verifyAllForm = document.getElementById('verify-all-form');
            const unverifyAllForm = document.getElementById('unverify-all-form');
            const verifyAllConfirmBtn = document.getElementById('verify-all-confirm-btn');
            const unverifyAllConfirmBtn = document.getElementById('unverify-all-confirm-btn');
            const bulkVerifyConfirmBtn = document.getElementById('bulk-verify-confirm-btn');
            const bulkUnverifyConfirmBtn = document.getElementById('bulk-unverify-confirm-btn');
            const bulkDeleteConfirmBtn = document.getElementById('bulk-delete-confirm-btn');
            const bulkVerifyConfirmCount = document.getElementById('bulk-verify-confirm-count');
            const bulkUnverifyConfirmCount = document.getElementById('bulk-unverify-confirm-count');
            const bulkDeleteConfirmCount = document.getElementById('bulk-delete-confirm-count');

            function tokenRows() {
                return Array.from(document.querySelectorAll('.token-row'));
            }

            function checkboxes() {
                return Array.from(document.querySelectorAll('.token-select'));
            }

            function filterTokens() {
                const query = (searchInput?.value || '').trim().toLowerCase();
                let visibleCount = 0;

                tokenRows().forEach((row) => {
                    const matches = query === '' || row.dataset.searchText.includes(query);
                    row.hidden = !matches;

                    if (matches) {
                        visibleCount++;
                    }
                });

                const noResults = noResultsRow();
                if (noResults) {
                    noResults.hidden = visibleCount > 0 || tokenRows().length === 0;
                }

                if (resultsSummary) {
                    if (query === '') {
                        resultsSummary.textContent = `Showing ${visibleCount.toLocaleString()} token${visibleCount === 1 ? '' : 's'}`;
                    } else {
                        resultsSummary.textContent = `Showing ${visibleCount.toLocaleString()} token${visibleCount === 1 ? '' : 's'} matching “${searchInput.value.trim()}”`;
                    }
                }

                if (exportAllBtn) {
                    const exportUrl = new URL(exportAllBtn.href, window.location.origin);

                    if (query === '') {
                        exportUrl.searchParams.delete('search');
                    } else {
                        exportUrl.searchParams.set('search', searchInput.value.trim());
                    }

                    exportAllBtn.href = exportUrl.pathname + exportUrl.search;
                }

                if (exportCardsAllBtn) {
                    const exportCardsUrl = new URL(exportCardsAllBtn.href, window.location.origin);

                    if (query === '') {
                        exportCardsUrl.searchParams.delete('search');
                    } else {
                        exportCardsUrl.searchParams.set('search', searchInput.value.trim());
                    }

                    exportCardsAllBtn.href = exportCardsUrl.pathname + exportCardsUrl.search;
                }

                updateBulkDeleteState();
            }

            if (searchInput) {
                searchInput.addEventListener('input', filterTokens);
                filterTokens();
            }

            if (!selectAll || !bulkVerifyBtn || !bulkUnverifyBtn || !bulkDeleteBtn || !exportSelectedBtn || !exportCardsSelectedBtn) {
                return;
            }

            function visibleCheckboxes() {
                return checkboxes().filter((checkbox) => {
                    const row = checkbox.closest('.token-row');

                    return row && !row.hidden;
                });
            }

            function selectedIds() {
                return visibleCheckboxes()
                    .filter((checkbox) => checkbox.checked)
                    .map((checkbox) => checkbox.value);
            }

            function updateBulkDeleteState() {
                const visible = visibleCheckboxes();
                const selectedCount = selectedIds().length;

                bulkVerifyBtn.disabled = selectedCount === 0;
                bulkVerifyBtn.textContent = selectedCount > 0
                    ? `Verify selected (${selectedCount})`
                    : 'Verify selected';

                bulkUnverifyBtn.disabled = selectedCount === 0;
                bulkUnverifyBtn.textContent = selectedCount > 0
                    ? `Unverify selected (${selectedCount})`
                    : 'Unverify selected';

                bulkDeleteBtn.disabled = selectedCount === 0;
                bulkDeleteBtn.textContent = selectedCount > 0
                    ? `Delete selected (${selectedCount})`
                    : 'Delete selected';

                exportSelectedBtn.disabled = selectedCount === 0;
                exportSelectedBtn.textContent = selectedCount > 0
                    ? `Export Excel (${selectedCount})`
                    : 'Export Excel (selected)';

                exportCardsSelectedBtn.disabled = selectedCount === 0;
                exportCardsSelectedBtn.textContent = selectedCount > 0
                    ? `Export PDF cards (${selectedCount})`
                    : 'Export PDF cards (selected)';

                if (selectedMenuToggle) {
                    selectedMenuToggle.textContent = selectedCount > 0
                        ? `Selected (${selectedCount})`
                        : 'Selected';
                }

                if (visible.length > 0) {
                    const visibleSelectedCount = visible.filter((checkbox) => checkbox.checked).length;
                    selectAll.checked = visibleSelectedCount === visible.length;
                    selectAll.indeterminate = visibleSelectedCount > 0 && visibleSelectedCount < visible.length;
                } else {
                    selectAll.checked = false;
                    selectAll.indeterminate = false;
                }
            }

            exportSelectedBtn.addEventListener('click', function () {
                const ids = selectedIds();

                if (ids.length === 0) {
                    return;
                }

                closeAllDropdowns();

                const params = new URLSearchParams();
                ids.forEach((id) => params.append('token_ids[]', id));
                window.location.href = `${exportBaseUrl}?${params.toString()}`;
            });

            exportCardsSelectedBtn.addEventListener('click', function () {
                const ids = selectedIds();

                if (ids.length === 0) {
                    return;
                }

                closeAllDropdowns();

                const params = new URLSearchParams();
                ids.forEach((id) => params.append('token_ids[]', id));
                window.location.href = `${exportCardsBaseUrl}?${params.toString()}`;
            });

            bulkVerifyBtn.addEventListener('click', function () {
                const count = selectedIds().length;

                if (count === 0) {
                    return;
                }

                closeAllDropdowns();

                if (bulkVerifyConfirmCount) {
                    bulkVerifyConfirmCount.textContent = count.toLocaleString();
                }

                openModal('bulk-verify-confirm');
            });

            bulkUnverifyBtn.addEventListener('click', function () {
                const count = selectedIds().length;

                if (count === 0) {
                    return;
                }

                closeAllDropdowns();

                if (bulkUnverifyConfirmCount) {
                    bulkUnverifyConfirmCount.textContent = count.toLocaleString();
                }

                openModal('bulk-unverify-confirm');
            });

            bulkDeleteBtn.addEventListener('click', function () {
                const count = selectedIds().length;

                if (count === 0) {
                    return;
                }

                closeAllDropdowns();

                if (bulkDeleteConfirmCount) {
                    bulkDeleteConfirmCount.textContent = count.toLocaleString();
                }

                openModal('bulk-delete-confirm');
            });

            if (bulkVerifyConfirmBtn && bulkActionsForm) {
                bulkVerifyConfirmBtn.addEventListener('click', function () {
                    bulkActionsForm.action = bulkVerifyUrl;
                    bulkActionsForm.submit();
                });
            }

            if (bulkUnverifyConfirmBtn && bulkActionsForm) {
                bulkUnverifyConfirmBtn.addEventListener('click', function () {
                    bulkActionsForm.action = bulkUnverifyUrl;
                    bulkActionsForm.submit();
                });
            }

            if (verifyAllBtn) {
                verifyAllBtn.addEventListener('click', function () {
                    closeAllDropdowns();
                    openModal('verify-all-confirm');
                });
            }

            if (unverifyAllBtn) {
                unverifyAllBtn.addEventListener('click', function () {
                    closeAllDropdowns();
                    openModal('unverify-all-confirm');
                });
            }

            if (verifyAllConfirmBtn && verifyAllForm) {
                verifyAllConfirmBtn.addEventListener('click', function () {
                    verifyAllForm.submit();
                });
            }

            if (unverifyAllConfirmBtn && unverifyAllForm) {
                unverifyAllConfirmBtn.addEventListener('click', function () {
                    unverifyAllForm.submit();
                });
            }

            if (bulkDeleteConfirmBtn && bulkActionsForm) {
                bulkDeleteConfirmBtn.addEventListener('click', function () {
                    bulkActionsForm.action = bulkDeleteUrl;
                    bulkActionsForm.submit();
                });
            }

            selectAll.addEventListener('change', function () {
                visibleCheckboxes().forEach((checkbox) => {
                    checkbox.checked = selectAll.checked;
                });
                updateBulkDeleteState();
            });

            if (tokenTableBody) {
                tokenTableBody.addEventListener('change', function (event) {
                    if (event.target.matches('.token-select')) {
                        updateBulkDeleteState();
                    }
                });
            }

            document.addEventListener('admin-tokens:updated', function () {
                filterTokens();
                updateBulkDeleteState();
            });

            updateBulkDeleteState();
        })();
    </script>
@endpush
