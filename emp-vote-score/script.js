// Reads the server-validated employee + CSRF token that vote.php injected
// via window.__APP_DATA__ before this file loads.
const APP_DATA = window.__APP_DATA__ || {};
const EMPLOYEE = APP_DATA.employee;
const API_BASE = APP_DATA.apiBase || 'api';
const csrf = { token: APP_DATA.csrfToken || '' };

let currentSubmission = { score: 0, comment: '', tags: [] };

// Tags, comment placeholder, tier title, and comment suggestions all
// change based on the star rating selected.
const TAG_SETS = {
    1: {
        title: 'Terrible / Very Poor',
        placeholder: 'Tell us what went wrong...',
        tags: [
            { emoji: '❌', label: 'Rude Behavior' },
            { emoji: '⏳', label: 'Extremely Slow' },
            { emoji: '📉', label: 'Unprofessional' },
            { emoji: '⚠️', label: 'Unsafe' },
            { emoji: '🧹', label: 'Unclean' },
        ],
        suggestions: [
            'The service was completely unacceptable and below basic expectations.',
            'Very disappointed with the attitude and the massive delay.',
        ],
    },
    2: {
        title: 'Could Be Better',
        placeholder: 'What could be better?',
        tags: [
            { emoji: '⏱️', label: 'Late Arrival' },
            { emoji: '😐', label: 'Unresponsive' },
            { emoji: '📦', label: 'Missing Items' },
            { emoji: '🗂️', label: 'Disorganized' },
            { emoji: '🔧', label: 'Needs Improvement' },
        ],
        suggestions: [
            'The experience had a lot of issues. It could definitely be improved.',
            'Basic requirements were met, but the quality was lacking.',
        ],
    },
    3: {
        title: 'Average / Okay',
        placeholder: 'How can we improve?',
        tags: [
            { emoji: '📋', label: 'Standard Service' },
            { emoji: '⏰', label: 'Done on Time' },
            { emoji: '🤷', label: 'Just Okay' },
            { emoji: '🙂', label: 'Fair Attitude' },
            { emoji: '➖', label: 'Average Quality' },
        ],
        suggestions: [
            'Everything went fine, but nothing stood out as exceptional.',
            'An average experience. Not bad, but room for improvement.',
        ],
    },
    4: {
        title: 'Good / Satisfied',
        placeholder: 'What did you like?',
        tags: [
            { emoji: '😊', label: 'Friendly' },
            { emoji: '⚡', label: 'Fast' },
            { emoji: '👍', label: 'Reliable' },
            { emoji: '🧼', label: 'Clean' },
            { emoji: '🙌', label: 'Helpful' },
        ],
        suggestions: [
            'Great service! Very satisfied with the outcome and speed.',
            'Everything went smoothly and they did a really good job.',
        ],
    },
    5: {
        title: 'Excellent / Outstanding',
        placeholder: 'Share your amazing experience!',
        tags: [
            { emoji: '🌟', label: 'Exceptional' },
            { emoji: '🚀', label: 'Super Fast' },
            { emoji: '🏆', label: 'Highly Professional' },
            { emoji: '✨', label: 'Spotless' },
            { emoji: '😇', label: 'Extremely Helpful' },
        ],
        suggestions: [
            'Absolutely fantastic experience! Exceeded all my expectations.',
            'Perfect service from start to finish. Highly recommended!',
        ],
    },
};

const tagContainer = document.getElementById('tag-container');
const suggestionContainer = document.getElementById('comment-suggestions');
const txArea = document.getElementById('feedback-comment');

function renderTagsForScore(score) {
    const config = TAG_SETS[score];
    if (!config) return;

    currentSubmission.tags = []; // previous score's tags no longer apply

    tagContainer.innerHTML = config.tags.map(t => `
        <button type="button" class="tag-chip flex items-center gap-1 px-3 py-1.5 border border-primary text-primary rounded-full font-label-md text-label-md transition-colors" data-tag="${t.label}">
            <span>${t.emoji}</span>${t.label}
        </button>
    `).join('');

    suggestionContainer.innerHTML = config.suggestions.map(s => `
        <button type="button" class="comment-suggestion w-full text-left px-3 py-2 bg-surface-container-low hover:bg-surface-container border border-outline-variant/50 rounded-xl font-body-md text-body-md text-on-surface-variant transition-colors">"${s}"</button>
    `).join('');

    txArea.placeholder = config.placeholder;
}

// Event delegation: chips are re-rendered per score, so listeners attach
// to the (stable) container rather than the (regenerated) buttons.
tagContainer.addEventListener('click', (event) => {
    const chip = event.target.closest('.tag-chip');
    if (!chip) return;

    const tagValue = chip.getAttribute('data-tag');
    chip.classList.toggle('bg-primary-container');
    chip.classList.toggle('text-on-primary-container');

    if (chip.classList.contains('bg-primary-container')) {
        currentSubmission.tags.push(tagValue);
    } else {
        currentSubmission.tags = currentSubmission.tags.filter(t => t !== tagValue);
    }
});

// Tapping a suggestion fills the textarea; the customer can still edit it.
suggestionContainer.addEventListener('click', (event) => {
    const btn = event.target.closest('.comment-suggestion');
    if (!btn) return;

    txArea.value = btn.textContent.replace(/^"|"$/g, '');
    document.getElementById('char-count').textContent = txArea.value.length;
    txArea.focus();
});

const v1Stars = document.querySelectorAll('.v1-star-btn');
const v1Label = document.getElementById('v1-rating-label');
const v1Next = document.getElementById('v1-next-btn');

v1Stars.forEach((star, idx) => {
    star.addEventListener('click', () => {
        currentSubmission.score = idx + 1;
        v1Stars.forEach((s, i) => {
            const icon = s.querySelector('span');
            const filled = i <= idx;
            // Both classes must be toggled together: leaving text-outline-variant
            // (gray) on a filled star lets it win the cascade over star-active
            // since Tailwind's CDN styles load after style.css.
            icon.classList.toggle('star-active', filled);
            icon.classList.toggle('text-outline-variant', !filled);
        });
        v1Label.textContent = TAG_SETS[idx + 1].title;
        v1Label.classList.remove('opacity-0');
        v1Next.classList.remove('opacity-50', 'cursor-not-allowed');
        v1Next.removeAttribute('disabled');
    });
});

v1Next.addEventListener('click', () => {
    if (currentSubmission.score === 0) return; // guard, button should already be disabled
    document.getElementById('view-1').classList.add('hidden-view');
    document.getElementById('view-2').classList.remove('hidden-view');

    renderTagsForScore(currentSubmission.score);

    const starsDisplay = document.getElementById('v2-stars-display');
    starsDisplay.innerHTML = '';
    for (let i = 1; i <= 5; i++) {
        starsDisplay.innerHTML += `<span class="material-symbols-outlined text-[#FACC15] text-[18px] ${i <= currentSubmission.score ? 'filled-icon' : ''}">star</span>`;
    }
    starsDisplay.innerHTML += `<span class="font-label-md text-label-md text-on-surface-variant ml-2">${currentSubmission.score}.0 ${TAG_SETS[currentSubmission.score].title}</span>`;
});

document.getElementById('v2-back').addEventListener('click', () => {
    document.getElementById('view-2').classList.add('hidden-view');
    document.getElementById('view-1').classList.remove('hidden-view');
});

document.getElementById('v2-close').addEventListener('click', () => {
    window.location.href = 'index.html';
});

txArea.addEventListener('input', () => {
    document.getElementById('char-count').textContent = txArea.value.length;
});

const submitBtn = document.getElementById('submit-btn');

submitBtn.addEventListener('click', async () => {
    // Sent exactly as typed — including empty. We never substitute
    // invented praise for a blank field.
    currentSubmission.comment = txArea.value.trim();

    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';

    let submitSucceeded = false;

    try {
        const saveResponse = await fetch(`${API_BASE}/submit_feedback.PHP`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                employee_id: EMPLOYEE.id,
                score: currentSubmission.score,
                comment: currentSubmission.comment,
                tags: currentSubmission.tags,
                csrf_token: csrf.token,
            }),
        });

        const saveResult = await saveResponse.json();
        if (!saveResponse.ok || saveResult.error) {
            throw new Error(saveResult.error || 'Failed to save feedback');
        }

        // Rotate token so a resubmit reuses a fresh one-time value.
        if (saveResult.csrf_token) csrf.token = saveResult.csrf_token;
        submitSucceeded = true;
    } catch (err) {
        console.error('Submit failed:', err);
        alert("We couldn't save your feedback: " + err.message + '\n\nPlease try again in a moment.');
        return;
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Submit Feedback';
    }

    // Feedback is saved at this point. A dashboard refresh failure is a
    // separate, lower-stakes problem — don't tell the user their vote
    // was lost when it wasn't.
    document.getElementById('view-2').classList.add('hidden-view');
    document.getElementById('view-3').classList.remove('hidden-view');

    try {
        await loadDashboard();
    } catch (err) {
        console.warn('Dashboard refresh after submit failed:', err.message);
    }
});

async function loadDashboard() {
    const res = await fetch(`${API_BASE}/get_reviews.PHP?employee_id=${EMPLOYEE.id}`);
    if (!res.ok) throw new Error('Failed to load dashboard data');
    const data = await res.json();

    document.getElementById('dash-hero-avg').textContent = data.average.toFixed(1);
    document.getElementById('dash-box-avg').textContent = data.average.toFixed(1);
    document.getElementById('dash-hero-count').textContent = `(${data.count} Review${data.count === 1 ? '' : 's'})`;
    document.getElementById('dash-box-count').textContent = `${data.count} Review${data.count === 1 ? '' : 's'}`;

    const heroStars = document.getElementById('dash-hero-stars');
    heroStars.innerHTML = '';
    for (let i = 1; i <= 5; i++) {
        const fillVal = i <= Math.round(data.average) ? 1 : 0;
        heroStars.innerHTML += `<span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' ${fillVal};">star</span>`;
    }

    const streamContainer = document.getElementById('feedback-stream');
    streamContainer.innerHTML = '';

    if (data.reviews.length === 0) {
        streamContainer.innerHTML = `<p class="font-body-md text-body-md text-on-surface-variant text-center py-md">No reviews yet — be the first to leave one.</p>`;
        return;
    }

    data.reviews.forEach(rev => {
        let cardStars = '';
        for (let i = 1; i <= 5; i++) {
            cardStars += `<span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' ${i <= rev.score ? 1 : 0};">star</span>`;
        }
        // Tags AND comment are both escaped — nothing from the server is
        // trusted as pre-safe HTML, even though submit_feedback.PHP
        // already enforces an allow-list on tags server-side.
        const tagsHTML = rev.tags.map(t => `<span class="px-2 py-0.5 bg-primary-fixed text-on-primary-fixed-variant font-label-md text-label-md rounded-full">${escapeHtml(t)}</span>`).join('');
        const commentHTML = rev.comment
            ? `<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">"${escapeHtml(rev.comment)}"</p>`
            : `<p class="font-body-md text-body-md text-outline italic leading-relaxed">No written comment left.</p>`;

        streamContainer.innerHTML += `
            <div class="bg-surface-container-lowest p-md rounded-xl border border-surface-container space-y-sm">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="font-label-lg text-label-lg text-on-surface">${escapeHtml(rev.client)}</p>
                        <p class="font-label-md text-label-md text-outline">${escapeHtml(rev.time)}</p>
                    </div>
                    <div class="flex text-yellow-400">${cardStars}</div>
                </div>
                ${commentHTML}
                <div class="flex flex-wrap gap-xs">${tagsHTML}</div>
            </div>`;
    });
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

document.getElementById('v3-reset').addEventListener('click', () => {
    window.location.href = 'index.html';
});

loadDashboard().catch(err => console.warn('Dashboard preload failed:', err.message));