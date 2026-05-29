/**
 * Expenses Logic (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    initExpenses();
});

function initExpenses() {
    // State
    const state = {
        expenses: [
            { id: 'EXP-2024001', date: '2024/05/01', store: '東京店', area: '関東', category: 'POP装飾', description: '夏季セールPOP', amount: 45000 },
            { id: 'EXP-2024002', date: '2024/05/03', store: '大阪店', area: '関西', category: 'レンタル什器', description: 'イベント用ワゴン', amount: 15000 },
            { id: 'EXP-2024003', date: '2024/05/05', store: '名古屋店', area: '中部', category: '備品', description: 'レジロール', amount: 8500 },
            { id: 'EXP-2024004', date: '2024/05/10', store: '福岡店', area: '九州', category: '販促物印刷', description: 'チラシ印刷', amount: 120000 },
            { id: 'EXP-2024005', date: '2024/05/12', store: '札幌店', area: '北海道', category: 'POP装飾', description: '新商品POP', amount: 25000 },
        ],
        filters: {
            period: 'month',
            area: 'all',
            store: 'all',
            category: 'all',
            customStart: '',
            customEnd: ''
        }
    };

    // Elements
    const els = {
        summaryTableBody: document.getElementById('summary-table-body'),
        detailTableBody: document.getElementById('detail-table-body'),
        totalAmountDisplay: document.getElementById('total-amount-display'),
        inputs: {
            period: document.getElementById('filter-period'),
            customPeriodContainer: document.getElementById('custom-period-container'),
            customStart: document.getElementById('filter-custom-start'),
            customEnd: document.getElementById('filter-custom-end'),
            area: document.getElementById('filter-area'),
            store: document.getElementById('filter-store'),
            category: document.getElementById('filter-category'),
        },
        buttons: {
            search: document.getElementById('search-btn'),
            csvDetail: document.getElementById('csv-detail-btn'),
        }
    };

    // Helper: Format Currency
    const formatCurrency = (amount) => `¥${amount.toLocaleString()}`;

    // Filter Logic
    function getFilteredExpenses() {
        return state.expenses.filter(item => {
            // Area
            if (state.filters.area !== 'all' && item.area !== state.filters.area) return false; // Note: Mock data area needs to match values or be mapped
            // Mapping for area values (simple check)
            const areaMap = { 'kanto': '関東', 'kansai': '関西', 'chubu': '中部', 'kyushu': '九州', 'hokkaido': '北海道' }; // Add more as needed
            if (state.filters.area !== 'all' && areaMap[state.filters.area] && item.area !== areaMap[state.filters.area]) return false;

            // Store
            // Simple mapping or check
            const storeMap = { 'tokyo': '東京店', 'osaka': '大阪店', 'nagoya': '名古屋店', 'fukuoka': '福岡店' };
            if (state.filters.store !== 'all' && storeMap[state.filters.store] && item.store !== storeMap[state.filters.store]) return false;

            // Category
            const categoryMap = { 'pop': 'POP装飾', 'rental': 'レンタル什器', 'supplies': '備品', 'printing': '販促物印刷' };
            if (state.filters.category !== 'all' && categoryMap[state.filters.category] && item.category !== categoryMap[state.filters.category]) return false;

            return true;
        });
    }

    // Aggregation Logic
    function getSummaryData(filteredData) {
        const summary = {};
        let total = 0;

        filteredData.forEach(item => {
            if (!summary[item.category]) summary[item.category] = 0;
            summary[item.category] += item.amount;
            total += item.amount;
        });

        return {
            items: Object.keys(summary).map(cat => ({
                category: cat,
                amount: summary[cat],
                ratio: total > 0 ? Math.round((summary[cat] / total) * 100) : 0
            })).sort((a, b) => b.amount - a.amount),
            total
        };
    }

    // Render
    function render() {
        // Collect filters
        state.filters.period = els.inputs.period.value;
        state.filters.area = els.inputs.area.value;
        state.filters.store = els.inputs.store.value;
        state.filters.category = els.inputs.category.value;

        // Toggle custom date inputs
        if (state.filters.period === 'custom') {
            els.inputs.customPeriodContainer.classList.remove('hidden');
        } else {
            els.inputs.customPeriodContainer.classList.add('hidden');
        }

        const filtered = getFilteredExpenses();
        const summaryData = getSummaryData(filtered);

        // Render Summary Table
        els.summaryTableBody.innerHTML = '';
        summaryData.items.forEach(item => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="py-2 text-gray-900">${item.category}</td>
                <td class="text-right py-2 font-medium text-gray-900">${formatCurrency(item.amount)}</td>
                <td class="text-right py-2 text-gray-500">${item.ratio}%</td>
            `;
            els.summaryTableBody.appendChild(tr);
        });

        els.totalAmountDisplay.textContent = formatCurrency(summaryData.total);

        // Render Detail Table
        els.detailTableBody.innerHTML = '';
        if (filtered.length === 0) {
            els.detailTableBody.innerHTML = '<tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">データが見つかりません</td></tr>';
        } else {
            filtered.forEach(item => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-gray-50 transition';
                tr.innerHTML = `
                    <td class="px-6 py-4 font-mono text-gray-500">${item.id}</td>
                    <td class="px-6 py-4 text-gray-900">${item.date}</td>
                    <td class="px-6 py-4 text-gray-500">${item.area}</td>
                    <td class="px-6 py-4 text-gray-500">${item.store}</td>
                    <td class="px-6 py-4 text-gray-900">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">${item.category}</span>
                    </td>
                    <td class="px-6 py-4 text-gray-500">${item.description}</td>
                    <td class="px-6 py-4 text-right font-medium text-gray-900">${formatCurrency(item.amount)}</td>
                `;
                els.detailTableBody.appendChild(tr);
            });
        }
    }

    // Event Listeners
    els.inputs.period.addEventListener('change', render);
    els.buttons.search.addEventListener('click', render);

    // Initial Render
    render();
}
