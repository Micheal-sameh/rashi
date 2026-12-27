/*
 * Dashboard dropdowns (<x-select>): a list that looks the same in every browser, single or multiple.
 * The real <select> stays in the page as the source of truth, so forms and page scripts keep using it.
 */
(() => {
    // Without popover support the list cannot float above modals, so the native control stays.
    if (!HTMLElement.prototype.showPopover) return;

    let count = 0;
    let openDropdown = null;

    function enhance(select) {
        const id = `dropdown-${++count}`;
        const multiple = select.multiple;
        const label = select.labels[0] ?? select.parentElement.querySelector('label');

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', id);

        const list = document.createElement('div');
        list.id = id;
        list.className = 'select-list';
        list.popover = 'manual';
        list.setAttribute('role', 'listbox');
        if (multiple) list.setAttribute('aria-multiselectable', 'true');

        if (label) {
            label.id ||= `${id}-label`;
            trigger.setAttribute('aria-labelledby', label.id);
            list.setAttribute('aria-labelledby', label.id);
            label.addEventListener('click', (event) => {
                event.preventDefault();
                trigger.focus();
            });
        }

        let active = -1;
        let typed = '';
        let typedTimer;
        let error;

        const options = () => [...select.options].filter((option) => !option.hidden);
        const isOpen = () => openDropdown === dropdown;

        function renderTrigger() {
            const chosen = multiple ? [...select.selectedOptions] : [select.options[select.selectedIndex]].filter(Boolean);
            const text = chosen.map((option) => option.text.trim()).join(', ');

            trigger.textContent = text || select.dataset.placeholder || '\u00a0';
            trigger.title = multiple ? text : '';
            trigger.disabled = select.disabled;
            trigger.className = 'form-select select-trigger';
            trigger.classList.toggle('is-invalid', select.classList.contains('is-invalid') || Boolean(error));
            trigger.classList.toggle('is-empty', !text);
            trigger.setAttribute('aria-required', String(select.required));
        }

        function renderList() {
            list.replaceChildren(...options().map((option, index) => {
                const item = document.createElement('div');
                item.id = `${id}-${index}`;
                item.className = 'select-option';
                item.dataset.index = index;
                item.textContent = option.text.trim();
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.selected));
                if (option.disabled) item.setAttribute('aria-disabled', 'true');

                return item;
            }));
            highlight(active, false);
        }

        function highlight(index, scroll = true) {
            active = Math.min(index, list.children.length - 1);
            [...list.children].forEach((item, i) => item.classList.toggle('is-active', i === active));

            if (active < 0 || !isOpen()) return trigger.removeAttribute('aria-activedescendant');
            trigger.setAttribute('aria-activedescendant', list.children[active].id);
            if (scroll) list.children[active].scrollIntoView({ block: 'nearest' });
        }

        // The next option that can be picked, starting at `from` and moving by `step`.
        function enabledFrom(from, step) {
            const all = options();
            for (let i = from; i >= 0 && i < all.length; i += step) {
                if (!all[i].disabled) return i;
            }

            return active;
        }

        function position() {
            const box = trigger.getBoundingClientRect();
            const below = window.innerHeight - box.bottom - 8;
            const above = box.top - 8;
            const up = below < Math.min(list.scrollHeight, 320) && above > below;

            list.style.minWidth = `${box.width}px`;
            list.style.maxHeight = `${Math.min(320, up ? above : below)}px`;
            list.style.top = up ? 'auto' : `${box.bottom + 4}px`;
            list.style.bottom = up ? `${window.innerHeight - box.top + 4}px` : 'auto';

            const rtl = getComputedStyle(trigger).direction === 'rtl';
            const left = rtl ? box.right - list.offsetWidth : box.left;
            list.style.left = `${Math.max(4, Math.min(left, document.documentElement.clientWidth - list.offsetWidth - 4))}px`;
        }

        function open() {
            if (isOpen() || select.disabled) return;
            openDropdown?.close();
            openDropdown = dropdown;
            renderTrigger();
            active = -1;
            renderList();
            list.showPopover();
            trigger.setAttribute('aria-expanded', 'true');
            position();

            const selected = options().findIndex((option) => option.selected && !option.disabled);
            highlight(selected >= 0 ? selected : enabledFrom(0, 1));
        }

        function close() {
            if (!isOpen()) return;
            openDropdown = null;
            list.hidePopover();
            trigger.setAttribute('aria-expanded', 'false');
            trigger.removeAttribute('aria-activedescendant');
        }

        function pick(index) {
            const option = options()[index];
            if (!option || option.disabled) return;

            const changed = multiple || !option.selected;
            option.selected = multiple ? !option.selected : true;
            if (multiple) {
                renderList();
                highlight(index);
            } else {
                close();
            }

            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        // Jump to the next option starting with what was typed, as a native select does.
        function typeAhead(character) {
            clearTimeout(typedTimer);
            typedTimer = setTimeout(() => (typed = ''), 600);
            typed += character.toLocaleLowerCase();

            const all = options();
            const start = typed.length > 1 ? Math.max(active, 0) : active + 1;
            for (let n = 0; n < all.length; n++) {
                const i = (start + n) % all.length;
                if (!all[i].disabled && all[i].text.trim().toLocaleLowerCase().startsWith(typed)) return highlight(i);
            }
        }

        trigger.addEventListener('click', () => (isOpen() ? close() : open()));

        trigger.addEventListener('keydown', (event) => {
            const { key } = event;
            const printable = key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey;

            if (!isOpen()) {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(key) || (printable && key !== ' ')) {
                    event.preventDefault();
                    open();
                    if (printable && key !== ' ') typeAhead(key);
                }

                return;
            }

            if (key === 'Tab') return close();

            const moves = {
                ArrowDown: () => enabledFrom(active + 1, 1),
                ArrowUp: () => enabledFrom(active - 1, -1),
                Home: () => enabledFrom(0, 1),
                End: () => enabledFrom(list.children.length - 1, -1),
            };

            if (moves[key]) highlight(moves[key]());
            else if (key === 'Enter' || (key === ' ' && !typed)) pick(active);
            // Stops here so that a surrounding modal does not close too.
            else if (key === 'Escape') close();
            else if (printable) typeAhead(key);
            else return;

            event.preventDefault();
            event.stopPropagation();
        });

        // A button also "clicks" on the space key-up, which would reopen or close the list.
        trigger.addEventListener('keyup', (event) => event.key === ' ' && event.preventDefault());

        // Keep focus on the trigger. The list itself is left alone so its scrollbar can be dragged.
        list.addEventListener('mousedown', (event) => event.target !== list && event.preventDefault());

        list.addEventListener('click', (event) => {
            const item = event.target.closest('[data-index]');
            if (item) pick(Number(item.dataset.index));
        });

        list.addEventListener('mousemove', (event) => {
            const item = event.target.closest('[data-index]:not([aria-disabled])');
            if (item) highlight(Number(item.dataset.index), false);
        });

        function refresh() {
            renderTrigger();
            if (!isOpen()) return;
            renderList();
            position();
        }

        function clearError() {
            error?.remove();
            error = null;
        }

        select.addEventListener('change', () => {
            if (select.validity.valid) clearError();
            refresh();
        });

        // The browser's own message would point at the hidden select, so show it under the trigger.
        select.addEventListener('invalid', (event) => {
            event.preventDefault();
            if (!error) {
                error = document.createElement('div');
                error.className = 'invalid-feedback d-block';
                error.setAttribute('role', 'alert');
                list.after(error);
                trigger.setAttribute('aria-describedby', (error.id = `${id}-error`));
            }
            error.textContent = select.validationMessage;
            renderTrigger();
            // Deferred: the browser focuses the next invalid field right after this event.
            if (select.form?.querySelector('input:invalid, select:invalid, textarea:invalid') === select) setTimeout(() => trigger.focus());
        });

        select.addEventListener('focus', () => trigger.focus());
        select.form?.addEventListener('reset', () => setTimeout(() => {
            clearError();
            refresh();
        }));

        select.classList.add('select-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        select.after(trigger, list);

        // Page scripts replace options and toggle disabled, required or is-invalid.
        new MutationObserver(refresh).observe(select, {
            childList: true,
            subtree: true,
            characterData: true,
            attributes: true,
            attributeFilter: ['disabled', 'required', 'class', 'selected'],
        });

        const dropdown = { trigger, list, close, position, refresh };
        renderTrigger();

        return dropdown;
    }

    const dropdowns = [...document.querySelectorAll('select.form-select')].map(enhance);

    document.addEventListener('pointerdown', (event) => {
        const { target } = event;
        if (openDropdown && target !== openDropdown.trigger && !openDropdown.list.contains(target)) openDropdown.close();
    });

    const follow = (event) => {
        if (openDropdown && event.target !== openDropdown.list) openDropdown.position();
    };
    window.addEventListener('scroll', follow, true);
    window.addEventListener('resize', follow);

    // Coming back with the back button restores values without firing any event.
    window.addEventListener('pageshow', () => dropdowns.forEach((dropdown) => dropdown.refresh()));
})();
