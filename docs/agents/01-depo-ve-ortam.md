# 01 — Depo ve ortam

## Depo

| Alan | Değer |
|---|---|
| Yol | `/gitrepos/whois` |
| Uzak | `git@github.com:epiksel/whois.git` |
| Varsayılan dal | `main` |
| Paket adı | `epiksel/whois` |
| Ad alanı | `Epiksel\Whois\` → `src/` (PSR-4) |
| Test ad alanı | `Epiksel\Whois\Tests\` → `tests/` (PSR-4, autoload-dev) |
| Lisans | GPL-3.0-or-later |

## Çalışma zamanı

| Alan | Değer |
|---|---|
| PHP | `>=8.5` (`composer.json` `require.php`) |
| Geliştirme ortamındaki sürüm | PHP 8.5.x CLI |
| Zorunlu eklentiler | `ext-json`, `ext-mbstring` |
| Önerilen eklentiler | `ext-curl` (HTTP WHOIS uçları), `ext-intl` (IDN), `ext-iconv` (yedek kodlama dönüşümü) |
| Test aracı | PHPUnit `^13.5` (`require-dev`) |
| Composer | 2.x |

## Komutlar

```bash
composer install          # bağımlılıklar + vendor/autoload.php
composer validate --strict
composer lint             # src/, bin/, tests/ için php -l
composer test             # PHPUnit, ağ erişimi yok
vendor/bin/phpunit --filter DomainTest
php bin/whois example.com # canlı sorgu (elle)
```

## Git durumu

- `composer.lock`, `vendor/`, `.phpunit.cache/`, `.cptr` **commit edilmez** (`.gitignore`).
- `composer.lock` kütüphane deposunda tutulmaz; sürüm aralıkları `composer.json` içindedir.
- `.gitattributes` ile `vendor/`, `tests/`, `phpunit.xml` **dağıtım arşivinden** çıkarılır.
- Commit/push yalnız kullanıcı açıkça isterse yapılır; her değişiklik turunda kısa commit mesajı önerilir.
- **Nesne biçimi SHA-256'dır** (`.git/config` → `extensions.objectformat=sha256`). Commit kimlikleri
  64 karakterdir; SHA-1 varsayan araçlar bu depoda çalışmaz (`06-tuzaklar.md`).

## CI (GitHub Actions)

| Alan | Değer |
|---|---|
| Dosya | `.github/workflows/tests.yml` |
| Tetikleyici | `push` → `main`, tüm `pull_request` |
| Runner / PHP | `ubuntu-latest`, PHP `8.5` (`shivammathur/setup-php@v2`) |
| Adımlar | checkout → PHP → `composer validate --strict` → `composer install` → `composer lint` → `composer test` |
| Checkout sürümü | `actions/checkout@v7` — **v6.0.3 altına düşürülmez** |

`actions/checkout@v4` ve öncesi çalışma alanını `git init` ile SHA-1 olarak kurar; SHA-256 depoda
`fatal: couldn't find remote ref <64 karakter>` veya `mismatched algorithms: client sha1; server sha256`
hatası verir. v6.0.3 ile gelen düzeltme (`checkout init for SHA-256 repositories`) bu yüzden zorunludur.

## Dizin haritası

```
whois/
├── AGENTS.md, CLAUDE.md        # yönlendiriciler
├── README.md                   # kullanıcı dokümanı (EN + TR)
├── composer.json               # paket tanımı, PSR-4, script'ler
├── phpunit.xml                 # test yapılandırması
├── bin/whois                   # CLI giriş noktası
├── resources/servers.json      # 978 TLD kaydı
├── src/                        # kütüphane (PSR-4)
├── tests/Unit, tests/Fixtures  # testler + sahte taşıyıcı
└── docs/agents/                # bu bağlam dosyaları
```
