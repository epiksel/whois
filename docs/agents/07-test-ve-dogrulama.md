# 07 — Test ve doğrulama

## Komutlar

```bash
composer validate --strict     # composer.json geçerliliği
composer lint                  # php -l: src/, bin/, tests/
composer test                  # PHPUnit 13, ağ erişimi yok
vendor/bin/phpunit --filter WhoisTest
```

## Test yapısı

| Dosya | Ne doğrular |
|---|---|
| `tests/Unit/DomainTest.php` | Ayrıştırma, küçük harf, sondaki nokta, IDN, geçersiz girdiler (10 senaryo) |
| `tests/Unit/AvailabilityMatcherTest.php` | Kalıp eşleşmesi, düz metin davranışı, `MAXCHARS`, `Unknown`, UTF-8, registry yükleme |
| `tests/Unit/ReferralTest.php` | `Whois Server`, `Registrar WHOIS Server`, `ReferralServer`, `refer:`, IANA/URL yok sayma |
| `tests/Unit/WhoisTest.php` | Akış, taşıyıcı seçimi, istisnalar, `tryLookup`, `html`/`lines`, yönlendirme takibi |
| `tests/Fixtures/FakeTransport.php` | Ağsız taşıyıcı; `answering(...)` sıralı yanıt, `failing()` hata |

Beklenen sonuç: `OK (45 tests, 92 assertions)`.

## Yeni test ekleme

1. Ağ gerekiyorsa **yapma**: `FakeTransport` ile senaryoyu kur.
2. Yeni genel API davranışı için `WhoisTest`, saf yardımcı için ilgili `*Test` dosyası kullanılır.
3. Katı mod nedeniyle testte çıktı üretilmez; `expectException` veya `assert*` kullanılır.
4. Test sayısı değişirse bu dosya ve `09-kontrol-listesi.md` güncellenir.

## Canlı doğrulama (elle)

```bash
php bin/whois --timeout=10 example.com                     # kayıtlı
php bin/whois --timeout=10 "test-$(date +%s).com"          # müsait
php bin/whois --timeout=10 --referral google.com           # yönlendirme takibi
php bin/whois --json example.co.uk                         # çok etiketli TLD
php bin/whois --timeout=8 example.unknown; echo $?         # 1 + UnsupportedTldException mesajı
```

Beklenenler: kayıtlı ad `status: registered`, rastgele `.com` `status: available`,
`--referral` çıktısında `whois.crsnic.net → whois.markmonitor.com` benzeri zincir.

## Ortam değişkenleri

Testler ve kütüphane ortam değişkeni okumaz. CLI yalnız argüman kullanır.

## Sık hatalar

| Belirti | Neden | Çözüm |
|---|---|---|
| `Composer autoloader not found` | `vendor/` yok | `composer install` |
| `ext-intl` testi atlanıyor | Eklenti yok | `markTestSkipped` beklenen davranış |
| `Connection error` | Sunucu erişilemez / zaman aşımı | `--timeout` artır veya TLD kaydını kontrol et |
| `No WHOIS server for ".x"` | TLD kaydı yok | `resources/servers.json`'a ekle (`05-sunucu-listesi.md`) |
