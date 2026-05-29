<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;

class DynamicFormData extends BaseModel
{
    protected $table = 'dynamic_form_data';

    protected $primaryKey = 'dynamic_form_data_id';

    protected $fillable = [
        'data',
        'comment',
        // FK column as created by foreignIdFor(DynamicFormMain::class)
        'dynamic_form_main_dynamic_form_main_id',
        'del_flag',
    ];

    protected $casts = [
        'data' => 'array',
        'del_flag' => 'boolean',
    ];

    /** Parent form */
    public function main()
    {
        return $this->belongsTo(
            DynamicFormMain::class,
            'dynamic_form_main_dynamic_form_main_id', // local FK
            'dynamic_form_main_id', // parent PK
        );
    }

    /** Convenience scope */
    public function scopeActive($q)
    {
        return $q->where('del_flag', self::STATUS_ACTIVE);
    }
}
