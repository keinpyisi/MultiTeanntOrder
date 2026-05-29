/**
 * Category Master Logic (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    initCategoryMaster();
});

function initCategoryMaster() {
    // State
    const state = {
        categories: [
            { id: 1, name: '青果', parentId: null, parentName: '-', order: 10, active: true },
            { id: 2, name: '野菜', parentId: 1, parentName: '青果', order: 1, active: true },
            { id: 3, name: '果物', parentId: 1, parentName: '青果', order: 2, active: true },
            { id: 4, name: '鮮魚', parentId: null, parentName: '-', order: 20, active: true },
            { id: 5, name: '精肉', parentId: null, parentName: '-', order: 30, active: true },
        ],
        editMode: false,
        editingId: null
    };

    // Elements
    const els = {
        tableBody: document.getElementById('category-table-body'),
        searchInput: document.getElementById('search-input'),
        addBtn: document.getElementById('add-btn'),
        modal: document.getElementById('crud-modal'),
        modalBackdrop: document.getElementById('modal-backdrop'),
        modalPanel: document.getElementById('modal-panel'),
        modalTitle: document.getElementById('modal-title'),
        modalForm: document.getElementById('modal-form'),
        cancelBtn: document.getElementById('cancel-btn'),
        parentSelect: document.getElementById('parent-select'),
        saveBtn: document.getElementById('save-btn')
    };

    // Render Table
    function renderTable() {
        const filter = els.searchInput.value.toLowerCase();
        els.tableBody.innerHTML = '';

        state.categories.forEach(cat => {
            if (filter && !cat.name.toLowerCase().includes(filter)) return;

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50 transition';
            tr.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${cat.id}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${cat.name}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${cat.parentName}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${cat.order}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${cat.active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
                        ${cat.active ? '有効' : '無効'}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <button class="edit-btn text-emerald-600 hover:text-emerald-900 mr-3">編集</button>
                    <button class="delete-btn text-red-600 hover:text-red-900">削除</button>
                </td>
            `;

            // Attach events
            tr.querySelector('.edit-btn').addEventListener('click', () => openModal(cat));
            tr.querySelector('.delete-btn').addEventListener('click', () => {
                if (confirm('削除しますか？')) {
                    state.categories = state.categories.filter(c => c.id !== cat.id);
                    renderTable();
                }
            });

            els.tableBody.appendChild(tr);
        });
    }

    // Modal Logic
    function openModal(category = null) {
        state.editMode = !!category;
        state.editingId = category ? category.id : null;

        // Populate inputs
        const form = els.modalForm;
        if (category) {
            form.querySelector('#name').value = category.name;
            form.querySelector('#order').value = category.order;
            form.querySelector('#active').checked = category.active;

            // Populate parent select (exclude self)
            updateParentSelect(category.id);
            form.querySelector('#parent-select').value = category.parentId || '';
        } else {
            form.reset();
            form.querySelector('#active').checked = true; // Default true
            updateParentSelect(null);
        }

        els.modalTitle.textContent = state.editMode ? 'カテゴリー編集' : 'カテゴリー登録';

        els.modal.classList.remove('hidden');
        // Transition
        setTimeout(() => {
            els.modalBackdrop.classList.remove('opacity-0');
            els.modalPanel.classList.remove('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
            els.modalPanel.classList.add('opacity-100', 'translate-y-0', 'sm:scale-100');
        }, 10);
    }

    function closeModal() {
        els.modalBackdrop.classList.add('opacity-0');
        els.modalPanel.classList.remove('opacity-100', 'translate-y-0', 'sm:scale-100');
        els.modalPanel.classList.add('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');

        setTimeout(() => {
            els.modal.classList.add('hidden');
        }, 300);
    }

    function updateParentSelect(excludeId) {
        els.parentSelect.innerHTML = '<option value="">なし (ルート)</option>';
        state.categories.forEach(cat => {
            if (cat.id === excludeId) return;
            // Also simpler logic: don't check for circular dependency deep check for mock
            const option = document.createElement('option');
            option.value = cat.id;
            option.textContent = cat.name;
            els.parentSelect.appendChild(option);
        });
    }

    function save() {
        const form = els.modalForm;
        const name = form.querySelector('#name').value;
        const parentId = form.querySelector('#parent-select').value ? parseInt(form.querySelector('#parent-select').value) : null;
        const order = parseInt(form.querySelector('#order').value);
        const active = form.querySelector('#active').checked;

        const parentName = parentId ? state.categories.find(c => c.id === parentId)?.name : '-';

        if (state.editMode) {
            const index = state.categories.findIndex(c => c.id === state.editingId);
            if (index !== -1) {
                state.categories[index] = { ...state.categories[index], name, parentId, parentName, order, active };
            }
        } else {
            const newId = Math.max(...state.categories.map(c => c.id), 0) + 1;
            state.categories.push({ id: newId, name, parentId, parentName, order, active });
        }

        renderTable();
        closeModal();
    }

    // Event Listeners
    els.searchInput.addEventListener('input', renderTable);
    els.addBtn.addEventListener('click', () => openModal(null));
    els.cancelBtn.addEventListener('click', closeModal);
    els.saveBtn.addEventListener('click', save);
    els.modalBackdrop.addEventListener('click', closeModal);

    // Initial Render
    renderTable();
}
