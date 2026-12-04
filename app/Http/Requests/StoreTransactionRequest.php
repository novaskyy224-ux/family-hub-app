<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $family = $this->route('family');

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('finance_categories', 'id')
                    ->where('family_id', $family?->id),
            ],
            'type' => [
                'required',
                Rule::in(['income', 'expense']),
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'transaction_date' => [
                'required',
                'date',
            ],
        ];
    }
}
