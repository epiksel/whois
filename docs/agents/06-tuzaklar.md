# 06 — Tuzaklar

## Ağ ve protokol

1. **Thin registry yanıtı tam kayıt değildir.** `whois.crsnic.net` yalnızca `Registrar WHOIS Server`
   satırını verir. Kayıt operatörü bilgisi için `followReferrals: true` gerekir; varsayılan kapalıdır.
2. **IANA yönlendirmesi döngü yapar.** `Referral::detect()` `whois.iana.org` ve `whois.iana.org:43`
   değerlerini yok sayar; bu liste genişletilirken aynı kural korunur.
3. **HTTP WHOIS uçları eski ve kırılgan.** `servers.json` içindeki 26 uçtan bazıları (ör. `com.gt`,
   `es`) yıllardır yanıt vermiyor olabilir. `ConnectionException` beklenen davranıştır; sessizce
   `available` dönmek yanlıştır.
4. **`curl` yoksa stream kullanılır.** `HttpTransport` iki yolu da destekler; `allow_url_fopen=0` ise
   stream yolu başarısız olur ve `ConnectionException` fırlar.
5. **Zaman aşımı hem bağlanma hem okuma içindir.** `SocketTransport` `stream_set_timeout` ile okumayı
   sınırlar; 1 MiB üstü yanıt kesilir.

## Ayrıştırma

6. **Alan adı ≠ URL.** `https://example.com` ve `example.com/path` reddedilir (`InvalidDomainException`).
7. **Tek etiket reddedilir.** `localhost` TLD'siz sayılır.
8. **Etiket sınırları:** 63 karakter/etiket, 253 karakter/toplam; baş/son karakter harf veya rakam.
9. **IDN `ext-intl` gerektirir.** Eklenti yoksa ASCII dışı ad `InvalidDomainException` verir; sessizce
   yanlış sunucuya sorgu atılmaz.
10. **`Domain::fromString` küçük harfe çevirir ve sondaki noktayı atar**; `example.com.` ile
    `example.com` aynı sonucu verir.

## Müsaitlik

11. **Kalıplar regex değildir.** Eski kod `preg_match("/" . $pattern . "/i", ...)` kullanıyordu; `Domain
    not found.` gibi kalıplar nokta nedeniyle yanlış eşleşiyordu. Artık `mb_stripos` ile düz metin
    aranır (`AvailabilityMatcher`).
12. **Kalıp yoksa `Unknown` döner.** "Müsait değil" varsayımı yapılmaz.
13. **`MAXCHARS` alan adı çıkarıldıktan sonra ölçülür.** Aksi hâlde uzun alan adları hep "kayıtlı"
    görünür.

## Kodlama

14. **Yanıtlar UTF-8 olmayabilir.** `Text::toUtf8()` önce `mb_check_encoding`, sonra algılama, sonra
    `iconv //IGNORE` kullanır; hiçbir yolda `false` dönmez.
15. **`htmlspecialchars` yalnız `Response::html()` içinde** çağrılır; `text()` ham veriyi döner. Ham
    veriyi HTML'e basmak XSS'e yol açar.

## Test

16. **Testler ağa çıkmaz.** `FakeTransport` kullanılır; gerçek sorgu eklemek testleri kararsız yapar.
17. **`phpunit.xml` katı moddadır** (`failOnWarning`, `failOnRisky`, `failOnDeprecation`,
    `beStrictAboutOutputDuringTests`); testte `echo`/`print` kullanılmaz.

## Eski kod

18. **`whois.php`, `getClientIp()`, `cacert()`, `utf8_convert_encoding()` yok.** Bu davranışlar
    kaldırıldı; geriye uyumluluk katmanı eklenmez.
19. **`servers.json` kökten `resources/` altına taşındı.** Yol `ServerRegistry::defaultPath()` içinde
    tek yerde tanımlıdır; başka yerde sabit yol yazılmaz.

## CI ve araç zinciri

20. **Depo SHA-256 nesne biçimindedir.** `actions/checkout@v4` ve öncesi çalışma alanını `git init` ile
    SHA-1 kurar; SHA-256 uzakta `fatal: couldn't find remote ref <64 karakter>` ya da
    `mismatched algorithms: client sha1; server sha256` hatası çıkar. `actions/checkout@v7` kullanılır
    (düzeltme v6.0.3'te geldi); sürüm düşürülmez.
21. **Yerelde `git init` + `fetch` de aynı hatayı verir.** Bu depoda çalışırken `git clone` kullanılır;
    `git clone` nesne biçimini uzakla pazarlık eder. Elle `git init` gerekirse
    `git init --object-format=sha256` yazılır.
22. **SHA-1 varsayan araçlar sessizce kırılır.** 40 karakterlik commit kimliği bekleyen betikler,
    `git rev-parse --short` çıktısını sabit uzunlukta varsayan komutlar bu depoda yanlış sonuç verir.
