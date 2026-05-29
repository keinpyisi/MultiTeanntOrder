/**
 * Order History Logic (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    initOrderHistory();
});

function initOrderHistory() {
    // State
    const state = {
        orders: [
            { id: 1, orderNo: 'OD-20231025-001', store: '東京店', date: '2023-10-25 10:30', deliveryDate: '2023-10-27', total: '¥45,000', status: '承認待ち', statusClass: 'bg-yellow-100 text-yellow-800' },
            { id: 2, orderNo: 'OD-20231025-002', store: '大阪店', date: '2023-10-25 09:15', deliveryDate: '2023-10-28', total: '¥120,500', status: '承認済み', statusClass: 'bg-green-100 text-green-800' },
            { id: 3, orderNo: 'OD-20231024-005', store: '名古屋店', date: '2023-10-24 16:45', deliveryDate: '2023-10-26', total: '¥8,200', status: '出荷完了', statusClass: 'bg-blue-100 text-blue-800' },
            { id: 4, orderNo: 'OD-20231024-003', store: '福岡店', date: '2023-10-24 14:20', deliveryDate: '2023-10-27', total: '¥65,000', status: '否認', statusClass: 'bg-red-100 text-red-800' },
            { id: 5, orderNo: 'OD-20231024-001', store: '札幌店', date: '2023-10-24 11:00', deliveryDate: '2023-10-30', total: '¥32,800', status: '承認済み', statusClass: 'bg-green-100 text-green-800' },
            { id: 6, orderNo: 'OD-20231023-008', store: '仙台店', date: '2023-10-23 15:10', deliveryDate: '2023-10-25', total: '¥15,000', status: '出荷完了', statusClass: 'bg-blue-100 text-blue-800' },
            { id: 7, orderNo: 'OD-20231023-004', store: '東京店', date: '2023-10-23 09:30', deliveryDate: '2023-10-25', total: '¥98,000', status: '出荷完了', statusClass: 'bg-blue-100 text-blue-800' },
        ],
        filters: {
            dateType: '',
            startDate: '',
            endDate: '',
            status: '',
            store: '',
            keyword: ''
        },
        pagination: {
            currentPage: 1,
            itemsPerPage: 5,
            totalPages: 1
        }
    };

    // Elements
    const els = {
        tableBody: document.getElementById('order-table-body'),
        inputs: {
            dateType: document.getElementById('filter-date-type'),
            startDate: document.getElementById('filter-start-date'),
            endDate: document.getElementById('filter-end-date'),
            status: document.getElementById('filter-status'),
            store: document.getElementById('filter-store'),
            keyword: document.getElementById('filter-keyword'),
        },
        buttons: {
            clear: document.getElementById('clear-btn'),
            search: document.getElementById('search-btn'),
            csv: document.getElementById('csv-btn'),
        }
    };

    // Filter Logic
    function getFilteredOrders() {
        return state.orders.filter(order => {
            // Keyword
            if (state.filters.keyword) {
                const kw = state.filters.keyword.toLowerCase();
                if (!order.orderNo.toLowerCase().includes(kw) && !order.store.includes(kw)) return false;
            }
            // Store
            if (state.filters.store && !order.store.includes(state.filters.store)) return false;
            // Status
            if (state.filters.status) {
                const statusMap = {
                    'pending': '承認待ち',
                    'approved': '承認済み',
                    'rejected': '否認'
                };
                if (statusMap[state.filters.status] && order.status !== statusMap[state.filters.status]) return false;
            }
            // Date logic omitted for brevity in mock
            return true;
        });
    }

    // Render Table
    function renderTable() {
        // Collect filters from inputs
        state.filters.dateType = els.inputs.dateType.value;
        state.filters.startDate = els.inputs.startDate.value;
        state.filters.endDate = els.inputs.endDate.value;
        state.filters.status = els.inputs.status.value;
        state.filters.store = els.inputs.store.value;
        state.filters.keyword = els.inputs.keyword.value;

        const filtered = getFilteredOrders();

        // Pagination logic
        state.pagination.totalPages = Math.ceil(filtered.length / state.pagination.itemsPerPage);
        const start = (state.pagination.currentPage - 1) * state.pagination.itemsPerPage;
        const end = start + state.pagination.itemsPerPage;
        const paginated = filtered.slice(start, end);

        els.tableBody.innerHTML = '';

        if (paginated.length === 0) {
            els.tableBody.innerHTML = '<tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">データが見つかりません</td></tr>';
            return;
        }

        paginated.forEach(order => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50 transition';
            tr.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-emerald-600 hover:text-emerald-700 cursor-pointer order-link">${order.orderNo}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${order.store}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${order.date}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${order.deliveryDate}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${order.total}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${order.statusClass}">
                        ${order.status}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <a href="#" class="text-emerald-600 hover:text-emerald-900">詳細</a>
                </td>
            `;
            els.tableBody.appendChild(tr);
        });

        // Simplified Pagination UI update (static for now as requested by "mock pagination")
    }

    // Event Listeners
    els.buttons.search.addEventListener('click', () => {
        state.pagination.currentPage = 1;
        renderTable();
    });

    els.buttons.clear.addEventListener('click', () => {
        els.inputs.dateType.value = '';
        els.inputs.startDate.value = '';
        els.inputs.endDate.value = '';
        els.inputs.status.value = '';
        els.inputs.store.value = '';
        els.inputs.keyword.value = '';
        renderTable();
    });

    // Initial Render
    renderTable();
}
