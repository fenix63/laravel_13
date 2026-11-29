<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
		$userId = $this->user()?->id;

		if ($userId === null) {
			return false;
		}

		foreach ((array)$this->input('items', []) as $item) {
			if ((int)($item['user_id'] ?? 0) !== $userId) {
				return false;
			}
		}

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
			'items' => ['required', 'array', 'min:1'],
			'items.*.user_id' => ['required', 'integer', Rule::in([$this->user()->id])],
			'items.*.name' => ['required', 'string', 'max:255'],
			'items.*.type' => ['required', Rule::in(['income', 'expense'])]
		];
	}
}
