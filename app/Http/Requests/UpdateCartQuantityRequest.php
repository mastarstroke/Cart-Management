<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartQuantityRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'quantity' => 'required|integer|min:0|max:999',
        ];
    }

    public function messages()
    {
        return [
            'quantity.required' => 'Quantity is required',
            'quantity.min' => 'Quantity cannot be negative',
            'quantity.max' => 'Quantity cannot exceed 999',
        ];
    }
}