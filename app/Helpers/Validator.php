<?php
declare(strict_types=1);

namespace App\Helpers;

final class Validator
{
    public const MIN_PASSWORD_LENGTH = 12;

    public static function cleanString(?string $value, int $maxLength = 255): string
    {
        $trimmed = trim((string) $value);
        $normalized = preg_replace('/\s+/u', ' ', $trimmed) ?? $trimmed;
        return mb_substr($normalized, 0, $maxLength, 'UTF-8');
    }

    public static function normalizeEmail(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    public static function isValidEmail(string $email): bool
    {
        if ($email === '' || strlen($email) > 254) {
            return false;
        }
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validates and normalizes US phone numbers to E.164 format (+1XXXXXXXXXX).
     * Accepts formats like 832-800-1805, (832) 800-1805, +1 832 800 1805, 8328001805.
     */
    public static function normalizeUsPhone(?string $input): ?string
    {
        $raw = trim((string) $input);
        if ($raw === '') {
            return null;
        }

        // Only allow digits, spaces, parentheses, dashes, dots, and optional leading +
        if (!preg_match('/^\+?[0-9\s().-]+$/', $raw)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $raw) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) !== 10) {
            return null;
        }

        // Standard NANP area code & exchange validation (first digit of area code and exchange 2-9)
        if ($digits[0] < '2' || $digits[3] < '2') {
            return null;
        }

        return '+1' . $digits;
    }

    public static function formatUsPhone(?string $normalized): string
    {
        $digits = preg_replace('/\D/', '', (string) $normalized) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6, 4));
        }
        return (string) $normalized;
    }

    /**
     * Optional ZIP code stored as a string to preserve leading zeros (e.g., 02138 or 02138-1234).
     */
    public static function normalizeZipCode(?string $input): ?string
    {
        $zip = trim((string) $input);
        if ($zip === '') {
            return '';
        }
        if (!preg_match('/^\d{5}(?:-\d{4})?$/', $zip)) {
            return null;
        }
        return $zip;
    }

    public static function isValidPassword(string $password): bool
    {
        return mb_strlen($password, 'UTF-8') >= self::MIN_PASSWORD_LENGTH && mb_strlen($password, 'UTF-8') <= 128;
    }

    public static function isValidNakshatra(string $star, array $allowedStars): bool
    {
        return in_array($star, $allowedStars, true);
    }

    public static function validateRegistration(array $input, bool $requirePassword = true): array
    {
        $errors = [];

        $firstName = self::cleanString($input['first_name'] ?? '', 80);
        $lastName = self::cleanString($input['last_name'] ?? '', 80);
        $email = self::normalizeEmail($input['email'] ?? '');
        $phone = self::normalizeUsPhone($input['phone'] ?? '');
        $street = self::cleanString($input['street_address'] ?? '', 180);
        $city = self::cleanString($input['city'] ?? '', 80);
        $state = self::cleanString($input['state'] ?? '', 60);
        $zip = self::normalizeZipCode($input['zip_code'] ?? '');
        $termsAccepted = !empty($input['terms_accepted']);

        if ($firstName === '') {
            $errors['first_name'] = 'First Name is required.';
        }
        if ($lastName === '') {
            $errors['last_name'] = 'Last Name is required.';
        }
        if (!self::isValidEmail($email)) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if ($phone === null) {
            $errors['phone'] = 'Please enter a valid 10-digit US phone number.';
        }
        if ($zip === null) {
            $errors['zip_code'] = 'Please enter a valid US ZIP Code (e.g., 77498 or 02138-1234).';
        }
        if (!$termsAccepted) {
            $errors['terms_accepted'] = 'You must agree to the Terms and Privacy Policy.';
        }

        $password = (string) ($input['password'] ?? '');
        $confirmPassword = (string) ($input['confirm_password'] ?? '');

        if ($requirePassword) {
            if (!self::isValidPassword($password)) {
                $errors['password'] = 'Password must be at least ' . self::MIN_PASSWORD_LENGTH . ' characters long.';
            }
            if ($password !== $confirmPassword) {
                $errors['confirm_password'] = 'Confirm Password must match Password.';
            }
        }

        return [
            'errors' => $errors,
            'data' => [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone ?? '',
                'street_address' => $street !== '' ? $street : null,
                'city' => $city !== '' ? $city : null,
                'state' => $state !== '' ? $state : null,
                'zip_code' => ($zip !== null && $zip !== '') ? $zip : null,
                'password' => $password,
            ],
        ];
    }

    public static function validateProfileUpdate(array $input): array
    {
        $errors = [];

        $firstName = self::cleanString($input['first_name'] ?? '', 80);
        $lastName = self::cleanString($input['last_name'] ?? '', 80);
        $phone = self::normalizeUsPhone($input['phone'] ?? '');
        $street = self::cleanString($input['street_address'] ?? '', 180);
        $city = self::cleanString($input['city'] ?? '', 80);
        $state = self::cleanString($input['state'] ?? '', 60);
        $zip = self::normalizeZipCode($input['zip_code'] ?? '');

        if ($firstName === '') {
            $errors['first_name'] = 'First Name is required.';
        }
        if ($lastName === '') {
            $errors['last_name'] = 'Last Name is required.';
        }
        if ($phone === null) {
            $errors['phone'] = 'Please enter a valid 10-digit US phone number.';
        }
        if ($zip === null) {
            $errors['zip_code'] = 'Please enter a valid US ZIP Code (e.g., 77498 or 02138-1234).';
        }

        return [
            'errors' => $errors,
            'data' => [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'phone' => $phone ?? '',
                'street_address' => $street !== '' ? $street : null,
                'city' => $city !== '' ? $city : null,
                'state' => $state !== '' ? $state : null,
                'zip_code' => ($zip !== null && $zip !== '') ? $zip : null,
            ],
        ];
    }

public static function validateFamilyMember(array $input, array $nakshatras, array $rashis = []): array
    {
        $errors = [];

        $memberName = trim((string) ($input['member_name'] ?? ''));
        if ($memberName === '') {
            $errors['member_name'] = 'Name is required.';
        } elseif (mb_strlen($memberName, 'UTF-8') > 120) {
            $errors['member_name'] = 'Name must be 120 characters or fewer.';
        }

        $relationship = trim((string) ($input['relationship'] ?? ''));
        if ($relationship !== '' && mb_strlen($relationship, 'UTF-8') > 80) {
            $errors['relationship'] = 'Relation must be 80 characters or fewer.';
        }

        $birthStar = trim((string) ($input['birth_star'] ?? ''));
        if ($birthStar === '' || !in_array($birthStar, $nakshatras, true)) {
            $errors['birth_star'] = 'Please select a valid Birth Star.';
        }

        $gothra = trim((string) ($input['gothra'] ?? ''));
        if ($gothra !== '' && mb_strlen($gothra, 'UTF-8') > 100) {
            $errors['gothra'] = 'Gothra must be 100 characters or fewer.';
        }

        $rashi = trim((string) ($input['rashi'] ?? ''));
        if ($rashi !== '') {
            $allowedRashis = !empty($rashis) ? array_keys($rashis) : [];
            if (!empty($allowedRashis) && !in_array($rashi, $allowedRashis, true)) {
                $errors['rashi'] = 'Please select a valid Rashi.';
            }
        }

        return [
            'data' => [
                'member_name'  => $memberName,
                'relationship' => $relationship !== '' ? $relationship : null,
                'birth_star'   => $birthStar,
                'gothra'       => $gothra !== '' ? $gothra : null,
                'rashi'        => $rashi !== '' ? $rashi : null,
            ],
            'errors' => $errors,
        ];
    }
}
