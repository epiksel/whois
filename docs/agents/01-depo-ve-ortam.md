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
