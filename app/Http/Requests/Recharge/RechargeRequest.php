<?php

namespace App\Http\Requests\Recharge;

use Illuminate\Foundation\Http\FormRequest;

class RechargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'password' => ['required', 'string'],
        ];
    }
}
