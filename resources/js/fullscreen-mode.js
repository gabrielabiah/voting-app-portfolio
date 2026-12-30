function isFullscreenActive() {
    return document.body.classList.contains('results-fullscreen');
}

function updateFullscreenButtons() {
    const active = isFullscreenActive();

    document.querySelectorAll('[data-fullscreen-toggle]').forEach((button) => {
        const isExitButton = button.classList.contains('results-fullscreen-exit');

        if (isExitButton) {
            button.hidden = !active;
        } else {
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        }
    });
}

async function enterFullscreen() {
    document.body.classList.add('results-fullscreen');

    if (!document.fullscreenElement && document.documentElement.requestFullscreen) {
        try {
            await document.documentElement.requestFullscreen();
        } catch (error) {
            return;
        }
    }

    updateFullscreenButtons();
}

async function exitFullscreen() {
    document.body.classList.remove('results-fullscreen');

    if (document.fullscreenElement && document.exitFullscreen) {
        try {
            await document.exitFullscreen();
        } catch (error) {
            return;
        }
    }

    updateFullscreenButtons();
}

async function toggleFullscreen() {
    if (isFullscreenActive()) {
        await exitFullscreen();
    } else {
        await enterFullscreen();
    }
}

document.addEventListener('fullscreenchange', () => {
    if (!document.fullscreenElement && isFullscreenActive()) {
        document.body.classList.remove('results-fullscreen');
        updateFullscreenButtons();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && isFullscreenActive() && !document.fullscreenElement) {
        exitFullscreen();
    }
});

document.querySelectorAll('[data-fullscreen-toggle]').forEach((button) => {
    button.addEventListener('click', toggleFullscreen);
});

updateFullscreenButtons();
