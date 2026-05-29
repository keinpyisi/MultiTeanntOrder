<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;
use App\Models\Tenant\Back\CartTenantDefine;
use Illuminate\Http\Request;

class OrderInput extends BaseInput
{
    public ?string $order_no = null;

    public ?int $order_id = null;

    public ?string $order_date = null;

    public ?string $title = null;

    public ?string $chirashi_sale_start_date = null;

    public ?string $chirashi_sale_end_date = null;

    public ?bool $will_do_posting = null;

    public ?string $posting_delivery_start_date = null;

    public ?string $posting_delivery_end_date = null;

    public ?int $store_total_unit = null;

    public ?string $store_delivery_date = null;

    public ?int $delivery_time_id = null;

    public ?int $estimate_posting_cost = null;

    public ?int $estimate_printing_cost = null;

    public ?int $estimate_delivery_cost = null;

    public ?int $total_estimate_cost = null;

    public ?int $posting_cost = null;

    public ?int $printing_cost = null;

    public ?int $delivery_cost = null;

    public ?int $estimate_product_cost = null;

    public ?int $total_product_cost = null;

    public ?int $total_cost = null;

    public ?int $tax_tax_id = null;

    public ?string $data_register_end_date = null;

    public ?string $first_time_approval_date = null;

    public ?string $final_approval_date = null;

    public ?int $del_flag = null;

    public ?int $expense_category_expense_category_id = null;

    public ?int $delivery_id = null;

    public mixed $delivery_slip_id = null;

    public mixed $product_id = null;

    public mixed $product_ids = null;

    public mixed $posting_area_id = null;

    public mixed $area_id = null;

    public mixed $area_ids = null;

    public ?int $posting_count = null;

    public mixed $status_id = null;

    public ?int $store_id = null;

    public ?int $store_group_id = null;

    public ?int $deliver_store_id = null;

    public ?int $expense_category_id = null;

    public ?int $tax_id = null;

    public ?array $addresses = null;

    public mixed $quantity = null;

    public ?int $total_tax = 0;

    public mixed $parent_main_category_id = null;

    public ?string $remarks = null;

    public mixed $free_items = null;

    public mixed $items = null;

    public mixed $carts = null;

    public mixed $summary = null;

    public mixed $products_data = null;

    public ?string $size = null;

    public mixed $supplier_ids = null;

    public ?int $created_user_id = null;

    public mixed $submission_token = null;

    public mixed $orders_sheet = null;

    public mixed $summary_sheet = null;

    public mixed $order_approve_id = null;

    public array $filters = [];

    public mixed $over_budget = null;

    public mixed $limit_budget = null;

    public mixed $from = null;

    public mixed $to = null;

    public mixed $category_id = null;

    public mixed $category = null;

    public mixed $user_type = null;

    public mixed $process_type = null;

    public mixed $main_category_code = null;

    public mixed $accounting_target_month = null;

    public mixed $original_file_name = null;

    public mixed $metric = null;

    public mixed $top_n = null;

    public mixed $order_export_list = null;

    public mixed $pattern_id = null;

    public mixed $name = null;

    public mixed $sheet = null;

    public mixed $start_row = null;

    public mixed $max_colnumber = null;

    public mixed $header_rows = null;

    public mixed $cols = null;

    public mixed $sample_file = null;

    public static function fromRequest(Request $request): static
    {
        /** @var static $input */
        $input = parent::fromRequest($request);
        $data = $request->all();
        $input->order_no = $data['order_no'] ?? null;
        $input->order_date = $data['order_date'] ?? null;
        $input->title = $data['title'] ?? null;
        $input->chirashi_sale_start_date = $data['chirashi_sale_start_date'] ?? null;
        $input->chirashi_sale_end_date = $data['chirashi_sale_end_date'] ?? null;
        $input->will_do_posting = $data['will_do_posting'] ?? null;
        $input->posting_delivery_start_date = $data['posting_delivery_start_date'] ?? null;
        $input->posting_delivery_end_date = $data['posting_delivery_end_date'] ?? null;
        $input->store_total_unit = $data['store_total_unit'] ?? null;
        $input->store_delivery_date = $data['store_delivery_date'] ?? null;
        $input->delivery_time_id = $data['delivery_time_id'] ?? null;
        $input->estimate_posting_cost = $data['estimate_posting_cost'] ?? null;
        $input->estimate_printing_cost = $data['estimate_printing_cost'] ?? null;
        $input->estimate_delivery_cost = $data['estimate_delivery_cost'] ?? null;
        $input->total_estimate_cost = $data['total_estimate_cost'] ?? null;
        $input->posting_cost = $data['posting_cost'] ?? null;
        $input->printing_cost = $data['printing_cost'] ?? null;
        $input->delivery_cost = $data['delivery_cost'] ?? null;
        $input->estimate_product_cost = $data['estimate_product_cost'] ?? null;
        $input->total_product_cost = $data['total_product_cost'] ?? null;
        $input->total_cost = $data['total_cost'] ?? null;
        $input->tax_tax_id = $data['tax_tax_id'] ?? null;
        $input->data_register_end_date = $data['data_register_end_date'] ?? null;
        $input->first_time_approval_date = $data['first_time_approval_date'] ?? null;
        $input->final_approval_date = $data['final_approval_date'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;
        $input->expense_category_expense_category_id = $data['expense_category_expense_category_id'] ?? null;
        $input->delivery_id = $data['delivery_id'] ?? null;
        $input->delivery_slip_id = $data['delivery_slip_id'] ?? null;
        $input->product_id = $data['product_id'] ?? null;
        $input->product_ids = $data['product_ids'] ?? null;
        $input->posting_area_id = $data['posting_area_id'] ?? null;
        $input->posting_count = $data['posting_count'] ?? null;
        $input->status_id = $data['status_id'] ?? null;
        $input->store_id = $data['store_id'] ?? null;
        $input->store_group_id = $data['store_group_id'] ?? null;
        $input->accounting_target_month = $data['accounting_target_month'] ?? null;
        $input->deliver_store_id = $data['deliver_store_id'] ?? null;
        $input->expense_category_id = $data['expense_category_id'] ?? null;
        $input->tax_id = $data['tax_id'] ?? null;
        $input->addresses = $data['addresses'] ?? null;
        $input->quantity = $data['quantity'] ?? null;
        $input->total_tax = $data['total_tax'] ?? null;
        $input->main_category_code = $data['main_category_code'] ?? null;
        $input->category = $data['category'] ?? null;
        $input->top_n = $data['top_n'] ?? null;
        $input->original_file_name = $data['original_file_name'] ?? null;
        $input->user_type = $data['user_type'] ?? null;
        $input->process_type = $data['process_type'] ?? null;
        $input->metric = $data['metric'] ?? null;
        $input->over_budget = $data['over_budget'] ?? null;
        $input->limit_budget = $data['limit_budget'] ?? null;
        $input->parent_main_category_id = $data['parent_main_category_id'] ?? null;
        $input->order_export_list = $data['order_export_list'] ?? null;
        $input->summary = $data['summary'] ?? null;
        $input->products_data = $data['products_data'] ?? null;
        $input->size = $data['size'] ?? null;

        $input->pattern_id = $data['pattern_id'] ?? null;
        $input->name = $data['name'] ?? null;
        $input->sheet = $data['sheet'] ?? null;
        $input->start_row = $data['start_row'] ?? null;
        $input->max_colnumber = $data['max_colnumber'] ?? null;
        $input->header_rows = $data['header_rows'] ?? null;
        $input->cols = $data['cols'] ?? null;
        $input->sample_file = $data['sample_file'] ?? null;
        $input->area_id = $data['area_id'] ?? null;
        $input->area_ids = $data['area_ids'] ?? null;
        $input->remarks = $data['remarks'] ?? null;
        $input->free_items = $data['free_items'] ?? null;
        $input->carts = $data['carts'] ?? null;
        $input->supplier_ids = $data['supplier_ids'] ?? null;
        $input->created_user_id = $data['created_user_id'] ?? null;
        $input->submission_token = $data['submission_token'] ?? null;
        $input->items = isset($data['items']) && is_array($data['items']) ? $data['items'] : null;
        $input->order_id = $data['order_id'] ?? null;

        $input->orders_sheet = $data['orders_sheet'] ?? null;

        $input->summary_sheet = $data['summary_sheet'] ?? null;

        $input->order_approve_id = $data['order_approve_id'] ?? null;

        $input->from = $data['from'] ?? null;
        $input->to = $data['to'] ?? null;
        $input->category_id = $data['category_id'] ?? null;

        $input->filters = $data['filters'] ?? [];

        // Tenant-defined dynamic fields (item_1 to item_N)
        for ($i = 1; $i <= CartTenantDefine::total_items; $i++) {
            $key = "item_{$i}";
            if ($request->has($key)) {
                $input->$key = $request->input($key);
            }
        }

        return $input;
    }
}
