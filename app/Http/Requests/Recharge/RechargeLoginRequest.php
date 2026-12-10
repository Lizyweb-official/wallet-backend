<?php

namespace App\Http\Requests\Recharge;

use Illuminate\Foundation\Http\FormRequest;

class RechargeLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }
}
