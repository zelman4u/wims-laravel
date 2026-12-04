import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Tables already using server pagination keep their own controls.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table[data-table-tools]').forEach((table, index) => {
        const body = table.tBodies[0];
        if (!body) return;
        const controls = document.createElement('div');
        controls.className = 'table-tools d-flex flex-wrap align-items-center gap-2 p-3';
        const input = document.createElement('input');
        input.type = 'search';
        input.className = 'form-control form-control-sm w-auto flex-grow-1';
        input.id = `table-search-${index}`;
        input.placeholder = 'Search this table';
        const label = document.createElement('label');
        label.htmlFor = input.id;
        label.textContent = 'Search';
        label.className = 'small';
        const summary = document.createElement('span');
        summary.className = 'small text-muted';
        summary.setAttribute('aria-live', 'polite');
        const makeButton = (text, path) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-outline-secondary';
            button.innerHTML = `<svg class="button-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="${path}"/></svg>`;
            button.append(document.createTextNode(text));
            return button;
        };
        const clear = makeButton('Clear', 'm6 6 12 12M6 18 18 6');
        const previous = makeButton('Previous', 'm15 6-6 6 6 6');
        const next = makeButton('Next', 'm9 6 6 6-6 6');
        const empty = document.createElement('div');
        empty.className = 'text-muted text-center p-3';
        empty.textContent = 'No matching records.';
        empty.hidden = true;
        const pagination = document.createElement('div');
        pagination.className = 'table-pagination d-flex flex-wrap align-items-center gap-2 p-3 border-top';
        pagination.append(summary, previous, next);
        controls.append(label, input, clear);
        table.before(controls);
        table.after(empty, pagination);
        let page = 1;
        const render = () => {
            const rows = Array.from(body.rows);
            const dataRows = rows.filter(row => !row.querySelector('td[colspan]'));
            const term = input.value.trim().toLocaleLowerCase();
            const matches = dataRows.filter(row => Array.from(row.cells).some(cell => {
                if (cell.hasAttribute('data-row-number')) return false;
                const text = cell.cloneNode(true);
                text.querySelectorAll('form, button, select').forEach(node => node.remove());
                return text.textContent.toLocaleLowerCase().includes(term);
            }));
            const pages = Math.max(1, Math.ceil(matches.length / 10));
            matches.forEach((row, index) => {
                const number = row.querySelector('[data-row-number]');
                if (number) number.textContent = index + 1;
            });
            page = Math.min(page, pages);
            rows.forEach(row => { row.hidden = true; });
            matches.slice((page - 1) * 10, page * 10).forEach(row => { row.hidden = false; });
            if (!dataRows.length && !term) rows.forEach(row => { row.hidden = false; });
            empty.hidden = matches.length > 0 || (!dataRows.length && !term);
            summary.textContent = `${matches.length} records · Page ${page} of ${pages} · 10 rows per page`;
            previous.disabled = page <= 1;
            next.disabled = page >= pages;
        };
        input.addEventListener('input', () => { page = 1; render(); });
        clear.addEventListener('click', () => { input.value = ''; page = 1; render(); });
        previous.addEventListener('click', () => { page--; render(); });
        next.addEventListener('click', () => { page++; render(); });
        new MutationObserver(() => { page = 1; render(); }).observe(body, { childList: true });
        render();
    });
});

const PHOTO_EVIDENCE_MAX_BYTES = 5 * 1024 * 1024;
const PHOTO_EVIDENCE_SIZE_ERROR = 'Photo evidence must not exceed 5 MB.';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[type="file"][data-photo-evidence]').forEach((input) => {
        const feedback = document.getElementById(input.getAttribute('aria-describedby'));

        const validateFileSize = () => {
            const isTooLarge = Array.from(input.files ?? []).some(
                (file) => file.size > PHOTO_EVIDENCE_MAX_BYTES,
            );

            input.setCustomValidity(isTooLarge ? PHOTO_EVIDENCE_SIZE_ERROR : '');
            input.classList.toggle('is-invalid', isTooLarge);

            if (feedback) {
                feedback.textContent = isTooLarge ? PHOTO_EVIDENCE_SIZE_ERROR : '';
            }
        };

        input.addEventListener('change', validateFileSize);
        input.form?.addEventListener('submit', validateFileSize);
    });
});
