(function () {
    const body = document.body;
    const url = body.dataset.voterKeepalive;
    const intervalMs = Number(body.dataset.voterKeepaliveInterval || 0);

    if (! url || ! intervalMs) {
        return;
    }

    async function refreshSession() {
        if (document.hidden) {
            return;
        }

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (! response.ok) {
                return;
            }

            const data = await response.json();

            if (data.csrf_token) {
                document.querySelectorAll('input[name="_token"]').forEach((input) => {
                    input.value = data.csrf_token;
                });
            }
        } catch {
            return;
        }
    }

    window.setInterval(refreshSession, intervalMs);

    document.addEventListener('visibilitychange', () => {
        if (! document.hidden) {
            refreshSession();
        }
    });
})();
