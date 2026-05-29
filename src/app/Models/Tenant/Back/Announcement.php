<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Announcement extends BaseModel
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'announcements';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'announcement_id';

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'published_at_human',
        'importance_label',
        'importance_color',
        'importance_icon',
        'updated_at_human',
        'start_date_formatted',
        'end_date_formatted',
        'attachment_urls',
        'is_updated_after_start',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'content',
        'target_type',
        'is_published',
        'start_date',
        'end_date',
        'importance',
        'del_flag',
        'attachments',
        'created_by',
        'updated_by',
        'send_notification',
        'store_group_ids',
        'user_ids',
        'created_user_id',
        'updated_user_id',
        'created_user_product_main_categories_id',
        'updated_user_product_main_categories_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'is_published' => 'boolean',
        'del_flag' => 'boolean',
        'send_notification' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'attachments' => 'array',
        'store_group_ids' => 'array',
        'user_ids' => 'array',
        'created_user_product_main_categories_id' => 'array',
        'updated_user_product_main_categories_id' => 'array',
    ];

    /**
     * Scope a query to only include published announcements.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopePublished($query)
    {
        return $query->where('is_published', true)
            ->where('del_flag', false)
            ->where(function ($q) {
                // FORCE: Asia/Tokyo as requested by the user
                $now = now('Asia/Tokyo');
                $q->where(function ($inner) use ($now) {
                    $inner->whereNull('start_date')
                        ->orWhere('start_date', '<=', $now);
                })->where(function ($inner) use ($now) {
                    $inner->whereNull('end_date')
                        ->orWhere('end_date', '>=', $now);
                });
            });
    }

    /**
     * Get human-readable published date.
     *
     * @return string
     */
    public function getPublishedAtHumanAttribute()
    {
        $date = $this->start_date ?? $this->created_at ?? now();

        return Carbon::parse($date)->locale('ja')->diffForHumans();
    }

    /**
     * Get human-readable importance label.
     *
     * @return string
     */
    public function getImportanceLabelAttribute()
    {
        return match ($this->importance) {
            'urgent' => '緊急',
            'important' => '重要',
            default => '通常',
        };
    }

    /**
     * Get human-readable updated date.
     */
    public function getUpdatedAtHumanAttribute()
    {
        if (! $this->updated_at) {
            return null;
        }

        return Carbon::parse($this->updated_at)->locale('ja')->diffForHumans();
    }

    /**
     * Get formatted start date for display.
     */
    public function getStartDateFormattedAttribute()
    {
        if (! $this->start_date) {
            return null;
        }

        return Carbon::parse($this->start_date)->setTimezone('Asia/Tokyo')->format('Y/m/d H:i');
    }

    /**
     * Get formatted end date for display.
     */
    public function getEndDateFormattedAttribute()
    {
        if (! $this->end_date) {
            return null;
        }

        return Carbon::parse($this->end_date)->setTimezone('Asia/Tokyo')->format('Y/m/d H:i');
    }

    /**
     * Whether updated_at is strictly after start_date (shows "フォロー更新" context).
     */
    public function getIsUpdatedAfterStartAttribute()
    {
        if (! $this->updated_at) {
            return false;
        }
        $ref = $this->start_date ?? $this->created_at;
        if (! $ref) {
            return false;
        }

        try {
            $updatedAt = $this->updated_at instanceof Carbon
                ? $this->updated_at
                : Carbon::parse($this->updated_at);
            $refCarbon = $ref instanceof Carbon
                ? $ref
                : Carbon::parse($ref);

            return $updatedAt->gt($refCarbon);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Map stored attachment paths to public-accessible URLs.
     */
    public function getAttachmentUrlsAttribute()
    {
        $raw = $this->attachments;
        if (empty($raw) || ! is_array($raw)) {
            return [];
        }

        return array_map(function ($item) {
            return [
                'name' => $item['name'] ?? basename($item['path'] ?? ''),
                'mime' => $item['mime'] ?? 'application/octet-stream',
                'size' => $item['size'] ?? 0,
                'url' => url('/tenant/'.($item['path'] ?? '')),
                'path' => $item['path'] ?? '',
            ];
        }, $raw);
    }

    /**
     * Prepare a date for array / JSON serialization.
     * Ensures dates sent to frontend are strictly JST to prevent browser offset issues.
     *
     * @return string
     */
    protected function serializeDate(\DateTimeInterface $date)
    {
        return Carbon::instance($date)->setTimezone('Asia/Tokyo')->format('Y-m-d\TH:i:s');
    }

    /**
     * Get Tailwind classes for importance.
     *
     * @return string
     */
    public function getImportanceColorAttribute()
    {
        return match ($this->importance) {
            'urgent' => 'bg-rose-50 text-rose-700 ring-rose-600/10',
            'important' => 'bg-amber-50 text-amber-700 ring-amber-600/10',
            default => 'bg-indigo-50 text-indigo-700 ring-indigo-600/10',
        };
    }

    /**
     * Get icon for importance.
     *
     * @return string
     */
    public function getImportanceIconAttribute()
    {
        return match ($this->importance) {
            'urgent' => 'fa-exclamation-triangle',
            'important' => 'fa-info-circle',
            default => 'fa-bullhorn',
        };
    }

    /**
     * Relationship to track which users this announcement is targeted at and their read status.
     *
     * @return HasMany
     */
    public function userAnnouncements()
    {
        return $this->hasMany(UserAnnouncement::class, 'announcement_announcement_id', 'announcement_id');
    }
}
