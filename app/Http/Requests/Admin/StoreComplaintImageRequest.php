<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintImageRequest extends FormRequest
{
    /**
     * The number of images accepted in one upload.
     */
    public const int MaxImagesPerUpload = 3;

    /**
     * The largest accepted image size, in kilobytes.
     */
    public const int MaxImageKilobytes = 2048;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin-panel') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', ...self::imageListRules()],
            'images.*' => self::imageRules(),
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
            'images.required' => 'Sila pilih sekurang-kurangnya satu gambar.',
            ...self::imageMessages(),
        ];
    }

    /**
     * Get the rules for a list of uploaded complaint images.
     *
     * @return list<string>
     */
    public static function imageListRules(): array
    {
        return ['array', 'max:'.self::MaxImagesPerUpload];
    }

    /**
     * Get the rules for one uploaded complaint image.
     *
     * @return list<string>
     */
    public static function imageRules(): array
    {
        return ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MaxImageKilobytes];
    }

    /**
     * Get the messages for the complaint image rules.
     *
     * @return array<string, string>
     */
    public static function imageMessages(): array
    {
        return [
            'images.array' => 'Sila pilih sekurang-kurangnya satu gambar.',
            'images.max' => 'Maksimum :max gambar bagi setiap muat naik.',
            'images.*.required' => 'Sila pilih sekurang-kurangnya satu gambar.',
            'images.*.image' => 'Fail mestilah gambar JPG, PNG atau WebP.',
            'images.*.mimes' => 'Fail mestilah gambar JPG, PNG atau WebP.',
            'images.*.max' => 'Setiap gambar tidak boleh melebihi 2 MB.',
            'images.*.uploaded' => 'Gambar gagal dimuat naik. Pastikan saiznya tidak melebihi 2 MB.',
        ];
    }
}
