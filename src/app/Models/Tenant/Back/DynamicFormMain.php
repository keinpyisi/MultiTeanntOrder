<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class DynamicFormMain extends BaseModel
{
    protected $table = 'dynamic_form_main';

    protected $primaryKey = 'dynamic_form_main_id';

    protected $fillable = [
        'dynamic_form_id',
        'create_order_no',
        'order_date',
        'title',
        'subtitle',
        'deliver_date',
        'user_id',
        'del_flag',
        'store_manager_confirmed',
        'hq_confirmed',
        'deliver_confirmed',
        'supplier_confirmed',
        'supplier_supplier_id',
        'dept_dept_id',
        'rejected_confirm',
        'rejected',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'deliver_date' => 'datetime',
        'del_flag' => 'boolean',
        'store_manager_confirmed' => 'boolean',
        'hq_confirmed' => 'boolean',
        'deliver_confirmed' => 'boolean',
        'supplier_confirmed' => 'boolean',
        'rejected_confirm' => 'boolean',
        'rejected' => 'boolean',
    ];

    public static function allTableList(): array
    {
        return [
            // ['label' => 'ID', 'field' => 'dynamic_form_main_id'],
            [
                'label' => __('lang.table_dynamic_order_status'),
                'type' => 'compose',
                'composeKeys' => ['latest_status_link.status.status'],
                'separator' => '',
                'empty' => '未設定',
            ],
            ['label' => __('lang.table_dynamic_request_no'), 'field' => 'create_order_no'],
            ['label' => __('lang.table_dynamic_title'), 'field' => 'title'],
            ['label' => __('lang.table_dynamic_request_date'), 'field' => 'order_date', 'type' => 'datetime'],
            ['label' => __('lang.table_dynamic_requester'), 'field' => 'user.user_name'],

            ['label' => __('lang.table_dynamic_delivery_date'), 'field' => 'deliver_date', 'type' => 'datetime'],
            ['label' => __('lang.table_dynamic_supplier_name'), 'field' => 'supplier.supplier_name', 'empty' => '未設定'],
        ];
    }

    /** ---------------- Relationships ---------------- */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')->where('del_flag', User::STATUS_ACTIVE);
    }

    public function form()
    {
        return $this->belongsTo(DynamicForm::class, 'dynamic_form_id', 'id');
    }

    public function dept()
    {
        return $this->belongsTo(Dept::class, 'dept_dept_id', 'dept_id')->where('del_flag', Dept::STATUS_ACTIVE);
    }

    /**
     * Get all associated DynamicFormData records.
     *
     * @return HasMany
     */
    public function data()
    {
        return $this->hasMany(
            DynamicFormData::class,
            'dynamic_form_main_dynamic_form_main_id', // FK on dynamic_form_data
            'dynamic_form_main_id', // PK on dynamic_form_main
        )->where('del_flag', DynamicFormData::STATUS_ACTIVE);
    }

    // Link rows (FK column name matches your generated column)
    public function status()
    {
        return $this->hasMany(
            DynamicFormMainStatus::class,
            'dynamic_form_main_dynamic_form_main_id',
            'dynamic_form_main_id',
        );
    }

    // Link rows (FK column name matches your generated column)
    public function approvals()
    {
        return $this->hasMany(
            DynamicFormHasApprove::class,
            'dynamic_form_main_dynamic_form_main_id',
            'dynamic_form_main_id',
        );
    }

    // Convenience: latest status (if you add created_at ordering)
    public function latestStatusLink()
    {
        return $this->hasOne(
            DynamicFormMainStatus::class,
            'dynamic_form_main_dynamic_form_main_id',
            'dynamic_form_main_id',
        )->latestOfMany('dynamic_form_main_status_id'); // created_at desc で 1 件
    }

    /** ---------------- Order No Generation ---------------- */
    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->create_order_no)) {
                $model->create_order_no = static::generateOrderNo();
            }
        });
    }

    /**
     * Generate a unique order number.
     * Format: R_ORD_YYYY_00001
     */
    public static function generateOrderNo(): string
    {
        $prefix = 'R_ORD';
        $year = date('Y');

        // If you have per-tenant schemas like 'fuji', qualify it here:
        // $schema = 'fuji'; // pull from TenantContext / connection config
        // $seq = "{$schema}.dynamic_form_main_seq";

        $seq = 'dynamic_form_main_seq'; // unqualified (works if search_path is set)
        $next = DB::selectOne("SELECT nextval('{$seq}') AS seq")->seq;

        return sprintf('%s_%s_%05d', $prefix, $year, $next);
    }

    /**
     * このメインカテゴリが紐づくワークフロー
     */
    public function workflow()
    {
        return $this->belongsTo(Workflow::class, 'workflow_id');
    }

    /**
     * Get the supplier that provides this product.
     *
     * @return BelongsTo
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_supplier_id', 'supplier_id');
    }

    /**
     * Scope a query to only include active records.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
