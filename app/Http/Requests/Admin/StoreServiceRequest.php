<?php

namespace App\Http\Requests\Admin;

use App\Models\Service;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreServiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Service::class) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->input('slug') ?: null,
            'is_featured' => $this->boolean('is_featured'),
            'features' => $this->features(),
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
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'tagline' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:4000'],
            'icon' => ['required', 'string', 'max:40'],
            'features' => ['required', 'array', 'min:1'],
            'features.*' => ['string', 'max:160'],
            'starting_price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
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
            'title.required' => 'Informe o nome do serviço.',
            'tagline.required' => 'Escreva uma frase de destaque.',
            'description.required' => 'Descreva o serviço.',
            'icon.required' => 'Selecione um ícone.',
            'features.required' => 'Informe pelo menos um item incluso.',
        ];
    }

    /**
     * Split the features input into an array.
     *
     * @return array<int, string>
     */
    private function features(): array
    {
        $features = $this->input('features');

        if (is_array($features)) {
            return array_values(array_filter($features));
        }

        return array_values(array_filter(array_map('trim', explode("\n", (string) $features))));
    }
}
