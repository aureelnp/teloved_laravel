<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreConversationRequest extends FormRequest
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
            'buyer_id' => ['required', 'integer', 'exists:users,id'],
            'seller_id' => ['required', 'integer', 'exists:users,id', 'different:buyer_id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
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
            'buyer_id.required' => 'Buyer wajib diisi.',
            'seller_id.required' => 'Seller wajib diisi.',
            'seller_id.different' => 'Buyer dan Seller tidak boleh sama.',
        ];
    }
}
