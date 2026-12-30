<section id="theme" class="settings-section panel panel--flat settings-anchor">
    <div class="panel__body">
        <h2 class="settings-section__title">System theme</h2>
        <p class="text-muted settings-section__intro">
            Choose a color palette for the admin, EC, staff, and voter portals. Changes apply across the entire system.
        </p>

        <form method="post" action="{{ route('admin.configuration.theme') }}">
            @csrf

            <fieldset class="settings-fieldset">
                <legend class="form-label settings-fieldset__legend">Theme</legend>

                <div class="theme-options">
                    @foreach ($themes as $key => $theme)
                        <label class="theme-option">
                            <input
                                type="radio"
                                name="theme"
                                value="{{ $key }}"
                                {{ old('theme', $settings->theme ?? 'default') === $key ? 'checked' : '' }}
                                required
                            >
                            <span class="theme-option__card">
                                <span class="theme-option__swatches" aria-hidden="true">
                                    @foreach ($theme['swatches'] as $color)
                                        <span class="theme-option__swatch" style="background: {{ $color }}"></span>
                                    @endforeach
                                </span>
                                <span class="theme-option__preview" data-theme-preview="{{ $key }}" aria-hidden="true">
                                    <span class="theme-option__preview-bar"></span>
                                    <span class="theme-option__preview-body">
                                        <span class="theme-option__preview-btn"></span>
                                    </span>
                                </span>
                                <span class="theme-option__label">{{ $theme['label'] }}</span>
                                <span class="theme-option__description text-muted">{{ $theme['description'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('theme')<p class="text-danger">{{ $message }}</p>@enderror
            </fieldset>

            <button type="submit" class="btn btn--primary">Apply theme</button>
        </form>
    </div>
</section>
