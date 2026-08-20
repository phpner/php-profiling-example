<?php

declare(strict_types=1);

namespace Phpner\Profiling\Tests;

use Phpner\Profiling\EmailFixture;
use Phpner\Profiling\EmailNormalizer;
use PHPUnit\Framework\TestCase;

final class EmailNormalizerTest extends TestCase
{
    public function testArrayUniqueAndSetAreEquivalentForStrictValidation(): void
    {
        $rows = [
            ['email' => ' Alice@Example.com '],
            ['email' => 'alice@example.com'],
            ['email' => 'bob@example.com'],
            ['email' => '.shape@example.com'],
            ['email' => 'not-an-email'],
            ['email' => ''],
            [],
        ];
        $validator = EmailNormalizer::validateWithFilter(...);

        $baseline = EmailNormalizer::withArrayUnique($rows, $validator);
        $set = EmailNormalizer::withSet($rows, $validator);

        self::assertSame(['alice@example.com', 'bob@example.com'], $baseline);
        self::assertSame($baseline, $set);
    }

    public function testSimpleShapeIsExplicitlyNotEquivalent(): void
    {
        $rows = [['email' => '.alice@example.com']];

        self::assertSame([], EmailNormalizer::withSet(
            $rows,
            EmailNormalizer::validateWithFilter(...),
        ));
        self::assertSame(['.alice@example.com'], EmailNormalizer::withSet(
            $rows,
            EmailNormalizer::validateSimpleShape(...),
        ));
    }

    public function testFixtureProducesExpectedStrictAndShapeCounts(): void
    {
        $rows = EmailFixture::generate(100);
        $strict = EmailNormalizer::withSet($rows, EmailNormalizer::validateWithFilter(...));
        $shape = EmailNormalizer::withSet($rows, EmailNormalizer::validateSimpleShape(...));

        self::assertCount(50, $strict);
        self::assertCount(60, $shape);
    }
}
