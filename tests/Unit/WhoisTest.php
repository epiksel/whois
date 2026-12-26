<?php

declare(strict_types=1);

namespace Epiksel\Whois\Tests\Unit;

use Epiksel\Whois\Exception\ConnectionException;
use Epiksel\Whois\Exception\InvalidDomainException;
use Epiksel\Whois\Exception\UnsupportedTldException;
use Epiksel\Whois\Registry\ServerDefinition;
use Epiksel\Whois\Registry\ServerRegistry;
use Epiksel\Whois\Status;
use Epiksel\Whois\Tests\Fixtures\FakeTransport;
use Epiksel\Whois\Whois;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WhoisTest extends TestCase
{
    private static function registry(): ServerRegistry {
        return new ServerRegistry([
            'com' => new ServerDefinition('com', 'whois.verisign-grs.com', 'No match for'),
            'test' => new ServerDefinition('test', 'whois.nic.test', 'is available'),
            'http' => new ServerDefinition('http', 'https://whois.example.test/?domain=', 'not found'),
        ]);
    }

    private static function whois(FakeTransport $socket, ?FakeTransport $http = null): Whois {
        return new Whois(self::registry(), $socket, $http ?? FakeTransport::answering('not found'), 2.5);
    }

    #[Test]
    public function itReturnsTheRegistryAnswer(): void {
        $socket = FakeTransport::answering("Domain Name: EXAMPLE.COM\nRegistrar: Example Inc.\n");

        $response = self::whois($socket)->lookup('example.com');

        self::assertSame("Domain Name: EXAMPLE.COM\nRegistrar: Example Inc.", $response->text());
        self::assertSame('example.com', $response->domainName());
        self::assertSame('whois.verisign-grs.com', $response->server->server);
        self::assertSame(Status::Registered, $response->status);
        self::assertTrue($response->isRegistered());
        self::assertFalse($response->isAvailable());
        self::assertSame([['domain' => 'example.com', 'server' => 'whois.verisign-grs.com', 'timeout' => 2.5]], $socket->calls);
    }

    #[Test]
    public function itDetectsAnAvailableDomain(): void {
        $response = self::whois(FakeTransport::answering('No match for "EXAMPLE.COM".'))->lookup('example.com');

        self::assertTrue($response->isAvailable());
        self::assertTrue(self::whois(FakeTransport::answering('No match for "EXAMPLE.COM".'))->isAvailable('example.com'));
    }

    #[Test]
    public function itUsesTheHttpTransportForHttpServers(): void {
        $socket = FakeTransport::answering('should not be used');
        $http = FakeTransport::answering('<html><body>example.http: not found</body></html>');

        $response = self::whois($socket, $http)->lookup('example.http');

        self::assertSame([], $socket->calls);
        self::assertCount(1, $http->calls);
        self::assertSame(Status::Available, $response->status);
    }

    #[Test]
    public function itAcceptsADomainInstance(): void {
        $whois = self::whois(FakeTransport::answering('No match for'));

        self::assertSame('example.com', $whois->lookup(\Epiksel\Whois\Domain::fromString('example.com'))->domainName());
    }

    #[Test]
    public function itThrowsForAnInvalidDomain(): void {
        $this->expectException(InvalidDomainException::class);

        self::whois(FakeTransport::answering('x'))->lookup('not a domain');
    }

    #[Test]
    public function itThrowsForAnUnknownTld(): void {
        $this->expectException(UnsupportedTldException::class);

        self::whois(FakeTransport::answering('x'))->lookup('example.unknown');
    }

    #[Test]
    public function itPropagatesConnectionFailures(): void {
        $this->expectException(ConnectionException::class);

        self::whois(FakeTransport::failing())->lookup('example.com');
    }

    #[Test]
    public function itReturnsNullFromTryLookupOnFailure(): void {
        $whois = self::whois(FakeTransport::failing());

        self::assertNull($whois->tryLookup('example.com'));
        self::assertNull($whois->tryLookup('not a domain'));
        self::assertNull($whois->tryLookup('example.unknown'));
    }

    #[Test]
    public function itExposesHtmlAndLines(): void {
        $response = self::whois(FakeTransport::answering("Domain: example.com\n\nRegistrar: A & B\n"))->lookup('example.com');

        self::assertSame(['Domain: example.com', 'Registrar: A & B'], $response->lines());
        self::assertStringContainsString('Registrar: A &amp; B', $response->html());
        self::assertStringContainsString('<br>', $response->html());
    }

    #[Test]
    public function itFollowsReferralsWhenEnabled(): void {
        $socket = FakeTransport::answering(
            "Domain Name: EXAMPLE.COM\n   Registrar WHOIS Server: whois.example-registrar.com\n",
            "Domain Name: EXAMPLE.COM\nRegistrar: Example Inc.\n",
        );

        $whois = new Whois(self::registry(), $socket, FakeTransport::answering(''), 2.5, followReferrals: true);

        $response = $whois->lookup('example.com');

        self::assertSame('whois.example-registrar.com', $response->referralServer);
        self::assertStringContainsString('Registrar: Example Inc.', $response->text());
        self::assertStringContainsString('Registrar WHOIS Server', $response->registryText());
        self::assertCount(2, $socket->calls);
        self::assertSame('whois.example-registrar.com', $socket->calls[1]['server']);
    }

    #[Test]
    public function itKeepsTheRegistryAnswerWhenTheReferralFails(): void {
        $socket = FakeTransport::answering(
            "Domain Name: EXAMPLE.COM\n   Registrar WHOIS Server: whois.example-registrar.com\n",
            '',
        );

        $whois = new Whois(self::registry(), $socket, FakeTransport::answering(''), 2.5, followReferrals: true);
        $response = $whois->lookup('example.com');

        self::assertSame('whois.example-registrar.com', $response->referralServer);
        self::assertStringContainsString('Registrar WHOIS Server', $response->text());
    }

    #[Test]
    public function itDoesNotFollowReferralsByDefault(): void {
        $socket = FakeTransport::answering("Domain Name: EXAMPLE.COM\n   Registrar WHOIS Server: whois.example-registrar.com\n");

        $response = self::whois($socket)->lookup('example.com');

        self::assertNull($response->referralServer);
        self::assertCount(1, $socket->calls);
        self::assertSame($response->text(), $response->registryText());
    }

    #[Test]
    public function itRejectsANonPositiveTimeout(): void {
        $this->expectException(\InvalidArgumentException::class);

        new Whois(self::registry(), timeout: 0.0);
    }
}
