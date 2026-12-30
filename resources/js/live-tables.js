function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

function renderAdminTokenRows(tokens, csrfToken) {
    if (tokens.length === 0) {
        return '<tr id="token-empty-row"><td colspan="7" class="text-muted">No tokens registered yet.</td></tr>';
    }

    return tokens.map((token, index) => {
        const activationCode = token.activation_code
            ? `<code style="font-size: 0.85em;">${escapeHtml(token.activation_code)}</code>`
            : '<span class="text-muted">—</span>';

        const reactivateForm = token.can_reactivate
            ? `<form action="${escapeHtml(token.reactivate_url)}" method="post" class="inline-form" onsubmit="return confirm('Generate a new PIN for this token?');">
                    <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                    <button type="submit" class="btn btn--warning btn--sm">New PIN</button>
               </form>`
            : '';

        const searchText = escapeHtml(`${token.ref_number} ${token.activation_code ?? ''}`.toLowerCase());

        return `<tr class="token-row" data-search-text="${searchText}">
            <td>
                <input type="checkbox" name="token_ids[]" value="${token.id}" form="bulk-actions-form" class="token-select" aria-label="Select token ${escapeHtml(token.ref_number)}">
            </td>
            <td>${index + 1}</td>
            <td><code style="font-size: 0.85em;">${escapeHtml(token.ref_number)}</code></td>
            <td>${activationCode}</td>
            <td>${token.activated ? 'Yes' : 'No'}</td>
            <td>${token.has_voted ? 'Yes' : 'No'}</td>
            <td class="table-actions">
                <div class="cell-flex">
                ${reactivateForm}
                <form action="${escapeHtml(token.destroy_url)}" method="post" class="inline-form" onsubmit="return confirm('Delete this token?');">
                    <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="btn btn--danger btn--sm">Delete</button>
                </form>
                </div>
            </td>
        </tr>`;
    }).join('');
}

function renderVoteRows(rows, columns) {
    if (rows.length === 0) {
        return `<tr><td colspan="${columns}" class="text-muted">No votes have been cast yet.</td></tr>`;
    }

    return rows.map((row, index) => {
        const activationCode = row.activation_code
            ? `<code style="font-size: 0.85em;">${escapeHtml(row.activation_code)}</code>`
            : '<span class="text-muted">—</span>';

        const activationCell = columns === 5
            ? `<td>${activationCode}</td>`
            : '';

        return `<tr>
        <td>${index + 1}</td>
        <td><code style="font-size: 0.85em;">${escapeHtml(row.ref_number)}</code></td>
        ${activationCell}
        <td class="text-muted">${escapeHtml(row.voted_at)}</td>
        <td>${escapeHtml(row.voted_device)}</td>
    </tr>`;
    }).join('');
}

function renderEcVoteRows(rows) {
    return renderVoteRows(rows, 4);
}

function renderAdminVoteRows(rows) {
    return renderVoteRows(rows, 5);
}

function renderEcTokenRows(tokens) {
    if (tokens.length === 0) {
        return '<tr id="ec-token-empty-row"><td colspan="5" class="text-muted">No tokens registered yet.</td></tr>';
    }

    return tokens.map((token, index) => {
        const pin = token.pin
            ? `<code style="font-size: 0.85em;">${escapeHtml(token.pin)}</code>`
            : '<span class="text-muted">—</span>';
        const searchText = escapeHtml(`${token.ref_number} ${token.pin ?? ''}`.toLowerCase());

        return `<tr class="token-row" data-search-text="${searchText}">
            <td>${index + 1}</td>
            <td><code style="font-size: 0.85em;">${escapeHtml(token.ref_number)}</code></td>
            <td>${pin}</td>
            <td>${token.activated ? 'Yes' : 'No'}</td>
            <td>${token.has_voted ? 'Yes' : 'No'}</td>
        </tr>`;
    }).join('');
}

const renderers = {
    'admin-tokens': (tbody, data) => {
        const selectedIds = new Set(
            Array.from(tbody.querySelectorAll('.token-select:checked')).map((input) => input.value),
        );

        tbody.innerHTML = renderAdminTokenRows(data.tokens, tbody.dataset.csrfToken ?? '');
        tbody.insertAdjacentHTML(
            'beforeend',
            '<tr id="token-no-results-row" hidden><td colspan="7" class="text-muted">No tokens match your search.</td></tr>',
        );

        tbody.querySelectorAll('.token-select').forEach((input) => {
            if (selectedIds.has(input.value)) {
                input.checked = true;
            }
        });

        document.dispatchEvent(new CustomEvent('admin-tokens:updated', { detail: { total: data.tokens.length } }));
    },
    'ec-votes': (tbody, data) => {
        tbody.innerHTML = renderEcVoteRows(data.rows);
    },
    'admin-votes': (tbody, data) => {
        tbody.innerHTML = renderAdminVoteRows(data.rows);
    },
    'ec-tokens': (tbody, data) => {
        tbody.innerHTML = renderEcTokenRows(data.tokens);
        tbody.insertAdjacentHTML(
            'beforeend',
            '<tr id="ec-token-no-results-row" hidden><td colspan="5" class="text-muted">No tokens match your search.</td></tr>',
        );
        document.dispatchEvent(new CustomEvent('ec-tokens:updated'));
    },
};

function startLiveTablePolling(tbody) {
    const feedUrl = tbody.dataset.liveFeed;
    const type = tbody.dataset.liveType;
    const interval = Number(tbody.dataset.liveInterval || 3000);
    const renderer = renderers[type];

    if (!feedUrl || !renderer) {
        return;
    }

    let lastSnapshot = '';
    let timerId = null;

    const poll = async () => {
        if (document.hidden) {
            return;
        }

        try {
            const response = await fetch(feedUrl, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            const snapshot = JSON.stringify(data);

            if (snapshot === lastSnapshot) {
                return;
            }

            lastSnapshot = snapshot;
            renderer(tbody, data);
        } catch (error) {
            return;
        }
    };

    const start = () => {
        if (timerId !== null) {
            return;
        }

        poll();
        timerId = window.setInterval(poll, interval);
    };

    const stop = () => {
        if (timerId === null) {
            return;
        }

        window.clearInterval(timerId);
        timerId = null;
    };

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
        } else {
            poll();
            start();
        }
    });

    start();
}

document.querySelectorAll('[data-live-feed]').forEach(startLiveTablePolling);
