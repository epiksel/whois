<?php

declare(strict_types=1);

namespace Epiksel\Whois\Transport;

use Epiksel\Whois\Domain;
use Epiksel\Whois\Exception\ConnectionException;
use Epiksel\Whois\Registry\ServerDefinition;

/**
 * A way of asking a registry about a domain.
 */
interface Transport
{
    /**
     * @param float $timeout Maximum number of seconds to wait for the answer.
     *
     * @throws ConnectionException when the registry cannot be reached or answers with nothing
     */
    public function query(Domain $domain, ServerDefinition $server, float $timeout): string;
}
