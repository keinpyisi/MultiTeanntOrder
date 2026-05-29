/**
 * Order Index Logic (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    initOrderIndex();
});

function initOrderIndex() {
    // State
    const state = {
        selectedTab: 'all',
        selectedOrder: null,
        recentOrders: [
            {
                id: 'ORD-2024001',
                store: '東京店',
                category: 'POP装飾',
                date: '2024/05/01',
                formattedDate: '2024/05/01 (水)',
                amount: 15000,
                status: '完了', // Status matches tabs: '処理中', '発送済み', '完了', 'キャンセル'
                approvalStatus: '承認済',
                items: [
                    { name: 'A4サイズPOP', quantity: 10, price: 500, total: 5000 },
                    { name: 'A3サイズPOP', quantity: 5, price: 800, total: 4000 },
                    { name: '天井吊りPOP', quantity: 5, price: 1200, total: 6000 }
                ],
                requester: '佐藤一郎',
                approver: '田中二郎',
                approvalDate: '2024/05/02',
                formattedApprovalDate: '2024/05/02 (木)',
                deliveryDate: '2024/05/10',
                formattedDeliveryDate: '2024/05/10 (金)',
                note: '特になし'
            },
            {
                id: 'ORD-2024002',
                store: '大阪店',
                category: '消耗品',
                date: '2024/05/03',
                formattedDate: '2024/05/03 (金)',
                amount: 8000,
                status: '処理中',
                approvalStatus: '承認待ち',
                items: [
                    { name: 'レジロール', quantity: 20, price: 400, total: 8000 }
                ],
                requester: '鈴木花子',
                approver: null,
                formattedApprovalDate: '-',
                formattedDeliveryDate: '未定',
                note: ''
            },
            {
                id: 'ORD-2024003',
                store: '名古屋店',
                category: '什器',
                date: '2024/05/05',
                formattedDate: '2024/05/05 (日)',
                amount: 45000,
                status: '発送済み',
                approvalStatus: '承認済',
                items: [
                    { name: '陳列棚', quantity: 1, price: 45000, total: 45000 }
                ],
                requester: '田中太郎',
                approver: '佐藤一郎',
                approvalDate: '2024/05/06',
                formattedApprovalDate: '2024/05/06 (月)',
                formattedDeliveryDate: '2024/05/12 (日)',
                note: '急ぎ'
            }
        ]
    };

    // Elements
    const els = {
        tabs: document.querySelectorAll('[data-tab]'),
        orderTableBody: document.getElementById('order-table-body'),
        modal: document.getElementById('order-detail-modal'),
        modalContent: {
            id: document.getElementById('modal-order-id'),
            status: document.getElementById('modal-order-status'),
            itemsBody: document.getElementById('modal-items-body'),
            total: document.getElementById('modal-total'),
            note: document.getElementById('modal-note'),
            noteContainer: document.getElementById('modal-note-container')
        },
        closeModalBtn: document.getElementById('close-modal-btn')
    };

    // Helper: Format Currency
    const formatCurrency = (amount) => new Intl.NumberFormat('ja-JP').format(amount);

    // Helper: Get Status Class
    const getStatusClass = (status) => {
        const classes = {
            '処理中': 'bg-amber-100 text-amber-800',
            '発送済み': 'bg-blue-100 text-blue-800',
            '完了': 'bg-green-100 text-green-800',
            'キャンセル': 'bg-red-100 text-red-800'
        };
        return classes[status] || 'bg-gray-100 text-gray-800';
    };

    // Render Orders
    function renderOrders() {
        const filtered = state.recentOrders.filter(order => {
            if (state.selectedTab === 'all') return true;
            return order.status === {
                'processing': '処理中',
                'shipped': '発送済み',
                'completed': '完了',
                'cancelled': 'キャンセル'
            }[state.selectedTab];
        });

        els.orderTableBody.innerHTML = '';
        if (filtered.length === 0) {
            els.orderTableBody.innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">該当する発注はありません</td></tr>';
            return;
        }

        filtered.forEach(order => {
            const tr = document.createElement('tr');
            tr.className = 'border-b hover:bg-gray-50 transition';
            tr.innerHTML = `
                <td class="px-4 py-3 text-sm font-mono text-gray-600">${order.id}</td>
                <td class="px-4 py-3 text-sm">${order.store}</td>
                <td class="px-4 py-3 text-sm"><span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">${order.category}</span></td>
                <td class="px-4 py-3 text-sm">${order.formattedDate}</td>
                <td class="px-4 py-3 text-sm font-medium">¥${formatCurrency(order.amount)}</td>
                <td class="px-4 py-3 text-sm">
                    <span class="px-2 py-1 rounded-full text-xs font-medium ${getStatusClass(order.status)}">${order.status}</span>
                </td>
                <td class="px-4 py-3 text-sm text-gray-500">${order.approvalStatus}</td>
                <td class="px-4 py-3 text-sm">
                    <button class="view-detail-btn inline-flex items-center px-3 py-1 border border-gray-300 rounded-md text-sm text-gray-700 bg-white hover:bg-gray-50 transition shadow-sm" data-id="${order.id}">
                        <i class="fas fa-eye h-3 w-3 mr-1.5 text-gray-400"></i>
                        詳細
                    </button>
                </td>
            `;
            els.orderTableBody.appendChild(tr);
        });

        // Re-attach event listeners for dynamic buttons
        document.querySelectorAll('.view-detail-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const orderId = e.currentTarget.dataset.id;
                const order = state.recentOrders.find(o => o.id === orderId);
                openModal(order);
            });
        });
    }

    // Modal Logic
    function openModal(order) {
        state.selectedOrder = order;
        if (!order) return;

        els.modalContent.id.textContent = order.id;
        els.modalContent.status.textContent = order.status;
        els.modalContent.status.className = `text-sm font-medium px-2 py-0.5 rounded ${getStatusClass(order.status)}`;

        // Render Items
        els.modalContent.itemsBody.innerHTML = '';
        order.items.forEach(item => {
            const tr = document.createElement('tr');
            tr.className = 'border-b';
            tr.innerHTML = `
                <td class="px-4 py-2 text-sm">${item.name}</td>
                <td class="px-4 py-2 text-sm text-right">${item.quantity}</td>
                <td class="px-4 py-2 text-sm text-right">¥${formatCurrency(item.price)}</td>
                <td class="px-4 py-2 text-sm text-right">¥${formatCurrency(item.total)}</td>
            `;
            els.modalContent.itemsBody.appendChild(tr);
        });

        els.modalContent.total.textContent = `¥${formatCurrency(order.amount)}`;

        if (order.note) {
            els.modalContent.noteContainer.style.display = 'block';
            els.modalContent.note.textContent = order.note;
        } else {
            els.modalContent.noteContainer.style.display = 'none';
        }

        els.modal.classList.remove('hidden');
    }

    function closeModal() {
        state.selectedOrder = null;
        els.modal.classList.add('hidden');
    }

    // Tab Logic
    els.tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            els.tabs.forEach(t => t.classList.remove('bg-gray-100', 'text-gray-900', 'font-medium'));
            els.tabs.forEach(t => t.classList.add('text-gray-600', 'hover:bg-gray-50'));

            tab.classList.remove('text-gray-600', 'hover:bg-gray-50');
            tab.classList.add('bg-gray-100', 'text-gray-900', 'font-medium');

            state.selectedTab = tab.dataset.tab;
            renderOrders();
        });
    });

    els.closeModalBtn.addEventListener('click', closeModal);
    // Close modal on click outside
    els.modal.addEventListener('click', (e) => {
        if (e.target === els.modal) closeModal();
    });

    // Initial Render
    renderOrders();
}
