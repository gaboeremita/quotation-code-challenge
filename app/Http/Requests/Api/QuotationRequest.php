<?php

namespace App\Http\Requests\Api;

use App\Enums\Currency;
use App\Rules\AgeRange;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuotationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'age' => ['required', 'string', 'regex:/^\d+(,\d+)*$/', new AgeRange],
            'currency_id' => ['required', Rule::enum(Currency::class)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'age.regex' => 'Ages must be a comma-separated list of integers (e.g., "28,35").',
            'currency_id.enum' => 'Currency must be one of: EUR, GBP, USD.',
        ];
    }
}
