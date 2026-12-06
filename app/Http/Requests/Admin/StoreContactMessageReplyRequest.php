<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactMessageReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('messages.update') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:1', 'max:10000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'subject.required' => 'Informe o assunto da resposta.',
            'subject.max' => 'O assunto deve ter no máximo 180 caracteres.',
            'body.required' => 'Informe o corpo da resposta.',
            'body.max' => 'A resposta deve ter no máximo 10.000 caracteres.',
        ];
    }
}
