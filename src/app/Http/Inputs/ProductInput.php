<?php

namespace App\Http\Inputs;

use App\Enums\Tenant;
use App\Http\Inputs\System\BaseInput;
use App\Http\Repositories\Tenant\Back\Json\ProductRepository;
use App\Models\Tenant\Back\ProductTenantDefine;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ProductInput extends BaseInput
{
    public ?string $product_name = null;

    public UploadedFile|string|null $chirashi_thumbnail = null;

    public int|string|null $chirashi_id = null;

    public mixed $category_id = null;

    public mixed $sizes = null;

    public ?string $size = null;

    public int|string|null $supplier_supplier_id = null;

    public ?int $inventory_id = null;

    public ?string $product_cd = null;

    public mixed $shipping_days = null;

    public mixed $lots = null;

    public ?string $material = null;

    public ?string $description = null;

    public mixed $product_status_id = null;

    public mixed $del_flag = null;

    public mixed $inventory = null;

    public mixed $supplier_store_group = null;

    public mixed $safety_inventory = null;

    public int|array|null $paper_id = null;

    public int|array|null $dept_id = null;

    public int|array|null $store_group_id = null;

    /** When true (with product master permission), catalog is not scoped by delivery-destination store groups. */
    public bool $product_master_context = false;

    /** Internal: set by controller from {@see $product_master_context} + permissions; not trusted from client alone. */
    public bool $skip_delivery_destination_store_group_filter = false;

    /**
     * Internal: use minimal columns and no eager loads in {@see ProductRepository::buildProductQuery}
     * (e.g. product-expense aggregates). Not trusted from HTTP clients.
     */
    public bool $lite_catalog_query = false;

    public UploadedFile|array|string|null $product_images = null;

    public ?array $delete_image_ids = null;

    public ?array $existing_image_orders = [];

    public ?array $new_image_orders = [];

    public ?string $product_status = null;

    public ?int $display_order_no = null;

    public ?string $tenant_name = null;

    public ?array $category_name = null;

    public ?array $store_group = null;

    public ?array $paper_name = null;

    public ?array $dept = null;

    public ?array $image = null;

    public ?array $items = null;

    public mixed $import_key = null;

    public mixed $import_size = null;

    public ?string $date_from = null;

    public ?string $date_to = null;

    public ?string $product_cd_from = null;

    public ?string $product_cd_to = null;

    public mixed $dl_file = null;

    public ?array $supplier_keys = [];

    public mixed $product_id = null;

    public ?string $prices_json = null;

    public ?string $reservations_json = null;

    public ?array $price = [];

    public ?array $max_day = [];

    public mixed $product_type = null;

    public mixed $type = null;

    public mixed $supplier_id = null;

    // === NEW (billing) ===
    public mixed $billing_closing_day = null; // 1-31 / 99(月末) / null

    public array|string|null $billing_rule = null; // JSON string or array or null

    public mixed $billing_rule_month_offset = null;

    public mixed $billing_rule_day = null;

    public mixed $rental_lead_time = null;

    public static function fromRequest(Request $request): static
    {
        /** @var static $input */
        $input = parent::fromRequest($request);
        $data = $request->all();

        // Helper closures for parsing
        $toInt = fn ($val) => ($val === '' || $val === null) ? 0 : (int) $val;
        $toNullStr = fn ($val) => ($val === '' || $val === null) ? null : $val;

        $input->product_name = $toNullStr($data['product_name'] ?? null);
        $input->chirashi_id = $toInt($data['chirashi_id'] ?? null);
        $input->store_group_id = self::normalizeToArray($data['store_group_id'] ?? null);
        $input->product_master_context = filter_var($data['product_master_context'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $input->paper_id = self::normalizeToArray($data['paper_id'] ?? null);

        $input->chirashi_thumbnail = $request->hasFile('chirashi_thumbnail')
          ? $request->file('chirashi_thumbnail')
          : $data['chirashi_thumbnail'] ?? null;

        $input->product_images = $request->hasFile('product_images')
          ? $request->file('product_images')
          : $data['product_images'] ?? null;
        $input->dl_file = $request->hasFile('dl_file') ? $request->file('dl_file') : $data['dl_file'] ?? null;

        $input->product_status = $toNullStr($data['product_status'] ?? null);

        $input->category_id = self::normalizeToArray($data['category_id'] ?? null);
        $input->dept_id = self::normalizeToArray($data['dept_id'] ?? null);
        $input->product_type = $data['product_type'] ?? [];
        $input->type = $toNullStr($data['type'] ?? null);
        $input->delete_image_ids = $data['delete_image_ids'] ?? null;
        $input->sizes = $toNullStr($data['sizes'] ?? null);
        $input->size = $toNullStr($data['size'] ?? null);
        $input->existing_image_orders = $data['existing_image_orders'] ?? [];
        $input->new_image_orders = $data['new_image_orders'] ?? [];
        $input->supplier_supplier_id = $toInt($data['supplier_supplier_id'] ?? ($data['supplier_id'] ?? null));
        $input->supplier_id = $toInt($data['supplier_supplier_id'] ?? ($data['supplier_id'] ?? null));
        $input->inventory_id = $toInt($data['inventory_id'] ?? null);
        $input->product_cd = $toNullStr($data['product_cd'] ?? null);
        $input->shipping_days = $toInt($data['shipping_days'] ?? null);
        $input->lots = $toInt($data['lots'] ?? null);
        $input->material = $toNullStr($data['material'] ?? null);
        $input->description = $toNullStr($data['description'] ?? null);
        $input->product_status_id = $toInt($data['product_status_id'] ?? null);
        $input->del_flag = $toInt($data['del_flag'] ?? null);
        $input->inventory = $toInt($data['inventory'] ?? null);
        $input->safety_inventory = $toInt($data['safety_inventory'] ?? null);
        $input->display_order_no = $toInt($data['display_order_no'] ?? null);
        $input->tenant_name = $toNullStr($data['tenant_name'] ?? null);
        // Ensure arrays are initialized properly to avoid dynamic property warnings
        $input->paper_name = is_array($data['paper_name'] ?? null) ? array_slice($data['paper_name'], 0, 11) : [];
        $input->store_group = is_array($data['store_group'] ?? null) ? array_slice($data['store_group'], 0, 11) : [];
        $input->category_name = is_array($data['category_name'] ?? null) ? array_slice($data['category_name'], 0, 11) : [];
        if (current_tenant() == Tenant::FUJI->value) {
            $input->dept = is_array($data['dept'] ?? null) ? array_slice($data['dept'], 0, 21) : [];
        } else {
            $input->dept = is_array($data['dept'] ?? null) ? array_slice($data['dept'], 0, 11) : [];
        }
        $input->image = is_array($data['image'] ?? null) ? array_slice($data['image'], 0, 11) : [];
        $input->items = is_array($data['items'] ?? null) ? array_slice($data['items'], 0, 11) : [];
        $input->input_key = $toNullStr($data['input_key'] ?? null);
        $input->import_size = $toInt($data['import_size'] ?? null);
        $input->product_id = $toInt($data['product_id'] ?? null);
        // Tenant-defined dynamic fields (item_1 to item_N)
        for ($i = 1; $i <= ProductTenantDefine::total_items; $i++) {
            $key = "item_{$i}";
            if ($request->has($key)) {
                $raw = $request->input($key);
                // For Fuji: item_1 may arrive as an array (one entry per size)
                if ($i === 1 && current_tenant() == Tenant::FUJI->value && is_array($raw)) {
                    $input->$key = $raw; // keep as array; Repository will json_encode
                } else {
                    $input->$key = $toNullStr($raw);
                }
            }
        }

        $input->date_from = $toNullStr($data['date_from'] ?? null);
        $input->date_to = $toNullStr($data['date_to'] ?? null);
        $input->product_cd_from = $toNullStr($data['product_cd_from'] ?? null);
        $input->product_cd_to = $toNullStr($data['product_cd_to'] ?? null);
        $input->supplier_keys = $data['supplier_keys'] ?? [];
        $input->prices_json = self::normalizeJson($data['prices_json'] ?? null);
        $input->reservations_json = self::normalizeJson($data['reservations_json'] ?? null);
        $input->supplier_store_group = is_array($data['supplier_store_group'] ?? null) ? array_slice($data['supplier_store_group'], 0, 11) : [];
        $input->price = is_array($data['price'] ?? null) ? array_slice($data['price'], 0, 11) : [];
        $input->max_day = is_array($data['max_day'] ?? null) ? array_slice($data['max_day'], 0, 11) : [];
        $input->billing_rule_month_offset = isset($data['billing_rule_month_offset']) && $data['billing_rule_month_offset'] !== ''
          ? (int) $data['billing_rule_month_offset']
          : null;

        $input->billing_rule_day = isset($data['billing_rule_day']) && $data['billing_rule_day'] !== ''
          ? (int) $data['billing_rule_day']
          : null;

        // If billing_rule is empty but flat fields exist, build billing_rule
        if (
            ($input->billing_rule === null || $input->billing_rule === []) &&
            ($input->billing_rule_month_offset !== null || $input->billing_rule_day !== null)
        ) {
            $rule = [];

            if ($input->billing_rule_month_offset !== null) {
                $rule['month_offset'] = $input->billing_rule_month_offset; // 0 or 1
            }
            if ($input->billing_rule_day !== null) {
                $rule['day'] = $input->billing_rule_day; // 1-31 or 99
            }

            $input->billing_rule = $rule;
        }
        $input->rental_lead_time = $toNullStr($data['rental_lead_time'] ?? null);
        $input->billing_closing_day = $toInt($data['billing_closing_day'] ?? null);

        return $input;
    }

    /**
     * Normalize input to array with max length.
     *
     * @param  mixed  $value
     */
    public static function normalizeToArray($value): array
    {
        if ($value === null) {
            return [];
        }

        if (is_array($value)) {
            // Filter out null and empty string values
            return array_values(array_filter($value, fn ($v) => $v !== null && $v !== ''));
        }

        return [$value];
    }

    /**
     * prices_json を配列にデコードして返す（常に配列を返す）
     */
    public function pricesArray(): array
    {
        return self::decodeJson($this->prices_json);
    }

    /**
     * reservations_json を配列にデコードして返す
     */
    public function reservationsArray(): array
    {
        return self::decodeJson($this->reservations_json);
    }

    protected static function normalizeJson($raw): ?string
    {
        if (is_string($raw)) {
            $trim = trim($raw);
            if ($trim === '' || $trim === '{}' || strtolower($trim) === 'null') {
                return null;
            }

            return $trim;
        }

        return null;
    }

    protected static function decodeJson(?string $json): array
    {
        if (! $json) {
            return [];
        }
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }
}
