<?php

declare(strict_types=1);

namespace Epiksel\Whois\Exception;

/**
 * Thrown when the registry has no WHOIS server for the requested TLD.
 */
final class UnsupportedTldException extends WhoisException
{
}
