(() => {
  const $ = (sel) => document.querySelector(sel);
  function setStatus(msg) { const el = $('#aisw-status'); if (el) el.textContent = msg || ''; }
  async function runSearch() {
    const q = $('#aisw-q')?.value?.trim();
    const ai = $('#aisw-ai')?.checked;
    if (!q) { setStatus(''); return; }
    setStatus('Searching...');
    const url = new URL((window.AISW?.rest?.base || '') + '/search');
    url.searchParams.set('q', q);
    url.searchParams.set('mode', ai ? 'ai' : 'basic');
    try {
      const res = await fetch(url, { headers: { 'X-WP-Nonce': window.AISW?.rest?.nonce || '' } });
      const data = await res.json();
      renderResults(data);
      setStatus('');
    } catch (e) {
      setStatus('Error performing search');
      console.error(e);
    }
  }
  function renderResults(data) {
    const cont = $('#aisw-results');
    const disc = $('#aisw-disclaimer');
    if (!cont) return;
    cont.innerHTML = '';
    (data?.results || []).forEach(r => {
      const div = document.createElement('div');
      div.className = 'aisw-item';
      div.innerHTML = `<a href="${r.url}" target="_blank" rel="noopener">${r.title || r.url}</a>` +
        (r.summary ? `<div class="aisw-snippet">${r.summary}</div>` : '');
      cont.appendChild(div);
    });
    if (disc) disc.textContent = data?.disclaimer || '';
  }
  function init() {
    const go = $('#aisw-go');
    const q = $('#aisw-q');
    if (go) go.addEventListener('click', runSearch);
    if (q) q.addEventListener('keydown', (e) => { if (e.key === 'Enter') runSearch(); });
  }
  document.addEventListener('DOMContentLoaded', init);
})();

