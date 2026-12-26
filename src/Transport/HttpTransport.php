<?php

declare(strict_types=1);

namespace Epiksel\Whois\Transport;

use Epiksel\Whois\Domain;
use Epiksel\Whois\Exception\ConnectionException;
use Epiksel\Whois\Registry\ServerDefinition;

/**
 * HTTP(S) transport for the handful of registries that answer over HTTP
 * instead of the WHOIS protocol. The endpoint in `servers.json` already
 * contains the query parameter, so the domain is appended verbatim.
 */
final class HttpTransport implements Transport
{
    public function __construct(
        private readonly string $userAgent = 'epiksel/whois (+https://github.com/epiksel/whois)',
        private readonly int $maxBytes = 1_048_576,
    ) {
    }

    public function query(Domain $domain, ServerDefinition $server, float $timeout): string {
        $url = $server->server . $domain->ascii();

        $body = function_exists('curl_init')
            ? $this->requestWithCurl($url, $timeout)
            : $this->requestWithStream($url, $timeout);

        $text = trim(strip_tags($body));

        if ($text === '') {
            throw new ConnectionException(sprintf('HTTP WHOIS endpoint %s returned an empty answer.', $server->server));
        }

        return $text;
    }

    private function requestWithCurl(string $url, float $timeout): string {
        $handle = curl_init();

        if ($handle === false) {
            throw new ConnectionException('Cannot initialise cURL.');
        }

        curl_setopt_array($handle, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT_MS => (int) round($timeout * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) round($timeout * 1000),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => ['Accept: text/plain, text/html;q=0.9, */*;q=0.8'],
        ]);

        $body = curl_exec($handle);
        $error = curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        curl_close($handle);

        if (!is_string($body)) {
            throw new ConnectionException(sprintf('HTTP WHOIS request to %s failed: %s', $url, $error !== '' ? $error : 'unknown error'));
        }

        if ($status >= 400) {
            throw new ConnectionException(sprintf('HTTP WHOIS request to %s failed with status %d.', $url, $status));
        }

        return $body;
    }

    private function requestWithStream(string $url, float $timeout): string {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $timeout,
                'user_agent' => $this->userAgent,
                'follow_location' => 0,
                'max_redirects' => 1,
                'ignore_errors' => false,
                'header' => "Accept: text/plain, text/html;q=0.9, */*;q=0.8\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = @file_get_contents($url, false, $context, 0, $this->maxBytes);

        if ($body === false) {
            $error = error_get_last();

            throw new ConnectionException(sprintf('HTTP WHOIS request to %s failed: %s', $url, $error['message'] ?? 'unknown error'));
        }

        return $body;
    }
}
