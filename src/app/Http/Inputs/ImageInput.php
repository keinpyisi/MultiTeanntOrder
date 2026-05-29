<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ImageInput extends BaseInput
{
    public mixed $image_id = null;

    public ?string $image_filename = null;

    public ?string $image_fileext = null;

    public ?string $dl_file = null;

    public ?string $main_img = null;

    public ?bool $del_flag = null;

    // File upload
    public UploadedFile|string|null $image_file = null;

    // Search/Sort inputs
    public ?string $keyword = null;

    public ?string $sort_by = null;

    public ?string $sort_order = null;

    public mixed $per_page = null;

    public static function fromRequest(Request $request): static
    {
        /** @var static $input */
        $input = parent::fromRequest($request);
        $data = $request->all();

        $input->image_id = $data['image_id'] ?? null;
        $input->image_filename = $data['image_filename'] ?? null;
        $input->image_fileext = $data['image_fileext'] ?? null;
        $input->dl_file = $data['dl_file'] ?? null;
        $input->main_img = $data['main_img'] ?? null;
        $input->del_flag = isset($data['del_flag']) ? (bool) $data['del_flag'] : null;

        $input->image_file = $request->hasFile('image_file')
            ? $request->file('image_file')
            : ($data['image_file'] ?? null);

        $input->keyword = $data['keyword'] ?? null;
        $input->sort_by = $data['sort_by'] ?? null;
        $input->sort_order = $data['sort_order'] ?? null;
        $input->per_page = $data['per_page'] ?? null;

        return $input;
    }
}
