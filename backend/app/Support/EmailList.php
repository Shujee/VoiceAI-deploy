<?php

namespace App\Support;

// businesses.notification_email holds one address or several, separated by
// commas (semicolons and new lines are accepted too, since people paste both).
class EmailList
{
    /** @return string[] */
    public static function parse(?string $value): array
    {
        $parts = preg_split('/[,;\r\n]+/', $value ?? '');

        return array_values(array_unique(array_filter(array_map('trim', $parts), 'strlen')));
    }

    // Validation rule: every address in the list has to be valid.
    public static function rule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            foreach (self::parse(is_string($value) ? $value : null) as $email) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL))
                    $fail("\"{$email}\" is not a valid email address.");
            }
        };
    }
}
