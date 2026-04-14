<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplyCouponRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'coupon_code' => 'required|string|max:50',
        ];
    }

    public function messages()
    {
        return [
            'coupon_code.required' => 'Coupon code is required',
        ];
    }
}