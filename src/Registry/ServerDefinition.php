<?php

declare(strict_types=1);

namespace Epiksel\Whois\Registry;

/**
 * One entry of the bundled TLD registry: where to ask and how to recognise a
 * "domain is free" answer.
 */
final readonly class ServerDefinition
{
    /**
     * @param string      $tld            Registry key, e.g. "com", "co.uk", "xn--p1ai".
     * @param string      $server         WHOIS host ("whois.verisign-grs.com") or HTTP endpoint ("https://.../?domain=").
     * @param string|null $notFoundPattern Text that appears in the answer when the domain is not registered.
     * @param int|null    $maxChars       When set, an answer shorter than this many characters means "available".
     */
    public function __construct(
        public string $tld,
        public string $server,
        public ?string $notFoundPattern = null,
        public ?int $maxChars = null,
    ) {
    }

    /**
     * @param array<array-key, mixed> $entry Raw `[server, notFoundPattern]` pair from servers.json.
     */
    public static function fromArray(string $tld, array $entry): self {
        $server = $entry[0] ?? null;
        $pattern = $entry[1] ?? null;

        if (!is_string($server) || trim($server) === '') {
            throw new \InvalidArgumentException(sprintf('Registry entry "%s" has no WHOIS server.', $tld));
        }

        $server = trim($server);
        $maxChars = null;

        if (is_string($pattern)) {
            $pattern = trim($pattern);

            if (str_starts_with($pattern, 'MAXCHARS:')) {
                $maxChars = (int) substr($pattern, strlen('MAXCHARS:'));
                $pattern = null;
            } elseif ($pattern === '') {
                $pattern = null;
            }
        } else {
            $pattern = null;
        }

        return new self($tld, $server, $pattern, $maxChars);
    }

    public function isHttp(): bool {
        return (bool) preg_match('#^https?://#i', $this->server);
    }

    public function isHttps(): bool {
        return str_starts_with(strtolower($this->server), 'https://');
    }

    /**
     * Host name (and optional port) for the WHOIS protocol, e.g. "whois.nic.ac:43".
     */
    public function host(): string {
        return $this->server;
    }
}
