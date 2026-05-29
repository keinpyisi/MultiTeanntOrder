import '../bootstrap';

export function init() {
  // Your initialization logic if needed
}

export default function home_list(config = {}) {
  return {
    activeModal: 'global_loading',
    loading: true,
    last_page: 1,
    per_page: 0,
    current_page: 1,
    dashboardStats: {},
    dashboardReady: false,
    lastActivities: {},
    isLoadingMore: false,
    onlineUsers: [],
    loadingOnline: false,
    userSearch: '',
    announcements: [],
    loadingAnnouncements: false,
    announcementPagination: {
      current_page: 1,
      last_page: 1,
      loading_more: false,
    },
    observer: null,
    _statsInterval: null,
    _statsAutoRefreshMs: 5 * 60 * 1000, // 5 minutes (optimized from 60 seconds)
    _lastStatsRefresh: 0,
    canViewOnlineUsers: config.canViewOnlineUsers || false,
    canViewAnnouncements: config.canViewAnnouncements || false,
    canViewActivities: config.canViewActivities || false,
    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_8049085d');
      this.showProgress = true;
      this.loadingProgress = 0;

      // ローダーを少し遅延させて表示（高速操作の場合のちらつき防止）
      const loaderTimeout = setTimeout(() => {
        this.activeModal = 'global_loading';
        this.loadingStartTime = Date.now();
        this.loadingTimer = setInterval(() => {
          this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
        }, 1000);
      }, 300);

      try {
        // 非同期タスクの実行
        const results = await Promise.allSettled([
          this.loadDashboardStats().then(() => {
            this.loadingMessage = window.langs('lang.label_bca946a0');
            this.loadingProgress = 50;
          }),
          this.canViewActivities ? this.loadActivities(1) : Promise.resolve(),
          this.canViewOnlineUsers ? this.loadOnlineUsers() : Promise.resolve(),
          this.canViewAnnouncements ? this.loadAnnouncements() : Promise.resolve(),
        ]);

        // スクロール監視のセットアップ（結果に関わらず実行）
        this.observeScroll();

        // 失敗したタスクのログ記録
        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            console.error(`タスク ${i} が失敗しました:`, r.reason);
          }
        });

        // 成功または失敗を判断
        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        // ちらつき防止のためのローダーの最小表示時間を確保
        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 500 - elapsedTime);

        if (remainingTime > 0) {
          await new Promise((resolve) => setTimeout(resolve, remainingTime));
        }

        // 完了アニメーション
        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_fb75c239');

        // 少し遅延を入れて100%の表示を見せる
        await new Promise((resolve) => setTimeout(resolve, 200));

        // モーダルの状態を更新
        if (allSucceeded) {
          this.activeModal = null;
        } else {
          this.activeModal = 'global_error';
        }
      } catch (error) {
        console.error(window.langs('lang.label_bc690ecf'), error);
        this.activeModal = 'global_error';
      } finally {
        // クリーンアップ
        clearTimeout(loaderTimeout);
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;

        // プログレスバーをリセット（少し遅延させて）
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);

        // OPTIMIZATION: Stat cards now controlled by toolbar toggleAuto/refreshAll
        // Listen for dashboard-refresh event from toolbar
        window.addEventListener('dashboard-refresh', () => {
          if (this.dashboardReady) {
            this._lastStatsRefresh = Date.now();
            this.loadDashboardStats();
            if (this.canViewOnlineUsers) {
              this.loadOnlineUsers();
            }
            if (this.canViewAnnouncements) {
              this.loadAnnouncements();
            }
          }
        });

        // OPTIMIZATION: Refresh on page visibility change if data is stale and auto-refresh is enabled
        // Check if toolbar auto-refresh is active by looking for the interval
        document.addEventListener('visibilitychange', () => {
          if (!document.hidden && this.dashboardReady) {
            // Only auto-refresh if toolbar's toggleAuto is ON (we can tell by checking if there's an active interval)
            // For now, we'll respect manual refreshes via the button
            const statsElapsed = Date.now() - (this._lastStatsRefresh || 0);
            if (statsElapsed > this._statsAutoRefreshMs) {
              this._lastStatsRefresh = Date.now();
              this.loadDashboardStats();
              if (this.canViewOnlineUsers) {
                this.loadOnlineUsers();
              }
              if (this.canViewAnnouncements) {
                this.loadAnnouncements();
              }
            }
          }
        });
      }
    },

    // OPTIMIZATION: Enhanced cleanup to prevent memory leaks
    destroy() {
      // Clear intervals (stats interval removed - now event-driven)
      if (this._statsInterval) {
        clearInterval(this._statsInterval);
        this._statsInterval = null;
      }
      if (this.loadingTimer) {
        clearInterval(this.loadingTimer);
        this.loadingTimer = null;
      }

      // Disconnect observer
      if (this.observer) {
        this.observer.disconnect();
        this.observer = null;
      }
    },

    observeScroll() {
      this.$nextTick(() => {
        const target = this.$refs.scrollObserver;

        if (!target) return;

        this.observer = new IntersectionObserver(
          (entries) => {
            entries.forEach((entry) => {
              if (entry.isIntersecting && this.current_page < this.last_page && !this.isLoadingMore) {
                this.loadActivities(this.current_page + 1);
              }
            });
          },
          {
            root: null, // viewport
            rootMargin: '0px',
            threshold: 1.0,
          },
        );

        this.observer.observe(target);
      });
    },

    async loadDashboardStats() {
      this.loading = true;
      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/widgets/1?widget_type=HOME`);
        setTimeout(() => {
          this.dashboardStats = response.data.data || {};
          this.dashboardReady = true;
        }, 100); // small delay to smooth transitions
      } catch (error) {
        this._showSwalError(error);
      } finally {
        this.loading = false; //  End loading
      }
    },
    async loadOnlineUsers() {
      if (!this.canViewOnlineUsers) return;
      this.loadingOnline = true;
      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/users/online`);
        this.onlineUsers = response.data.data || [];
      } catch (error) {
        console.error('Failed to load online users:', error);
      } finally {
        this.loadingOnline = false;
      }
    },
    async loadAnnouncements(page = 1) {
      if (!this.canViewAnnouncements) return;
      if (page === 1) {
        this.loadingAnnouncements = true;
      } else {
        this.announcementPagination.loading_more = true;
      }

      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/announcements/mine?page=${page}`);
        const responseData = response?.data?.data;

        if (page === 1) {
          this.announcements = responseData?.data || [];
        } else {
          this.announcements.push(...(responseData?.data || []));
        }

        // Update pagination meta
        this.announcementPagination.current_page = responseData?.current_page || 1;
        this.announcementPagination.last_page = responseData?.last_page || 1;
      } catch (error) {
        console.error('Failed to load announcements:', error);
      } finally {
        this.loadingAnnouncements = false;
        this.announcementPagination.loading_more = false;
      }
    },
    async loadMoreAnnouncements() {
      if (
        this.announcementPagination.current_page < this.announcementPagination.last_page &&
        !this.announcementPagination.loading_more
      ) {
        await this.loadAnnouncements(this.announcementPagination.current_page + 1);
      }
    },
    async markAsRead(announcement_id) {
      if (!announcement_id) return;
      try {
        await window.axios.post(`/api/backend/${tenant.tenant_name}/announcements/${announcement_id}/read`);
        // Update local state: find the item and mark it as read
        const announcement = this.announcements.find((a) => (a.announcement_id || a.id) === announcement_id);
        if (announcement) {
          announcement.is_read = true;
          announcement.is_unread = false; // Just in case
        }
      } catch (error) {
        console.error('Failed to mark announcement as read:', error);
      }
    },
    get hasNoActivities() {
      return (
        !this.isLoadingMore &&
        (!this.lastActivities || !Array.isArray(this.lastActivities.data) || this.lastActivities.data.length === 0)
      );
    },
    async loadActivities(page = 1) {
      if (!this.canViewActivities) return;
      if (page > this.last_page) return;
      this.loading = page === 1;
      this.isLoadingMore = page > 1;

      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/widget/activity?page=${page}`);
        const responseData = response.data.data;

        if (page === 1) {
          this.lastActivities = responseData || { data: [] };
        } else {
          if (this.lastActivities && Array.isArray(this.lastActivities.data)) {
            this.lastActivities.data.push(...(responseData.data || []));
          } else {
            this.lastActivities = responseData || { data: [] };
          }
          this.lastActivities.current_page = responseData.current_page;
        }

        // update pagination info
        this.current_page = responseData.current_page;
        this.last_page = responseData.last_page;
        this.per_page = responseData.per_page;
      } catch (error) {
        this._showSwalError(error);
      } finally {
        this.loading = false;
        this.isLoadingMore = false;
      }
    },

    /**
     * Unified Swal error handler.
     * Shows validation messages for 422, or logs other errors quietly.
     */
    _showSwalError(error) {
      if (error?.response?.status === 422) {
        const errors = error.response.data?.formattedErrors ?? {};
        const messages = Object.values(errors)
          .map((e) => e?.message ?? String(e))
          .filter(Boolean);
        window.Swal.fire({
          icon: 'error',
          title: window.Lang?.input_error ?? '入力エラー',
          html: messages.join('<br>') || '入力内容を確認してください。',
          confirmButtonText: window.Lang?.ok ?? 'OK',
          confirmButtonColor: '#4f46e5',
        });
      } else {
        console.error('[home/index.js] Request error:', error);
      }
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page }, (_, i) => i + 1);
    },
    changePage(page) {
      if (page > 0 && page <= this.last_page) {
        this.loadActivities(page);
      }
    },
  };
}
