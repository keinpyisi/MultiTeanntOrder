<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\ImageInput;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Image;
use App\Support\PerformanceProfiler;
use App\Support\ProductCache;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ImageRepository
{
    use UtalityTraits;

    /**
     * Display a listing of the resource.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(ImageInput $inputs)
    {
        try {
            if (config('tenant.filesystem.use_sqlite_storage')) {
                $this->ensureSqliteDatabaseExists('tenant_images');
                $tenant = current_tenant();
                $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 20);

                // Base query for MAIN images only (exclude thumbs)
                $query = DB::connection('tenant_images')->table('tenant_files')
                    ->where('tenant_name', $tenant)
                    ->where('filename', 'NOT LIKE', 'thumb_%');

                // Filter by keyword
                if (! empty($inputs->keyword)) {
                    $terms = preg_split('/\s+/u', trim((string) $inputs->keyword), -1, PREG_SPLIT_NO_EMPTY);
                    $query->where(function ($mainQ) use ($terms) {
                        foreach ($terms as $term) {
                            $mainQ->where('filename', 'LIKE', "%{$term}%");
                        }
                    });
                }

                // Sorting (map sort fields if necessary)
                $sortField = $inputs->sort_by ?? 'created_at';
                $sortOrder = $inputs->sort_order ?? 'desc';

                // Map Image model fields to SQLite columns
                $sortMap = [
                    'image_filename' => 'filename',
                    'image_filesize' => 'size',
                    'created_at' => 'created_at',
                    'updated_at' => 'created_at', // SQLite might not have updated_at
                ];
                $sqliteSort = $sortMap[$sortField] ?? 'created_at';

                $query->orderBy($sqliteSort, $sortOrder);

                // Paginate
                if ($perPage == 'all' || $perPage == 'ALL') {
                    $paginator = $query->get(); // Collection
                    $items = $paginator;
                } else {
                    $paginator = $query->paginate($perPage);
                    $items = $paginator->items();
                }

                // Process items to match Image model structure
                // We need to fetch thumbnails for these items efficiently
                // Strategy: Get all potential thumbs for this page of results
                $filenames = collect($items)->pluck('filename')->map(fn ($f) => 'thumb_'.$f)->toArray();

                $thumbs = DB::connection('tenant_images')->table('tenant_files')
                    ->where('tenant_name', $tenant)
                    ->whereIn('filename', $filenames)
                    ->get()
                    ->keyBy('filename'); // Key by thumb_filename

                $mappedItems = collect($items)->map(function ($item) use ($thumbs, $tenant) {
                    $thumbName = 'thumb_'.$item->filename;
                    $thumbRow = $thumbs->get($thumbName);

                    // 1. Lazy Backfill: Image Size
                    if (empty($item->width) || empty($item->height)) {
                        try {
                            if ($item->data) {
                                $imgSize = getimagesizefromstring($item->data);
                                if ($imgSize) {
                                    $item->width = $imgSize[0];
                                    $item->height = $imgSize[1];

                                    // Update DB
                                    DB::connection('tenant_images')->table('tenant_files')
                                        ->where('id', $item->id)
                                        ->update([
                                            'width' => $item->width,
                                            'height' => $item->height,
                                        ]);
                                }
                            }
                        } catch (\Throwable $e) {
                            // Ignore size errors
                        }
                    }

                    // 2. Lazy Backfill: Thumbnail
                    if (! $thumbRow) {
                        try {
                            if ($item->data) {
                                $manager = $this->getImageManager();
                                $img = $manager->read($item->data);
                                $img->scale(width: 300, height: 300);
                                $thumbContent = (string) $img->toJpeg(80);
                                $thumbSize = strlen($thumbContent);

                                $thumbId = DB::connection('tenant_images')->table('tenant_files')->insertGetId([
                                    'tenant_name' => $tenant,
                                    'filename' => $thumbName,
                                    'original_path' => null,
                                    'mime_type' => 'image/jpeg',
                                    'data' => $thumbContent,
                                    'size' => $thumbSize,
                                    'width' => 300,
                                    'height' => 300,
                                    'created_at' => now(),
                                ]);

                                // Create fake row object for response
                                $thumbRow = (object) [
                                    'id' => $thumbId,
                                    'filename' => $thumbName,
                                ];
                            }
                        } catch (\Throwable $e) {
                            // Ignore thumb generation errors
                        }
                    }

                    // Derive extension
                    $ext = pathinfo($item->filename, PATHINFO_EXTENSION);

                    return [
                        'created_at' => $item->created_at,
                        'del_flag' => false,
                        'dl_file' => '', // As per request
                        'image_fileext' => $ext,
                        'image_filename' => $item->filename,
                        'image_filesize' => (string) $item->size,
                        'image_id' => $item->id,
                        'image_size' => $item->width && $item->height ? "{$item->width}x{$item->height}" : '',
                        'main_img' => "db:{$item->id}/{$item->filename}",
                        'thumbnail_path' => $thumbRow ? "db:{$thumbRow->id}/{$thumbRow->filename}" : null,
                        'updated_at' => $item->created_at, // Fallback
                    ];
                });

                if ($perPage == 'all' || $perPage == 'ALL') {
                    return $mappedItems->toArray();
                }

                // Reconstruct validation logic / array structure for paginator
                $data = $paginator->toArray();
                $data['data'] = $mappedItems->toArray();

                return $data;
            }

            $query = Image::active();

            // Filter for image extensions only
            $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'tiff', 'svg'];
            // Check both lower and upper case just in case, or rely on lowercase normalization if it exists.
            // Assuming DB might have mixed case, let's cover basics or use LOWER() if performance allows,
            // but for now simple whereIn is safer for index usage if relevant.
            // Let's expand the list to include uppercase to be safe without func call on column.
            $extensions = [];
            foreach ($imageExtensions as $ext) {
                $extensions[] = $ext;
                $extensions[] = strtoupper($ext);
            }
            $query->whereIn('image_fileext', $extensions);

            if (! empty($inputs->keyword)) {
                $terms = preg_split('/\s+/u', trim((string) $inputs->keyword), -1, PREG_SPLIT_NO_EMPTY);
                $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

                $query->where(function ($mainQ) use ($terms, $likeOp) {
                    foreach ($terms as $term) {
                        $mainQ->where(function ($q) use ($term, $likeOp) {
                            $q->where('image_filename', $likeOp, "%{$term}%");
                        });
                    }
                });
            }

            // Sorting
            $sortField = $inputs->sort_by ?? 'created_at';
            $sortOrder = $inputs->sort_order ?? 'desc';
            $query->orderBy($sortField, $sortOrder);

            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 20);

            if ($perPage == 'all' || $perPage == 'ALL') {
                return $query->get()->toArray();
            }

            return $query->paginate($perPage)->toArray();

        } catch (Exception $ex) {
            return $ex;
        }
    }

    public function store(ImageInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            if (config('tenant.filesystem.use_sqlite_storage')) {
                $this->ensureSqliteDatabaseExists('tenant_images');
                $tenant = current_tenant();
                $file = $inputs->image_file;

                if (! ($file instanceof UploadedFile)) {
                    throw new Exception('No file uploaded');
                }

                $content = $file->get();
                $filename = $inputs->image_filename ?? $file->getClientOriginalName();
                // Ensure extension is reliable if filename provided manually
                if (! pathinfo($filename, PATHINFO_EXTENSION)) {
                    $filename .= '.'.$file->getClientOriginalExtension();
                }

                $mime = $file->getMimeType();
                $size = $file->getSize();
                $now = now();
                $dimensions = $this->getUploadImageDimensions($file);

                // Insert Main Image
                $mainId = DB::connection('tenant_images')->table('tenant_files')->insertGetId([
                    'tenant_name' => $tenant,
                    'filename' => $filename,
                    'original_path' => null,
                    'mime_type' => $mime,
                    'data' => $content,
                    'size' => $size,
                    'width' => $dimensions['width'] ?? null,
                    'height' => $dimensions['height'] ?? null,
                    'created_at' => $now,
                ]);

                // Generate Thumbnail
                try {
                    $manager = $this->getImageManager();
                    $img = $manager->read($content);

                    // Resize logic (300x300)
                    $img->scale(width: 300, height: 300);

                    $thumbContent = (string) $img->toJpeg(80);
                    $thumbName = 'thumb_'.$filename;
                    $thumbSize = strlen($thumbContent);

                    $thumbId = DB::connection('tenant_images')->table('tenant_files')->insertGetId([
                        'tenant_name' => $tenant,
                        'filename' => $thumbName,
                        'original_path' => null,
                        'mime_type' => 'image/jpeg',
                        'data' => $thumbContent,
                        'size' => $thumbSize,
                        'created_at' => $now,
                    ]);
                } catch (\Throwable $e) {
                    // Log warning but proceed? Or fail? The main image is saved.
                    // Let's assume thumb generation failure isn't fatal for now, or use placeholder?
                    // But the user expects separate thumb row. Let's just catch and maybe insert a placeholder or fail.
                    // Given strict mapping, failing is safer.
                    throw $e;
                }

                DB::commit();
                ProductCache::bump();

                // Return object structure matching Image model
                $imageObj = new Image;
                $imageObj->image_id = $mainId;
                $imageObj->image_filename = $filename;
                $imageObj->image_fileext = $file->getClientOriginalExtension();
                $imageObj->image_filesize = $size;
                $imageObj->image_size = $dimensions ? "{$dimensions['width']}x{$dimensions['height']}" : '';
                $imageObj->created_at = $now;
                $imageObj->updated_at = $now;
                $imageObj->del_flag = false;
                $imageObj->main_img = "db:$mainId/$filename";
                $imageObj->thumbnail_path = "db:$thumbId/$thumbName";
                // $imageObj->dl_file = ...; // Not requested for store return specifically but usually present

                return $imageObj;
            }

            $image = new Image;
            $image->image_filename = $inputs->image_filename;
            // $image->image_fileext = $inputs->image_fileext; // Will be set by upload
            // $image->dl_file = $inputs->dl_file;     // Will be set by upload
            // $image->main_img = $inputs->main_img;   // Will be set by upload
            $image->del_flag = Image::STATUS_ACTIVE;

            // Handle File Upload
            if ($inputs->image_file instanceof UploadedFile) {
                // Upload logic
                $uploaded = $this->upload($inputs->image_file, 'files/images');

                if (! ($uploaded['success'] ?? false)) {
                    throw new Exception($uploaded['error'] ?? 'Upload failed');
                }

                // $image->dl_file = $uploaded['path'];
                $image->main_img = $uploaded['path']; // Assuming main_img is same as dl_file for now or used for display
                $image->image_filename = $inputs->image_filename ?? $uploaded['original_name'];
                $image->image_fileext = $uploaded['extension'];
                $image->image_filesize = $uploaded['size'];

                if (isset($uploaded['image_dimensions'])) {
                    $image->image_size = $uploaded['image_dimensions'];
                }

                // Generate thumbnail if needed (Image model has generateThumbnail method)
                // $image->generateThumbnail(); // This might save the model again, so maybe call after save or inside model logic?
                // The generateThumbnail in model does $this->save(), so better call it after first save.
            }

            $image->save();

            if ($inputs->image_file instanceof UploadedFile) {
                $image->generateThumbnail(300, 300); // Generate thumbnail after save
            }

            DB::commit();
            ProductCache::bump();

            return $image;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function show(ImageInput $inputs)
    {
        try {
            if (config('tenant.filesystem.use_sqlite_storage')) {
                $this->ensureSqliteDatabaseExists('tenant_images');
                $row = DB::connection('tenant_images')->table('tenant_files')
                    ->where('id', $inputs->image_id)
                    ->where('tenant_name', current_tenant())
                    ->first();

                if (! $row) {
                    throw new Exception('Image not found');
                }

                // Find thumb
                $thumbName = 'thumb_'.$row->filename;
                $thumbRow = DB::connection('tenant_images')->table('tenant_files')
                    ->where('tenant_name', current_tenant())
                    ->where('filename', $thumbName)
                    ->first();

                $imageObj = new Image;
                $imageObj->image_id = $row->id;
                $imageObj->image_filename = $row->filename;
                $imageObj->image_fileext = pathinfo($row->filename, PATHINFO_EXTENSION);
                $imageObj->image_filesize = $row->size;
                $imageObj->image_size = $row->width && $row->height ? "{$row->width}x{$row->height}" : '';
                $imageObj->created_at = $row->created_at;
                $imageObj->updated_at = $row->created_at;
                $imageObj->del_flag = false;
                $imageObj->main_img = "db:{$row->id}/{$row->filename}";
                $imageObj->thumbnail_path = $thumbRow ? "db:{$thumbRow->id}/{$thumbRow->filename}" : null;

                return $imageObj;
            }

            return Image::active()->findOrFail($inputs->image_id);
        } catch (Exception $ex) {
            return $ex;
        }
    }

    public function update(ImageInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            if (config('tenant.filesystem.use_sqlite_storage')) {
                $this->ensureSqliteDatabaseExists('tenant_images');
                $tenant = current_tenant();
                $id = $inputs->image_id;

                $row = DB::connection('tenant_images')->table('tenant_files')
                    ->where('id', $id)
                    ->where('tenant_name', $tenant)
                    ->first();

                if (! $row) {
                    throw new Exception('Image not found');
                }

                $oldFilename = $row->filename;
                $newFilename = $inputs->image_filename ?? $oldFilename;

                if (! pathinfo($newFilename, PATHINFO_EXTENSION)) {
                    $ext = pathinfo($oldFilename, PATHINFO_EXTENSION);
                    if ($ext) {
                        $newFilename .= '.'.$ext;
                    }
                }

                $updateData = [
                    'filename' => $newFilename,
                ];

                // Handle File Upload for Update
                if ($inputs->image_file instanceof UploadedFile) {
                    $file = $inputs->image_file;
                    $content = $file->get();
                    $updateData['data'] = $content;
                    $updateData['size'] = $file->getSize();
                    $updateData['mime_type'] = $file->getMimeType();

                    $dimensions = $this->getUploadImageDimensions($file);
                    if ($dimensions) {
                        $updateData['width'] = $dimensions['width'];
                        $updateData['height'] = $dimensions['height'];
                    }

                    // Update Thumb
                    try {
                        $manager = $this->getImageManager();
                        $img = $manager->read($content);
                        $img->scale(width: 300, height: 300);
                        $thumbContent = (string) $img->toJpeg(80);

                        $newThumbName = 'thumb_'.$newFilename;
                        $oldThumbName = 'thumb_'.$oldFilename;

                        $thumbRow = DB::connection('tenant_images')->table('tenant_files')
                            ->where('tenant_name', $tenant)
                            ->where('filename', $oldThumbName)
                            ->first();

                        if ($thumbRow) {
                            DB::connection('tenant_images')->table('tenant_files')
                                ->where('id', $thumbRow->id)
                                ->update([
                                    'data' => $thumbContent,
                                    'size' => strlen($thumbContent),
                                    'filename' => $newThumbName,
                                ]);
                        } else {
                            DB::connection('tenant_images')->table('tenant_files')->insert([
                                'tenant_name' => $tenant,
                                'filename' => $newThumbName,
                                'mime_type' => 'image/jpeg',
                                'data' => $thumbContent,
                                'size' => strlen($thumbContent),
                                'created_at' => now(),
                            ]);
                        }
                    } catch (\Throwable $e) {
                        // Ignore thumb failure? Or throw?
                        // Consistent with store: fail if we can't generate thumb for new image
                        throw $e;
                    }
                } elseif ($newFilename !== $oldFilename) {
                    // Just rename thumb
                    $oldThumbName = 'thumb_'.$oldFilename;
                    $newThumbName = 'thumb_'.$newFilename;

                    DB::connection('tenant_images')->table('tenant_files')
                        ->where('tenant_name', $tenant)
                        ->where('filename', $oldThumbName)
                        ->update(['filename' => $newThumbName]);
                }

                DB::connection('tenant_images')->table('tenant_files')
                    ->where('id', $id)
                    ->update($updateData);

                DB::commit();
                ProductCache::bump();

                // Return updated object
                $inputs->image_filename = $newFilename; // ensure show gets new name if needed

                return $this->show($inputs);
            }

            $image = $this->show($inputs);
            if ($image instanceof Exception) {
                throw $image;
            }

            if ($inputs->image_filename) {
                $image->image_filename = $inputs->image_filename;
            }
            if ($inputs->image_fileext) {
                $image->image_fileext = $inputs->image_fileext;
            }
            if (isset($inputs->del_flag)) {
                $image->del_flag = $inputs->del_flag;
            }

            // Handle File Upload for Update
            if ($inputs->image_file instanceof UploadedFile) {
                // Optionally delete old file?
                // if ($image->dl_file) {
                //     $this->uploadDelete($image->dl_file);
                // }
                if ($image->thumbnail_path) {
                    $this->uploadDelete($image->thumbnail_path);
                }

                $uploaded = $this->upload($inputs->image_file, 'files/images');
                if (! ($uploaded['success'] ?? false)) {
                    throw new Exception($uploaded['error'] ?? 'Upload failed');
                }

                // $image->dl_file = $uploaded['path'];
                $image->main_img = $uploaded['path'];
                $image->image_filename = $inputs->image_filename ?? $uploaded['original_name'];
                $image->image_fileext = $uploaded['extension'];
                $image->image_filesize = $uploaded['size'];
                if (isset($uploaded['image_dimensions'])) {
                    $image->image_size = $uploaded['image_dimensions'];
                }
            }

            $image->save();

            if ($inputs->image_file instanceof UploadedFile) {
                $image->generateThumbnail(300, 300);
            }

            DB::commit();
            ProductCache::bump();

            return $image;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function destroy(ImageInput $inputs)
    {
        DB::beginTransaction();
        try {
            if (config('tenant.filesystem.use_sqlite_storage')) {
                $this->ensureSqliteDatabaseExists('tenant_images');
                $tenant = current_tenant();
                $id = $inputs->image_id;

                $row = DB::connection('tenant_images')->table('tenant_files')
                    ->where('id', $id)
                    ->where('tenant_name', $tenant)
                    ->first();

                if ($row) {
                    // Delete thumb
                    $thumbName = 'thumb_'.$row->filename;
                    DB::connection('tenant_images')->table('tenant_files')
                        ->where('tenant_name', $tenant)
                        ->where('filename', $thumbName)
                        ->delete();

                    // Delete main
                    DB::connection('tenant_images')->table('tenant_files')
                        ->where('id', $id)
                        ->delete();
                }

                DB::commit();
                ProductCache::bump();

                return ['status' => 'deleted'];
            }

            $image = Image::active()->findOrFail($inputs->image_id);
            $image->del_flag = Image::STATUS_DELETED;
            $image->save();

            DB::commit();
            ProductCache::bump();

            return ['status' => 'deleted'];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }
}
