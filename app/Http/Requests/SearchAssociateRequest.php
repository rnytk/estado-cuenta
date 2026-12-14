<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchAssociateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'criterio' => ['required', 'string', 'max:30', 'regex:/^[0-9 .-]+$/'],
        ];
    }

    public function criterio(): string
    {
        return str_replace([' ', '.', '-'], '', $this->string('criterio')->toString());
    }
}
