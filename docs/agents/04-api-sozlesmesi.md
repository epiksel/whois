# 04 — Genel API sözleşmesi

## `Epiksel\Whois\Whois`

| Üye | İmza | Not |
|---|---|---|
| `__construct` | `(?ServerRegistry $registry = null, ?Transport $socketTransport = null, ?Transport $httpTransport = null, float $timeout = 10.0, bool $followReferrals = false)` | `$timeout <= 0` → `InvalidArgumentException` |
| `create` | `static create(?string $serversFile = null, float $timeout = 10.0, bool $followReferrals = false): self` | Kısayol fabrika |
| `lookup` | `lookup(string\|Domain $domain): Response` | İstisna fırlatır |
| `tryLookup` | `tryLookup(string\|Domain $domain): ?Response` | Hata → `null` |
| `isAvailable` | `isAvailable(string\|Domain $domain): bool` | `lookup()->isAvailable()` |
| `isRegistered` | `isRegistered(string\|Domain $domain): bool` | `lookup()->isRegistered()` |
| `registry` | `registry(): ServerRegistry` | |
| `timeout` | `timeout(): float` | |
| `followsReferrals` | `followsReferrals(): bool` | |
| `VERSION` | `public const string VERSION = '2.0.0'` | Tipli sabit; PHP 8.5 gerektirir |

## `Epiksel\Whois\Domain`

| Üye | İmza | Not |
|---|---|---|
| `fromString` | `static fromString(string $domain): self` | Geçersizse `InvalidDomainException` |
| `tryFromString` | `static tryFromString(string $domain): ?self` | `null` döner |
| `ascii` | `ascii(): string` | Punycode biçim |
| `unicode` | `public readonly string $unicode` | Girdi biçimi (küçük harf) |
| `subDomain` | `public readonly string $subDomain` | İlk etiket |
| `tld` | `public readonly string $tld` | İlk etiket sonrası |
| `tldCandidates` | `tldCandidates(): list<string>` | En özelden genele |
| `isIdn` | `isIdn(): bool` | `unicode !== ascii` |
| `__toString` | `string` | ASCII biçim |

Kurallar: boşluklar kırpılır, sondaki nokta atılır, küçük harfe çevrilir, `*.` ön eki atılır,
etiket 63, toplam ad 253 karakteri geçemez, etiket `[a-z0-9-]` (baş/son harf/rakam) olmalıdır.

## `Epiksel\Whois\Response` (readonly)

| Üye | İmza | Not |
|---|---|---|
| `$domain` | `Domain` | |
| `$server` | `ServerDefinition` | Sicil kaydı |
| `$text` | `string` | Gösterilecek yanıt (yönlendirme takip edildiyse operatör yanıtı) |
| `$status` | `Status` | |
| `$referralServer` | `?string` | Takip edilen sunucu |
| `$registryText` | `?string` | Yönlendirme varsa sicil yanıtı |
| `registryText()` | `string` | `$registryText ?? $text` |
| `text()` | `string` | |
| `html()` | `string` | `htmlspecialchars` + `nl2br` (`ENT_QUOTES \| ENT_SUBSTITUTE`) |
| `lines()` | `list<string>` | Boş satırlar atılır |
| `isAvailable()` | `bool` | |
| `isRegistered()` | `bool` | |
| `domainName()` | `string` | `$domain->ascii()` |
| `normalized()` | `string` | Boşluklar tek boşluğa iner |
| `__toString()` | `string` | `$text` |

## `Epiksel\Whois\Status`

`Status::Registered` (`registered`), `Status::Available` (`available`), `Status::Unknown` (`unknown`).
`->value` CLI/JSON çıktısında kullanılır; **değer adları değişmez**.

## İstisnalar

Tümü `Epiksel\Whois\Exception\WhoisException` (`RuntimeException`) türer:

| Sınıf | Ne zaman |
|---|---|
| `InvalidDomainException` | Ayrıştırma/doğrulama hatası |
| `UnsupportedTldException` | TLD kaydı yok |
| `ConnectionException` | Bağlantı/zaman aşımı/boş yanıt/HTTP ≥ 400 |

`ServerRegistry::fromFile()` ve `fromArray()` yapılandırma hatalarında doğrudan `WhoisException` fırlatır.

## CLI sözleşmesi

| Seçenek | Etki |
|---|---|
| `--json` | Dizi: `domain`, `unicode`, `server`, `referral`, `status`, `available`, `text`; hata → `domain` + `error` |
| `--raw` | Yalnız `text` |
| `--referral` | `followReferrals: true` |
| `--timeout=<sn>` | `float` |
| `--servers=<dosya>` | `ServerRegistry::fromFile()` |

Çıkış kodu: `0` başarı, `1` en az bir hata, argüman yoksa `1`.

## Geriye uyumluluk

Eski global `Whois` sınıfı, `getClientIp()`, `cacert()`, `utf8_convert_encoding()` ve `whois.php`
**kaldırılmıştır**; geriye uyumluluk katmanı yazılmaz (bkz. `08-kod-kurallari.md` §6).
