<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Keeps phone numbers, email addresses, links and social handles out of public profile text.
 */
class NoContactDetails implements ValidationRule
{
    private const string Pattern = '~\S+@\S+\.\S+|https?://|www\.|(?<!\w)@\w{3,}|(?:\+|\b)\d(?:[\s().-]*\d){8,}~iu';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match(self::Pattern, $value) === 1) {
            $fail('Please leave out phone numbers, email addresses, links and social accounts. You can share them privately once you both agree.');
        }
    }
}
