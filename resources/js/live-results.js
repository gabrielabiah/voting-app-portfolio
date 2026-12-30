function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

function renderCandidatePhoto(candidate) {
    if (candidate.picture_url) {
        return `<img src="${escapeHtml(candidate.picture_url)}" alt="" class="results-candidate__photo">`;
    }

    const initial = escapeHtml(candidate.name.charAt(0).toUpperCase());

    return `<div class="results-candidate__photo results-candidate__photo--placeholder" aria-hidden="true">${initial}</div>`;
}

function renderCandidateBlock(candidate) {
    const tiedClass = candidate.is_tied ? ' results-candidate--tied' : '';
    const dividerClass = candidate.is_qualifying_divider ? ' results-candidate--qualifying-divider' : '';
    const tiedTag = candidate.is_tied ? '<span class="tag tag--tie">Tied</span>' : '';

    return `<div class="results-candidate${tiedClass}${dividerClass}" data-candidate-id="${candidate.id}">
        <div class="results-candidate__header">
            <div class="results-candidate__identity">
                ${renderCandidatePhoto(candidate)}
                <span class="results-candidate__name">
                    ${escapeHtml(candidate.name.toUpperCase())}
                    ${tiedTag}
                </span>
            </div>
            <span class="results-candidate__vote-count">${escapeHtml(candidate.vote_count_label)}</span>
            <span class="results-candidate__support">${escapeHtml(candidate.support_label)}</span>
        </div>
        <div class="results-candidate__bar" role="progressbar" aria-valuenow="${candidate.percentage}" aria-valuemin="0" aria-valuemax="100" aria-label="${escapeHtml(candidate.name)} voter support">
            <div class="results-candidate__bar-fill" style="width: ${candidate.percentage}%"></div>
        </div>
    </div>`;
}

function renderPositionSection(position) {
    const candidates = position.candidates.map(renderCandidateBlock).join('');

    return `<section class="results-position" data-position-id="${position.id}">
        <h3 class="results-position__title">${escapeHtml(position.name.toUpperCase())}</h3>
        ${candidates}
    </section>`;
}

function renderRecentVotes(recentVotes) {
    if (recentVotes.length === 0) {
        return '<li class="results-recent-list__empty">No votes have been cast yet.</li>';
    }

    return recentVotes.map((vote) => {
        const datetime = vote.voted_at_iso ? ` datetime="${escapeHtml(vote.voted_at_iso)}"` : '';

        return `<li class="results-recent-list__item">
        <code class="results-recent-list__token">${escapeHtml(vote.ref_number)}</code>
        <time class="results-recent-list__time"${datetime}>${escapeHtml(vote.voted_at)}</time>
    </li>`;
    }).join('');
}

function updateResults(container, data) {
    const stats = data.stats;

    const setText = (id, value) => {
        const element = container.querySelector(`#${id}`);

        if (element) {
            element.textContent = value;
        }
    };

    setText('stat-total-voters', Number(stats.total_voters).toLocaleString());
    setText('stat-verified-voters', Number(stats.verified_voters).toLocaleString());
    setText('stat-votes-cast', Number(stats.votes_cast).toLocaleString());
    setText('stat-total-selections', Number(stats.total_vote_rows).toLocaleString());
    setText('stat-max-votes-per-voter', Number(stats.max_selections_per_voter).toLocaleString());
    setText('stat-turnout', stats.turnout_formatted);
    setText('verification-meta', stats.verification_label);

    const verificationFill = container.querySelector('#verification-bar-fill');
    const verificationLabel = container.querySelector('#verification-bar-label');

    if (verificationFill) {
        verificationFill.style.width = `${stats.verification_progress}%`;
        verificationFill.setAttribute('aria-valuenow', stats.verification_progress);
    }

    if (verificationLabel) {
        verificationLabel.textContent = stats.verification_progress_formatted;
    }

    const livePositions = container.querySelector('#live-positions');

    if (livePositions) {
        livePositions.innerHTML = data.positions.map(renderPositionSection).join('');
    }

    const recentVotesList = container.querySelector('#recent-votes-list');

    if (recentVotesList) {
        recentVotesList.innerHTML = renderRecentVotes(data.recentVotes);
    }
}

function startLiveResultsPolling(container) {
    const feedUrl = container.dataset.liveResultsFeed;
    const interval = Number(container.dataset.liveResultsInterval || 3000);

    if (!feedUrl) {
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
            updateResults(container, data);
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

document.querySelectorAll('[data-live-results-feed]').forEach(startLiveResultsPolling);
