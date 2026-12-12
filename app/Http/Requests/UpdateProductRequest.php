<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:150'],
            'price' => ['sometimes', 'required', 'numeric', 'regex:/^\d+(\.\d{1,2})?$/', 'min:0', 'max:'.config('koperasi.max_price')],
            'sku' => ['sometimes', 'required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('products', 'sku')->ignore($this->route('product'))],
            'stock' => ['prohibited'],
        ];
    }
}
