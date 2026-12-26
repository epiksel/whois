<?php

declare(strict_types=1);

namespace Epiksel\Whois\Registry;

use Epiksel\Whois\Domain;
use Epiksel\Whois\Exception\WhoisException;

/**
 * TLD → WHOIS server mapping, backed by `resources/servers.json`.
 *
 * The registry is immutable once built and can be shared between lookups.
 */
final class ServerRegistry
{
    /** @var array<string, ServerDefinition> */
    private array $servers = [];

    private static ?self $default = null;

    /**
     * @param array<string, ServerDefinition> $servers
     */
    public function __construct(array $servers = []) {
        foreach ($servers as $tld => $definition) {
            $this->servers[strtolower($tld)] = $definition;
        }
    }

    /**
     * Registry bundled with the package (`resources/servers.json`).
     */
    public static function default(): self {
        return self::$default ??= self::fromFile(self::defaultPath());
    }

    public static function defaultPath(): string {
        return dirname(__DIR__, 2) . '/resources/servers.json';
    }

    /**
     * @throws WhoisException when the file is missing, unreadable or not valid JSON
     */
    public static function fromFile(string $path): self {
        if (!is_file($path) || !is_readable($path)) {
            throw new WhoisException(sprintf('WHOIS server list "%s" is not readable.', $path));
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new WhoisException(sprintf('WHOIS server list "%s" could not be read.', $path));
        }

        try {
            /** @var array<array-key, mixed> $data */
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new WhoisException(sprintf('WHOIS server list "%s" is not valid JSON: %s', $path, $exception->getMessage()), 0, $exception);
        }

        return self::fromArray($data);
    }

    /**
     * @param array<array-key, mixed> $data Decoded `servers.json` contents.
     */
    public static function fromArray(array $data): self {
        $servers = [];

        foreach ($data as $tld => $entry) {
            if (!is_string($tld) || !is_array($entry)) {
                throw new WhoisException(sprintf('Registry entry "%s" is malformed.', is_scalar($tld) ? (string) $tld : get_debug_type($tld)));
            }

            try {
                $servers[strtolower($tld)] = ServerDefinition::fromArray($tld, $entry);
            } catch (\InvalidArgumentException $exception) {
                throw new WhoisException($exception->getMessage(), 0, $exception);
            }
        }

        return new self($servers);
    }

    public function has(string $tld): bool {
        return isset($this->servers[strtolower($tld)]);
    }

    public function get(string $tld): ?ServerDefinition {
        return $this->servers[strtolower($tld)] ?? null;
    }

    /**
     * Most specific registry entry for a domain: `foo.co.uk` → `co.uk`, then `uk`.
     */
    public function resolve(Domain $domain): ?ServerDefinition {
        foreach ($domain->tldCandidates() as $candidate) {
            $definition = $this->get($candidate);

            if ($definition !== null) {
                return $definition;
            }
        }

        return null;
    }

    /**
     * @return array<string, ServerDefinition>
     */
    public function all(): array {
        return $this->servers;
    }

    public function count(): int {
        return count($this->servers);
    }
}
