<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rules\Unique;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    /**
     * Get the rule that keeps category names unique, ignoring the category being updated.
     */
    protected function uniqueNameRule(): Unique
    {
        return parent::uniqueNameRule()->ignore($this->route('category'));
    }
}
