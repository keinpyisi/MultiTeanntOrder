/**
 * Promotion Module Logic (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    // Determine which page we are on and init accordingly
    const path = window.location.pathname;
    if (path.includes('promotion/index.html')) {
        initPromotionIndex();
    } else if (path.includes('promotion/history.html')) {
        initPromotionHistory();
    }
});

const PROMOTION_DATA = [
    {
        id: 'PRO-2024001',
        store: '東京店',
        title: '夏季セールPOP',
        date: '2024/05/01',
        deadline: '2024/05/15',
        status: '完了', // '確認待ち', '制作中', '完了', '中止' (or '却下')
        statusClass: 'bg-green-100 text-green-800',
        requester: '佐藤一郎',
        department: '農産',
        sizes: ['A2', 'A3'],
        quantities: [5, 10],
        design: '新規デザイン',
        photoUsage: '写真利用なし',
        digitalDelivery: '送り込みなし',
        content: '夏季セール用のPOPを作成してください。デザインは添付ファイルを参考にしてください。',
        attachments: ['summer_sale_reference.pdf']
    },
    {
        id: 'PRO-2024050',
        store: '東京店',
        title: '夏季セールPOP',
        date: '2024/05/10',
        deadline: '2024/05/20',
        status: '確認待ち',
        statusClass: 'bg-amber-100 text-amber-800',
        requester: '佐藤一郎',
        department: '水産',
        sizes: ['A3'],
        quantities: [20],
        content: '追加分です。'
    },
    {
        id: 'PRO-2024051',
        store: '大阪店',
        title: '新商品告知ポスター',
        date: '2024/05/11',
        deadline: '2024/05/21',
        status: '制作中',
        statusClass: 'bg-blue-100 text-blue-800',
        requester: '鈴木花子',
        department: '日配',
        sizes: ['A1'],
        quantities: [2],
        content: '新商品の告知用です。'
    },
    {
        id: 'PRO-2024052',
        store: '名古屋店',
        title: '特売チラシ',
        date: '2024/05/12',
        deadline: '2024/05/22',
        status: '完了',
        statusClass: 'bg-green-100 text-green-800',
        requester: '田中太郎'
    },
    {
        id: 'PRO-2024053',
        store: '福岡店',
        title: '夏季セールPOP',
        date: '2024/05/13',
        deadline: '2024/05/23',
        status: '中止',
        statusClass: 'bg-red-100 text-red-800',
        requester: '山田次郎'
    }
];

function initPromotionIndex() {
    const tbody = document.querySelector('tbody');
    if (!tbody) return;

    tbody.innerHTML = '';
    PROMOTION_DATA.slice(0, 5).forEach(promo => {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-gray-50 transition';
        tr.innerHTML = `
            <td class="px-6 py-4 font-mono text-gray-500">${promo.id}</td>
            <td class="px-6 py-4 text-gray-900">${promo.store}</td>
            <td class="px-6 py-4 text-gray-900 font-medium">${promo.title}</td>
            <td class="px-6 py-4 text-gray-500">${promo.date}</td>
            <td class="px-6 py-4 text-gray-500">${promo.deadline || '-'}</td>
            <td class="px-6 py-4">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium ${promo.statusClass}">${promo.status}</span>
            </td>
            <td class="px-6 py-4">
                <a href="../promotion/history.html?id=${promo.id}" class="text-emerald-600 hover:text-emerald-900 font-medium">詳細</a>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function initPromotionHistory() {
    // State
    const state = {
        selectedTab: 'all',
        selectedPromotion: null,
        cancelPromotionId: null
    };

    // Elements
    const els = {
        tabs: document.querySelectorAll('[role="tablist"] button'),
        tableBody: document.querySelector('tbody'),
        detailModal: document.getElementById('detail-modal'),
        cancelModal: document.getElementById('cancel-modal'),
        closeDetailBtn: document.getElementById('close-detail-btn'),
        closeCancelBtn: document.getElementById('close-cancel-btn'),
        confirmCancelBtn: document.getElementById('confirm-cancel-btn')
    };

    function getStatusClass(status) {
        return status === '確認待ち' ? 'bg-amber-100 text-amber-800'
            : status === '制作中' ? 'bg-blue-100 text-blue-800'
                : status === '完了' ? 'bg-green-100 text-green-800'
                    : 'bg-red-100 text-red-800';
    }

    function renderTable() {
        const filtered = PROMOTION_DATA.filter(promo => {
            if (state.selectedTab === 'all') return true;
            if (state.selectedTab === 'pending') return promo.status === '確認待ち';
            if (state.selectedTab === 'inprogress') return promo.status === '制作中';
            if (state.selectedTab === 'completed') return promo.status === '完了';
            if (state.selectedTab === 'cancelled') return promo.status === '中止';
            return true;
        });

        els.tableBody.innerHTML = '';
        filtered.forEach(promo => {
            const tr = document.createElement('tr');
            tr.className = 'border-b';
            tr.innerHTML = `
                <td class="p-2">${promo.id}</td>
                <td class="p-2">${promo.title}</td>
                <td class="p-2">${promo.requester}</td>
                <td class="p-2">${promo.date}</td>
                <td class="p-2">${promo.deadline || '-'}</td>
                <td class="p-2">
                    <span class="px-2 py-1 rounded-full text-xs ${getStatusClass(promo.status)}">${promo.status}</span>
                </td>
                <td class="p-2">
                    <div class="flex space-x-2">
                        <button class="view-detail-btn inline-flex items-center px-3 py-1 border border-gray-300 rounded-md text-sm hover:bg-gray-50" data-id="${promo.id}">
                            <i class="fas fa-eye h-4 w-4 mr-1"></i>詳細
                        </button>
                        <button class="cancel-btn inline-flex items-center px-3 py-1 border rounded-md text-sm ${promo.status !== '完了' && promo.status !== '中止' ? 'border-red-300 text-red-600 hover:bg-red-50' : 'border-gray-200 text-gray-400 cursor-not-allowed'}" 
                                data-id="${promo.id}" ${promo.status === '完了' || promo.status === '中止' ? 'disabled' : ''}>
                            <i class="fas fa-ban w-4 mr-1"></i>中止
                        </button>
                    </div>
                </td>
            `;
            els.tableBody.appendChild(tr);
        });

        // Add event listeners
        document.querySelectorAll('.view-detail-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                const promo = PROMOTION_DATA.find(p => p.id === id);
                openDetailModal(promo);
            });
        });

        document.querySelectorAll('.cancel-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                openCancelModal(id);
            });
        });
    }

    function openDetailModal(promo) {
        state.selectedPromotion = promo;
        document.getElementById('modal-promo-id').textContent = promo.id;
        document.getElementById('modal-promo-title').textContent = promo.title;
        document.getElementById('modal-promo-date').textContent = promo.date;
        document.getElementById('modal-promo-deadline').textContent = promo.deadline || '-';
        document.getElementById('modal-promo-requester').textContent = promo.requester;
        document.getElementById('modal-promo-dept').textContent = promo.department || '-';

        const statusEl = document.getElementById('modal-promo-status');
        statusEl.textContent = promo.status;
        statusEl.className = 'px-2 py-1 rounded-full text-xs ' + getStatusClass(promo.status);

        document.getElementById('modal-promo-content').textContent = promo.content || 'なし';

        els.detailModal.classList.remove('hidden');
    }

    function openCancelModal(id) {
        state.cancelPromotionId = id;
        els.cancelModal.classList.remove('hidden');
    }

    // Tabs
    els.tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            els.tabs.forEach(t => t.classList.remove('border-b-2', 'border-[#ff0066]', 'text-[#ff0066]'));
            els.tabs.forEach(t => t.classList.add('text-gray-500'));

            tab.classList.remove('text-gray-500');
            tab.classList.add('border-b-2', 'border-[#ff0066]', 'text-[#ff0066]');

            state.selectedTab = tab.dataset.tab;
            renderTable();
        });
    });

    els.closeDetailBtn.addEventListener('click', () => els.detailModal.classList.add('hidden'));
    els.closeCancelBtn.addEventListener('click', () => els.cancelModal.classList.add('hidden'));
    els.confirmCancelBtn.addEventListener('click', () => {
        console.log('Cancelling:', state.cancelPromotionId);
        els.cancelModal.classList.add('hidden');
    });

    renderTable();
}
