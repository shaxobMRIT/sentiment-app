document.addEventListener('DOMContentLoaded', () => {
    const inputText   = document.getElementById('inputText');
    const charCount   = document.getElementById('charCount');
    const analyzeBtn  = document.getElementById('analyzeBtn');
    const clearBtn    = document.getElementById('clearBtn');
    const errorBox    = document.getElementById('errorBox');
    const placeholder = document.getElementById('placeholderState');
    const loadingEl   = document.getElementById('loadingState');
    const resultEl    = document.getElementById('resultState');

    inputText?.addEventListener('input', () => { charCount.textContent = inputText.value.length; });

    document.querySelectorAll('.example-tag').forEach(btn => {
        btn.addEventListener('click', () => {
            inputText.value = btn.dataset.text;
            charCount.textContent = btn.dataset.text.length;
            inputText.focus();
        });
    });

    clearBtn?.addEventListener('click', () => {
        inputText.value = '';
        charCount.textContent = '0';
        errorBox.style.display = 'none';
        showState('placeholder');
    });

    analyzeBtn?.addEventListener('click', doAnalyze);
    inputText?.addEventListener('keydown', e => { if (e.ctrlKey && e.key === 'Enter') doAnalyze(); });

    async function doAnalyze() {
        const text = inputText?.value.trim();
        if (!text) { showError('Iltimos, matn kiriting.'); return; }

        errorBox.style.display = 'none';
        analyzeBtn.disabled = true;
        showState('loading');

        try {
            const res  = await fetch(ANALYZE_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: JSON.stringify({ text }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || json.errors?.text?.[0] || 'Xatolik yuz berdi.');
            renderResult(json.data, text);
        } catch (err) {
            showState('placeholder');
            showError(err.message);
        } finally {
            analyzeBtn.disabled = false;
        }
    }

    function renderResult(data, originalText) {
        const icons  = { positive: '😊', negative: '😔', neutral: '😐', mixed: '😕' };
        const labels = { positive: 'Ijobiy', negative: 'Salbiy', neutral: 'Neytral', mixed: 'Aralash' };
        const conf   = Math.round(data.confidence);

        document.getElementById('sentimentDisplay').className = `sentiment-display s-${data.sentiment}`;
        document.getElementById('sentimentIcon').textContent  = icons[data.sentiment] ?? '😐';
        document.getElementById('sentimentLabel').textContent = labels[data.sentiment] ?? data.sentiment;
        document.getElementById('ratingBadge').textContent    = data.rating ?? '';
        document.getElementById('confVal').textContent        = conf + '%';
        setTimeout(() => { document.getElementById('confFill').style.width = conf + '%'; }, 60);

        const emotionsRow = document.getElementById('emotionsRow');
        emotionsRow.innerHTML = (data.emotions ?? []).map(e =>
            `<div class="emotion-chip"><span class="e-emoji">${e.emoji}</span>${e.label}</div>`
        ).join('');

        document.getElementById('summaryText').textContent = data.summary ?? '';
        document.getElementById('resultTime').textContent  =
            new Date().toLocaleTimeString('uz-UZ', { hour: '2-digit', minute: '2-digit' });

        showState('result');
        prependCard(data, originalText);
    }

    function prependCard(data, text) {
        const grid = document.getElementById('historyGrid');
        if (!grid) return;
        grid.style.display = 'grid';

        const labels = { positive: '+ Ijobiy', negative: '− Salbiy', neutral: '○ Neytral' };
        const div = document.createElement('div');
        div.className = 'history-card';
        div.innerHTML = `
            <div class="hcard-top">
                <span class="hbadge hbadge--${data.sentiment}">${labels[data.sentiment] ?? data.sentiment}</span>
                <span class="hconf">${Math.round(data.confidence)}%</span>
            </div>
            <p class="htext">${text.substring(0,70)}${text.length>70?'…':''}</p>
            <div class="hfooter"><span class="htime">Hozir</span><button class="hdel">×</button></div>`;
        grid.prepend(div);
        const cards = grid.querySelectorAll('.history-card');
        if (cards.length > 10) cards[cards.length - 1].remove();

        const section = document.querySelector('.history-section');
        if (section) section.style.display = 'block';
    }

    document.addEventListener('click', async e => {
        const btn = e.target.closest('.hdel');
        if (!btn) return;
        const card = btn.closest('.history-card');
        const id   = card?.dataset?.id;
        if (id) {
            await fetch(`/history/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }).catch(() => {});
        }
        card?.remove();
    });

    function showState(state) {
        placeholder && (placeholder.style.display = state === 'placeholder' ? 'block' : 'none');
        loadingEl   && (loadingEl.style.display   = state === 'loading'     ? 'block' : 'none');
        resultEl    && (resultEl.style.display     = state === 'result'      ? 'block' : 'none');
    }

    function showError(msg) {
        errorBox.textContent = msg;
        errorBox.style.display = 'block';
    }
});
