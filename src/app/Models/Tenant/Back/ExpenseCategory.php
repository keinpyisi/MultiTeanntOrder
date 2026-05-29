<?php

/**
 * ExpenseCategory Model
 *
 * Represents a category used to classify business expenses.
 * Includes soft-deletion logic and timestamp formatting for JST.
 *
 *
 * @property int $expense_category_id
 * @property string $expenses_category_name
 * @property string|null $note
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class ExpenseCategory extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'expense_category';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'expense_category_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['expenses_category_name', 'note', 'del_flag'];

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
        '経費種別名' => [
            'db_column' => 'expenses_category_name',
            'validation' => 'required|string',
        ],
        '備考' => [
            'db_column' => 'note',
            'validation' => 'sometimes|string',
        ],
    ];

    /**
     * Scope a query to only include active (non-deleted) categories.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE)->orWhereNull('del_flag');
    }
}
