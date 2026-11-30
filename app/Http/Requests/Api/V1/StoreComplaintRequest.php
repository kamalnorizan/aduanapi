<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Admin\StoreComplaintImageRequest as ImageRules;
use App\Models\Category;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplaintRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool|Response
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The complainant and status are deliberately absent: the complainant is the
     * authenticated user and a new complaint always starts with the default status.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_uuid' => ['required', 'uuid', Rule::exists('categories', 'uuid')->withoutTrashed()],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'images' => ['nullable', ...ImageRules::imageListRules()],
            'images.*' => ImageRules::imageRules(),
        ];
    }

    /**
     * Get the custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_uuid.required' => 'Sila pilih kategori.',
            'category_uuid.uuid' => 'Kategori yang dipilih tidak sah.',
            'category_uuid.exists' => 'Kategori yang dipilih tidak wujud.',
            'title.required' => 'Sila masukkan tajuk aduan.',
            'title.max' => 'Tajuk aduan tidak boleh melebihi 255 aksara.',
            'description.required' => 'Sila masukkan butiran aduan.',
            'location.max' => 'Lokasi tidak boleh melebihi 255 aksara.',
            ...ImageRules::imageMessages(),
        ];
    }

    /**
     * Get the validated complaint attributes, with the category uuid resolved to its primary key.
     *
     * @return array<string, mixed>
     */
    public function complaintAttributes(): array
    {
        $attributes = $this->safe()->only(['title', 'description', 'location']);

        if ($this->safe()->has('category_uuid')) {
            $attributes['category_id'] = Category::where('uuid', $this->validated('category_uuid'))->value('id');
        }

        return $attributes;
    }
}
