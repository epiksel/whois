<?php

declare(strict_types=1);

namespace Epiksel\Whois\Transport;

use Epiksel\Whois\Domain;
use Epiksel\Whois\Exception\ConnectionException;
use Epiksel\Whois\Registry\ServerDefinition;

/**
 * Classic WHOIS protocol over TCP port 43 (RFC 3912).
 */
final class SocketTransport implements Transport
{
    public const int DEFAULT_PORT = 43;

    public function __construct(
        private readonly int $port = self::DEFAULT_PORT,
        private readonly int $maxBytes = 1_048_576,
    ) {
    }

    public function query(Domain $domain, ServerDefinition $server, float $timeout): string {
        $host = $server->host();

        if (str_contains($host, ':')) {
            [$host, $port] = explode(':', $host, 2);
            $port = (int) $port;
        } else {
            $port = $this->port;
        }

        $errorCode = 0;
        $errorMessage = '';

        $socket = @fsockopen($host, $port, $errorCode, $errorMessage, $timeout);

        if ($socket === false) {
            throw new ConnectionException(sprintf(
                'Cannot connect to WHOIS server %s:%d (%s).',
                $host,
                $port,
                $errorMessage !== '' ? $errorMessage : 'error ' . $errorCode,
            ));
        }

        try {
            stream_set_timeout($socket, (int) max(1, ceil($timeout)));

            $query = $domain->ascii() . "\r\n";

            if (@fwrite($socket, $query) === false) {
                throw new ConnectionException(sprintf('Cannot send the query to WHOIS server %s:%d.', $host, $port));
            }

            $response = '';

            while (!feof($socket)) {
                $chunk = fread($socket, 8192);

                if ($chunk === false) {
                    break;
                }

                $response .= $chunk;

                if (strlen($response) >= $this->maxBytes) {
                    break;
                }

                $meta = stream_get_meta_data($socket);

                if ($meta['timed_out'] === true) {
                    throw new ConnectionException(sprintf('WHOIS server %s:%d timed out after %.1f seconds.', $host, $port, $timeout));
                }
            }
        } finally {
            fclose($socket);
        }

        $response = trim($response);

        if ($response === '') {
            throw new ConnectionException(sprintf('WHOIS server %s:%d returned an empty answer.', $host, $port));
        }

        return $response;
    }
}
