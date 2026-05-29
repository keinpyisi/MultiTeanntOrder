/**
 * Promotion NewV2 Logic (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    initPromotionNewV2();
});

function initPromotionNewV2() {
    // Data (Mock)
    const rawData = { "status": 200, "data": { "current_page": 1, "data": [{ "category_id": 1, "category_name": "精肉売場", "category_cd": "imported_cd_1751966396", "created_at": "2025-07-08 18:19:56", "updated_at": "2025-07-08 18:19:56", "relations": [] }, { "category_id": 2, "category_name": "鮮魚売場", "category_cd": "imported_cd_1751966396", "created_at": "2025-07-08 18:19:56", "updated_at": "2025-07-08 18:19:56", "relations": [{ "cat_relation_id": 3, "category_id": 2, "parent_category_id": 1, "child_category_id": 4, "del_flag": false, "created_at": "2025-07-10 10:22:27", "updated_at": "2025-07-10 10:22:27", "parent": { "category_id": 1, "category_name": "精肉売場", "category_cd": "imported_cd_1751966396" }, "child": { "category_id": 4, "category_name": "パン工房", "category_cd": "imported_cd_1751966396" } }] }, { "category_id": 3, "category_name": "お惣菜コーナー", "category_cd": "imported_cd_1751966396", "created_at": "2025-07-08 18:19:56", "updated_at": "2025-07-08 18:19:56", "relations": [{ "cat_relation_id": 4, "category_id": 3, "parent_category_id": null, "child_category_id": 10, "del_flag": false, "created_at": "2025-07-10 10:23:03", "updated_at": "2025-07-10 10:23:03", "parent": null, "child": { "category_id": 10, "category_name": "お酒コーナー", "category_cd": "imported_cd_1751966396" } }] }, { "category_id": 4, "category_name": "パン工房", "category_cd": "imported_cd_1751966396", "created_at": "2025-07-08 18:19:56", "updated_at": "2025-07-08 18:19:56", "relations": [{ "cat_relation_id": 5, "category_id": 4, "parent_category_id": 3, "child_category_id": 12, "del_flag": false, "created_at": "2025-07-10 10:45:28", "updated_at": "2025-07-10 10:45:28", "parent": { "category_id": 3, "category_name": "お惣菜コーナー", "category_cd": "imported_cd_1751966396" }, "child": { "category_id": 12, "category_name": "米・雑穀コーナー", "category_cd": "imported_cd_1751966396" } }] }, { "category_id": 5, "category_name": "和菓子売場", "category_cd": "imported_cd_1751966396", "created_at": "2025-07-08 18:19:56", "updated_at": "2025-07-08 18:19:56", "relations": [{ "cat_relation_id": 1, "category_id": 5, "parent_category_id": 1, "child_category_id": 3, "del_flag": false, "created_at": "2025-07-10 10:21:57", "updated_at": "2025-07-10 10:21:57", "parent": { "category_id": 1, "category_name": "精肉売場", "category_cd": "imported_cd_1751966396" }, "child": { "category_id": 3, "category_name": "お惣菜コーナー", "category_cd": "imported_cd_1751966396" } }] }, { "category_id": 6, "category_name": "洋菓子売場", "category_cd": "imported_cd_1751966396", "created_at": "2025-07-08 18:19:56", "updated_at": "2025-07-08 18:19:56", "relations": [] }] } };

    const rentalItems = [
        { id: 1, name: '冷蔵ショーケース', price: 5000 },
        { id: 2, name: 'ワゴン什器', price: 2000 },
        { id: 3, name: 'イーゼル', price: 1000 },
        { id: 4, name: 'ポスタースタンド', price: 1500 }
    ];

    // State
    const state = {
        tree: [],
        openNodes: new Set(),
        selectedNode: null
    };

    // Elements
    const treeContainer = document.getElementById('category-tree-container');
    const itemsGrid = document.querySelector('section.flex-1 .grid');

    // Build Tree
    function buildTree() {
        const categories = rawData.data.data;
        const map = new Map();
        categories.forEach(cat => map.set(cat.category_id, { ...cat, children: [] }));

        categories.forEach(cat => {
            cat.relations.forEach(rel => {
                if (rel.parent_category_id !== null && rel.child_category_id !== null) {
                    const parent = map.get(rel.parent_category_id);
                    const child = map.get(rel.child_category_id);
                    if (parent && child) {
                        parent.children.push(child);
                        map.delete(child.category_id);
                    }
                }
            });
        });
        state.tree = Array.from(map.values());
    }

    // Render Tree
    function renderTree() {
        if (!treeContainer) return;
        treeContainer.innerHTML = '<h2 class="text-lg font-semibold mb-2">Category Tree</h2>';

        function createNode(node, level = 0) {
            const div = document.createElement('div');
            div.className = 'mb-1';

            const hasChildren = node.children && node.children.length > 0;
            const isSelected = state.selectedNode === node.category_id;
            const isOpen = state.openNodes.has(node.category_id);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `category-node flex justify-between items-center w-full px-3 py-1 rounded border border-transparent hover:border-gray-300 focus:outline-none focus:ring-emerald-500 ${isSelected ? 'bg-emerald-50 border-emerald-300 font-semibold text-emerald-700' : ''}`;
            btn.style.paddingLeft = `${level * 1 + 0.75}rem`;

            const span = document.createElement('span');
            span.textContent = node.category_name;
            btn.appendChild(span);

            if (hasChildren) {
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('class', `w-3 h-3 text-emerald-500 transition-transform duration-200 ${isOpen ? 'rotate-90' : ''}`);
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('stroke-width', '2');
                svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />';
                btn.appendChild(svg);
            }

            btn.addEventListener('click', () => {
                if (hasChildren) {
                    if (state.openNodes.has(node.category_id)) state.openNodes.delete(node.category_id);
                    else state.openNodes.add(node.category_id);
                }
                state.selectedNode = node.category_id;
                renderTree();
            });

            div.appendChild(btn);

            if (hasChildren && isOpen) {
                const childContainer = document.createElement('div');
                childContainer.className = 'pl-4 border-l border-gray-300 mt-1';
                node.children.forEach(child => {
                    childContainer.appendChild(createNode(child, level + 1));
                });
                div.appendChild(childContainer);
            }

            return div;
        }

        state.tree.forEach(root => {
            treeContainer.appendChild(createNode(root));
        });
    }

    // Render Items
    function renderItems() {
        if (!itemsGrid) return;
        itemsGrid.innerHTML = '';
        rentalItems.forEach(item => {
            const div = document.createElement('div');
            div.className = 'border rounded-md p-4 flex flex-col items-center space-y-3 hover:shadow-md transition';
            div.innerHTML = `
                <div class="w-36 h-36 bg-gray-100 rounded-md flex items-center justify-center">
                    <i class="fas fa-box-open text-gray-300 text-5xl"></i>
                </div>
                <p class="font-semibold text-gray-800">${item.name}</p>
                <p class="text-gray-500">¥${item.price.toLocaleString()}</p>
                <button class="add-to-cart-btn mt-auto bg-emerald-600 text-white px-3 py-1 rounded-md hover:bg-emerald-700 transition">
                    <i class="fas fa-plus"></i>
                </button>
            `;
            itemsGrid.appendChild(div);
        });
    }

    // Init
    buildTree();
    renderTree();
    renderItems();
}
