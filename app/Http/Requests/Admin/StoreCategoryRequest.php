<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreCategoryRequest extends FormRequest
{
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
            'name' => ['required', 'string', 'max:150', $this->uniqueNameRule()],
            'description' => ['nullable', 'string'],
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
            'name.required' => 'Sila masukkan nama kategori.',
            'name.max' => 'Nama kategori tidak boleh melebihi 150 aksara.',
            'name.unique' => 'Nama kategori ini telah digunakan, termasuk oleh kategori yang telah dipadam.',
        ];
    }

    /**
     * Get the rule that keeps category names unique.
     *
     * Soft deleted categories are deliberately included: their names stay
     * reserved by the unique index on the categories table.
     */
    protected function uniqueNameRule(): Unique
    {
        return Rule::unique('categories', 'name');
    }
}
