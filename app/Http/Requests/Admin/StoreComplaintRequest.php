<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class StoreComplaintRequest extends FormRequest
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
     * The status is deliberately absent: a new complaint always starts with
     * the database default status.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->complaintRules(),
            'images' => ['nullable', ...StoreComplaintImageRequest::imageListRules()],
            'images.*' => StoreComplaintImageRequest::imageRules(),
        ];
    }

    /**
     * Get the rules for the complaint's own fields.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function complaintRules(): array
    {
        return [
            'user_id' => ['required', 'integer', $this->existingRecordRule('users', 'user_id')],
            'category_id' => ['required', 'integer', $this->existingRecordRule('categories', 'category_id')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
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
            'user_id.required' => 'Sila pilih pengadu.',
            'user_id.integer' => 'Pengadu yang dipilih tidak sah.',
            'user_id.exists' => 'Pengadu yang dipilih tidak wujud.',
            'category_id.required' => 'Sila pilih kategori.',
            'category_id.integer' => 'Kategori yang dipilih tidak sah.',
            'category_id.exists' => 'Kategori yang dipilih tidak wujud.',
            'title.required' => 'Sila masukkan tajuk aduan.',
            'title.max' => 'Tajuk aduan tidak boleh melebihi 255 aksara.',
            'description.required' => 'Sila masukkan butiran aduan.',
            'location.max' => 'Lokasi tidak boleh melebihi 255 aksara.',
            'status.required' => 'Sila pilih status aduan.',
            'status.enum' => 'Status aduan yang dipilih tidak sah.',
            ...StoreComplaintImageRequest::imageMessages(),
        ];
    }

    /**
     * Get the rule requiring the given foreign key to reference a record that is not soft deleted.
     */
    protected function existingRecordRule(string $table, string $foreignKey): Exists
    {
        return Rule::exists($table, 'id')->withoutTrashed();
    }
}
