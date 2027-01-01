<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAidRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRequester() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'category_id' => [
                'required',
                // Only active categories may be used in request forms (FR11/TC09)
                Rule::exists('categories', 'category_id')->where('is_active', true),
            ],
            // max prevents int4 overflow in PostgreSQL (2,147,483,647) from
            // ever reaching the database as a 500-level error.
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'urgency_level' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'location' => ['required', 'string', 'max:1000'],
        ];
    }
}
