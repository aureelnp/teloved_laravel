<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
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
            'method' => ['sometimes', 'string', Rule::in(['transfer', 'qris', 'e_wallet'])],
            'payment_status' => ['sometimes', 'required', 'string', Rule::in(['pending', 'paid', 'failed'])],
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
            'method.in' => 'Metode pembayaran harus transfer, qris, atau e_wallet.',
            'payment_status.in' => 'Status pembayaran harus pending, paid, atau failed.',
        ];
    }
}
