<?php

/**
 * Category Model
 *
 * Represents product or entity categorization within the tenant system.
 *
 *
 * @property int $category_id
 * @property string $category_cd
 * @property string $category_name
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read \Illuminate\Support\Collection $csvMapping
 * @property-read \Illuminate\Database\Eloquent\Collection $parent
 * @property-read \Illuminate\Database\Eloquent\Collection $child
 * @property-read \Illuminate\Database\Eloquent\Collection $relations
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;

class DynamicFormField extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'dynamic_form_fields';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    protected $fillable = [
        'dynamic_form_id',
        'key',
        'label',
        'type',
        'role',
        'required',
        'order',
        'placeholder',
        'help',
        'width',
        'options',
        'rules',
        'meta',
        'parent_field_id',
    ];

    protected $casts = [
        'required' => 'boolean',
        'options' => 'array',
        'rules' => 'array',
        'meta' => 'array',
    ];

    public function form()
    {
        return $this->belongsTo(DynamicForm::class, 'dynamic_form_id');
    }
}
