<?php

namespace App\Http\Requests\Admin;

use App\Enums\PortfolioItemType;
use App\Enums\PortfolioStatus;
use App\Models\PortfolioItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePortfolioItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', PortfolioItem::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', 'exists:portfolio_items,id'],
            'category_id' => ['nullable', 'integer', 'exists:portfolio_categories,id'],
            'type' => ['required', Rule::enum(PortfolioItemType::class)],
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:portfolio_items,slug'],
            'short_description' => ['required', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:10000'],
            'technologies' => ['nullable', 'array'],
            'technologies.*' => ['string', 'max:80'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:160'],
            'status' => ['required', Rule::enum(PortfolioStatus::class)],
            'demo_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'documentation_url' => ['nullable', 'url', 'max:255'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->validateParentRules($validator);
        }];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->input('slug') ?: null,
            'technologies' => $this->arrayInput('technologies'),
            'features' => $this->arrayInput('features'),
            'is_published' => $this->boolean('is_published'),
            'is_featured' => $this->boolean('is_featured'),
            'sort_order' => $this->integer('sort_order', 0),
        ]);
    }

    protected function validateParentRules(Validator $validator): void
    {
        $type = PortfolioItemType::tryFrom((string) $this->input('type'));
        $parent = $this->filled('parent_id')
            ? PortfolioItem::query()->find($this->integer('parent_id'))
            : null;

        if ($type === PortfolioItemType::Product && $this->filled('parent_id')) {
            $validator->errors()->add('parent_id', 'Produtos não podem possuir item pai.');
        }

        if ($type === PortfolioItemType::Module && $parent === null && $this->filled('parent_id')) {
            $validator->errors()->add('parent_id', 'O item pai informado não existe.');
        }

        if ($type === PortfolioItemType::Module && ! $this->filled('parent_id')) {
            $validator->errors()->add('parent_id', 'Módulos devem estar vinculados a um produto.');
        }

        if ($type === PortfolioItemType::Module && $parent?->type !== PortfolioItemType::Product) {
            $validator->errors()->add('parent_id', 'Módulos devem estar vinculados diretamente a um produto.');
        }
    }

    /**
     * @return array<int, string>|null
     */
    private function arrayInput(string $key): ?array
    {
        $value = $this->input($key);

        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', $value)));
        }

        return array_values(array_filter(array_map('trim', preg_split('/[,\r\n]+/', (string) $value) ?: [])));
    }
}
