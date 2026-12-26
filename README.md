# epiksel/whois

WHOIS lookup library for **PHP 8.5+**, installable with Composer, PSR-4 autoloaded and shipped with a
bundled registry of 970+ TLDs.

[![PHP](https://img.shields.io/badge/php-%3E%3D8.5-777bb4)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

- [English](#english) · [Türkçe](#türkçe)

---

## English

### Features

| Feature | Detail |
|---|---|
| Composer package | `composer require epiksel/whois`, PSR-4 namespace `Epiksel\Whois\` |
| Minimum PHP | `>=8.5` (typed constants, `readonly` classes, enums, `#[\Override]`-ready code base) |
| Bundled registry | `resources/servers.json` — 970+ TLDs, `co.uk`-style multi-label keys |
| Two transports | WHOIS protocol on port 43 (`SocketTransport`) and HTTP(S) endpoints (`HttpTransport`) |
| Typed result | `Response` object with `Status` enum (`registered` / `available` / `unknown`) |
| IDN support | `türkiye.com` → `xn--trkiye-3ya.com` when `ext-intl` is available |
| Safe output | Answers are normalised to UTF-8 and escaped with `Response::html()` |
| Testable | Transports are interfaces, so the network can be replaced by a fake in tests |
| CLI | `bin/whois` for terminal lookups, `--json` for scripting |

### Requirements

- PHP **8.5** or newer
- `ext-json` and `ext-mbstring` (required)
- `ext-curl` (suggested) for the ~26 TLDs that answer over HTTP instead of port 43
- `ext-intl` (suggested) for unicode domain names

### Installation

```bash
composer require epiksel/whois
```

For a local checkout:

```bash
git clone https://github.com/epiksel/whois.git
cd whois
composer install
```

### Quick start

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Epiksel\Whois\Exception\WhoisException;
use Epiksel\Whois\Whois;

$whois = Whois::create();

try {
    $response = $whois->lookup('example.com');

    echo $response->status->value, PHP_EOL;   // registered
    echo $response->text(), PHP_EOL;          // raw registry answer
} catch (WhoisException $exception) {
    echo 'Lookup failed: ', $exception->getMessage(), PHP_EOL;
}
```

### Usage

#### 1. Raw answer

```php
$response = Whois::create()->lookup('example.com');

echo $response->text();          // valid UTF-8, trimmed
echo $response->html();          // escaped, <br> instead of newlines — safe for HTML output
print_r($response->lines());     // ['Domain Name: EXAMPLE.COM', ...]
```

#### 2. Availability check

```php
$whois = Whois::create();

$whois->isAvailable('example.com');   // false
$whois->isRegistered('example.com');  // true

$response = $whois->lookup('example.com');
$response->isAvailable();             // false
$response->status;                    // Epiksel\Whois\Status::Registered
```

Availability is decided from the per-TLD "not registered" pattern in `resources/servers.json`. Patterns are
matched as **plain text** (case-insensitive), never as regular expressions, so entries such as
`Domain not found.` cannot accidentally match other text.

#### 3. Domain parsing without a network call

```php
use Epiksel\Whois\Domain;

$domain = Domain::fromString('  WWW.Example.CO.UK.  ');

$domain->ascii();        // "www.example.co.uk"
$domain->unicode;        // "www.example.co.uk"
$domain->subDomain;      // "www"
$domain->tld;            // "example.co.uk"
$domain->tldCandidates();// ["example.co.uk", "co.uk", "uk"]

Domain::tryFromString('not a domain'); // null instead of an exception
```

#### 4. Timeout, custom registry, referral following

```php
use Epiksel\Whois\Whois;

$whois = Whois::create(
    serversFile: null,      // or '/path/to/servers.json'
    timeout: 5.0,           // seconds, applies to connect + read
    followReferrals: true,  // thin .com/.net answers → query the registrar server too
);

$response = $whois->lookup('google.com');

$response->server->server;     // "whois.crsnic.net"
$response->referralServer;     // "whois.markmonitor.com" (null when not followed)
$response->text();             // registrar answer
$response->registryText();     // registry answer
```

Referrals are **off by default**: one lookup = one network request. When enabled, a failing referral silently
falls back to the registry answer.

#### 5. Dependency injection

```php
use Epiksel\Whois\Registry\ServerDefinition;
use Epiksel\Whois\Registry\ServerRegistry;
use Epiksel\Whois\Whois;

$registry = new ServerRegistry([
    'test' => new ServerDefinition('test', 'whois.nic.test', 'is available'),
]);

$whois = new Whois(registry: $registry, timeout: 3.0);
```

Any `Epiksel\Whois\Transport\Transport` implementation can be passed as the socket or HTTP transport — that is
how the test suite runs without touching the network.

#### 6. CLI

```bash
php bin/whois example.com
php bin/whois --json example.com example.org
php bin/whois --referral --timeout=5 google.com
php bin/whois --raw --servers=resources/servers.json example.co.uk
```

| Option | Meaning |
|---|---|
| `--json` | Machine readable output |
| `--raw` | Registry answer only, no header line |
| `--referral` | Follow the registrar server named in thin answers |
| `--timeout=<sec>` | Network timeout, default `10` |
| `--servers=<file>` | Use an alternative `servers.json` |
| `-h`, `--help` | Usage |

Exit code `0` on success, `1` when at least one lookup failed.

### Errors

All exceptions extend `Epiksel\Whois\Exception\WhoisException` (a `RuntimeException`):

| Exception | Thrown when |
|---|---|
| `InvalidDomainException` | The domain name is empty, has no TLD, has an empty/oversized label or illegal characters |
| `UnsupportedTldException` | No WHOIS server is known for the TLD |
| `ConnectionException` | The registry is unreachable, times out, answers with nothing or returns HTTP ≥ 400 |

Use `Whois::tryLookup()` when you prefer `null` over exceptions.

### Development

```bash
composer install
composer lint     # php -l over src/, bin/, tests/
composer test     # PHPUnit 13, no network access required
```

The suite uses `tests/Fixtures/FakeTransport.php`, so tests never query a real registry. Live checks are done
manually with `bin/whois`.

### Updating the TLD registry

`resources/servers.json` maps a TLD to `[server, notFoundPattern]`:

```json
{
    "com": ["whois.crsnic.net", "No match for"],
    "co.uk": ["whois.nic.uk", "This domain name has not been registered."],
    "gr": ["http://grwhois.ics.forth.gr:800/plainwhois/plainWhois?domainName=", "not exist"]
}
```

- A server starting with `http://` or `https://` is queried over HTTP; the domain is appended verbatim.
- `MAXCHARS:<n>` instead of a pattern means: an answer shorter than `n` characters means "available".
- Keys are lowercase and may contain dots (`co.uk`); the most specific key wins.

### License

GPL-3.0-or-later, see [LICENSE](LICENSE).

---

## Türkçe

**PHP 8.5+** için WHOIS sorgu kütüphanesi. Composer ile kurulur, PSR-4 otomatik yükleme kullanır ve 970'ten
fazla TLD içeren sunucu listesini paketle birlikte getirir.

### Özellikler

| Özellik | Ayrıntı |
|---|---|
| Composer paketi | `composer require epiksel/whois`, PSR-4 ad alanı `Epiksel\Whois\` |
| En düşük PHP | `>=8.5` (tipli sabitler, `readonly` sınıflar, enum) |
| Gömülü liste | `resources/servers.json` — 970+ TLD, `co.uk` gibi çok etiketli anahtarlar |
| İki taşıyıcı | 43 portunda WHOIS protokolü (`SocketTransport`) ve HTTP(S) uçları (`HttpTransport`) |
| Tipli sonuç | `Response` nesnesi ve `Status` enum'u (`registered` / `available` / `unknown`) |
| IDN desteği | `ext-intl` varsa `türkiye.com` → `xn--trkiye-3ya.com` |
| Güvenli çıktı | Yanıtlar UTF-8'e normalize edilir, `Response::html()` ile kaçırılır |
| Test edilebilir | Taşıyıcılar arayüz; testte ağ yerine sahte taşıyıcı kullanılır |
| CLI | Terminal için `bin/whois`, betikler için `--json` |

### Gereksinimler

- PHP **8.5** veya üzeri
- `ext-json` ve `ext-mbstring` (zorunlu)
- `ext-curl` (önerilir): 43 portu yerine HTTP ile yanıt veren ~26 TLD için
- `ext-intl` (önerilir): unicode alan adları için

### Kurulum

```bash
composer require epiksel/whois
```

Yerel kopya için:

```bash
git clone https://github.com/epiksel/whois.git
cd whois
composer install
```

### Hızlı başlangıç

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Epiksel\Whois\Exception\WhoisException;
use Epiksel\Whois\Whois;

$whois = Whois::create();

try {
    $response = $whois->lookup('example.com');

    echo $response->status->value, PHP_EOL;   // registered
    echo $response->text(), PHP_EOL;          // kayıt sunucusunun ham yanıtı
} catch (WhoisException $exception) {
    echo 'Sorgu başarısız: ', $exception->getMessage(), PHP_EOL;
}
```

### Kullanım

#### 1. Ham yanıt

```php
$response = Whois::create()->lookup('example.com');

echo $response->text();          // geçerli UTF-8, kırpılmış
echo $response->html();          // kaçırılmış, satır sonu yerine <br> — HTML çıktısı için güvenli
print_r($response->lines());     // ['Domain Name: EXAMPLE.COM', ...]
```

#### 2. Müsaitlik sorgusu

```php
$whois = Whois::create();

$whois->isAvailable('example.com');   // false
$whois->isRegistered('example.com');  // true

$response = $whois->lookup('example.com');
$response->isAvailable();             // false
$response->status;                    // Epiksel\Whois\Status::Registered
```

Müsaitlik, `resources/servers.json` içindeki TLD'ye özel "kayıtlı değil" kalıbına göre belirlenir. Kalıplar
**düz metin** olarak (büyük/küçük harf duyarsız) aranır, düzenli ifade olarak değil; böylece
`Domain not found.` gibi kayıtlar yanlışlıkla başka metne uymaz.

#### 3. Ağ sorgusu olmadan alan adı çözümleme

```php
use Epiksel\Whois\Domain;

$domain = Domain::fromString('  WWW.Example.CO.UK.  ');

$domain->ascii();        // "www.example.co.uk"
$domain->unicode;        // "www.example.co.uk"
$domain->subDomain;      // "www"
$domain->tld;            // "example.co.uk"
$domain->tldCandidates();// ["example.co.uk", "co.uk", "uk"]

Domain::tryFromString('not a domain'); // istisna yerine null
```

#### 4. Zaman aşımı, özel liste, yönlendirme takibi

```php
use Epiksel\Whois\Whois;

$whois = Whois::create(
    serversFile: null,      // veya '/yol/servers.json'
    timeout: 5.0,           // saniye; bağlanma + okuma
    followReferrals: true,  // ince .com/.net yanıtlarında kayıt operatörüne de sor
);

$response = $whois->lookup('google.com');

$response->server->server;     // "whois.crsnic.net"
$response->referralServer;     // "whois.markmonitor.com" (takip edilmediyse null)
$response->text();             // kayıt operatörünün yanıtı
$response->registryText();     // sicil (registry) yanıtı
```

Yönlendirme takibi **varsayılan olarak kapalıdır**: bir sorgu = bir ağ isteği. Açıldığında başarısız
yönlendirme sessizce sicil yanıtına döner.

#### 5. Bağımlılık enjeksiyonu

```php
use Epiksel\Whois\Registry\ServerDefinition;
use Epiksel\Whois\Registry\ServerRegistry;
use Epiksel\Whois\Whois;

$registry = new ServerRegistry([
    'test' => new ServerDefinition('test', 'whois.nic.test', 'is available'),
]);

$whois = new Whois(registry: $registry, timeout: 3.0);
```

`Epiksel\Whois\Transport\Transport` arayüzünü uygulayan her sınıf soket veya HTTP taşıyıcısı olarak
verilebilir; test paketi ağa çıkmadan bu sayede çalışır.

#### 6. CLI

```bash
php bin/whois example.com
php bin/whois --json example.com example.org
php bin/whois --referral --timeout=5 google.com
php bin/whois --raw --servers=resources/servers.json example.co.uk
```

| Seçenek | Anlamı |
|---|---|
| `--json` | Makine tarafından okunabilir çıktı |
| `--raw` | Yalnızca sicil yanıtı, başlık satırı yok |
| `--referral` | İnce yanıtlarda belirtilen kayıt operatörü sunucusunu takip et |
| `--timeout=<sn>` | Ağ zaman aşımı, varsayılan `10` |
| `--servers=<dosya>` | Alternatif `servers.json` |
| `-h`, `--help` | Kullanım |

Başarıda çıkış kodu `0`, en az bir sorgu başarısızsa `1`.

### Hatalar

Tüm istisnalar `Epiksel\Whois\Exception\WhoisException` (`RuntimeException`) sınıfından türer:

| İstisna | Ne zaman |
|---|---|
| `InvalidDomainException` | Alan adı boş, TLD'siz, boş/aşırı uzun etiketli veya geçersiz karakterli |
| `UnsupportedTldException` | TLD için bilinen WHOIS sunucusu yok |
| `ConnectionException` | Sunucuya ulaşılamıyor, zaman aşımı, boş yanıt veya HTTP ≥ 400 |

İstisna yerine `null` tercih ediliyorsa `Whois::tryLookup()` kullanılır.

### Geliştirme

```bash
composer install
composer lint     # src/, bin/, tests/ için php -l
composer test     # PHPUnit 13, ağ erişimi gerekmez
```

Test paketi `tests/Fixtures/FakeTransport.php` kullanır; testler gerçek sicil sunucusuna bağlanmaz. Canlı
denemeler `bin/whois` ile elle yapılır.

### TLD listesini güncelleme

`resources/servers.json` bir TLD'yi `[sunucu, kayıtlıDeğilKalıbı]` olarak eşler:

```json
{
    "com": ["whois.crsnic.net", "No match for"],
    "co.uk": ["whois.nic.uk", "This domain name has not been registered."],
    "gr": ["http://grwhois.ics.forth.gr:800/plainwhois/plainWhois?domainName=", "not exist"]
}
```

- `http://` veya `https://` ile başlayan sunucu HTTP üzerinden sorgulanır; alan adı doğrudan eklenir.
- Kalıp yerine `MAXCHARS:<n>` yazılırsa: `n` karakterden kısa yanıt "müsait" demektir.
- Anahtarlar küçük harftir ve nokta içerebilir (`co.uk`); en özel anahtar kazanır.

### Lisans

GPL-3.0-or-later, bkz. [LICENSE](LICENSE).
