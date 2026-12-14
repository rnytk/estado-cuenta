<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function validateCode(string $codigo, string $pattern = '/^\d+$/'): string
    {
        $validated = validator(['codigo' => $codigo], [
            'codigo' => ['required', 'string', 'max:30', "regex:{$pattern}"],
        ])->validate();

        return $validated['codigo'];
    }
}
