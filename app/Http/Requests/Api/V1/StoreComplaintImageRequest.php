<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Admin\StoreComplaintImageRequest as AdminStoreComplaintImageRequest;
use Illuminate\Support\Facades\Gate;

class StoreComplaintImageRequest extends AdminStoreComplaintImageRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Adding images counts as updating the complaint, so only its owner may do it while the status is new.
     */
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('complaint'));

        return true;
    }
}
