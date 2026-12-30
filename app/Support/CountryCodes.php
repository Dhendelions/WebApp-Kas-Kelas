<?php

namespace App\Support;

/**
 * Helper for international country calling codes and E.164 phone normalization.
 */
class CountryCodes
{
    /**
     * Return all supported country calling codes, with Indonesia (+62) as default first entry.
     *
     * @return array<int, array{code: string, name: string, name_en: string, dial_code: string, flag: string, example: string}>
     */
    public static function all(): array
    {
        return config('countries', []);
    }

    /**
     * Find a country definition by ISO alpha-2 code, falling back to Indonesia.
     *
     * @return array{code: string, name: string, name_en: string, dial_code: string, flag: string, example: string}
     */
    public static function findByIso(string $isoCode = 'ID'): array
    {
        $needle = strtoupper(trim($isoCode));

        foreach (self::all() as $country) {
            if ($country['code'] === $needle) {
                return $country;
            }
        }

        return self::all()[0] ?? [
            'code' => 'ID',
            'name' => 'Indonesia',
            'name_en' => 'Indonesia',
            'dial_code' => '+62',
            'flag' => '🇮🇩',
            'example' => '812 3456 7890',
        ];
    }

    /**
     * Find a country definition by calling code (e.g. '+62' or '62').
     *
     * @return array{code: string, name: string, name_en: string, dial_code: string, flag: string, example: string}|null
     */
    public static function findByDialCode(string $dialCode): ?array
    {
        $clean = '+' . preg_replace('/\D+/', '', $dialCode);

        foreach (self::all() as $country) {
            if ($country['dial_code'] === $clean) {
                return $country;
            }
        }

        return null;
    }

    /**
     * Resolve a country using optional ISO code and calling code, defaulting to Indonesia.
     *
     * @return array{code: string, name: string, name_en: string, dial_code: string, flag: string, example: string}
     */
    public static function resolve(?string $isoCode, ?string $dialCode): array
    {
        if ($isoCode) {
            $byIso = self::findByIso($isoCode);
            if (! $dialCode || $byIso['dial_code'] === '+' . preg_replace('/\D+/', '', $dialCode)) {
                return $byIso;
            }
        }

        if ($dialCode) {
            $byDial = self::findByDialCode($dialCode);
            if ($byDial !== null) {
                return $byDial;
            }
        }

        return self::findByIso('ID');
    }

    /**
     * Normalize a dial code and national phone number into E.164 format.
     * Removes spaces, hyphens, parentheses, and dots before normalizing.
     */
    public static function toE164(string $dialCode, string $nationalNumber): string
    {
        $trimmed = trim($nationalNumber);
        $cleanDialDigits = preg_replace('/\D+/', '', $dialCode);

        // If user pasted a full international number with '+', preserve international digits.
        if (str_starts_with($trimmed, '+')) {
            $fullDigits = preg_replace('/\D+/', '', $trimmed);
            return $fullDigits !== '' ? '+' . $fullDigits : '';
        }

        $cleanDigits = preg_replace('/\D+/', '', $trimmed);
        if ($cleanDigits === '') {
            return '';
        }

        // Strip leading international '00' prefix if entered.
        if (str_starts_with($cleanDigits, '00')) {
            $cleanDigits = substr($cleanDigits, 2);
            return $cleanDigits !== '' ? '+' . $cleanDigits : '';
        }

        // Strip domestic trunk '0' when combining with country calling code.
        if (str_starts_with($cleanDigits, '0')) {
            $cleanDigits = ltrim($cleanDigits, '0');
        }

        if ($cleanDialDigits !== '' && str_starts_with($cleanDigits, $cleanDialDigits) && strlen($cleanDigits) > strlen($cleanDialDigits) + 4) {
            $cleanDigits = substr($cleanDigits, strlen($cleanDialDigits));
        }

        if ($cleanDialDigits === '' || $cleanDigits === '') {
            return '';
        }

        return '+' . $cleanDialDigits . $cleanDigits;
    }

    /**
     * Validate ITU-T E.164 structure (+ followed by 7 to 15 digits, non-zero start).
     */
    public static function isValidE164(string $e164): bool
    {
        return preg_match('/^\+[1-9]\d{6,14}$/', $e164) === 1;
    }
}
