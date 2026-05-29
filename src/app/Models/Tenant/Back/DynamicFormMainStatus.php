<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;

class DynamicFormMainStatus extends BaseModel
{
    protected $table = 'dynamic_form_main_status';

    protected $primaryKey = 'dynamic_form_main_status_id';

    protected $fillable = ['dynamic_form_main_dynamic_form_main_id', 'status_status_id', 'user_id', 'del_flag'];

    protected $casts = [
        'del_flag' => 'boolean',
    ];

    /**
     * Get the related user who created or updated this status record.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')->where('del_flag', User::STATUS_ACTIVE);
    }

    /**
     * Get the parent form (DynamicFormMain).
     */
    public function formMain()
    {
        return $this->belongsTo(DynamicFormMain::class, 'dynamic_form_main_dynamic_form_main_id', 'dynamic_form_main_id');
    }

    /**
     * Get the linked status.
     */
    public function status()
    {
        return $this->belongsTo(Status::class, 'status_status_id', 'status_id');
    }

    /**
     * Scope to filter active (non-deleted) entries.
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', false);
    }
}
