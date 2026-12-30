<section id="maintenance" class="settings-anchor">
<div class="settings-danger-zone panel panel--flat">
    <div class="settings-danger-zone__header">Danger zone</div>
    <div class="panel__body">
        <h2 class="settings-section__title">Reset election data</h2>
        <p class="text-muted settings-section__intro">
            Clear pilot or test data before a new voting exercise. Your admin password is required to confirm.
        </p>

        <form method="post" action="{{ route('admin.reset.store') }}" onsubmit="return confirmReset();">
            @csrf

            <fieldset class="settings-fieldset">
                <legend class="form-label settings-fieldset__legend">Reset type</legend>

                <label class="reset-option">
                    <input type="radio" name="reset_type" value="votes" {{ old('reset_type', 'votes') === 'votes' ? 'checked' : '' }} required>
                    <span>
                        <strong>Reset votes and activation codes</strong>
                        <span class="text-muted reset-option__hint">
                            Deletes all recorded votes and clears verification status. PINs stay on the tokens so you can verify them again for another round.
                        </span>
                    </span>
                </label>

                <label class="reset-option">
                    <input type="radio" name="reset_type" value="full" {{ old('reset_type') === 'full' ? 'checked' : '' }} required>
                    <span>
                        <strong>Reset entire election data</strong>
                        <span class="text-muted reset-option__hint">
                            Deletes all positions, candidates, voters, votes, and candidate photos. Admin and EC staff accounts are kept.
                        </span>
                    </span>
                </label>
                @error('reset_type')<p class="text-danger">{{ $message }}</p>@enderror
            </fieldset>

            <div class="form-group">
                <label class="form-label" for="password">Admin password</label>
                <input type="password" name="password" id="password" class="form-control" required autocomplete="current-password">
                @error('password')<p class="text-danger">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="btn btn--danger">Confirm reset</button>
        </form>
    </div>
</div>
</section>

@push('scripts')
    <script>
        function confirmReset() {
            const selected = document.querySelector('input[name="reset_type"]:checked');
            if (!selected) {
                return false;
            }

            const message = selected.value === 'full'
                ? 'This will permanently delete all positions, candidates, voters, votes, and candidate photos. Continue?'
                : 'This will permanently delete all votes and clear every voter activation code. Continue?';

            return window.confirm(message);
        }
    </script>
@endpush
