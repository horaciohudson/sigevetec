<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectCategory;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->input('slug') ?: null,
            'is_featured' => $this->boolean('is_featured'),
            'stack' => $this->stack(),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160'],
            'client' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::enum(ProjectCategory::class)],
            'summary' => ['required', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:8000'],
            'stack' => ['required', 'array', 'min:1'],
            'stack.*' => ['string', 'max:40'],
            'year' => ['required', 'integer', 'between:1990,2100'],
            'url' => ['nullable', 'url', 'max:255'],
            'is_featured' => ['boolean'],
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
            'title.required' => 'Informe o nome do projeto.',
            'client.required' => 'Informe o cliente.',
            'category.required' => 'Selecione a categoria.',
            'summary.required' => 'Escreva um resumo do projeto.',
            'description.required' => 'Descreva o projeto.',
            'stack.required' => 'Informe pelo menos uma tecnologia.',
            'year.required' => 'Informe o ano de entrega.',
            'url.url' => 'Informe uma URL válida.',
        ];
    }

    /**
     * Split the technologies input into an array.
     *
     * @return array<int, string>
     */
    private function stack(): array
    {
        $stack = $this->input('stack');

        if (is_array($stack)) {
            return array_values(array_filter($stack));
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $stack))));
    }
}
