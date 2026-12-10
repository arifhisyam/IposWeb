<?php

namespace App\Services\Concerns;

use Illuminate\Validation\ValidationException;

trait FailsImport
{
    /** @param  array<int, string>  $errors */
    private function failImport(array $errors): never
    {
        $lines = array_slice($errors, 0, 20);
        if (count($errors) > 20) {
            $lines[] = '... dan '.(count($errors) - 20).' kesalahan lain.';
        }

        throw ValidationException::withMessages(['import' => implode("\n", $lines)]);
    }
}
