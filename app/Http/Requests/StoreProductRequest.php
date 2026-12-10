<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'sku' => ['nullable', 'string', 'max:50', 'unique:products,sku'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'initial_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
