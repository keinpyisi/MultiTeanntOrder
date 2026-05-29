/**
 * Dashboard Logic (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    initDashboard();
});

function initDashboard() {
    // State
    const state = {
        autoRefresh: false,
        stats: [
            { label: '今月の発注件数', value: '128件', trend: 12, icon: 'fa-cart-shopping', iconColor: 'text-blue-600', iconBg: 'bg-blue-100' },
            { label: '今月の販促依頼', value: '42件', trend: 8, icon: 'fa-bullhorn', iconColor: 'text-amber-600', iconBg: 'bg-amber-100' },
            { label: '今月の経費合計', value: '¥1,245,000', trend: -2, icon: 'fa-coins', iconColor: 'text-emerald-600', iconBg: 'bg-emerald-100' },
            { label: '未処理件数', value: '7件', trend: -15, icon: 'fa-clock', iconColor: 'text-rose-600', iconBg: 'bg-rose-100' },
        ],
        onlineUsers: [
            { id: 1, name: '佐藤 一郎', initials: 'SI', lastActivity: '1分前' },
            { id: 2, name: '田中 花子', initials: 'TH', lastActivity: '5分前' },
            { id: 3, name: '鈴木 健太', initials: 'SK', lastActivity: '12分前' },
            { id: 4, name: '山田 太郎', initials: 'YT', lastActivity: '30分前' },
        ],
        activityLogs: [
            { id: 1, message: '「夏祭りキャンペーン」の販促依頼が承認されました', time: '10分前' },
            { id: 2, message: '東京店から新規の発注がありました', time: '32分前' },
            { id: 3, message: '商品マスタ「清涼飲料水」が更新されました', time: '1時間前' },
            { id: 4, message: '大阪店のユーザー権限が変更されました', time: '2時間前' },
            { id: 5, message: 'システムメンテナンスが完了しました', time: '昨日' },
        ]
    };

    // Elements
    const els = {
        statsContainer: document.getElementById('stats-container'),
        onlineUsersContainer: document.getElementById('online-users-container'),
        activityLogsContainer: document.getElementById('activity-logs-container'),
        onlineUsersCount: document.getElementById('online-users-count'),
        refreshBtn: document.getElementById('refresh-btn'),
        autoRefreshBtn: document.getElementById('auto-refresh-btn'),
        autoRefreshText: document.getElementById('auto-refresh-text'),
        autoRefreshIcon: document.getElementById('auto-refresh-icon'),
        userMenuBtn: document.getElementById('user-menu-btn'),
        userMenuDropdown: document.getElementById('user-menu-dropdown')
    };

    // Render Stats
    function renderStats() {
        els.statsContainer.innerHTML = '';
        state.stats.forEach(stat => {
            const div = document.createElement('div');
            div.className = 'bg-white rounded-xl border border-gray-200 p-4 shadow-sm hover:shadow-md transition';
            div.innerHTML = `
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-medium text-gray-500">${stat.label}</h3>
                    <div class="${stat.iconBg} p-2 rounded-lg">
                        <i class="${stat.icon} ${stat.iconColor} fas text-lg"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-2xl font-bold text-gray-900">${stat.value}</div>
                    <p class="text-xs mt-1 ${stat.trend > 0 ? 'text-emerald-600' : 'text-red-600'}">
                        <i class="fas ${stat.trend > 0 ? 'fa-arrow-up' : 'fa-arrow-down'} mr-1"></i>
                        <span>${Math.abs(stat.trend)}% 前月比</span>
                    </p>
                </div>
            `;
            els.statsContainer.appendChild(div);
        });
    }

    // Render Online Users
    function renderOnlineUsers() {
        els.onlineUsersCount.textContent = state.onlineUsers.length;
        els.onlineUsersContainer.innerHTML = '';
        state.onlineUsers.forEach(user => {
            const div = document.createElement('div');
            div.className = 'flex items-center justify-between p-2 rounded-lg hover:bg-gray-50 border border-transparent hover:border-gray-100 transition';
            div.innerHTML = `
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold">${user.initials}</div>
                    <div>
                        <div class="text-sm font-medium text-gray-900">${user.name}</div>
                        <div class="text-[10px] text-gray-400">${user.lastActivity}</div>
                    </div>
                </div>
                <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
            `;
            els.onlineUsersContainer.appendChild(div);
        });
    }

    // Render Activity Logs
    function renderActivityLogs() {
        els.activityLogsContainer.innerHTML = '';
        state.activityLogs.forEach(log => {
            const div = document.createElement('div');
            div.className = 'flex gap-3 items-start';
            div.innerHTML = `
                <div class="mt-1.5 w-2 h-2 rounded-full bg-blue-500 shrink-0"></div>
                <div>
                    <p class="text-sm font-medium text-gray-800">${log.message}</p>
                    <p class="text-xs text-gray-400">${log.time}</p>
                </div>
            `;
            els.activityLogsContainer.appendChild(div);
        });
    }

    // Event Listeners
    if (els.refreshBtn) {
        els.refreshBtn.addEventListener('click', () => {
            renderStats(); // Re-render to simulate refresh
        });
    }

    if (els.autoRefreshBtn) {
        els.autoRefreshBtn.addEventListener('click', () => {
            state.autoRefresh = !state.autoRefresh;
            els.autoRefreshText.textContent = state.autoRefresh ? '自動更新 ON' : '自動更新 OFF';
            if (state.autoRefresh) {
                els.autoRefreshIcon.classList.add('animate-spin');
            } else {
                els.autoRefreshIcon.classList.remove('animate-spin');
            }
        });
    }

    // User Menu Dropdown
    if (els.userMenuBtn && els.userMenuDropdown) {
        els.userMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            els.userMenuDropdown.classList.toggle('hidden');
        });

        document.addEventListener('click', (e) => {
            if (!els.userMenuBtn.contains(e.target) && !els.userMenuDropdown.contains(e.target)) {
                els.userMenuDropdown.classList.add('hidden');
            }
        });
    }

    // Initial Render
    renderStats();
    renderOnlineUsers();
    renderActivityLogs();
}
