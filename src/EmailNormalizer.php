<?php

declare(strict_types=1);

namespace Phpner\Profiling;

final class EmailNormalizer
{
    /**
     * Build a list and deduplicate it after validation.
     *
     * @param iterable<array{email?: mixed}> $rows
     * @param callable(string): bool $validator
     * @return list<string>
     */
    public static function withArrayUnique(iterable $rows, callable $validator): array
    {
        $emails = [];

        foreach ($rows as $row) {
            $email = self::normalize($row);

            if ($email !== null && $validator($email)) {
                $emails[] = $email;
            }
        }

        return array_values(array_unique($emails, SORT_STRING));
    }

    /**
     * Deduplicate during validation with normalized emails as map keys.
     *
     * @param iterable<array{email?: mixed}> $rows
     * @param callable(string): bool $validator
     * @return list<string>
     */
    public static function withSet(iterable $rows, callable $validator): array
    {
        $set = [];

        foreach ($rows as $row) {
            $email = self::normalize($row);

            if ($email !== null && $validator($email)) {
                $set[$email] = true;
            }
        }

        return array_keys($set);
    }

    public static function validateWithFilter(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * This is deliberately a loose shape check, not an equivalent email validator.
     */
    public static function validateSimpleShape(string $email): bool
    {
        return preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email) === 1;
    }

    /**
     * @param array{email?: mixed} $row
     */
    private static function normalize(array $row): ?string
    {
        $value = $row['email'] ?? null;

        if (!is_string($value)) {
            return null;
        }

        $email = strtolower(trim($value));

        return $email === '' ? null : $email;
    }
}
