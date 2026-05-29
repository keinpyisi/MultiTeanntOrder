<?php

/**
 * Image Model
 *
 * Handles file metadata and thumbnail generation for uploaded images.
 * Includes timestamp formatting and soft deletion support.
 *
 *
 * @property int $image_id
 * @property string $image_filename
 * @property int $image_filesize
 * @property string $image_fileext
 * @property string $image_size
 * @property string $dl_file
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property string|null $thumbnail_path
 */

namespace App\Models\Tenant\Back;

use App\Enums\DISK;
use App\Models\System\BaseModel;

class Image extends BaseModel
{
    const STATUS_ACTIVE = false;

    const STATUS_DELETED = true;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'image';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'image_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'image_filename',
        'image_filesize',
        'image_fileext',
        'image_size',
        'dl_file',
        'thumbnail_path',
        'del_flag',
        'main_img',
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

    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Generate a thumbnail for the image using given dimensions.
     *
     * @param  int|null  $width  Optional width for the thumbnail.
     * @param  int|null  $height  Optional height for the thumbnail.
     * @return string|null Path to the generated thumbnail, or null on failure.
     */
    public function generateThumbnail(?int $width = null, ?int $height = null): ?string
    {
        $disk = DISK::BACKEND->value;
        $sourcePath = $this->main_img;
        $savePath = dirname($sourcePath).'/thumbs/thumb_'.basename($sourcePath);
        // You may inject or access your service differently depending on structure
        $thumbnailPath = $this->createThumbnail($sourcePath, $savePath, $disk, $width, $height);
        // log_message($thumbnailPath);
        // Save thumbnail path if needed
        $this->thumbnail_path = $thumbnailPath;
        $this->save();

        return $thumbnailPath;
    }
}
