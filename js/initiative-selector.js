/* Date-aware initiative and objective selection; no requests on date changes. */
(() => {
    document.querySelectorAll('[data-initiative-selector]').forEach(widget => {
        if (widget.dataset.initialized) return;
        widget.dataset.initialized = 'true';
        const form = widget.closest('form');
        const activity = form?.id === 'activity-form';
        const objectivePicker = widget.hasAttribute('data-objective-selector');
        const combined = widget.hasAttribute('data-combined-selector');
        const radios = combined ? [...widget.querySelectorAll('input[type=radio]')] : [];
        const groups = [...widget.querySelectorAll('[data-objective-group]')];
        const clear = widget.querySelector('[data-combined-clear]');
        let ambiguous = widget.dataset.ambiguous === 'true';
        const controls = widget.querySelector('[data-selection-controls]');
        const toggle = controls.querySelector('[data-show-all]');
        const search = objectivePicker ? widget.querySelector('[data-objective-search]') : controls.querySelector('[data-selection-search]');
        const status = controls.querySelector('[data-selection-status]');
        const empty = controls.querySelector('[data-selection-empty]');
        const options = [...widget.querySelectorAll('[data-selection-option]')].map(label => ({
            label, input: label.querySelector('input'), bounds: JSON.parse(label.dataset.period)
        }));
        const editing = form?.getAttribute('action')?.includes('/crud/activities/update/');
        const preserved = new Set(editing ? options.filter(option => option.input.defaultChecked).map(option => option.input.value) : []);
        const hint = status.textContent;
        let showAll = false;
        if (toggle) toggle.hidden = !activity || options.length === 0;

        const value = key => form.elements.namedItem(`values[${key}]`)?.value ?? '';
        const period = () => {
            if (form.elements.namedItem('values[start]')) {
                const start = value('start');
                if (!/^\d{4}-\d{2}-\d{2}$/.test(start)) return null;
                return [start, value('end') && value('end') >= start ? value('end') : start];
            }
            const year = Number(value('year'));
            const month = Number(value('month'));
            const day = Number(value('day'));
            if (!Number.isInteger(year) || year < 1900 || year > 2155 || month < 0 || month > 12 || day < 0 || day > 31 || (day && !month)) return null;
            if (!Number.isInteger(month) || !Number.isInteger(day)) return null;
            const lastDay = month ? new Date(year, month, 0).getDate() : 31;
            if (day > lastDay) return null;
            const pad = number => String(number).padStart(2, '0');
            const start = `${year}-${pad(month || 1)}-${pad(day || 1)}`;
            return [start, day ? start : `${year}-${pad(month || 12)}-${pad(lastDay)}`];
        };
        const update = () => {
            const parent = radios.find(input => input.checked)?.value;
            if (combined) {
                groups.forEach(group => {
                    if (!ambiguous && group.dataset.initiativeId !== parent) {
                        group.querySelectorAll('input[type=checkbox]').forEach(input => { input.checked = false; });
                    }
                });
                widget.dataset.required = String(widget.dataset.configuredRequired === 'true' || ambiguous);
            }
            const dates = activity ? period() : null;
            const query = objectivePicker || showAll ? (search?.value ?? '').trim().toLocaleLowerCase() : '';
            options.forEach(({ label, input, bounds }) => {
                const matches = !activity || (dates && !bounds.archived
                    && (!bounds.start || !bounds.end || bounds.start <= bounds.end)
                    && (!bounds.start || bounds.start <= dates[1]) && (!bounds.end || bounds.end >= dates[0]));
                const allowed = matches || preserved.has(input.value) || Boolean(toggle);
                const searchMatch = label.dataset.searchText.toLocaleLowerCase().includes(query);
                const group = label.closest('[data-objective-group]');
                const parentMatches = !combined || !group || group.dataset.initiativeId === parent;
                input.disabled = !parentMatches;
                label.hidden = !parentMatches || (objectivePicker
                    ? !(showAll || matches || input.checked) || !searchMatch
                    : !input.checked && (!(showAll || matches) || !searchMatch));
                if (activity) label.classList.toggle('inactive', !matches);
                if (objectivePicker) label.classList.toggle('outside-period', activity && !matches);
                label.querySelector('[data-period-warning]').hidden = !activity || matches || (!objectivePicker && !(combined && group) && !input.checked);
                input.setCustomValidity(input.checked && !allowed ? controls.dataset.invalid : '');
                input.required = false;
            });
            groups.forEach(group => {
                group.hidden = ![...group.querySelectorAll('[data-selection-option]')].some(label => !label.hidden);
            });
            const visible = options.filter(option => !option.label.hidden);
            const needsSelection = widget.dataset.required === 'true' && !options.some(option => option.input.checked && !option.input.disabled);
            if (objectivePicker) {
                search.setCustomValidity(needsSelection ? widget.dataset.requiredLabel : '');
                if (!needsSelection) search.removeAttribute('aria-invalid');
                empty.disabled = true;
                empty.hidden = true;
            } else {
                if (needsSelection && visible.length) visible[0].input.required = true;
                empty.disabled = !needsSelection || visible.length > 0;
                empty.hidden = empty.disabled;
            }
            status.hidden = !activity && options.length > 0 && (!objectivePicker || visible.length > 0);
            empty.options[0].textContent = !options.length ? controls.dataset.noEntries : controls.dataset.noMatches;
            status.textContent = !options.length ? controls.dataset.noEntries
                : (activity && !dates && !showAll ? controls.dataset.chooseDate : (!visible.length ? controls.dataset.noMatches : hint));
            if (combined) {
                const noInitiatives = !radios.some(input => !input.closest('[data-selection-option]').hidden);
                const combinedEmpty = widget.querySelector('[data-combined-empty]');
                combinedEmpty.hidden = !noInitiatives;
                combinedEmpty.textContent = activity && !dates && !showAll ? controls.dataset.chooseDate : status.textContent;
                if (noInitiatives) status.hidden = true;
                widget.querySelector('[data-combined-objectives]').hidden = noInitiatives && !parent;
                const group = groups.find(group => group.dataset.initiativeId === parent);
                widget.querySelector('[data-combined-prompt]').hidden = Boolean(parent);
                widget.querySelector('[data-combined-no-objectives]').hidden = !parent || Boolean(group);
                widget.querySelector('[data-combined-no-matches]').hidden = !parent || !group || !group.hidden;
                widget.querySelector('[data-combined-warning]').hidden = !ambiguous;
                if (clear) clear.hidden = !parent && !ambiguous;
            }
            widget.dispatchEvent(new CustomEvent('initiative-selection:updated'));
        };
        toggle?.addEventListener('click', () => {
            showAll = !showAll;
            toggle.setAttribute('aria-expanded', String(showAll));
            toggle.textContent = showAll ? toggle.dataset.hideLabel : toggle.dataset.showLabel;
            search.hidden = !objectivePicker && !showAll;
            if (!showAll && !objectivePicker) search.value = '';
            update();
            if (showAll) search.focus();
        });
        search?.addEventListener('input', update);
        widget.addEventListener('change', event => {
            if (radios.includes(event.target)) ambiguous = false;
            update();
        });
        clear?.addEventListener('click', () => {
            radios.forEach(input => { input.checked = false; });
            ambiguous = false;
            update();
        });
        const onDateChange = event => {
            if (/^values\[(year|month|day|start|end)\]$/.test(event.target.name)) update();
        };
        form?.addEventListener('input', onDateChange);
        form?.addEventListener('change', onDateChange);
        form?.addEventListener('reset', () => setTimeout(() => {
            showAll = false;
            ambiguous = widget.dataset.ambiguous === 'true';
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
                toggle.textContent = toggle.dataset.showLabel;
                search.hidden = !objectivePicker;
                search.value = '';
            }
            update();
        }, 0));
        update();
    });
})();
