<?php

declare(strict_types=1);

namespace Epiksel\Whois\Tests\Unit;

use Epiksel\Whois\Domain;
use Epiksel\Whois\Registry\ServerDefinition;
use Epiksel\Whois\Registry\ServerRegistry;
use Epiksel\Whois\Status;
use Epiksel\Whois\Support\AvailabilityMatcher;
use Epiksel\Whois\Support\Text;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AvailabilityMatcherTest extends TestCase
{
    private static function server(?string $pattern = null, ?int $maxChars = null): ServerDefinition {
        return new ServerDefinition('test', 'whois.example.test', $pattern, $maxChars);
    }

    #[Test]
    public function itDetectsTheNotFoundPattern(): void {
        $status = AvailabilityMatcher::detect(
            self::server('Domain not found.'),
            Domain::fromString('example.test'),
            "No match for \"EXAMPLE.TEST\".\n>>> Domain not found.\n",
        );

        self::assertSame(Status::Available, $status);
    }

    #[Test]
    public function itDetectsARegisteredDomain(): void {
        $status = AvailabilityMatcher::detect(
            self::server('Domain not found.'),
            Domain::fromString('example.test'),
            "Domain Name: EXAMPLE.TEST\nRegistrar: Example Inc.\n",
        );

        self::assertSame(Status::Registered, $status);
    }

    #[Test]
    public function itMatchesPatternsAsPlainTextNotAsRegularExpressions(): void {
        // "Domain not found." as a regex would also match "Domain notXfound!".
        $status = AvailabilityMatcher::detect(
            self::server('Domain not found.'),
            Domain::fromString('example.test'),
            'Domain notXfound!',
        );

        self::assertSame(Status::Registered, $status);
    }

    #[Test]
    public function itMatchesCaseInsensitivelyAndAcrossLineBreaks(): void {
        $status = AvailabilityMatcher::detect(
            self::server('is available for registration'),
            Domain::fromString('example.test'),
            "example.test\nis   available\nfor registration\n",
        );

        self::assertSame(Status::Available, $status);
    }

    #[Test]
    public function itHonoursMaxChars(): void {
        $server = self::server(null, 50);

        self::assertSame(
            Status::Available,
            AvailabilityMatcher::detect($server, Domain::fromString('example.test'), 'example.test: not registered'),
        );

        self::assertSame(
            Status::Registered,
            AvailabilityMatcher::detect($server, Domain::fromString('example.test'), str_repeat('data ', 100)),
        );
    }

    #[Test]
    public function itReturnsUnknownWithoutAPattern(): void {
        self::assertSame(
            Status::Unknown,
            AvailabilityMatcher::detect(self::server(), Domain::fromString('example.test'), 'anything'),
        );
    }

    #[Test]
    public function itReturnsUnknownForAnEmptyAnswer(): void {
        self::assertSame(
            Status::Unknown,
            AvailabilityMatcher::detect(self::server('Available'), Domain::fromString('example.test'), "  \n"),
        );
    }

    #[Test]
    public function itConvertsBrokenUtf8WithoutLosingText(): void {
        $broken = "Domain: example.test\nOwner: \xC3\x28\n";

        $converted = Text::toUtf8($broken);

        self::assertTrue(mb_check_encoding($converted, 'UTF-8'));
        self::assertStringContainsString('Domain: example.test', $converted);
    }

    #[Test]
    public function itKeepsValidUtf8Untouched(): void {
        self::assertSame('Alan adı: örnek.test', Text::toUtf8('Alan adı: örnek.test'));
    }

    #[Test]
    public function itBuildsDefinitionsFromRegistryEntries(): void {
        $definition = ServerDefinition::fromArray('com', ['whois.verisign-grs.com', 'No match for']);

        self::assertSame('whois.verisign-grs.com', $definition->server);
        self::assertSame('No match for', $definition->notFoundPattern);
        self::assertNull($definition->maxChars);
        self::assertFalse($definition->isHttp());

        $maxChars = ServerDefinition::fromArray('xx', ['whois.example.test', 'MAXCHARS:200']);

        self::assertNull($maxChars->notFoundPattern);
        self::assertSame(200, $maxChars->maxChars);
    }

    #[Test]
    public function itResolvesTheMostSpecificRegistryEntry(): void {
        $registry = new ServerRegistry([
            'uk' => new ServerDefinition('uk', 'whois.nic.uk'),
            'co.uk' => new ServerDefinition('co.uk', 'whois.nic.co.uk'),
        ]);

        self::assertSame('whois.nic.co.uk', $registry->resolve(Domain::fromString('example.co.uk'))?->server);
        self::assertSame('whois.nic.uk', $registry->resolve(Domain::fromString('example.org.uk'))?->server);
        self::assertNull($registry->resolve(Domain::fromString('example.com')));
    }

    #[Test]
    public function itLoadsTheBundledRegistry(): void {
        $registry = ServerRegistry::default();

        self::assertGreaterThan(900, $registry->count());
        self::assertTrue($registry->has('com'));
        self::assertSame('whois.crsnic.net', $registry->get('com')?->server);
        self::assertNotNull($registry->get('tr'));
        self::assertFalse($registry->get('tr')?->isHttp());
    }
}
