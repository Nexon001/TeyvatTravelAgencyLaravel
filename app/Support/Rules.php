<?php

namespace App\Support;

use Closure;

/**
 * Validation rules shared by every form that takes a name, an email or a phone number,
 * so the same field is checked the same way everywhere.
 */
final class Rules
{
    /** No control characters: one line of plain text. */
    public const SINGLE_LINE = '/^[^\x00-\x1F\x7F]*$/u';

    /** Control characters are refused, except tab and line breaks, for text areas. */
    public const MULTI_LINE = '/^[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]*$/u';

    /** A real address: it must have a dot in the domain ("ana@example" is refused). */
    public const EMAIL_SHAPE = '/^[^@\s]+@[^@\s]+\.[A-Za-z]{2,}$/';

    /**
     * @return array<int, string>
     */
    public static function personName(int $max = 100): array
    {
        // At least one letter, so "123" or "---" is not accepted as a name.
        return ['required', 'string', 'min:2', 'max:'.$max, 'regex:'.self::SINGLE_LINE, 'regex:/\p{L}/u'];
    }

    /**
     * @return array<int, string>
     */
    public static function email(int $max = 100): array
    {
        return ['required', 'string', 'email:rfc', 'max:'.$max, 'regex:'.self::EMAIL_SHAPE];
    }

    /** The characters a phone number may contain: digits, spaces, dashes, dots, brackets and a +. */
    public const PHONE_CHARACTERS = '/^[0-9+()\-\s.]+$/';

    /**
     * A phone number with the number of digits set in config/agency.php (11 to 12 by default); spaces, dashes,
     * dots, brackets and a leading + are allowed and not counted.
     * The digits are counted in code, not with one clever pattern: simple patterns behave the same on every
     * PHP build, and the error message can say exactly what is wrong.
     *
     * @return array<int, mixed>
     */
    public static function phone(): array
    {
        return [
            // bail: show only the first problem, so "12345" is told it needs more digits, not that it has bad characters.
            'bail',
            'required',
            'string',
            'max:30',
            'regex:'.self::PHONE_CHARACTERS,
            function (string $attribute, mixed $value, Closure $fail): void {
                $min = (int) config('agency.phone_digits.min');
                $max = (int) config('agency.phone_digits.max');
                $digits = is_string($value) ? preg_match_all('/\d/', $value) : 0;

                if ($digits < $min || $digits > $max) {
                    $range = $min === $max ? 'exactly '.$min : $min.' to '.$max;

                    $fail('Enter a phone number of '.$range.' digits. Spaces, + and - are fine.');
                }
            },
        ];
    }
}
