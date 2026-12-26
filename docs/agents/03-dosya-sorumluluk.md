# 03 — Dosya sorumlulukları

## `src/`

| Dosya | Sorumluluk | Dokunma notu |
|---|---|---|
| `Whois.php` | Giriş noktası: `lookup`, `tryLookup`, `isAvailable`, `isRegistered`, `create` | Akış değişirse `02-mimari.md` güncellenir |
| `Domain.php` | Alan adı ayrıştırma/doğrulama, IDN → punycode, TLD adayları | Regex'ler RFC 1035 sınırlarına bağlı; gevşetme |
| `Response.php` | Sorgu sonucu: `text`, `html`, `lines`, `status`, `registryText` | `readonly`; alan eklemek geriye uyumluluk gerektirmez |
| `Status.php` | `Registered` / `Available` / `Unknown` enum'u | Değer adları CLI/JSON çıktısında görünür |
| `Registry/ServerRegistry.php` | `servers.json` yükleme, TLD çözümleme, `default()` | JSON hatası `WhoisException`'a sarılır |
| `Registry/ServerDefinition.php` | Tek TLD kaydı: sunucu, kalıp, `MAXCHARS` | `fromArray()` biçim doğrulaması burada |
| `Transport/Transport.php` | Taşıyıcı arayüzü | İmza değişirse tüm taşıyıcılar ve fake güncellenir |
| `Transport/SocketTransport.php` | 43 portu WHOIS protokolü | Zaman aşımı ve 1 MiB sınırı korunur |
| `Transport/HttpTransport.php` | HTTP(S) WHOIS uçları | `strip_tags`, HTTP ≥ 400 → hata |
| `Support/Text.php` | UTF-8 normalizasyonu, boşluk sadeleştirme | `false` dönmez; her durumda string |
| `Support/AvailabilityMatcher.php` | Durum belirleme | Kalıplar düz metin; regex'e çevrilmez |
| `Support/Referral.php` | Thin yanıttan kayıt operatörü sunucusu çıkarma | IANA ve URL'ler yok sayılır |

## `bin/`

| Dosya | Sorumluluk |
|---|---|
| `whois` | Argüman ayrıştırma, `--json` / `--raw` / `--referral` / `--timeout` / `--servers`, çıkış kodu |

## `resources/`

| Dosya | Sorumluluk |
|---|---|
| `servers.json` | TLD → `[sunucu, kalıp]` eşlemesi (978 kayıt, 26 HTTP uç) |

## `tests/`

| Dosya | Kapsam |
|---|---|
| `Unit/DomainTest.php` | Ayrıştırma, IDN, geçersiz girdiler |
| `Unit/AvailabilityMatcherTest.php` | Durum belirleme, `MAXCHARS`, UTF-8, registry yükleme |
| `Unit/ReferralTest.php` | Yönlendirme çıkarma kuralları |
| `Unit/WhoisTest.php` | Akış, taşıyıcı seçimi, istisnalar, yönlendirme takibi |
| `Fixtures/FakeTransport.php` | Ağsız taşıyıcı; çağrıları kaydeder, sıralı yanıt döner |

## Kök dosyalar

| Dosya | Sorumluluk |
|---|---|
| `composer.json` | Paket meta verisi, `require`/`require-dev`, PSR-4, script'ler, `bin` |
| `phpunit.xml` | Test paketi, kaynak kapsamı, katı modlar |
| `README.md` | Kullanıcı dokümanı (EN + TR) |
| `AGENTS.md`, `CLAUDE.md` | Yönlendirici; kural metni içermez |
| `.gitignore`, `.gitattributes` | Commit ve dağıtım arşivi süzgeçleri |
