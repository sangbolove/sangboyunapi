document.addEventListener('DOMContentLoaded', () => {
    const parameterList = document.querySelector('.parameter-list');
    const addButton = document.querySelector('.parameter-add');
    const template = document.getElementById('parameter-row-template');

    if (!parameterList || !addButton || !template) {
        return;
    }

    const ensureRemoveState = () => {
        const rows = parameterList.querySelectorAll('.parameter-row');
        const disableRemove = rows.length <= 1;
        rows.forEach((row) => {
            const removeButton = row.querySelector('.parameter-remove');
            if (removeButton) {
                removeButton.disabled = disableRemove;
            }
        });
    };

    const attachRowEvents = (row) => {
        const removeButton = row.querySelector('.parameter-remove');
        if (removeButton) {
            removeButton.addEventListener('click', () => {
                row.remove();
                if (!parameterList.querySelector('.parameter-row')) {
                    addRow();
                }
                ensureRemoveState();
            });
        }
    };

    const addRow = () => {
        const nextIndex = Number(parameterList.dataset.nextIndex || parameterList.children.length);
        const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        const newRow = wrapper.firstElementChild;
        parameterList.appendChild(newRow);
        parameterList.dataset.nextIndex = String(nextIndex + 1);
        attachRowEvents(newRow);
        ensureRemoveState();
    };

    parameterList.querySelectorAll('.parameter-row').forEach((row) => {
        attachRowEvents(row);
    });
    ensureRemoveState();

    addButton.addEventListener('click', () => {
        addRow();
    });
});
