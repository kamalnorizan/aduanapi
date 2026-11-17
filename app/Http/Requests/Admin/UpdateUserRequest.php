<?php

namespace App\Http\Requests\Admin;

use App\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends StoreUserRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The password is deliberately absent: it is only changed through the reset password form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $this->uniqueEmailRule()],
            'role' => ['required', Rule::enum(UserRole::class)],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('role') || $this->input('role') === UserRole::Admin->value) {
                    return;
                }

                if ($this->route('user')->isLastActiveAdmin()) {
                    $validator->errors()->add('role', 'Role admin aktif terakhir tidak boleh ditukar.');
                }
            },
        ];
    }

    /**
     * Get the rule that keeps email addresses unique, ignoring the user being updated.
     */
    protected function uniqueEmailRule(): Unique
    {
        return parent::uniqueEmailRule()->ignore($this->route('user'));
    }
}
