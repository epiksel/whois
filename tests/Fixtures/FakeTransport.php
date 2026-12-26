<?php

declare(strict_types=1);

namespace Epiksel\Whois\Tests\Fixtures;

use Epiksel\Whois\Domain;
use Epiksel\Whois\Exception\ConnectionException;
use Epiksel\Whois\Registry\ServerDefinition;
use Epiksel\Whois\Transport\Transport;

/**
 * Transport double: replays a scripted list of answers (the last one repeats)
 * or throws, and records every call.
 */
final class FakeTransport implements Transport
{
    /** @var list<array{domain: string, server: string, timeout: float}> */
    public array $calls = [];

    /** @var list<string> */
    private array $answers;

    public function __construct(
        string|array $answer = '',
        private ?ConnectionException $failure = null,
    ) {
        $this->answers = is_array($answer) ? array_values($answer) : [$answer];
    }

    public static function answering(string ...$answers): self {
        return new self($answers);
    }

    public static function failing(string $message = 'Connection error!'): self {
        return new self('', new ConnectionException($message));
    }

    public function query(Domain $domain, ServerDefinition $server, float $timeout): string {
        $this->calls[] = ['domain' => $domain->ascii(), 'server' => $server->server, 'timeout' => $timeout];

        if ($this->failure !== null) {
            throw $this->failure;
        }

        $index = count($this->calls) - 1;

        return $this->answers[$index] ?? $this->answers[array_key_last($this->answers)] ?? '';
    }
}
