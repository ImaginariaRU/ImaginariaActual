(function (window, document) {
    'use strict';

    const init = () => {
        const root = document.getElementById('topic-schedule');
        if (!root) {
            return;
        }

        const checkbox = document.getElementById('topic_schedule_publish');
        const fields = document.getElementById('topic-schedule-fields');
        const input = document.getElementById('topic_schedule_at');
        const button = document.getElementById('submit_topic_publish');
        if (!checkbox || !fields || !input) {
            return;
        }

        const labelSchedule = root.dataset.labelSchedule || '';
        const originalLabel = button ? button.textContent : '';

        const sync = () => {
            const checked = checkbox.checked;
            fields.style.display = checked ? '' : 'none';
            input.disabled = !checked;
            if (button) {
                button.textContent = checked && labelSchedule ? labelSchedule : originalLabel;
            }
        };

        checkbox.addEventListener('change', sync);
        sync();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
