<?php

declare(strict_types=1);

namespace Epiksel\Whois\Exception;

/**
 * Thrown when a WHOIS server cannot be reached, times out or answers with an
 * empty/failed response.
 */
final class ConnectionException extends WhoisException
{
}
