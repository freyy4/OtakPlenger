document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { event.preventDefault(); return; }
    if (form.hasAttribute('data-download') || form.method.toLowerCase() !== 'post') return;
    const button = event.submitter;
    if (button) { button.disabled = true; button.dataset.originalText = button.textContent; button.textContent = form.dataset.loading || 'Memproses…'; }
    if (form.dataset.loading) { const status = document.createElement('p'); status.className = 'loading-status'; status.setAttribute('role', 'status'); status.textContent = form.dataset.loading; form.append(status); }
});
window.addEventListener('pageshow', () => { document.querySelectorAll('button[data-original-text]').forEach(button => { button.disabled = false; button.textContent = button.dataset.originalText; }); });
document.querySelector('[data-copy-caption]')?.addEventListener('click', async () => {
    const text = [...document.querySelectorAll('#caption-result textarea')].map(el => el.value).join('\n\n');
    const status = document.querySelector('#copy-status');
    try { await navigator.clipboard.writeText(text); status.textContent = 'Hasil disalin.'; } catch { status.textContent = 'Salin manual dari kolom hasil; clipboard tidak tersedia.'; }
});
