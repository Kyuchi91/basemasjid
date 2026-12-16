const menu = document.querySelector('[data-menu]');
if (menu) {
    menu.addEventListener('click', () => {
        const expanded = menu.getAttribute('aria-expanded') === 'true';
        menu.setAttribute('aria-expanded', String(!expanded));
        document.querySelector('.book-shell').classList.toggle('nav-open', !expanded);
    });
}

for (const button of document.querySelectorAll('[data-print]')) {
    button.addEventListener('click', () => window.print());
}

for (const holder of document.querySelectorAll('[data-lines]')) {
    const form = holder.closest('form');
    const template = form.querySelector('template');
    const add = form.querySelector('[data-add-line]');
    const min = Number(form.dataset.minLines || 1);
    let index = Math.max(-1, ...Array.from(holder.querySelectorAll('input, select'), input => {
        const match = input.name.match(/\[(\d+)\]/);
        return match ? Number(match[1]) : -1;
    })) + 1;

    function updateButtons() {
        add.disabled = holder.children.length >= 20;
        for (const remove of holder.querySelectorAll('[data-remove-line]')) {
            remove.disabled = holder.children.length <= min;
        }
    }

    add.addEventListener('click', () => {
        const fragment = template.content.cloneNode(true);
        for (const input of fragment.querySelectorAll('[name]')) {
            input.name = input.name.replace('[INDEX]', '[' + index + ']');
        }
        index++;
        holder.append(fragment);
        holder.lastElementChild.querySelector('input, select').focus();
        updateButtons();
    });
    holder.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-line]');
        if (button && holder.children.length > min) {
            button.closest('[data-line]').remove();
            add.focus();
            updateButtons();
        }
    });
    updateButtons();
}

const movement = document.querySelector('[data-movement]');
if (movement) {
    const direction = movement.elements.direction;
    const category = movement.elements.category;
    const updateCategories = () => {
        const type = direction.value === 'in' ? 'income' : 'expense';
        for (const option of category.options) {
            option.disabled = option.hidden = option.dataset.category !== type;
        }
        if (!category.selectedOptions.length || category.selectedOptions[0].disabled) {
            category.value = Array.from(category.options).find(option => !option.disabled)?.value || '';
        }
    };
    direction.addEventListener('change', updateCategories);
    updateCategories();
}
