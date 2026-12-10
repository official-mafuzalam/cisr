<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class UniversityEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domains = config('cisrs.university_email_domains', []);

        if ($domains === []) {
            $fail('University email domains have not been configured. Contact the administrator.');

            return;
        }

        $domain = Str::lower(Str::afterLast((string) $value, '@'));

        if (! in_array($domain, $domains, true)) {
            $fail('Use an email address from an approved university domain.');
        }
    }
}
