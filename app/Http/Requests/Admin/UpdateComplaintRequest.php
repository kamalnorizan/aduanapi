<?php

namespace App\Http\Requests\Admin;

use App\ComplaintStatus;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class UpdateComplaintRequest extends StoreComplaintRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->complaintRules(),
            'status' => ['required', Rule::enum(ComplaintStatus::class)],
        ];
    }

    /**
     * Get the rule requiring the given foreign key to reference a record that is
     * not soft deleted, unless the complaint already references that record.
     */
    protected function existingRecordRule(string $table, string $foreignKey): Exists
    {
        $currentId = $this->route('complaint')->getAttribute($foreignKey);

        return Rule::exists($table, 'id')->where(
            fn (Builder $query) => $query->whereNull('deleted_at')->orWhere('id', $currentId)
        );
    }
}
