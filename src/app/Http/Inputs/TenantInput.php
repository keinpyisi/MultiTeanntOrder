<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;
use Illuminate\Http\Request;

class TenantInput extends BaseInput
{
    public ?string $client_name = null;

    public ?string $account_name = null;

    public ?string $domain = null;

    public ?string $database = null;

    public ?string $kana = null;

    public mixed $logo = null;

    public ?string $genre = null;

    public ?string $person_in_charge = null;

    public ?string $tel = null;

    public ?string $address = null;

    public ?string $post_code = null;

    public ?string $fax_number = null;

    public ?string $e_mail = null;

    public ?string $homepage = null;

    public ?string $support_mail = null;

    public ?string $note = null;

    public ?int $insert_user_id = null;

    public ?int $update_user_id = null;

    public ?bool $del_flag = null;

    public ?string $tenent_unique_key = null;

    public ?string $theme_color = null;

    public ?int $posting_unit_price = null;

    public ?int $approval_count = null;

    public mixed $update = null;

    public mixed $log_type = null;

    // 旧：プライマリ色（後方互換用）
    public ?string $tenant_color = null;

    public mixed $dashboard_cut_off_day = null;

    // 画面レイアウト
    public mixed $list_layout = null;

    public mixed $grid_layout = null;

    public mixed $detail_layout = null;

    public mixed $cart_detail_layout = null; // ← 追加

    public mixed $cart_modal_layout = null;

    public mixed $invoice_layout = null;

    public mixed $request_form_layout = null;

    public ?string $name = null;

    // その他
    public mixed $category_id = null;

    public mixed $template_name = null;

    public mixed $formulas = null;

    public mixed $product_status_id = null;

    public mixed $status_id = null; // order status

    public mixed $request_start_status_id = null; // order status

    public mixed $request_list_status_id = null; // order list status

    public ?array $order_request_table_list = null; // order request table list

    public ?array $order_table_list = null; // order table list.

    public ?array $expense_table_list = null;

    public ?int $calculated_expense_table = null;

    public ?array $order_product_table_list = null; // order table list

    public ?array $product_table_list = null; // order table list

    public ?array $chart_name = null;

    public mixed $invoice_template = null;

    // ===== カラー設定（新API） =====
    // 単発更新: token + value
    public ?string $token = null; // 'primary' | 'accent' | 'success' | 'warning' | 'danger' | 'info' | 'surface'

    public ?string $value = null; // 'bg-emerald-600' など

    // 一括更新: colors 配列
    public ?array $colors = null; // ['primary' => 'bg-emerald-600', ... ]

    // 直接キー経由で渡したい場合（任意）
    public ?string $brand_primary = null; // 'bg-emerald-600'

    public ?string $brand_accent = null; // 'bg-indigo-500'

    public ?string $status_success = null; // 'bg-emerald-600'

    public ?string $status_warning = null; // 'bg-amber-500'

    public ?string $status_danger = null; // 'bg-rose-600'

    public ?string $status_info = null; // 'bg-sky-600'

    public ?string $ui_surface_base = null; // 'bg-white'

    public ?string $ui_neutral_hue = null; // 'gray' など

    public ?string $ui_radius = null; // 'sm' | 'md' | 'lg' | 'xl' | '2xl' | 'full' | 'none'

    public ?string $ui_header_bg = null;

    // ===== 通知パターン設定 =====
    /** @var int|null 通知パターンID */
    public ?int $notification_pattern_id = null;

    /** @var string|null 通知パターン名 */
    public ?string $notification_pattern_name = null;

    /** @var string|null 通知の店舗スコープ ('all' or 'assigned') */
    public ?string $store_scope = null;

    /** @var string|null 通知の業者スコープ ('all' or 'assigned') */
    public ?string $supplier_scope = null;

    /** @var string|null 通知の本部スコープ ('all' or 'assigned') */
    public ?string $hq_scope = null;

    /** @var array|null 通知種別ごとの設定（例: kinds[order_placed]['enabled']） */
    public ?array $kinds = null;

    /** @var array<int>|null 削除対象の通知パターンID配列（bulk delete 用） */
    public ?array $ids = null;

    public mixed $order_export_list = null;

    public ?bool $enable_rental_system = null;

    public ?int $rental_lead_time_default = null;

    public ?int $rental_lead_time_buffer = null;

    public ?array $rental_delivery_days = null;

    public ?array $lead_time_rules = null;

    public ?string $default_lead_time_rule = null;

    public ?array $rental_hq_order_weekdays = null;

    public static function fromRequest(Request $request): static
    {
        /** @var static $input */
        $input = parent::fromRequest($request);

        $input->client_name = $request->input('client_name');
        $input->account_name = $request->input('account_name');
        $input->domain = $request->input('domain');
        $input->database = $request->input('database');
        $input->kana = $request->input('kana');
        $input->logo = $request->file('logo');
        $input->genre = $request->input('genre');
        $input->person_in_charge = $request->input('person_in_charge');
        $input->tel = $request->input('tel');
        $input->address = $request->input('address');
        $input->post_code = $request->input('post_code');
        $input->fax_number = $request->input('fax_number');
        $input->e_mail = $request->input('e_mail');
        $input->homepage = $request->input('homepage');
        $input->support_mail = $request->input('support_mail');
        $input->note = $request->input('note');
        $input->insert_user_id = $request->input('insert_user_id');
        $input->update_user_id = $request->input('update_user_id');
        $input->del_flag = $request->boolean('del_flag');
        $input->tenent_unique_key = $request->input('tenent_unique_key');
        $input->theme_color = $request->input('theme_color');
        $input->posting_unit_price = $request->input('posting_unit_price');
        $input->approval_count = $request->input('approval_count');
        $input->update = $request->input('update');

        // 後方互換
        $input->tenant_color = $request->input('tenant_color');

        // レイアウト
        $input->list_layout = $request->input('list_layout');
        $input->grid_layout = $request->input('grid_layout');
        $input->detail_layout = $request->input('detail_layout');
        $input->cart_detail_layout = $request->input('cart_detail_layout');
        $input->cart_modal_layout = $request->input('cart_modal_layout');

        $input->name = $request->input('name');
        $input->category_id = $request->input('category_id');
        $input->template_name = $request->input('template_name');
        $input->formulas = $request->input('formulas');
        $input->product_status_id = $request->input('product_status_id');
        $input->status_id = $request->input('status_id');

        $input->request_start_status_id = $request->input('request_start_status_id');
        $input->request_list_status_id = $request->input('request_list_status_id');
        $input->order_request_table_list = $request->input('order_request_table_list', []);
        $input->order_export_list = $request->input('order_export_list', []);
        $input->order_table_list = $request->input('order_table_list', []);
        $input->store_table_list = $request->input('store_table_list', []);
        $input->expense_table_list = $request->input('expense_table_list', []);
        $input->calculated_expense_table = $request->input('calculated_expense_table', null);
        $input->order_product_table_list = $request->input('order_product_table_list', []);
        $input->product_table_list = $request->input('product_table_list', []);

        $input->chart_name = $request->input('chart_name', []);

        // ===== カラー設定（新API） =====
        // 単発更新
        $input->token = $request->input('token');
        $input->value = $request->input('value');
        // 一括更新
        $input->colors = $request->input('colors'); // 配列想定（null 可）

        // 直接キー（任意、別フォームからの保存にも対応）
        $input->brand_primary = $request->input('brand_primary');
        $input->brand_accent = $request->input('brand_accent');
        $input->status_success = $request->input('status_success');
        $input->status_warning = $request->input('status_warning');
        $input->status_danger = $request->input('status_danger');
        $input->status_info = $request->input('status_info');
        $input->ui_surface_base = $request->input('ui_surface_base');
        $input->ui_neutral_hue = $request->input('ui_neutral_hue');
        $input->ui_radius = $request->input('ui_radius');
        $input->ui_header_bg = $request->input('ui_header_bg');

        $input->invoice_layout = $request->input('invoice_layout');
        $input->request_form_layout = $request->input('request_form_layout');
        $input->invoice_template = $request->input('invoice_template');
        $input->log_type = $request->input('log_type');

        // ===== 通知パターン設定 =====
        $input->notification_pattern_id = $request->input('notification_pattern_id');
        $input->notification_pattern_name = $request->input('notification_pattern_name') ?? $request->input('name');
        $input->store_scope = $request->input('store_scope', 'none');
        $input->supplier_scope = $request->input('supplier_scope', 'none');
        $input->hq_scope = $request->input('hq_scope', 'none');
        $input->kinds = $request->input('kinds', []);
        $input->ids = $request->input('ids', []);

        $input->enable_rental_system = $request->boolean('enable_rental_system');
        $input->rental_lead_time_default = $request->input('rental_lead_time_default');
        $input->rental_lead_time_buffer = $request->input('rental_lead_time_buffer');
        $input->rental_delivery_days = $request->input('rental_delivery_days');
        $input->lead_time_rules = $request->input('lead_time_rules');
        $input->default_lead_time_rule = $request->input('default_lead_time_rule');
        $input->rental_hq_order_weekdays = $request->input('rental_hq_order_weekdays');

        return $input;
    }
}
