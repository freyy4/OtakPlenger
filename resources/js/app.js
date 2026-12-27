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

const scheduleBranchSelect = document.querySelector('[data-schedule-branch]');
const scheduleEditorSelect = document.querySelector('[data-schedule-editor]');
if (scheduleBranchSelect && scheduleEditorSelect) {
    const branchEditorOptions = [...scheduleEditorSelect.querySelectorAll('option[data-branch-id], option[data-workspace-editor="true"]')];
    const filterScheduleEditors = () => {
        const branchId = scheduleBranchSelect.value;
        let currentEditorIsVisible = false;
        for (const option of branchEditorOptions) {
            const visible = Boolean(branchId) && (option.dataset.workspaceEditor === 'true' || option.dataset.branchId === branchId);
            option.hidden = !visible;
            option.disabled = !visible;
            if (visible && option.value === scheduleEditorSelect.value) currentEditorIsVisible = true;
        }
        if (scheduleEditorSelect.value && !currentEditorIsVisible) scheduleEditorSelect.value = '';
        scheduleEditorSelect.disabled = !branchId || branchEditorOptions.every(option => option.disabled);
    };
    scheduleBranchSelect.addEventListener('change', filterScheduleEditors);
    filterScheduleEditors();
}
