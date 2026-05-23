<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class AgeRange implements ValidationRule
{
    protected const int MIN_AGE = 18;

    protected const int MAX_AGE = 70;

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $ages = explode(',', (string) $value);

        foreach ($ages as $age) {
            $age = (int) $age;

            if ($age < self::MIN_AGE || $age > self::MAX_AGE) {
                $fail('Each age must be between {self::MIN_AGE} and {self::MAX_AGE}.');

                return;
            }
        }
    }
}
