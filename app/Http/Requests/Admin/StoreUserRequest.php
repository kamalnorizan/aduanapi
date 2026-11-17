<?php

namespace App\Http\Requests\Admin;

use App\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;

class StoreUserRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $this->uniqueEmailRule()],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'role' => ['nullable', Rule::enum(UserRole::class)],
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
            'name.required' => 'Sila masukkan nama.',
            'name.max' => 'Nama tidak boleh melebihi 255 aksara.',
            'email.required' => 'Sila masukkan alamat emel.',
            'email.email' => 'Format alamat emel tidak sah.',
            'email.max' => 'Alamat emel tidak boleh melebihi 255 aksara.',
            'email.unique' => 'Alamat emel ini telah digunakan, termasuk oleh pengguna yang telah dinyahaktifkan.',
            'password.required' => 'Sila masukkan kata laluan.',
            'password.confirmed' => 'Pengesahan kata laluan tidak sepadan.',
            'password.min' => 'Kata laluan mestilah sekurang-kurangnya :min aksara.',
            'role.required' => 'Sila pilih role.',
            'role.enum' => 'Role yang dipilih tidak sah.',
        ];
    }

    /**
     * Get the rule that keeps email addresses unique.
     *
     * Soft deleted users are deliberately included: their email stays
     * reserved by the unique index on the users table.
     */
    protected function uniqueEmailRule(): Unique
    {
        return Rule::unique('users', 'email');
    }
}
