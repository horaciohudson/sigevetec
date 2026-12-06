<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInstitutionalSectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('institutional_content.update') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_\-]+$/'],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:10000'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'settings' => ['nullable', 'array'],
            'settings.points' => ['nullable', 'array'],
            'settings.points.*' => ['nullable', 'string', 'max:255'],
            'settings.tags' => ['nullable', 'array'],
            'settings.tags.*' => ['nullable', 'string', 'max:255'],
            'settings.mission' => ['nullable', 'string', 'max:3000'],
            'settings.vision' => ['nullable', 'string', 'max:3000'],
            'settings.differences' => ['nullable', 'array'],
            'settings.differences.*.title' => ['required', 'string', 'max:255'],
            'settings.differences.*.description' => ['required', 'string', 'max:1000'],
            'settings.differences.*.icon' => ['nullable', 'string', 'max:80'],
            'settings.differences.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'settings.differences.*.is_visible' => ['nullable', 'boolean'],
            'settings.specialties' => ['nullable', 'array'],
            'settings.specialties.*.title' => ['required', 'string', 'max:255'],
            'settings.specialties.*.description' => ['required', 'string', 'max:1000'],
            'settings.specialties.*.icon' => ['nullable', 'string', 'max:80'],
            'settings.specialties.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'settings.specialties.*.is_visible' => ['nullable', 'boolean'],
            'settings.statistics' => ['nullable', 'array'],
            'settings.statistics.*.title' => ['required', 'string', 'max:255'],
            'settings.statistics.*.value' => ['required', 'string', 'max:120'],
            'settings.statistics.*.description' => ['nullable', 'string', 'max:255'],
            'settings.statistics.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'settings.statistics.*.is_visible' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_enabled' => ['required', 'boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }
}
