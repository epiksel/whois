<?php

declare(strict_types=1);

namespace Epiksel\Whois;

use Epiksel\Whois\Registry\ServerDefinition;
use Epiksel\Whois\Support\Text;

/**
 * Immutable result of a single WHOIS lookup.
 */
final readonly class Response
{
    /**
     * @param string      $text           Answer that should be shown: the referred registrar's answer when a
     *                                    referral was followed, otherwise the registry answer.
     * @param string|null $registryText   Registry answer, kept when a referral replaced $text.
     * @param string|null $referralServer Registrar WHOIS host that was queried in addition.
     */
    public function __construct(
        public Domain $domain,
        public ServerDefinition $server,
        public string $text,
        public Status $status,
        public ?string $referralServer = null,
        public ?string $registryText = null,
    ) {
    }

    /**
     * Answer as returned by the registry that owns the TLD.
     */
    public function registryText(): string {
        return $this->registryText ?? $this->text;
    }

    /**
     * Raw WHOIS answer, guaranteed to be valid UTF-8.
     */
    public function text(): string {
        return $this->text;
    }

    /**
     * Answer escaped for HTML output, with line breaks converted to `<br>`.
     */
    public function html(): string {
        return nl2br(htmlspecialchars($this->text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);
    }

    /**
     * Answer as a list of trimmed lines, empty lines removed.
     *
     * @return list<string>
     */
    public function lines(): array {
        $lines = preg_split('/\R/u', $this->text) ?: [];

        return array_values(array_filter(array_map(trim(...), $lines), static fn (string $line): bool => $line !== ''));
    }

    public function isAvailable(): bool {
        return $this->status === Status::Available;
    }

    public function isRegistered(): bool {
        return $this->status === Status::Registered;
    }

    /**
     * Domain name as written in the registry (ASCII form).
     */
    public function domainName(): string {
        return $this->domain->ascii();
    }

    /**
     * Answer with every whitespace run collapsed into a single space.
     */
    public function normalized(): string {
        return Text::collapseWhitespace($this->text);
    }

    public function __toString(): string {
        return $this->text;
    }
}
