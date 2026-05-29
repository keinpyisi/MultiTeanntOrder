<?php

namespace App\Http\Requests\Tenant\Back\Json;

class ImageRequest extends BaseJsonFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        if ($this->isMethod('get')) {
            return [
                'keyword' => 'nullable|string',
                'sort_by' => 'nullable|string',
                'sort_order' => 'nullable|in:asc,desc',
                'per_page' => 'nullable',
            ];
        }

        if ($this->isMethod('post')) {
            // Check if it's an update (often POST to /id or PUT)
            // But if we use POST for update, we might need to check route param or hidden input
            // For now, let's assume standard REST.
            if ($this->route('id')) {
                return [
                    'image_filename' => 'nullable|string|max:255',
                    'image_file' => 'nullable|file|image|max:10240', // 10MB max
                ];
            }

            return [
                'image_filename' => 'nullable|string|max:255',
                'image_file' => 'nullable|file|image|max:10240', // 10MB max, required for create? Maybe nullable if just metadata
            ];
        }

        if ($this->isMethod('put')) {
            return [
                'image_filename' => 'nullable|string|max:255',
                'image_file' => 'nullable|file|image|max:10240',
            ];
        }

        return [];
    }
}
