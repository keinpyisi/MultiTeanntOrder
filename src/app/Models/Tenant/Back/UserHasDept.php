<?php

/**
 * Class UserHasDept
 *
 * Represents an dept record connecting a user.
 *
 * @property int $user_id
 * @property int $dept_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User|null $user
 * @property-read Dept|null $dept
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserHasDept extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'users_has_dept';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'dept_user_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['dept_user_id', 'user_id', 'dept_id'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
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
    public function dept()
    {
        return $this->belongsTo(Dept::class, 'dept_id', 'dept_id')->where('del_flag', Dept::STATUS_ACTIVE);
    }
}
