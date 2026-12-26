<?php

declare(strict_types=1);

namespace Epiksel\Whois\Support;

use Epiksel\Whois\Domain;
use Epiksel\Whois\Registry\ServerDefinition;
use Epiksel\Whois\Status;

/**
 * Decides whether a WHOIS answer means "the domain is free".
 *
 * Patterns in `servers.json` are matched as plain text (case-insensitive),
 * never as regular expressions: entries such as `Domain not found.` contain
 * dots that would otherwise match any character.
 */
final class AvailabilityMatcher
{
    private function __construct() {
    }

    public static function detect(ServerDefinition $server, Domain $domain, string $text): Status {
        if (trim($text) === '') {
            return Status::Unknown;
        }

        if ($server->maxChars !== null) {
            $haystack = Text::collapseWhitespace(str_ireplace($domain->ascii(), '', $text));

            return strlen($haystack) <= $server->maxChars ? Status::Available : Status::Registered;
        }

        if ($server->notFoundPattern !== null) {
            $haystack = Text::collapseWhitespace($text);

            return mb_stripos($haystack, $server->notFoundPattern, 0, 'UTF-8') !== false
                ? Status::Available
                : Status::Registered;
        }

        return Status::Unknown;
    }
}
