const initialisePlanTriggerPanels = () => {
    const trigger = document.getElementById('trigger_type');
    const calendarPanel = document.querySelector('[data-trigger-panel="calendar"]');
    const hoursPanel = document.querySelector('[data-trigger-panel="hours"]');

    if (!trigger || !calendarPanel || !hoursPanel) {
        return;
    }

    const sync = () => {
        const value = trigger.value;
        calendarPanel.hidden = value === 'running_hours';
        hoursPanel.hidden = value === 'calendar';
    };

    trigger.addEventListener('change', sync);
    sync();
};

const initialiseHelpSearch = () => {
    const input = document.getElementById('help-search');

    if (!input) {
        return;
    }

    const sections = Array.from(document.querySelectorAll('[data-help-section]'));
    const tocItems = Array.from(document.querySelectorAll('[data-toc-for]'));
    const empty = document.getElementById('help-no-results');

    input.addEventListener('input', () => {
        const query = input.value.trim().toLowerCase();
        let visible = 0;

        sections.forEach((section) => {
            const haystack = `${section.textContent} ${section.dataset.helpKeywords || ''}`.toLowerCase();
            const matches = query === '' || haystack.includes(query);
            section.classList.toggle('hidden', !matches);

            if (matches) {
                visible += 1;
            }
        });

        tocItems.forEach((item) => {
            const target = document.getElementById(item.dataset.tocFor);
            item.classList.toggle('hidden', Boolean(target) && target.classList.contains('hidden'));
        });

        if (empty) {
            empty.classList.toggle('hidden', visible !== 0);
        }
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            input.value = '';
            input.dispatchEvent(new Event('input'));
        }
    });
};

const initialiseIssueSpareForm = () => {
    const select = document.getElementById('spare_item_id');
    const form = document.getElementById('issue-spare-form');

    if (!select || !form) {
        return;
    }

    select.addEventListener('change', () => {
        const option = select.options[select.selectedIndex];

        if (option && option.dataset.action) {
            form.action = option.dataset.action;
        }
    });
};

const initialiseConfirmableForms = () => {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
};

const initialiseApp = () => {
    initialisePlanTriggerPanels();
    initialiseHelpSearch();
    initialiseIssueSpareForm();
    initialiseConfirmableForms();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialiseApp);
} else {
    initialiseApp();
}
