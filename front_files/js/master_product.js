/**
 * Product Master Logic (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    initProductMaster();
});

function initProductMaster() {
    // State
    const state = {
        products: [
            { id: 1, code: 'VEG-001', name: 'キャベツ', category: '野菜', price: 158, unit: '個', active: true },
            { id: 2, code: 'VEG-002', name: 'レタス', category: '野菜', price: 128, unit: '個', active: true },
            { id: 3, code: 'VEG-003', name: 'トマト', category: '野菜', price: 298, unit: 'pk', active: true },
            { id: 4, code: 'FRU-001', name: 'りんご', category: '果物', price: 150, unit: '個', active: true },
            { id: 5, code: 'FRU-002', name: 'バナナ', category: '果物', price: 198, unit: '袋', active: true },
        ],
        editMode: false,
        editingId: null
    };

    // Elements
    const els = {
        tableBody: document.getElementById('product-table-body'),
        searchInput: document.getElementById('search-input'),
        addBtn: document.getElementById('add-btn'),
        modal: document.getElementById('crud-modal'),
        modalBackdrop: document.getElementById('modal-backdrop'),
        modalPanel: document.getElementById('modal-panel'),
        modalTitle: document.getElementById('modal-title'),
        modalForm: document.getElementById('modal-form'),
        cancelBtn: document.getElementById('cancel-btn'),
        saveBtn: document.getElementById('save-btn')
    };

    // Render Table
    function renderTable() {
        const filter = els.searchInput.value.toLowerCase();
        els.tableBody.innerHTML = '';

        state.products.forEach(product => {
            if (filter && !product.name.toLowerCase().includes(filter) && !product.code.toLowerCase().includes(filter)) return;

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50 transition';
            tr.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-500">${product.code}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${product.name}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${product.category}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-900">¥${product.price.toLocaleString()}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${product.unit}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${product.active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
                        ${product.active ? '有効' : '無効'}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <button class="edit-btn text-emerald-600 hover:text-emerald-900 mr-3">編集</button>
                    <button class="delete-btn text-red-600 hover:text-red-900">削除</button>
                </td>
            `;

            // Attach events
            tr.querySelector('.edit-btn').addEventListener('click', () => openModal(product));
            tr.querySelector('.delete-btn').addEventListener('click', () => {
                if (confirm('削除しますか？')) {
                    state.products = state.products.filter(p => p.id !== product.id);
                    renderTable();
                }
            });

            els.tableBody.appendChild(tr);
        });
    }

    // Modal Logic
    function openModal(product = null) {
        state.editMode = !!product;
        state.editingId = product ? product.id : null;

        // Populate inputs
        const form = els.modalForm;
        if (product) {
            form.querySelector('#code').value = product.code;
            form.querySelector('#name').value = product.name;
            form.querySelector('#category').value = product.category;
            form.querySelector('#price').value = product.price;
            form.querySelector('#unit').value = product.unit;
            form.querySelector('#active').checked = product.active;
        } else {
            form.reset();
            form.querySelector('#active').checked = true;
            form.querySelector('#category').value = '野菜'; // Default
        }

        els.modalTitle.textContent = state.editMode ? '商品編集' : '商品登録';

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

    function save() {
        const form = els.modalForm;
        const code = form.querySelector('#code').value;
        const name = form.querySelector('#name').value;
        const category = form.querySelector('#category').value;
        const price = parseInt(form.querySelector('#price').value) || 0;
        const unit = form.querySelector('#unit').value;
        const active = form.querySelector('#active').checked;

        if (state.editMode) {
            const index = state.products.findIndex(p => p.id === state.editingId);
            if (index !== -1) {
                state.products[index] = { ...state.products[index], code, name, category, price, unit, active };
            }
        } else {
            const newId = Math.max(...state.products.map(p => p.id), 0) + 1;
            state.products.push({ id: newId, code, name, category, price, unit, active });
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
