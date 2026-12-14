<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHomeSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('institutional_content.create') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'key' => [
                'required',
                'string',
                'max:80',
                'regex:/^[a-z0-9_\-]+$/',
                Rule::unique('site_sections', 'key')->where('page', 'home'),
            ],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:10000'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'settings' => ['nullable', 'array'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_enabled' => ['required', 'boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'key.unique' => 'Esta chave já está em uso nesta página. A chave identifica a finalidade da seção (por exemplo: hero, services ou products) e deve ser única dentro da página. Para criar outra seção: informe uma chave diferente. Ajuste a ordem de exibição no campo Ordem, se necessário. Alterar apenas a ordem não permite reutilizar uma chave já cadastrada.',
        ];
    }
}
