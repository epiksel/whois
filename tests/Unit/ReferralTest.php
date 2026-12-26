<?php

declare(strict_types=1);

namespace Epiksel\Whois\Tests\Unit;

use Epiksel\Whois\Support\Referral;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReferralTest extends TestCase
{
    #[Test]
    public function itDetectsTheRegistrarWhoisServer(): void {
        $answer = "Domain Name: EXAMPLE.COM\n   Registrar WHOIS Server: whois.example-registrar.com\n";

        self::assertSame('whois.example-registrar.com', Referral::detect($answer));
    }

    #[Test]
    public function itDetectsThePlainWhoisServerKey(): void {
        self::assertSame('whois.nic.test', Referral::detect("Whois Server: whois.nic.test\n"));
    }

    #[Test]
    public function itDetectsReferralServerAndRefer(): void {
        self::assertSame('rwhois.example.test:4321', Referral::detect("ReferralServer: whois://rwhois.example.test:4321\n"));
        self::assertSame('whois.example.test', Referral::detect("refer: whois.example.test\n"));
    }

    #[Test]
    public function itIgnoresIana(): void {
        self::assertNull(Referral::detect("Registrar WHOIS Server: whois.iana.org\n"));
    }

    #[Test]
    public function itIgnoresUrlsAndGarbage(): void {
        self::assertNull(Referral::detect("Registrar WHOIS Server: http://example.com/whois\n"));
        self::assertNull(Referral::detect("Registrar WHOIS Server: not_a_host\n"));
        self::assertNull(Referral::detect('nothing here'));
    }
}
