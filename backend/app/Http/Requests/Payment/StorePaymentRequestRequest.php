<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan' => ['required', Rule::in(array_keys(config('plans')))],
            'method' => ['required', Rule::in(['vodafone_cash', 'instapay'])],
            'reference' => ['required', 'string', 'max:100'],
            'screenshot' => ['required', 'image', 'max:4096'],
        ];
    }
}
