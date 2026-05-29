<?php

/**
 * Class UserHasStoreApprovals
 *
 * Represents an approval record connecting a user to an approved store.
 *
 * @property int $approval_user_id
 * @property int $user_id
 * @property int $store_store_id
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User|null $user
 * @property-read Store|null $store
 *
 * @method static \Illuminate\Database\Eloquent\Builder|UserHasStoreApprovals newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|UserHasStoreApprovals newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|UserHasStoreApprovals query()
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserHasStoreApprovals extends BaseModel
{
    const STATUS_ACTIVE = false;

    const STATUS_DELETED = true;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_has_store_approval';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'approval_user_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['approval_user_id', 'user_id', 'store_store_id', 'del_flag'];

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
     * Get the user who owns the approval.
     *
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')->where('del_flag', User::STATUS_ACTIVE);
    }

    /**
     * Get the store that is approved.
     *
     * @return BelongsTo
     */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_store_id', 'store_id')->where('del_flag', Store::STATUS_ACTIVE);
    }
}
