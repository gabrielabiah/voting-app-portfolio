<div class="results-page-header no-print">
    <div>
        <h1 style="margin-bottom: 0.25rem;">Election results</h1>
        <p class="text-muted mb-0">Live dashboard</p>
    </div>
    <div class="results-page-header__actions">
        <button
            type="button"
            class="btn btn--outline btn--icon"
            data-fullscreen-toggle
            aria-pressed="false"
            aria-label="Enter fullscreen"
            title="Fullscreen"
        >
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M8 3H5a2 2 0 0 0-2 2v3"></path>
                <path d="M21 8V5a2 2 0 0 0-2-2h-3"></path>
                <path d="M3 16v3a2 2 0 0 0 2 2h3"></path>
                <path d="M16 21h3a2 2 0 0 0 2-2v-3"></path>
            </svg>
        </button>
        <button type="button" class="btn btn--primary" onclick="window.print()">Print / PDF</button>
    </div>
</div>

<button
    type="button"
    class="results-fullscreen-exit btn--icon no-print"
    data-fullscreen-toggle
    aria-pressed="true"
    aria-label="Exit fullscreen"
    title="Exit fullscreen"
    hidden
>
    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M4 14h6v6"></path>
        <path d="M20 10h-6V4"></path>
        <path d="M14 10l7-7"></path>
        <path d="M3 21l7-7"></path>
    </svg>
</button>
