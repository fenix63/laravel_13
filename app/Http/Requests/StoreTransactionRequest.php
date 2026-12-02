<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    /**
     * Транзакцию может создать только аутентифицированный пользователь.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Категория должна существовать и принадлежать текущему пользователю.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('user_id', $this->user()->id),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
