<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateComplaintRequest extends StoreComplaintRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool|Response
    {
        return Gate::inspect('update', $this->route('complaint'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Every field is optional so a client may send only what changed. Images are
     * managed through the image endpoints and the status only by an admin.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_uuid' => ['sometimes', 'required', 'uuid', Rule::exists('categories', 'uuid')->withoutTrashed()],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
