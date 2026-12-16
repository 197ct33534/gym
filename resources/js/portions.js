const format = new Intl.NumberFormat('vi-VN', {maximumFractionDigits: 6});

function preview(row) {
    const {base, serving, density} = row.dataset;
    const amount = row.querySelector('input[type=number]').valueAsNumber;
    const unit = row.querySelector('select').value;
    const output = row.querySelector('output');
    let quantity = amount;
    if (unit === 'serving') quantity *= Number(serving);
    else if (unit !== base) quantity *= unit === 'ml' ? Number(density) : 1 / Number(density);

    output.value = quantity > 0 && Number.isFinite(quantity) && unit !== base
        ? format.format(amount) + ' ' + (unit === 'serving' ? 'suất' : unit) + ' ≈ ' + format.format(quantity) + ' ' + base
        : '';
}

function refresh() {
    document.querySelectorAll('[data-portion]').forEach(preview);
}

refresh();
document.addEventListener('input', event => {
    const row = event.target.closest('[data-portion]');
    if (row) preview(row);
});
document.addEventListener('livewire:init', () => window.Livewire.hook('morphed', refresh));
