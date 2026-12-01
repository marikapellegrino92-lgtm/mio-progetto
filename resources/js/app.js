const modal = document.querySelector('#modal');
const closeModal = document.querySelector('#closeModal');
const staffSelect = document.querySelector('#staffSelect');
const modalServices = document.querySelector('#modalServices');
const dateInput = document.querySelector('#dateInput');
const timeInput = document.querySelector('#timeInput');

const serviceSelects = () => [...(modalServices?.querySelectorAll('.modal-service-select') ?? [])];

// Durata totale dei servizi scelti e orario di fine.
const updateServicesTotal = () => {
    const total = document.querySelector('#modalServicesTotal');
    if (!total) return;

    const chosen = serviceSelects().filter((select) => select.value !== '');
    const minutes = chosen.reduce((sum, select) => sum + Number(select.selectedOptions[0].dataset.duration), 0);

    total.hidden = chosen.length < 2;
    if (total.hidden) return;

    let endText = '';
    if (timeInput?.value) {
        const [hours, mins] = timeInput.value.split(':').map(Number);
        const end = hours * 60 + mins + minutes;
        endText = ` · fine alle ${String(Math.floor(end / 60) % 24).padStart(2, '0')}:${String(end % 60).padStart(2, '0')}`;
    }
    total.textContent = `${chosen.length} servizi · ${minutes} min in tutto${endText}`;
};

// Nel modulo appuntamento mostra solo i servizi che il collaboratore scelto può eseguire.
const filterServicesForStaff = () => {
    if (!staffSelect) return;

    const allowed = staffSelect.selectedOptions[0]?.dataset.services ?? 'all';
    const allowedIds = allowed === 'all' ? null : allowed.split(',').filter(Boolean);

    for (const select of serviceSelects()) {
        for (const option of select.options) {
            if (option.value === '') continue;
            const isAllowed = allowedIds === null || allowedIds.includes(option.value);
            option.hidden = !isAllowed;
            option.disabled = !isAllowed;
        }

        if (select.selectedOptions[0]?.disabled) {
            select.value = '';
        }
    }

    updateServicesTotal();
};

// Aggiungi / togli servizi nel modulo appuntamento.
document.querySelector('#addModalService')?.addEventListener('click', (event) => {
    const template = document.querySelector('#modalServiceTemplate');
    const row = template.content.firstElementChild.cloneNode(true);
    event.currentTarget.before(row);
    filterServicesForStaff();
    row.querySelector('select').focus();
});

modalServices?.addEventListener('click', (event) => {
    const removeButton = event.target.closest('[data-remove-modal-service]');
    if (!removeButton) return;

    removeButton.closest('.service-row').remove();
    updateServicesTotal();
});

modalServices?.addEventListener('change', updateServicesTotal);
timeInput?.addEventListener('change', updateServicesTotal);

const setModalOpen = (isOpen) => {
    modal?.classList.toggle('open', isOpen);
    modal?.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
};

// Ogni elemento con data-open-modal apre il modulo; data-staff-id, data-date e data-time lo precompilano.
document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const { staffId, date, time } = trigger.dataset;

        if (staffId && staffSelect) staffSelect.value = staffId;
        if (date && dateInput) dateInput.value = date;
        if (time && timeInput) timeInput.value = time;

        filterServicesForStaff();
        setModalOpen(true);
    });
});

closeModal?.addEventListener('click', () => setModalOpen(false));

modal?.addEventListener('click', (event) => {
    if (event.target === modal) setModalOpen(false);
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setModalOpen(false);
});

staffSelect?.addEventListener('change', filterServicesForStaff);
filterServicesForStaff();

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Prenotazione online: aggiungi o togli servizi.
const servicePicker = document.querySelector('#servicePicker');

if (servicePicker) {
    const form = servicePicker.closest('form');
    const template = document.querySelector('#serviceRowTemplate');

    document.querySelector('#addService')?.addEventListener('click', (event) => {
        const row = template.content.firstElementChild.cloneNode(true);
        event.currentTarget.before(row);
        row.querySelector('select').focus();
    });

    servicePicker.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-service]');
        if (!removeButton) return;

        const row = removeButton.closest('.service-row');
        const hadValue = row.querySelector('select').value !== '';
        row.remove();
        if (hadValue) form.submit();
    });
}
