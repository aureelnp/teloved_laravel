<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['pending', 'paid', 'processing', 'shipped', 'delivered', 'completed', 'cancelled']),
            ],
            'shipping_address' => ['sometimes', 'required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'Status pesanan tidak valid.',
            'shipping_address.min' => 'Alamat pengiriman minimal 5 karakter.',
        ];
    }
}
