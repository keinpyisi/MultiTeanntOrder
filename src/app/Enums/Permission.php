<?php

namespace App\Enums;

/**
 * Permission enum for user access control
 */
enum Permission: string
{
    case ADMIN = '管理者';
    case SUPPLIER = 'サプライヤー';
    case CREW = 'スタッフ・クルー';
    // 業者権限はsupplier_keyによって自動的に作成されます。
    // ステータス権限はstatus_keyによって自動的に作成されます。
    // 定番商品発注関連
    case VIEW_STANDARD_ORDER = '(定番商品発注)商品閲覧';
    case DL_STANDARD_ORDER_DATA = '(定番商品発注)商品データDL';
    case CREATE_STANDARD_ORDER = '(定番商品発注)新規発注';
    case VIEW_ORDER_HISTORY = '(定番商品発注)発注履歴閲覧';
    case DL_ORDER_HISTORY = '(定番商品発注)発注履歴DL';
    case STORE_MANAGER_APPROVAL = '(定番商品発注)店長承認';
    case HEADQUARTER_APPROVAL = '(定番商品発注)本部承認';
    case SUPPLIER_APPROVAL = '(定番商品発注)業者承認';
    case PROCESS_SHIPPING = '(定番商品発注)出荷処理';
    case FORCE_STATUS_CHANGE = '(定番商品発注)ステータス変更';
    case VIEW_CREATED_USER_DATA_ONLY = '(定番商品発注)作成したユーザーだけ閲覧';
    case VIEW_REQUEST_FORM = '(定番商品発注)発注書閲覧';

    // 販促物作成依頼関連
    case CREATE_PROMO_REQUEST = '(販促物作成依頼)新規作成依頼';
    case VIEW_PROMO_HISTORY = '(販促物作成依頼)依頼履歴閲覧';
    case FORCE_PROMO_STATUS_CHANGE = '(販促物作成依頼)ステータス変更';
    case CREATE_PROMO_REQUEST_FORM = '(販促物作成依頼)新規フォーム作成';
    case VIEW_PROMO_REQUEST_SETTINGS = '(販促物作成依頼)設定閲覧';
    case VIEW_PROMO_CREATED_USER_DATA_ONLY = '(販促物作成依頼)作成したユーザーだけ閲覧';
    case PROMO_STORE_MANAGER_APPROVAL = '(販促物作成依頼)店長承認';
    case PROMO_HEADQUARTER_APPROVAL = '(販促物作成依頼)本部承認';
    case PROMO_SUPPLIER_APPROVAL = '(販促物作成依頼)業者承認';
    case PROMO_PROCESS_SHIPPING = '(販促物作成依頼)出荷処理';
    case VIEW_PROMO_REQUEST_FORM = '(販促物作成依頼)依頼書閲覧';

    // 経費集計関連
    case VIEW_EXPENSE_SUMMARY = '(経費集計)発注履歴閲覧';
    case VIEW_PRODUCT_DELIVERED_EXPENSE = '(経費集計)商品別出荷数集計';
    case IMPORT_EXPENSE_DATA = '(経費集計)インポート';
    case EXPORT_EXPENSE_DATA = '(経費集計)エクスポート';
    case DELETE_IMPORTED_EXPENSE_DATA = '(経費集計)削除';
    case VIEW_EXPENSE_SUMMARY_GRAPH_CATEGORY = '(経費集計)経費サマリーカテゴリー別';
    case VIEW_EXPENSE_SUMMARY_GRAPH_SHOP = '(経費集計)経費サマリー店舗別';
    case VIEW_EXPENSE_SUMMARY_GRAPH_SHOP_AREA = '(経費集計)経費サマリー店舗エリア別';
    case VIEW_EXPENSE_MONTHLY_GRAPH = '(経費集計)月次推移';

    // マスタ関連
    case VIEW_PRODUCT_MASTER = '(商品マスタ)閲覧';
    case EDIT_PRODUCT_MASTER = '(商品マスタ)読み書き';

    case VIEW_ANNOUNCEMENT_MASTER = '(お知らせマスタ)閲覧';
    case EDIT_ANNOUNCEMENT_MASTER = '(お知らせマスタ)読み書き';
    case VIEW_STORE_MASTER = '(店舗マスタ)閲覧';
    case EDIT_STORE_MASTER = '(店舗マスタ)読み書き';
    case VIEW_USER_MASTER = '(ユーザーマスタ)閲覧';
    case EDIT_USER_MASTER = '(ユーザーマスタ)読み書き';
    case VIEW_PERMISSION_MASTER = '(権限マスタ)閲覧';
    case EDIT_PERMISSION_MASTER = '(権限マスタ)読み書き';
    case VIEW_SUPPLIER_MASTER = '(業者マスタ)閲覧';
    case EDIT_SUPPLIER_MASTER = '(業者マスタ)読み書き';

    case VIEW_OTHER_MASTER = '(他マスタ)閲覧';
    case EDIT_OTHER_MASTER = '(他マスタ)読み書き';

    // Chart
    case CHART_ORDER_VOLUME = '(グラフ)発注件数の推移';
    case CHART_COST_BREAKDOWN = '(グラフ)コスト内訳の推移';
    case CHART_ESTIMATE_VS_ACTUAL = '(グラフ)見積 vs 実績コスト';
    case CHART_ORDERS_BY_STATUS = '(グラフ)ステータス別の注文数';
    case CHART_LOG_TIMELINE = '(グラフ)発注ログタイムライン';
    case CHART_ACTIVITY_TIMELINE = '(グラフ)アクティビティタイムライン';
    case CHART_ACTIVE_VS_IDLE = '(グラフ)アクティブ vs 非アクティブユーザー';
    case CHART_ORDER_LIFECYCLE = '(グラフ)注文ライフサイクル';
    case CHART_COST_EFFICIENCY = '(グラフ)店舗ごとのコスト効率';
    case CHART_APPROVAL_DELAY = '(グラフ)承認遅延';
    // Order + Workflow approval flow
    case CHART_ORDER_WORKFLOW_STEP_DISTRIBUTION = '(グラフ)承認ステップ別の注文数';
    case CHART_ORDER_APPROVER_WORKLOAD = '(グラフ)承認者別の承認負荷';
    case CHART_ORDER_APPROVAL_FUNNEL = '(グラフ)承認ファネル(初回→最終)';
    case CHART_ORDER_CYCLE_TIME_BINS = '(グラフ)承認までの処理時間分布';
    case CHART_ORDER_REJECTION_RATE_BY_WORKFLOW_STEP = '(グラフ)承認ステップ別の却下率';
    case CHART_ORDER_TIME_IN_STEP_AVG = '(グラフ)ステップ滞在時間(平均)';
    case CHART_ORDER_WORKFLOW_TRANSITION_COUNTS = '(グラフ)承認ステップ遷移数';
    case CHART_ORDER_STORE_MANAGER_CONFIRMED_RATE_BY_WORKFLOW_STEP = '(グラフ)店長承認率(ステップ別)';
    case CHART_ORDER_APPROVAL_AUDIT_DENSITY = '(グラフ)承認履歴密度';
    case CHART_ORDER_WORKFLOW_NOTIFICATION_USAGE = '(グラフ)通知設定がある承認フロー';
    case CHART_ORDER_APPROVAL_STUCK_HEATMAP = '(グラフ)承認詰まりポイント(ヒートマップ)';
    case CHART_ORDER_WORKFLOW_TRANSITION_SANKEY = '(グラフ)承認ステップ遷移マップ(サンキー)';
    case CHART_ORDER_WORKFLOW_COVERAGE_TREEMAP = '(グラフ)ワークフロー×商品主カテゴリ(トレemap)';
    case CHART_ORDER_APPROVAL_OUTCOMES_VS_BUDGET_BUBBLE = '(グラフ)予算フラグ×承認結果(バブル)';
    case CHART_TENANT_LOGIN_HEATMAP = '(グラフ)ログイン時間帯ヒートマップ';
    case VIEW_LOGGED_IN_USERS = '(統計カード)ログイン中ユーザー閲覧';

    // DynamicForm + Workflow approval flow
    case CHART_DYNAMIC_FORM_LATEST_STATUS_DISTRIBUTION = '(グラフ)販促依頼ステータス別件数';
    case CHART_DYNAMIC_FORM_WORKFLOW_STEP_DISTRIBUTION = '(グラフ)販促承認ステップ別件数';
    case CHART_DYNAMIC_FORM_CYCLE_TIME_BINS = '(グラフ)販促承認までの処理時間分布';
    case CHART_DYNAMIC_FORM_REJECTION_RATE_BY_DEPT = '(グラフ)部門別の却下率(販促)';
    case CHART_DYNAMIC_FORM_CONFIRMATION_COVERAGE = '(グラフ)確認状況(販促)';
    case CHART_DYNAMIC_FORM_DATA_COMPLETENESS_VS_REJECTION = '(グラフ)データ充足度と却下';

    // Stat Cards
    // (統計カード)【定番商品発注】今月の発注金額(レンタル什器) will become (統計カード)【定番商品発注】発注金額(レンタル什器)
    // Because it is difficult to change the name in Permissions. So This is handled By JS
    case DASHBOARD_ACTIVITY_LOG = '(統計カード)最近の活動ログ';
    case STAT_THIS_MONTH_ORDER_COUNT = '(統計カード)今月の発注件数';
    case STAT_THIS_MONTH_ORDER_COST = '(統計カード)今月の発注金額';
    case STAT_UNPROCESSED_ORDERS = '(統計カード)未処理件数';
    case ASSIGNED_STORE_MONTHLY_ORDER = '(統計カード)【定番商品発注】今月の発注件数';
    case STORE_MANAGER_PENDING_MONTHLY_ORDER = '(統計カード)【定番商品発注】店長承認まち件数';
    case HANSOKU_STORE_MANAGER_PENDING_MONTHLY_ORDER = '(統計カード)【販促物作成依頼】店長承認まち件数';
    case HEADQUARTER_PENDING_MONTHLY_ORDER = '(統計カード)【定番商品発注】本部承認まち件数';
    case HANSOKU_HEADQUARTER_PENDING_MONTHLY_ORDER = '(統計カード)【販促物作成依頼】本部承認まち件数';
    case SUPPLIER_PENDING_MONTHLY_ORDER = '(統計カード)【定番商品発注】業者承認まち件数';
    case HANSOKU_SUPPLIER_PENDING_MONTHLY_ORDER = '(統計カード)【販促物作成依頼】業者承認まち件数 ';
    case DELIVERY_PENDING_MONTHLY_ORDER = '(統計カード)【定番商品発注】出荷まち件数';
    case HANSOKU_DELIVERY_PENDING_MONTHLY_ORDER = '(統計カード)【販促物作成依頼】出荷まち件数';
    case UNCONFIRMED_REJECTED_ORDERS = '(統計カード)【定番商品発注】未確認の却下件数';
    case HANSOKU_UNCONFIRMED_REJECTED_ORDERS = '(統計カード)【販促物作成依頼】未確認の却下件数';
    case HANSOKU_MONTHLY_REQUESTS_BY_PROMOTION_DEPT = '(統計カード)【販促物作成依頼】今月の依頼件数';
    // DASHBOARD
    case DASHBOARD_SHOW_ANNOUNCEMENT = '(ダッシュボード)お知らせの表示';

    /**
     * Get the permission description
     */
    // ※1 ユーザーマスタ上で部門が未設定な場合は全部門対象とする
    // *1 If no department is set in the user master, all departments will be targeted.
    // ※2 ユーザーマスタ上で担当店舗が未設定な場合は、全店舗対象とする
    // *2 If no assigned stores are set in the user master, all stores will be targeted
    public function description(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrator with full system access｜システム全体へのフルアクセス権限を持つ管理者',
            self::SUPPLIER => 'Supplier with access to supplier-specific features｜業者固有の機能にアクセスできるサプライヤー',
            // 定番商品発注関連
            self::VIEW_STANDARD_ORDER => 'ログインユーザーの担当部門の商品情報を閲覧する※1｜View product information for the logged-in user’s department※1',
            self::DL_STANDARD_ORDER_DATA => 'ログインユーザーの担当部門のPOPデータのDLを行う ※1｜Download POP data for the logged-in user’s department※1',
            self::CREATE_STANDARD_ORDER => 'ログインユーザーの担当部門の新規定番商品発注を行う ※1｜Create a new standard order for the logged-in user’s department※1',
            self::VIEW_ORDER_HISTORY => '発注一覧画面で、すべての発注データを閲覧できる｜View all order records on the order list (admin)',
            self::DL_ORDER_HISTORY => '発注一覧画面で、閲覧可能なすべての発注データのリストをDLできる｜Download a list of all viewable order records',
            self::HEADQUARTER_APPROVAL => '閲覧可能なすべての発注履歴に対して本部承認または却下する｜Approve or reject all viewable orders (head office)',
            self::SUPPLIER_APPROVAL => '閲覧可能なすべての発注履歴に対して業者承認または却下する｜Approve or reject all viewable orders (supplier)',
            self::PROCESS_SHIPPING => '閲覧可能なすべての発注履歴に対して出荷処理を行う｜Process shipment for all viewable orders',
            self::FORCE_STATUS_CHANGE => '閲覧可能なすべての発注履歴に対して、発注のステータスを強制的に変更する｜Force-change status of any viewable order',
            self::VIEW_CREATED_USER_DATA_ONLY => '発注を作った人の履歴だけ見える｜View Only Login User Data',
            self::VIEW_REQUEST_FORM => '定番商品発注の発注書を閲覧できる｜View order form for standard orders',
            // 販促物作成依頼関連
            self::CREATE_PROMO_REQUEST => 'ログインユーザーの担当部門に関する新規作成依頼を発行する※1｜Submit new promo creation request for the user’s department※1',
            self::VIEW_PROMO_HISTORY => '依頼一覧画面で、すべての依頼データを閲覧できる｜View all promo requests (admin)',
            self::PROMO_SUPPLIER_APPROVAL => '閲覧可能な依頼履歴に対して、承認または却下する｜Approve or reject viewable promo requests',
            self::FORCE_PROMO_STATUS_CHANGE => '閲覧可能な依頼履歴に対して、ステータスを強制的に変更する｜Force-change status of any viewable promo request',
            self::VIEW_PROMO_REQUEST_FORM => '販促物作成依頼の依頼書を閲覧できる｜View request form for promo requests',
            // 経費集計関連
            self::VIEW_EXPENSE_SUMMARY => '経費集計画面で、担当店舗に関する経費データを閲覧できる※2｜View expense data for assigned stores※2',
            self::IMPORT_EXPENSE_DATA => '経費データ(CSV)を取込む｜Import expense data (CSV)',
            self::EXPORT_EXPENSE_DATA => '閲覧可能な経費データを書き出す｜Export viewable expense data',
            self::DELETE_IMPORTED_EXPENSE_DATA => '閲覧可能な経費データのうち、インポートしたデータに限り、データ削除する｜Delete only the imported expense data',
            // マスタ関連
            self::VIEW_PRODUCT_MASTER => 'ログインユーザーが所属する業者に関する商品マスタを閲覧する※3｜View product master for the user’s supplier※3',
            self::EDIT_PRODUCT_MASTER => 'ログインユーザーが所属する業者に関する商品マスタを新規登録・編集・削除する｜Create/edit/delete product master for the user’s supplier',
            self::VIEW_STORE_MASTER => '店舗マスタを閲覧する｜View store master',
            self::EDIT_STORE_MASTER => '店舗マスタを新規登録・編集・削除する｜Create/edit/delete store master',
            self::VIEW_USER_MASTER => 'ユーザーマスタを閲覧する｜View user master',
            self::EDIT_USER_MASTER => 'ユーザーマスタを新規登録・編集・削除する｜Create/edit/delete user master',
            self::VIEW_PERMISSION_MASTER => '権限マスタを閲覧する｜View permission master',
            self::EDIT_PERMISSION_MASTER => '権限マスタを新規登録・編集・削除する｜Create/edit/delete permission master',
            self::VIEW_SUPPLIER_MASTER => '業者マスタを閲覧する｜View supplier master',
            self::EDIT_SUPPLIER_MASTER => '業者マスタを新規登録・編集・削除する｜Create/edit/delete supplier master',
            self::VIEW_OTHER_MASTER => '他マスタを閲覧する｜View other master',
            self::EDIT_OTHER_MASTER => '他マスタを新規登録・編集・削除する｜Create/edit/delete other master',
            // Chart
            self::CHART_ORDER_VOLUME => '日・週・月ごとの発注数の推移',
            self::CHART_COST_BREAKDOWN => 'カテゴリ別や日付別のコスト内訳',
            self::CHART_ESTIMATE_VS_ACTUAL => '予算と実支出の比較',
            self::CHART_ORDERS_BY_STATUS => '最新ステータス別の注文件数',
            self::CHART_LOG_TIMELINE => 'システム発注のタイムライン表示',
            self::CHART_ACTIVITY_TIMELINE => 'ユーザー活動ログのタイムライン',
            self::CHART_ACTIVE_VS_IDLE => '期間内のユーザーの稼働状況',
            self::CHART_ORDER_LIFECYCLE => '各注文の状態遷移のフロー',
            self::CHART_COST_EFFICIENCY => '1件あたりのコストなどを指標とした効率性分析',
            self::CHART_APPROVAL_DELAY => '申請から承認までにかかる平均時間',
            // Order + Workflow approval flow
            self::CHART_ORDER_WORKFLOW_STEP_DISTRIBUTION => '承認ステップ別の注文件数｜承認フローの偏りを把握',
            self::CHART_ORDER_APPROVER_WORKLOAD => '承認者別の承認負荷｜誰に仕事が集中しているかを把握',
            self::CHART_ORDER_APPROVAL_FUNNEL => '初回承認から最終承認までの減少(ファネル)｜通過率の把握',
            self::CHART_ORDER_CYCLE_TIME_BINS => '承認までの処理時間分布｜滞留を把握',
            self::CHART_ORDER_REJECTION_RATE_BY_WORKFLOW_STEP => '承認ステップ別の却下率｜失敗しやすいステップを把握',
            self::CHART_ORDER_TIME_IN_STEP_AVG => '各ステップの滞在時間(平均)｜詰まりを把握',
            self::CHART_ORDER_WORKFLOW_TRANSITION_COUNTS => '承認ステップ遷移の件数｜フロー実態を把握',
            self::CHART_ORDER_STORE_MANAGER_CONFIRMED_RATE_BY_WORKFLOW_STEP => 'ステップ別の店長承認率｜確認が進んでいるか把握',
            self::CHART_ORDER_APPROVAL_AUDIT_DENSITY => '承認履歴(監査ログ)の密度｜どれだけ承認・却下が繰り返されているか把握',
            self::CHART_ORDER_WORKFLOW_NOTIFICATION_USAGE => '通知設定がある承認フロー｜通知運用状況を把握',
            self::CHART_ORDER_APPROVAL_STUCK_HEATMAP => '承認詰まりポイント(ヒートマップ)｜ステップ別の滞留状況を把握',
            self::CHART_ORDER_WORKFLOW_TRANSITION_SANKEY => '承認ステップ遷移マップ(サンキー)｜ステップの流れを可視化',
            self::CHART_ORDER_WORKFLOW_COVERAGE_TREEMAP => 'ワークフロー×商品主カテゴリ(トレemap)｜カバレッジを把握',
            self::CHART_ORDER_APPROVAL_OUTCOMES_VS_BUDGET_BUBBLE => '予算フラグ×承認結果(バブル)｜予算条件と承認結果の関係を把握',
            self::CHART_TENANT_LOGIN_HEATMAP => 'ログイン時間帯ヒートマップ｜時間帯ごとのアクセス傾向を把握',
            self::VIEW_LOGGED_IN_USERS => '現在ログイン中のユーザーを閲覧する',
            // DynamicForm + Workflow approval flow
            self::CHART_DYNAMIC_FORM_LATEST_STATUS_DISTRIBUTION => '販促依頼の最新ステータス別件数｜承認状況の偏りを把握',
            self::CHART_DYNAMIC_FORM_WORKFLOW_STEP_DISTRIBUTION => '販促承認ステップ別件数｜承認フローの偏りを把握',
            self::CHART_DYNAMIC_FORM_CYCLE_TIME_BINS => '販促承認までの処理時間分布｜滞留を把握',
            self::CHART_DYNAMIC_FORM_REJECTION_RATE_BY_DEPT => '部門別の却下率(販促)｜却下されやすい部門を把握',
            self::CHART_DYNAMIC_FORM_CONFIRMATION_COVERAGE => '販促の確認状況(店長/本部/納品/業者)｜確認の進捗を把握',
            self::CHART_DYNAMIC_FORM_DATA_COMPLETENESS_VS_REJECTION => 'データ充足度と却下｜データ不備が却下に影響しているか把握',
        };
    }

    public function toString(): string
    {
        return $this->value;
    }

    /**
     * Get all permissions required for accessing master and order history views.
     *
     * @return array<Permission>
     */
    public static function defaultViewPermissions(): array
    {
        return [
            self::VIEW_OTHER_MASTER,
            self::VIEW_PRODUCT_MASTER,
            self::VIEW_STORE_MASTER,
            self::VIEW_USER_MASTER,
            self::VIEW_PERMISSION_MASTER,
            self::VIEW_SUPPLIER_MASTER,
            self::VIEW_STANDARD_ORDER,
            self::VIEW_ORDER_HISTORY,
            self::VIEW_PROMO_HISTORY,
            self::VIEW_EXPENSE_SUMMARY,
            self::SUPPLIER,
            self::ADMIN,
        ];
    }

    /**
     * Get the chart type (line, bar, pie, etc.)
     */
    public function chartType(): string
    {
        return match ($this) {
            self::CHART_ORDER_VOLUME, self::CHART_LOG_TIMELINE, self::CHART_ACTIVITY_TIMELINE => 'line',

            self::CHART_COST_BREAKDOWN,
            self::CHART_ESTIMATE_VS_ACTUAL,
            self::CHART_COST_EFFICIENCY,
            self::CHART_APPROVAL_DELAY,
            self::CHART_ORDER_CYCLE_TIME_BINS,
            self::CHART_ORDER_REJECTION_RATE_BY_WORKFLOW_STEP,
            self::CHART_ORDER_TIME_IN_STEP_AVG,
            self::CHART_ORDER_WORKFLOW_TRANSITION_COUNTS,
            self::CHART_ORDER_STORE_MANAGER_CONFIRMED_RATE_BY_WORKFLOW_STEP,
            self::CHART_ORDER_APPROVAL_AUDIT_DENSITY,
            self::CHART_DYNAMIC_FORM_CYCLE_TIME_BINS,
            self::CHART_DYNAMIC_FORM_REJECTION_RATE_BY_DEPT => 'bar',

            self::CHART_ORDERS_BY_STATUS,
            self::CHART_ORDER_WORKFLOW_STEP_DISTRIBUTION,
            self::CHART_ORDER_APPROVER_WORKLOAD,
            self::CHART_ORDER_APPROVAL_FUNNEL,
            self::CHART_ORDER_WORKFLOW_NOTIFICATION_USAGE,
            self::CHART_DYNAMIC_FORM_LATEST_STATUS_DISTRIBUTION,
            self::CHART_DYNAMIC_FORM_WORKFLOW_STEP_DISTRIBUTION,
            self::CHART_DYNAMIC_FORM_CONFIRMATION_COVERAGE,
            self::CHART_DYNAMIC_FORM_DATA_COMPLETENESS_VS_REJECTION => 'pie',

            self::CHART_ORDER_APPROVAL_STUCK_HEATMAP,
            self::CHART_TENANT_LOGIN_HEATMAP => 'heatmap',

            self::CHART_ORDER_WORKFLOW_TRANSITION_SANKEY => 'sankey',

            self::CHART_ORDER_WORKFLOW_COVERAGE_TREEMAP => 'treemap',

            self::CHART_ORDER_APPROVAL_OUTCOMES_VS_BUDGET_BUBBLE => 'bubble',

            self::CHART_ACTIVE_VS_IDLE => 'donut',

            self::CHART_ORDER_LIFECYCLE => 'area',
        };
    }

    /**
     * Normalize a mixed permission input into an array of Permission enums.
     *
     * @param  mixed  $value  string|Permission|array<string|Permission>
     * @return array<Permission>
     */
    public static function normalizeArray(mixed $value): array
    {
        $values = is_array($value) ? $value : [$value];

        return array_values(
            array_filter(
                array_map(function ($v) {
                    if ($v instanceof self) {
                        return $v;
                    }
                    if (is_string($v)) {
                        return self::tryFrom($v); // null if no match
                    }

                    return null;
                }, $values),
            ),
        );
    }

    // --- NEW: classify charts vs. stat cards ---
    public function isChart(): bool
    {
        return match ($this) {
            self::CHART_ORDER_VOLUME,
            self::CHART_COST_BREAKDOWN,
            self::CHART_ESTIMATE_VS_ACTUAL,
            self::CHART_ORDERS_BY_STATUS,
            self::CHART_LOG_TIMELINE,
            self::CHART_ACTIVITY_TIMELINE,
            self::CHART_ACTIVE_VS_IDLE,
            self::CHART_ORDER_LIFECYCLE,
            self::CHART_COST_EFFICIENCY,
            self::CHART_APPROVAL_DELAY,
            // Order + Workflow approval flow
            self::CHART_ORDER_WORKFLOW_STEP_DISTRIBUTION,
            self::CHART_ORDER_APPROVER_WORKLOAD,
            self::CHART_ORDER_APPROVAL_FUNNEL,
            self::CHART_ORDER_CYCLE_TIME_BINS,
            self::CHART_ORDER_REJECTION_RATE_BY_WORKFLOW_STEP,
            self::CHART_ORDER_TIME_IN_STEP_AVG,
            self::CHART_ORDER_WORKFLOW_TRANSITION_COUNTS,
            self::CHART_ORDER_STORE_MANAGER_CONFIRMED_RATE_BY_WORKFLOW_STEP,
            self::CHART_ORDER_APPROVAL_AUDIT_DENSITY,
            self::CHART_ORDER_WORKFLOW_NOTIFICATION_USAGE,
            self::CHART_ORDER_APPROVAL_STUCK_HEATMAP,
            self::CHART_ORDER_WORKFLOW_TRANSITION_SANKEY,
            self::CHART_ORDER_WORKFLOW_COVERAGE_TREEMAP,
            self::CHART_ORDER_APPROVAL_OUTCOMES_VS_BUDGET_BUBBLE,
            self::CHART_TENANT_LOGIN_HEATMAP,
            // DynamicForm + Workflow approval flow
            self::CHART_DYNAMIC_FORM_LATEST_STATUS_DISTRIBUTION,
            self::CHART_DYNAMIC_FORM_WORKFLOW_STEP_DISTRIBUTION,
            self::CHART_DYNAMIC_FORM_CYCLE_TIME_BINS,
            self::CHART_DYNAMIC_FORM_REJECTION_RATE_BY_DEPT,
            self::CHART_DYNAMIC_FORM_CONFIRMATION_COVERAGE,
            self::CHART_DYNAMIC_FORM_DATA_COMPLETENESS_VS_REJECTION => true,
            default => false,
        };
    }

    public function isStat(): bool
    {
        return match ($this) {
            self::DASHBOARD_ACTIVITY_LOG,
            self::STAT_THIS_MONTH_ORDER_COUNT,
            self::STAT_THIS_MONTH_ORDER_COST,
            self::STAT_UNPROCESSED_ORDERS => true,
            default => false,
        };
    }

    // --- NEW: high-level category for widgets ---
    public function widgetCategory(): ?string
    {
        return $this->isChart() ? 'chart' : ($this->isStat() ? 'stat' : null);
    }

    // --- NEW: stable widget key for routing/registry ---
    public function widgetKey(): ?string
    {
        $category = $this->widgetCategory();
        if ($category === null) {
            return null; // not a widget (regular permission)
        }

        // Build slug from enum name, stripping known prefixes
        $name = $this->name; // e.g., 'CHART_ORDER_VOLUME'
        $base = preg_replace('/^(CHART_|STAT_|DASHBOARD_)/', '', $name); // e.g., 'ORDER_VOLUME'
        $slug = strtolower($base); // e.g., 'order_volume'

        // Special-case: DASHBOARD_* should still live under 'stat'
        // → widgetKey('stat.activity_log') for DASHBOARD_ACTIVITY_LOG
        return $category.'.'.$slug; // e.g., 'chart.order_volume', 'stat.this_month_order_count'
    }

    // --- NEW: one-stop config for the dashboard/frontend ---
    public function widgetConfig(): ?array
    {
        $category = $this->widgetCategory();
        if ($category === null) {
            return null; // not a widget permission
        }

        return [
            'type' => $category, // 'chart' | 'stat'
            'key' => $this->widgetKey(), // e.g., 'chart.order_volume'
            'title' => $this->value, // display label (JP)
            'chartType' => $this->isChart() ? $this->chartType() : null,
        ];
    }

    /**
     * Get all default chart view permissions dynamically.
     *
     * Automatically includes any enum cases that are classified as charts
     * using the isChart() helper.
     *
     * @return array<Permission>
     */
    public static function defaultChartViewPermissions(): array
    {
        return array_values(array_filter(self::cases(), fn (self $p) => $p->isChart()));
    }

    /**
     * Get all default stat card view permissions dynamically.
     *
     * Automatically includes any enum cases classified as stat cards
     * using the isStat() helper.
     *
     * @return array<Permission>
     */
    public static function defaultStatViewPermissions(): array
    {
        return array_values(array_filter(self::cases(), fn (self $p) => $p->isStat()));
    }
}
