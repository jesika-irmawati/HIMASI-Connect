<?php

namespace App\Http\Middleware;

use App\Support\TextSanitizer;
use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;

class TrimStrings extends Middleware
{
    /**
     * The names of the attributes that should not be sanitized.
     *
     * Password fields are excluded so a valid password is never altered.
     *
     * @var array<int, string>
     */
    protected $except = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Sanitize the given string value before validation.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    protected function transform($key, $value)
    {
        $attribute = str_contains($key, '.')
            ? substr($key, strrpos($key, '.') + 1)
            : $key;

        if (in_array($attribute, $this->except, true) || ! is_string($value)) {
            return $value;
        }

        return TextSanitizer::clean($value);
    }
}
