<?php

namespace App\Helpers;

class ValidationHelper
{
    /**
     * Check if email is valid format
     */
    public static function isValidEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Check if phone number is valid Nigerian format
     */
    public static function isValidNigerianPhone(string $phone): bool
    {
        // Nigerian phone: 11 digits starting with 0
        return preg_match('/^0[789][01]\d{8}$/', $phone) === 1;
    }

    /**
     * Check if password meets strength requirements
     */
    public static function isStrongPassword(string $password): bool
    {
        return strlen($password) >= 6;
    }

    /**
     * Sanitize name (remove special characters)
     */
    public static function sanitizeName(string $name): string
    {
        return preg_replace('/[^a-zA-Z\s-]/', '', $name);
    }
}