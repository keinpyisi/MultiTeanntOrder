<?php

/**
 * CategoryRelations Model
 *
 * Represents hierarchical relationships between categories.
 *
 *
 * @property int $cat_relation_id
 * @property int $category_id
 * @property int $parent_category_id
 * @property int $child_category_id
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read Category $category
 * @property-read Category $parent
 * @property-read Category $child
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryRelations extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'category_relationships';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'cat_relation_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['category_id', 'parent_category_id', 'child_category_id', 'del_flag'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Relationship to main category.
     *
     * @return BelongsTo
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Relationship to parent category.
     *
     * @return BelongsTo
     */
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_category_id');
    }

    /**
     * Relationship to child category.
     *
     * @return BelongsTo
     */
    public function child()
    {
        return $this->belongsTo(Category::class, 'child_category_id');
    }

    /**
     * Scope a query to only include active category relationships.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
