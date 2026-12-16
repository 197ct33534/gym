const query = document.querySelector('#exercise-query');
if (query) {
    const group = document.querySelector('#exercise-group');
    const cards = [...document.querySelectorAll('[data-exercise]')];
    const fold = text => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu,'').replaceAll('đ','d').trim();
    const filter = () => {
        for (const card of cards) {
            card.hidden = !fold(card.dataset.exercise).includes(fold(query.value)) ||
                (group.value !== '' && card.dataset.group !== group.value);
        }
        document.querySelector('#exercise-empty').hidden = cards.some(card => !card.hidden);
    };
    query.addEventListener('input', filter);
    group.addEventListener('change', filter);
    filter();
}

function dateLabel(input) {
    const label = input.closest('label');
    if (label) label.dataset.dateDisplay = input.value ? input.value.split('-').reverse().join('/') : 'dd/mm/yyyy';
}
const refreshDates = () => document.querySelectorAll('input[type=date]').forEach(dateLabel);
refreshDates();
window.addEventListener('pageshow', refreshDates);
document.addEventListener('input', event => {
    if (event.target.type === 'date') dateLabel(event.target);
});
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morphed', refreshDates);
});
