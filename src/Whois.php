<?php

declare(strict_types=1);

namespace Epiksel\Whois;

use Epiksel\Whois\Exception\ConnectionException;
use Epiksel\Whois\Exception\InvalidDomainException;
use Epiksel\Whois\Exception\UnsupportedTldException;
use Epiksel\Whois\Registry\ServerDefinition;
use Epiksel\Whois\Registry\ServerRegistry;
use Epiksel\Whois\Support\AvailabilityMatcher;
use Epiksel\Whois\Support\Referral;
use Epiksel\Whois\Support\Text;
use Epiksel\Whois\Transport\HttpTransport;
use Epiksel\Whois\Transport\SocketTransport;
use Epiksel\Whois\Transport\Transport;

/**
 * Entry point of the library.
 *
 * ```php
 * $whois = Whois::create();
 * $response = $whois->lookup('example.com');
 *
 * echo $response->text();
 * $response->isAvailable(); // bool
 * ```
 */
final class Whois
{
    public const string VERSION = '2.0.0';

    private readonly ServerRegistry $registry;

    private readonly Transport $socketTransport;

    private readonly Transport $httpTransport;

    private readonly float $timeout;

    private readonly bool $followReferrals;

    public function __construct(
        ?ServerRegistry $registry = null,
        ?Transport $socketTransport = null,
        ?Transport $httpTransport = null,
        float $timeout = 10.0,
        bool $followReferrals = false,
    ) {
        if ($timeout <= 0) {
            throw new \InvalidArgumentException('Timeout must be greater than zero.');
        }

        $this->registry = $registry ?? ServerRegistry::default();
        $this->socketTransport = $socketTransport ?? new SocketTransport();
        $this->httpTransport = $httpTransport ?? new HttpTransport();
        $this->timeout = $timeout;
        $this->followReferrals = $followReferrals;
    }

    /**
     * Convenience factory: bundled registry, default transports.
     *
     * @param string|null $serversFile Alternative registry file, defaults to `resources/servers.json`.
     * @param bool        $followReferrals Repeat the query at the registrar WHOIS server named in a thin answer.
     */
    public static function create(?string $serversFile = null, float $timeout = 10.0, bool $followReferrals = false): self {
        return new self(
            registry: $serversFile === null ? ServerRegistry::default() : ServerRegistry::fromFile($serversFile),
            timeout: $timeout,
            followReferrals: $followReferrals,
        );
    }

    /**
     * Asks the registry about a domain.
     *
     * @throws InvalidDomainException  when the domain name is malformed
     * @throws UnsupportedTldException when no WHOIS server is known for the TLD
     * @throws ConnectionException     when the registry cannot be reached
     */
    public function lookup(string|Domain $domain): Response {
        $parsed = $domain instanceof Domain ? $domain : Domain::fromString($domain);

        $server = $this->registry->resolve($parsed);

        if ($server === null) {
            throw new UnsupportedTldException(sprintf('No WHOIS server for ".%s" in the registry.', $parsed->tld));
        }

        $registryText = Text::toUtf8(trim($this->query($parsed, $server)));
        $status = AvailabilityMatcher::detect($server, $parsed, $registryText);

        $referralServer = null;
        $text = $registryText;

        if ($this->followReferrals && $status === Status::Registered) {
            $referral = Referral::detect($registryText);

            if ($referral !== null) {
                $referralServer = $referral;
                $text = $this->queryReferral($parsed, $referral, $registryText);
            }
        }

        return new Response(
            domain: $parsed,
            server: $server,
            text: $text,
            status: $status,
            referralServer: $referralServer,
            registryText: $referralServer === null ? null : $registryText,
        );
    }

    /**
     * Same as lookup(), but returns null instead of throwing on invalid input,
     * an unknown TLD or a network failure.
     */
    public function tryLookup(string|Domain $domain): ?Response {
        try {
            return $this->lookup($domain);
        } catch (InvalidDomainException|UnsupportedTldException|ConnectionException) {
            return null;
        }
    }

    /**
     * True when the registry answers with its "not registered" pattern.
     *
     * @throws InvalidDomainException|UnsupportedTldException|ConnectionException
     */
    public function isAvailable(string|Domain $domain): bool {
        return $this->lookup($domain)->isAvailable();
    }

    /**
     * @throws InvalidDomainException|UnsupportedTldException|ConnectionException
     */
    public function isRegistered(string|Domain $domain): bool {
        return $this->lookup($domain)->isRegistered();
    }

    public function registry(): ServerRegistry {
        return $this->registry;
    }

    public function timeout(): float {
        return $this->timeout;
    }

    public function followsReferrals(): bool {
        return $this->followReferrals;
    }

    private function query(Domain $domain, ServerDefinition $server): string {
        $transport = $server->isHttp() ? $this->httpTransport : $this->socketTransport;

        return $transport->query($domain, $server, $this->timeout);
    }

    /**
     * Repeats the query at the registrar server named in a thin answer. A
     * failure is not fatal: the registry answer is returned instead.
     */
    private function queryReferral(Domain $domain, string $referral, string $fallback): string {
        $server = new ServerDefinition($domain->tld, $referral);

        try {
            $answer = Text::toUtf8(trim($this->socketTransport->query($domain, $server, $this->timeout)));
        } catch (ConnectionException) {
            return $fallback;
        }

        return $answer === '' ? $fallback : $answer;
    }
}
