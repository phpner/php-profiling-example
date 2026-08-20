<?php

declare(strict_types=1);

namespace Phpner\Profiling;

use InvalidArgumentException;

final class EmailFixture
{
    public const DEFAULT_ROW_COUNT = 200_000;

    /**
     * Generate an interleaved, deterministic fixture with documented categories.
     *
     * @return list<array{email: string}>
     */
    public static function generate(int $rowCount = self::DEFAULT_ROW_COUNT): array
    {
        self::assertValidRowCount($rowCount);

        $rows = [];
        $blocks = intdiv($rowCount, 10);

        for ($block = 0; $block < $blocks; $block++) {
            for ($offset = 0; $offset < 5; $offset++) {
                $identifier = $block * 5 + $offset;
                $rows[] = ['email' => " User{$identifier}@Example.com "];
            }

            for ($offset = 0; $offset < 2; $offset++) {
                $identifier = $block * 2 + $offset;
                $rows[] = ['email' => " user{$identifier}@example.com "];
            }

            $rows[] = ['email' => $block % 2 === 0 ? '' : '   '];
            $rows[] = ['email' => "invalid-value-{$block}"];
            $rows[] = ['email' => ".shape{$block}@example.com"];
        }

        return $rows;
    }

    /**
     * @return array{
     *     total: int,
     *     unique_valid: int,
     *     duplicate_valid: int,
     *     empty: int,
     *     invalid: int,
     *     simple_shape_only: int
     * }
     */
    public static function profile(int $rowCount = self::DEFAULT_ROW_COUNT): array
    {
        self::assertValidRowCount($rowCount);

        return [
            'total' => $rowCount,
            'unique_valid' => intdiv($rowCount, 2),
            'duplicate_valid' => intdiv($rowCount, 5),
            'empty' => intdiv($rowCount, 10),
            'invalid' => intdiv($rowCount, 10),
            'simple_shape_only' => intdiv($rowCount, 10),
        ];
    }

    private static function assertValidRowCount(int $rowCount): void
    {
        if ($rowCount < 10 || $rowCount % 10 !== 0) {
            throw new InvalidArgumentException('Row count must be at least 10 and divisible by 10.');
        }
    }
}
