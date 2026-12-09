<?php

namespace App\Http\Requests\Admin;

use App\Models\PortfolioCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePortfolioCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('portfolio.update') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('portfolioCategory');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('portfolio_categories', 'slug')->ignore(
                    $category instanceof PortfolioCategory ? $category->getKey() : null,
                ),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
            'is_published' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->input('slug') ?: null,
            'sort_order' => $this->integer('sort_order', 0),
            'is_published' => $this->boolean('is_published'),
        ]);
    }
}
