<?php

declare(strict_types=1);

namespace Phpner\Profiling\Tests;

use InvalidArgumentException;
use Phpner\Profiling\EmailFixture;
use PHPUnit\Framework\TestCase;

final class EmailFixtureTest extends TestCase
{
    public function testFixtureHasDocumentedDeterministicShape(): void
    {
        $first = EmailFixture::generate(100);
        $second = EmailFixture::generate(100);

        self::assertSame($first, $second);
        self::assertCount(100, $first);
        self::assertSame([
            'total' => 100,
            'unique_valid' => 50,
            'duplicate_valid' => 20,
            'empty' => 10,
            'invalid' => 10,
            'simple_shape_only' => 10,
        ], EmailFixture::profile(100));
    }

    public function testRowCountMustBeDivisibleByTen(): void
    {
        $this->expectException(InvalidArgumentException::class);

        EmailFixture::generate(101);
    }
}
