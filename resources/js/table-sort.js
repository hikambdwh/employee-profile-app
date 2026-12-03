const collator = new Intl.Collator('id', { numeric: true, sensitivity: 'base' });

function sortRows(button) {
    const header = button.closest('th');
    const table = header.closest('table');
    const body = table.tBodies[0];
    if (!body) return;
    const ascending = header.getAttribute('aria-sort') !== 'ascending';
    const numeric = button.dataset.sortType === 'number';
    const entries = Array.from(body.rows, row => {
        const cell = row.cells[header.cellIndex];
        const value = cell?.dataset.sortValue ?? cell?.textContent.trim() ?? '';
        return { row, value };
    });
    entries.sort((a, b) => {
        const order = numeric ? Number(a.value) - Number(b.value) : collator.compare(a.value, b.value);
        return ascending ? order : -order;
    });
    for (const { row } of entries) body.append(row);
    table.querySelector('th[aria-sort]')?.removeAttribute('aria-sort');
    header.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
}

document.addEventListener('click', event => {
    const button = event.target.closest('button[data-sort-type]');
    if (button) sortRows(button);
});
