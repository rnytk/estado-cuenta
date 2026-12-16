<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'criterio' => ['required', 'string', 'max:80', "regex:/^[\p{L}\p{N}\s.,'\\-&\/]+$/u"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'criterio.required' => 'Ingresa un código de asociado, DPI o nombre para continuar.',
            'criterio.max' => 'El criterio de búsqueda no puede exceder 80 caracteres.',
            'criterio.regex' => 'El criterio contiene caracteres no permitidos.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('criterio')) {
                    return;
                }

                $raw = trim($this->string('criterio')->toString());

                if (preg_match('/[\p{L}\p{N}]/u', $raw) !== 1) {
                    $validator->errors()->add('criterio', 'Ingresa un código de asociado, DPI o nombre válido.');

                    return;
                }

                if (! $this->isCodeOrDpi() && preg_match_all('/[\p{L}\p{N}]/u', $raw) < 2) {
                    $validator->errors()->add('criterio', 'Ingresa al menos 2 caracteres para buscar por nombre.');
                }
            },
        ];
    }

    public function isCodeOrDpi(): bool
    {
        $raw = trim($this->string('criterio')->toString());

        return preg_match('/^[0-9 .-]+$/', $raw) === 1 && preg_match('/\d/', $raw) === 1;
    }

    public function criterio(): string
    {
        $raw = trim($this->string('criterio')->toString());

        if ($this->isCodeOrDpi()) {
            return str_replace([' ', '.', '-'], '', $raw);
        }

        return preg_replace('/\s+/u', ' ', $raw) ?? $raw;
    }
}
