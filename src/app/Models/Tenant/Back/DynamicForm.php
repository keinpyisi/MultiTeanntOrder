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
use Illuminate\Database\Eloquent\SoftDeletes;

class DynamicForm extends BaseModel
{
    use SoftDeletes;

    const STATUS_PUBLISHED = 'published';

    const STATUS_DRAFT = 'draft';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'dynamic_forms';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
        'version',
        'meta',
        'created_by',
        'updated_by',
        'workflow_id',
    ];

    protected $casts = ['meta' => 'array'];

    public function fields()
    {
        return $this->hasMany(DynamicFormField::class)->orderBy('order');
    }

    /**
     * このカテゴリーが属する上位メインカテゴリ
     */
    public function mainCategory()
    {
        return $this->belongsTo(ProductMainCategory::class, 'product_main_category_id')->where('type', '=', 'dynamic_form');
    }
}
