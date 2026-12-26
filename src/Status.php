<?php

declare(strict_types=1);

namespace Epiksel\Whois;

/**
 * Outcome of a WHOIS lookup.
 */
enum Status: string
{
    /** The domain is registered. */
    case Registered = 'registered';

    /** The domain is free to register. */
    case Available = 'available';

    /** The response could not be classified (empty or unrecognised answer). */
    case Unknown = 'unknown';
}
