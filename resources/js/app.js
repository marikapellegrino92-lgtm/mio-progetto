const modal = document.querySelector('#modal');
const closeModal = document.querySelector('#closeModal');
const staffSelect = document.querySelector('#staffSelect');
const serviceSelect = document.querySelector('#serviceSelect');
const dateInput = document.querySelector('#dateInput');
const timeInput = document.querySelector('#timeInput');

// Nel modulo appuntamento mostra solo i servizi che il collaboratore scelto può eseguire.
const filterServicesForStaff = () => {
    if (!staffSelect || !serviceSelect) return;

    const allowed = staffSelect.selectedOptions[0]?.dataset.services ?? 'all';
    const allowedIds = allowed === 'all' ? null : allowed.split(',').filter(Boolean);

    for (const option of serviceSelect.options) {
        if (option.value === '') continue;
        const isAllowed = allowedIds === null || allowedIds.includes(option.value);
        option.hidden = !isAllowed;
        option.disabled = !isAllowed;
    }

    if (serviceSelect.selectedOptions[0]?.disabled) {
        serviceSelect.value = '';
    }
};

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
