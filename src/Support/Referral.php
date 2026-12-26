<?php

declare(strict_types=1);

namespace Epiksel\Whois\Support;

/**
 * Extracts the "go ask this other server" hint from a thin WHOIS answer.
 *
 * Thin registries (.com, .net, …) only return the registrar's WHOIS host and
 * expect the client to repeat the query there. Recognised keys:
 * `Whois Server:`, `Registrar WHOIS Server:`, `ReferralServer:` and `refer:`.
 */
final class Referral
{
    private const string PATTERN = '/^[ \t]*(?:registrar\s+)?whois\s*server\s*:\s*(\S+)|^[ \t]*referralserver\s*:\s*(\S+)|^[ \t]*refer\s*:\s*(\S+)/im';

    private function __construct() {
    }

    public static function detect(string $answer): ?string {
        if (preg_match_all(self::PATTERN, $answer, $matches, PREG_SET_ORDER) === 0) {
            return null;
        }

        foreach ($matches as $match) {
            $candidate = '';

            foreach ([1, 2, 3] as $index) {
                if (isset($match[$index]) && $match[$index] !== '') {
                    $candidate = $match[$index];

                    break;
                }
            }

            $candidate = preg_replace('#^whois://#i', '', trim($candidate)) ?? '';

            if (self::isUsable($candidate)) {
                return strtolower($candidate);
            }
        }

        return null;
    }

    private static function isUsable(string $candidate): bool {
        if ($candidate === '' || str_contains($candidate, '/')) {
            return false;
        }

        if (preg_match('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}(?::\d{1,5})?$/i', $candidate) !== 1) {
            return false;
        }

        // IANA only redirects; asking it again would loop.
        return !in_array(strtolower($candidate), ['whois.iana.org', 'whois.iana.org:43'], true);
    }
}
