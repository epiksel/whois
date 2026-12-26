<?php

declare(strict_types=1);

namespace Epiksel\Whois;

use Epiksel\Whois\Exception\InvalidDomainException;

/**
 * Parsed, normalised representation of a domain name.
 *
 * The class accepts unicode (IDN) input, lowercases it, strips a trailing dot
 * and, when ext-intl is available, converts it to its ASCII (punycode) form so
 * the rest of the library only deals with a single canonical spelling.
 */
final class Domain
{
    /** Longest possible DNS name, see RFC 1035 §2.3.4. */
    private const int MAX_LENGTH = 253;

    /** Longest possible single label. */
    private const int MAX_LABEL_LENGTH = 63;

    private const string ASCII_LABEL_PATTERN = '/^(?:[a-z0-9]|xn--[a-z0-9]+)(?:[a-z0-9-]*[a-z0-9])?$/';

    private function __construct(
        public readonly string $name,
        public readonly string $unicode,
        public readonly string $subDomain,
        public readonly string $tld,
    ) {
    }

    /**
     * @throws InvalidDomainException when the input is not a valid domain name
     */
    public static function fromString(string $domain): self {
        $name = trim($domain);

        if ($name === '') {
            throw new InvalidDomainException('Domain name is empty.');
        }

        if (str_contains($name, '://') || str_contains($name, '/')) {
            throw new InvalidDomainException(sprintf('"%s" is not a domain name; pass a hostname without scheme or path.', $name));
        }

        $unicode = mb_strtolower(rtrim($name, '.'), 'UTF-8');

        if (str_starts_with($unicode, '*.')) {
            $unicode = substr($unicode, 2);
        }

        if (!str_contains($unicode, '.')) {
            throw new InvalidDomainException(sprintf('"%s" has no TLD part.', $domain));
        }

        $ascii = self::toAscii($unicode);

        if ($ascii === null) {
            throw new InvalidDomainException(sprintf('"%s" cannot be converted to an ASCII domain name.', $domain));
        }

        if (strlen($ascii) > self::MAX_LENGTH) {
            throw new InvalidDomainException(sprintf('"%s" exceeds %d characters.', $ascii, self::MAX_LENGTH));
        }

        $labels = explode('.', $ascii);

        if (count($labels) < 2) {
            throw new InvalidDomainException(sprintf('"%s" has no TLD part.', $domain));
        }

        foreach ($labels as $label) {
            if ($label === '') {
                throw new InvalidDomainException(sprintf('"%s" contains an empty label.', $domain));
            }

            if (strlen($label) > self::MAX_LABEL_LENGTH) {
                throw new InvalidDomainException(sprintf('Label "%s" is longer than %d characters.', $label, self::MAX_LABEL_LENGTH));
            }

            if (preg_match(self::ASCII_LABEL_PATTERN, $label) !== 1) {
                throw new InvalidDomainException(sprintf('Label "%s" contains invalid characters.', $label));
            }
        }

        $subDomain = $labels[0];
        $tld = implode('.', array_slice($labels, 1));

        return new self($ascii, $unicode, $subDomain, $tld);
    }

    /**
     * Same as fromString(), but returns null instead of throwing.
     */
    public static function tryFromString(string $domain): ?self {
        try {
            return self::fromString($domain);
        } catch (InvalidDomainException) {
            return null;
        }
    }

    /**
     * Registry key candidates, most specific first: "co.uk", "uk".
     *
     * @return list<string>
     */
    public function tldCandidates(): array {
        $labels = explode('.', $this->tld);

        $candidates = [];

        for ($index = 0, $count = count($labels); $index < $count; $index++) {
            $candidates[] = implode('.', array_slice($labels, $index));
        }

        return $candidates;
    }

    /**
     * ASCII (punycode) form, e.g. "xn--trkiye-3ya.com".
     */
    public function ascii(): string {
        return $this->name;
    }

    public function isIdn(): bool {
        return $this->unicode !== $this->name;
    }

    public function __toString(): string {
        return $this->name;
    }

    private static function toAscii(string $unicode): ?string {
        if (preg_match('/^[\x20-\x7e]+$/', $unicode) === 1) {
            return $unicode;
        }

        if (!function_exists('idn_to_ascii')) {
            return null;
        }

        $flags = defined('IDNA_NONTRANSITIONAL_TO_ASCII') ? IDNA_NONTRANSITIONAL_TO_ASCII : 0;
        $variant = defined('INTL_IDNA_VARIANT_UTS46') ? INTL_IDNA_VARIANT_UTS46 : 0;

        $ascii = idn_to_ascii($unicode, $flags, $variant);

        return $ascii === false ? null : $ascii;
    }
}
