<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWishlistRequest extends FormRequest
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
        $wishlist = $this->route('wishlist');
        $userId = $this->input('user_id', $wishlist?->user_id);

        return [
            'user_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
            'product_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:products,id',
                Rule::unique('wishlists', 'product_id')
                    ->where('user_id', $userId)
                    ->ignore($wishlist),
            ],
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
            'user_id.exists' => 'User tidak ditemukan.',
            'product_id.exists' => 'Produk tidak ditemukan.',
            'product_id.unique' => 'Produk ini sudah ada di wishlist Anda.',
        ];
    }
}
