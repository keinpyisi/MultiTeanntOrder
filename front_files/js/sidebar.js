/**
 * Sidebar Navigation Logic (Vanilla JS)
 * Handles rendering of the sidebar menu, subdirectory expansion, and active state highlighting.
 */

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
});

function initSidebar() {
    const sidebarState = {
        collapsed: window.innerWidth < 1024,
        openSubmenu: null,
        // Menu Data
        menuItems: [
            { title: 'TOPページ', href: '/index.html', icon: 'fa-house' },
            {
                title: '定番商品発注',
                href: '#',
                icon: 'fa-cart-shopping',
                submenu: [
                    { title: '新規発注', href: '/order/new.html' },
                    { title: '発注一覧', href: '/order/history.html' }
                ]
            },
            {
                title: '販促物作成依頼',
                href: '#',
                icon: 'fa-bullhorn',
                submenu: [
                    { title: '新規依頼', href: '/promotion/new.html' },
                    { title: '依頼一覧', href: '/promotion/index.html' }
                ]
            },
            { title: '経費集計', href: '/expenses/index.html', icon: 'fa-chart-column' },
            {
                title: '各種マスタ',
                href: '#',
                icon: 'fa-database',
                submenu: [
                    { title: '店舗マスタ', href: '/master/store.html' },
                    { title: 'ユーザーマスタ', href: '/master/user.html' },
                    { title: 'サプライヤーマスタ', href: '/master/supplier.html' },
                    { title: '商品マスタ', href: '/master/product.html' },
                    { title: '商品カテゴリーマスタ', href: '/master/category.html' }
                ]
            },
            { title: '画像管理', href: '/image/index.html', icon: 'fa-images' },
            { title: '請求書管理', href: '/invoice/index.html', icon: 'fa-file-invoice-dollar' },
            { title: '販促物フォーム作成', href: '/dynamic_form/index.html', icon: 'fa-wpforms' }
        ]
    };

    // Elements
    const els = {
        sidebar: document.getElementById('sidebar'),
        sidebarToggle: document.getElementById('sidebar-toggle'),
        sidebarIcon: document.getElementById('sidebar-icon'),
        sidebarMenu: document.getElementById('sidebar-menu'),
        sidebarTexts: document.querySelectorAll('.sidebar-text'),
        sidebarHeader: document.getElementById('sidebar-header')
    };

    if (!els.sidebar) return; // Exit if sidebar not present (e.g. login page)

    // Helper: Normalize path for comparison (handles relative paths)
    function getCurrentPath() {
        return window.location.pathname;
    }

    // Helper: Resolve relative paths based on current location depth
    // Note: The menuItems above use absolute-like paths (starting with /). 
    // We need to convert them to relative paths based on the current page's depth.
    function resolvePath(path) {
        if (path === '#') return '#';

        // Count how deep we are: e.g. /hatchuu/f-order/front_files/order/new.html
        // We assume the root is where 'index.html' is.
        // Since we are running locally without a server root, we need to be careful.
        // Strategy: Use the `menuItems` paths as "relative to root of front_files".

        // However, simpler strategy for local files: 
        // We know the structure. 
        // If current page is in root (index.html), ./path
        // If in subdir (order/new.html), ../path

        const currentPath = window.location.pathname;
        const pathParts = currentPath.split('/').filter(p => p);

        // Find 'front_files' in path to determine root
        const rootIndex = pathParts.findIndex(p => p === 'front_files');
        if (rootIndex === -1) return path; // Fallback

        const depth = pathParts.length - (rootIndex + 1) - 1; // -1 for filename

        let prefix = '';
        for (let i = 0; i < depth; i++) {
            prefix += '../';
        }
        if (prefix === '' && !path.startsWith('/')) prefix = './';

        return prefix + path.replace(/^\//, ''); // Remove leading slash
    }

    // Fix menu items paths dynamically
    const fixedMenuItems = sidebarState.menuItems.map(item => {
        return {
            ...item,
            href: resolvePath(item.href),
            submenu: item.submenu ? item.submenu.map(sub => ({
                ...sub,
                href: resolvePath(sub.href)
            })) : null
        };
    });

    function isItemActive(item) {
        const current = window.location.href; // Use full href for comparison to be safe with file://
        const itemHref = item.href;

        if (itemHref !== '#' && current.replace(/\\/g, '/').endsWith(itemHref.replace(/^\.\//, ''))) return true;

        if (item.submenu) {
            return item.submenu.some(sub => current.replace(/\\/g, '/').endsWith(sub.href.replace(/^\.\//, '')));
        }
        return false;
    }

    function renderSidebar() {
        const collapsed = sidebarState.collapsed;

        // Update Sidebar styling
        if (collapsed) {
            els.sidebar.classList.replace('w-72', 'w-16');
            if (els.sidebarIcon) els.sidebarIcon.classList.replace('fa-chevron-left', 'fa-chevron-right');
            els.sidebarTexts.forEach(el => el.classList.add('hidden'));
            if (els.sidebarHeader) els.sidebarHeader.classList.add('px-0', 'justify-center');
        } else {
            els.sidebar.classList.replace('w-16', 'w-72');
            if (els.sidebarIcon) els.sidebarIcon.classList.replace('fa-chevron-right', 'fa-chevron-left');
            els.sidebarTexts.forEach(el => el.classList.remove('hidden'));
            if (els.sidebarHeader) els.sidebarHeader.classList.remove('px-0', 'justify-center');
        }

        // Render Menu
        els.sidebarMenu.innerHTML = '';
        fixedMenuItems.forEach(item => {
            const li = document.createElement('li');
            li.className = 'relative';

            const isActive = isItemActive(item);
            const isOpen = sidebarState.openSubmenu === item.title;

            const div = document.createElement('div');
            div.className = `group relative flex items-center gap-3 rounded-xl px-3 py-2 transition cursor-pointer select-none ${isActive ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'text-gray-700 hover:bg-gray-50'}`;

            div.onclick = () => {
                if (item.submenu) {
                    sidebarState.openSubmenu = sidebarState.openSubmenu === item.title ? null : item.title;
                    renderSidebar(); // Re-render to show/hide submenu
                } else {
                    window.location.href = item.href;
                }
            };

            div.innerHTML = `
                ${isActive ? '<span aria-hidden="true" class="absolute bottom-1 left-1 top-1 w-1 rounded-full bg-emerald-600"></span>' : ''}
                <i class="${item.icon} shrink-0 text-[15px] transition-colors ${isActive ? 'text-emerald-700' : 'text-gray-500'}"></i>
                ${!collapsed ? `
                    <div class="min-w-0 flex-1"><span class="block truncate text-sm">${item.title}</span></div>
                    ${item.submenu ? `<i class="fas fa-chevron-right text-[12px] transition-transform ml-auto ${isOpen ? 'rotate-90 text-emerald-700' : 'text-gray-400'}"></i>` : ''}
                ` : ''}
            `;
            li.appendChild(div);

            // Submenu rendering
            if (!collapsed && item.submenu && isOpen) {
                const subDiv = document.createElement('div');
                subDiv.className = 'ml-2 mt-1 rounded-xl border border-gray-100 bg-white/70 p-2';
                const subUl = document.createElement('ul');
                subUl.className = 'space-y-1';

                item.submenu.forEach(sub => {
                    const isSubActive = window.location.href.replace(/\\/g, '/').endsWith(sub.href.replace(/^\.\//, ''));
                    const subLi = document.createElement('li');

                    const subLink = document.createElement('a');
                    subLink.href = sub.href;
                    subLink.className = `flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition ${isSubActive ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'text-gray-500 hover:bg-gray-50'}`;
                    subLink.innerHTML = `<span class="truncate">${sub.title}</span>`;

                    subLi.appendChild(subLink);
                    subUl.appendChild(subLi);
                });
                subDiv.appendChild(subUl);
                li.appendChild(subDiv);
            }

            els.sidebarMenu.appendChild(li);
        });
    }

    // Initialize: Open submenu if active
    fixedMenuItems.forEach(item => {
        if (item.submenu && isItemActive(item)) {
            sidebarState.openSubmenu = item.title;
        }
    });

    // Event Listener for Toggle
    if (els.sidebarToggle) {
        els.sidebarToggle.addEventListener('click', () => {
            sidebarState.collapsed = !sidebarState.collapsed;
            renderSidebar();
        });
    }

    // Initial Render
    renderSidebar();
}
