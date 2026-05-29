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

use App\Enums\CategoryType;
use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Category extends BaseModel
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'category';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'category_id';

    protected $appends = ['parent_category_name'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'category_cd',
        'category_name',
        'del_flag',
        'category_type',
        'note',
        'product_main_category_id',
        'visibility',
        'display_order',
    ];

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
     * The CSV HEADER mapping for the model.
     *
     * @var array
     */
    public $csvMapping = [
        'カテゴリーコード' => [
            'db_column' => 'category_cd',
            'validation' => ['required', 'string', 'max:255'],
            // 'unique_active' => true,
        ],
        'カテゴリー名' => [
            'db_column' => 'category_name',
            'validation' => ['required', 'string', 'max:255'],
            // 'unique_active' => true,
        ],
        // ✅ Import-only field
        'メインカテゴリー' => [
            // ✅ use a virtual export key
            'db_column' => 'main_category_name',
            // keep import_key if your importer uses it
            'import_key' => 'main_category_name',
            'validation' => ['required', 'string', 'max:255', 'exists:product_main_categories,name'],
        ],

        '親カテゴリー' => [
            'db_column' => 'parent_category_name',
            'validation' => ['nullable', 'string', 'max:255'],
        ],
        '売価種類' => [
            'db_column' => 'category_type',
            // placeholder we’ll convert inside getCsvRules()
            'validation' => ['nullable', 'enum_name_or_value:'.CategoryType::class],
        ],
        '備考' => [
            'db_column' => 'note',
            'validation' => 'sometimes|string',
        ],
    ];

    /**
     * このカテゴリーが属する上位メインカテゴリ
     */
    public function mainCategory()
    {
        return $this->belongsTo(ProductMainCategory::class, 'product_main_category_id');
    }

    /**
     * Get categories where this is the child.
     *
     * @return HasMany
     */
    public function parent()
    {
        return $this->hasMany(CategoryRelations::class, 'child_category_id');
    }

    /**
     * Get categories where this is the parent.
     *
     * @return HasMany
     */
    public function child()
    {
        return $this->hasMany(CategoryRelations::class, 'parent_category_id');
    }

    /**
     * Get all category relations where this category is involved.
     *
     * @return HasMany
     */
    public function relations()
    {
        return $this->hasMany(CategoryRelations::class, 'category_id');
    }

    /**
     * Scope a query to only include active categories.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        $table = $query->getModel()->getTable(); // 'category'

        return $query->where("$table.del_flag", self::STATUS_ACTIVE);
    }

    /**
     * Expand a list of category IDs to include all their active descendant categories.
     *
     * Traverses the `category_relationships` adjacency list using BFS where:
     * - `parent_category_id` points to the parent node
     * - `category_id` is treated as the child node (we IGNORE `child_category_id`)
     *
     * Ensures the returned array includes the original IDs and all unique, active
     * descendants (children, grandchildren, ...).
     *
     * Example:
     * - Suppose row: { category_id: 416, parent_category_id: 415 }
     * - Input: [415]
     * - Output: [415, 416, ...]  // plus any deeper descendants
     *
     * @param  int[]  $categoryIds  One or more category IDs to expand from.
     *                              Special values like "all" are ignored.
     * @return int[] A flattened array of unique category IDs, including
     *               the original IDs and all their active descendants.
     */
    public static function expandWithDescendantsPortable(array $categoryIds): array
    {
        // 1. Normalize input for stable cache key
        $normalizedIds = collect($categoryIds)
            ->filter(fn ($v) => filled($v) && $v !== 'all')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->sort() // Ensure [1,2] gives same key as [2,1]
            ->values();

        if ($normalizedIds->isEmpty()) {
            return [];
        }

        // 2. Build cache key
        // We use a tenant-aware prefix if you have multi-tenant active,
        // but typically your cache prefix handles that if configured.
        // If not, append tenant ID. Assuming global cache for now based on context.
        $cacheKey = 'cat:expand:'.md5($normalizedIds->implode(','));

        // 3. Cache for 1 hour (3600s) - structure changes rarely
        return Cache::remember($cacheKey, 3600, function () use ($normalizedIds) {
            $expanded = $normalizedIds;
            $frontier = $expanded->all();

            // BFS over the adjacency list in category_relationships
            while (! empty($frontier)) {
                $children = CategoryRelations::query()
                    ->active()
                    ->whereIn('parent_category_id', $frontier)
                    ->pluck('category_id');

                $new = $children->diff($expanded);
                if ($new->isEmpty()) {
                    break;
                }

                $expanded = $expanded->merge($new)->unique()->values();
                $frontier = $new->all();
            }

            return $expanded->all();
        });
    }

    /**
     * Computed: 親カテゴリー名
     * - If eager-loaded via scopeWithParentName, reuses the selected alias.
     * - Fallback: minimal lazy lookup (only if not eager-loaded).
     */
    public function getParentCategoryNameAttribute(): ?string
    {
        // Use hydrated alias from scopeWithParentName() if present
        if (array_key_exists('parent_category_name', $this->attributes)) {
            // When selected via JOIN, it's a scalar string already
            return $this->attributes['parent_category_name'] ?: null;
        }

        // Fallback small lazy lookup (one round-trip, no N+1 if you use the scope)
        $parentId = CategoryRelations::query()
            ->active()
            ->where('category_id', $this->getKey())
            ->value('parent_category_id');

        if (! $parentId) {
            return null;
        }

        return static::query()->whereKey($parentId)->value('category_name');
    }

    /**
     * Eager-hydrate parent category name via LEFT JOINs.
     * SELECT category.*, cp.category_name AS parent_category_name
     */
    public function scopeWithParentName($query)
    {
        $catTable = $this->getTable(); // 'category'
        $relTable = (new CategoryRelations)->getTable(); // e.g. 'category_relationships'
        $cpAlias = 'cp';

        return $query
            ->leftJoin("$relTable as rel", function ($j) use ($catTable) {
                $j->on('rel.category_id', '=', "$catTable.category_id");
            })
            ->leftJoin("$catTable as $cpAlias", "$cpAlias.category_id", '=', 'rel.parent_category_id')
            ->addSelect("$catTable.*")
            ->addSelect(DB::raw("$cpAlias.category_name as parent_category_name"));
    }

    public function normalizedVisibility(): string
    {
        $provided = property_exists($this, 'visibility') && $this->visibility !== null && $this->visibility !== '';

        if (! $provided) {
            // ✅ dev/local default show all
            if (app()->environment(['local', 'development'])) {
                return 'all';
            }

            // prod fallback (choose policy)
            return 'all';
        }

        $v = trim((string) $this->visibility);

        // allow boolean-ish values from UI too
        if (in_array(strtolower($v), ['1', 'true', 'yes', 'on'], true)) {
            return 'all';
        }
        if (in_array(strtolower($v), ['0', 'false', 'no', 'off'], true)) {
            return 'hidden';
        }

        // strict allow-list
        return in_array($v, ['all', 'hidden'], true) ? $v : 'all';
    }
}
