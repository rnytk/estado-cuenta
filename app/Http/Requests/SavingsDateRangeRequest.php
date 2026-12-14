<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavingsDateRangeRequest extends FormRequest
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
            'desde' => ['nullable', 'required_with:hasta', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'required_with:desde', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ];
    }

    /**
     * @return array{desde: ?string, hasta: ?string}
     */
    public function dateRange(): array
    {
        $validated = $this->validated();

        return [
            'desde' => $validated['desde'] ?? null,
            'hasta' => $validated['hasta'] ?? null,
        ];
    }
}
