<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Storage;

class validCountryCode implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $path = database_path('data/countries.json');

        if (!file_exists($path) || !is_readable($path)) {
            $fail('No se pudo acceder al listado de países.');
            return;
        }
    
        $countries = json_decode(file_get_contents($path), true);
    
        if (!is_array($countries)) {
            $fail('No se pudo procesar el listado de países.');
            return;
        }
    
        $exists = collect($countries)->contains('code', $value);
    
        if (!$exists) {
            $fail('El código de país no es válido.');
        }
    }
}
