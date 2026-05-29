/**
 * Store Master Logic (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    initStoreMaster();
});

function initStoreMaster() {
    // State
    const state = {
        stores: [
            { id: 1, code: '1001', name: '東京店', phone: '03-1234-5678', address: '東京都新宿区...', active: true },
            { id: 2, code: '1002', name: '大阪店', phone: '06-8765-4321', address: '大阪府大阪市...', active: true },
            { id: 3, code: '1003', name: '名古屋店', phone: '052-111-2222', address: '愛知県名古屋市...', active: true },
            { id: 4, code: '1004', name: '福岡店', phone: '092-333-4444', address: '福岡県福岡市...', active: true },
            { id: 5, code: '1005', name: '札幌店', phone: '011-555-6666', address: '北海道札幌市...', active: true },
        ],
        editMode: false,
        editingId: null
    };

    // Elements
    const els = {
        tableBody: document.getElementById('store-table-body'),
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

        state.stores.forEach(store => {
            if (filter && !store.name.toLowerCase().includes(filter) && !store.code.toLowerCase().includes(filter)) return;

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50 transition';
            tr.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-500">${store.code}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${store.name}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${store.phone}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 truncate max-w-xs">${store.address}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${store.active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
                        ${store.active ? '有効' : '無効'}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <button class="edit-btn text-emerald-600 hover:text-emerald-900 mr-3">編集</button>
                    <button class="delete-btn text-red-600 hover:text-red-900">削除</button>
                </td>
            `;

            // Attach events
            tr.querySelector('.edit-btn').addEventListener('click', () => openModal(store));
            tr.querySelector('.delete-btn').addEventListener('click', () => {
                if (confirm('削除しますか？')) {
                    state.stores = state.stores.filter(s => s.id !== store.id);
                    renderTable();
                }
            });

            els.tableBody.appendChild(tr);
        });
    }

    // Modal Logic
    function openModal(store = null) {
        state.editMode = !!store;
        state.editingId = store ? store.id : null;

        // Populate inputs
        const form = els.modalForm;
        if (store) {
            form.querySelector('#code').value = store.code;
            form.querySelector('#name').value = store.name;
            form.querySelector('#phone').value = store.phone;
            form.querySelector('#address').value = store.address;
            form.querySelector('#active').checked = store.active;
        } else {
            form.reset();
            form.querySelector('#active').checked = true;
        }

        els.modalTitle.textContent = state.editMode ? '店舗編集' : '店舗登録';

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
        const phone = form.querySelector('#phone').value;
        const address = form.querySelector('#address').value;
        const active = form.querySelector('#active').checked;

        if (state.editMode) {
            const index = state.stores.findIndex(s => s.id === state.editingId);
            if (index !== -1) {
                state.stores[index] = { ...state.stores[index], code, name, phone, address, active };
            }
        } else {
            const newId = Math.max(...state.stores.map(s => s.id), 0) + 1;
            state.stores.push({ id: newId, code, name, phone, address, active });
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
