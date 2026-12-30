<section id="tokens" class="settings-section panel panel--flat settings-anchor">
    <div class="panel__body">
        <h2 class="settings-section__title">Token generation</h2>
        <p class="text-muted settings-section__intro">
            Control auto-generated token and PIN lengths, plus the printable PDF card layout used when exporting tokens.
        </p>

        <form method="post" action="{{ route('admin.configuration.tokens') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="token_length">Token length</label>
                <input
                    type="number"
                    name="token_length"
                    id="token_length"
                    class="form-control"
                    min="4"
                    max="20"
                    value="{{ old('token_length', $settings->token_length ?? 6) }}"
                    required
                >
                <p class="text-muted field-hint">
                    Number of characters used when auto-generating token numbers (for example, 6).
                </p>
                @error('token_length')<p class="text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="pin_length">PIN length</label>
                <input
                    type="number"
                    name="pin_length"
                    id="pin_length"
                    class="form-control"
                    min="4"
                    max="10"
                    value="{{ old('pin_length', $settings->pin_length ?? 4) }}"
                    required
                >
                <p class="text-muted field-hint">
                    Number of digits in each voter PIN (for example, 4). Applies to new tokens and regenerated PINs.
                </p>
                @error('pin_length')<p class="text-danger">{{ $message }}</p>@enderror
            </div>

            <h3 class="settings-section__subtitle">PDF card export</h3>
            <p class="text-muted field-hint">
                These settings apply when you export printable token cards from the Tokens page.
                Current layout:
                <strong>{{ (int) ($settings->token_card_pdf_columns ?? 3) }}&times;{{ (int) ($settings->token_card_pdf_rows ?? 6) }}</strong>
                ({{ (int) ($settings->token_card_pdf_columns ?? 3) * (int) ($settings->token_card_pdf_rows ?? 6) }} cards per page).
            </p>

            <div class="settings-form-grid">
                <div class="form-group">
                    <label class="form-label" for="token_card_pdf_columns">Columns per page</label>
                    <input
                        type="number"
                        name="token_card_pdf_columns"
                        id="token_card_pdf_columns"
                        class="form-control"
                        min="2"
                        max="5"
                        value="{{ old('token_card_pdf_columns', $settings->token_card_pdf_columns ?? 3) }}"
                        required
                    >
                    <p class="text-muted field-hint">Cards across each row (2–5).</p>
                    @error('token_card_pdf_columns')<p class="text-danger">{{ $message }}</p>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="token_card_pdf_rows">Rows per page</label>
                    <input
                        type="number"
                        name="token_card_pdf_rows"
                        id="token_card_pdf_rows"
                        class="form-control"
                        min="3"
                        max="10"
                        value="{{ old('token_card_pdf_rows', $settings->token_card_pdf_rows ?? 6) }}"
                        required
                    >
                    <p class="text-muted field-hint">Card rows on each page (3–10).</p>
                    @error('token_card_pdf_rows')<p class="text-danger">{{ $message }}</p>@enderror
                </div>
            </div>

            <button type="submit" class="btn btn--primary">Save token settings</button>
        </form>
    </div>
</section>
