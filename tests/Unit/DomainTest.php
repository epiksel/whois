<?php

declare(strict_types=1);

namespace Epiksel\Whois\Tests\Unit;

use Epiksel\Whois\Domain;
use Epiksel\Whois\Exception\InvalidDomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DomainTest extends TestCase
{
    #[Test]
    public function itParsesASimpleDomain(): void {
        $domain = Domain::fromString('example.com');

        self::assertSame('example.com', $domain->ascii());
        self::assertSame('example', $domain->subDomain);
        self::assertSame('com', $domain->tld);
        self::assertSame(['com'], $domain->tldCandidates());
        self::assertFalse($domain->isIdn());
    }

    #[Test]
    public function itLowercasesAndStripsTheTrailingDot(): void {
        $domain = Domain::fromString('  WWW.Example.COM.  ');

        self::assertSame('www.example.com', $domain->ascii());
        self::assertSame('www', $domain->subDomain);
        self::assertSame('example.com', $domain->tld);
        self::assertSame(['example.com', 'com'], $domain->tldCandidates());
    }

    #[Test]
    public function itConvertsIdnToPunycode(): void {
        if (!function_exists('idn_to_ascii')) {
            self::markTestSkipped('ext-intl is not available.');
        }

        $domain = Domain::fromString('türkiye.com');

        self::assertSame('xn--trkiye-3ya.com', $domain->ascii());
        self::assertSame('türkiye.com', $domain->unicode);
        self::assertTrue($domain->isIdn());
    }

    #[Test]
    public function itAcceptsAlreadyPunycodedNames(): void {
        $domain = Domain::fromString('xn--trkiye-3ya.com');

        self::assertSame('xn--trkiye-3ya.com', $domain->ascii());
        self::assertFalse($domain->isIdn());
    }

    #[Test]
    public function itReturnsNullInsteadOfThrowing(): void {
        self::assertNull(Domain::tryFromString('not a domain'));
        self::assertNotNull(Domain::tryFromString('example.com'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidDomains(): iterable {
        yield 'empty' => [''];
        yield 'blank' => ['   '];
        yield 'single label' => ['localhost'];
        yield 'scheme' => ['https://example.com'];
        yield 'path' => ['example.com/path'];
        yield 'empty label' => ['example..com'];
        yield 'leading hyphen' => ['-example.com'];
        yield 'trailing hyphen' => ['example-.com'];
        yield 'underscore' => ['exa_mple.com'];
        yield 'label too long' => [str_repeat('a', 64) . '.com'];
    }

    #[Test]
    #[DataProvider('invalidDomains')]
    public function itRejectsInvalidDomains(string $input): void {
        $this->expectException(InvalidDomainException::class);

        Domain::fromString($input);
    }
}
