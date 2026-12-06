<?php

namespace App\Http\Requests\Admin;

use App\Models\PortfolioItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdatePortfolioItemRequest extends StorePortfolioItemRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('portfolioItem')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $item = $this->route('portfolioItem');

        $rules['slug'] = [
            'nullable',
            'string',
            'max:255',
            Rule::unique('portfolio_items', 'slug')->ignore($item instanceof PortfolioItem ? $item->getKey() : null),
        ];

        return $rules;
    }
}
