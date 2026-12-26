# 00 — Genel bakış

## Tek cümlede

`epiksel/whois`, PHP 8.5+ için Composer ile kurulabilen, PSR-4 otomatik yükleme kullanan ve 978 TLD'lik
gömülü bir sunucu listesiyle WHOIS sorgusu yapan küçük bir kütüphanedir.

## Ne yapar

- Alan adını **ayrıştırır** ve doğrular (`Epiksel\Whois\Domain`).
- TLD'ye göre **WHOIS sunucusunu** bulur (`ServerRegistry`, `resources/servers.json`).
- Sorguyu **43 portunda WHOIS protokolü** veya **HTTP(S)** ile yapar (`SocketTransport`, `HttpTransport`).
- Yanıtı **UTF-8'e normalize eder** ve "kayıtlı değil" kalıbına göre **müsaitlik** durumunu belirler
  (`AvailabilityMatcher`, `Status`).
- Sonucu tipli bir **`Response`** nesnesi olarak döner.
- Terminal için **`bin/whois`** CLI'ını sağlar.

## Ne yapmaz

- DNS sorgusu yapmaz, MX/NS kaydı çözmez.
- RDAP kullanmaz (yalnız WHOIS + HTTP WHOIS uçları).
- Önbellekleme, kuyruk, hız sınırlama, yeniden deneme (retry) içermez — çağıran katmanın işidir.
- Kayıt operatörü (registrar) yanıtını **varsayılan olarak** takip etmez; `followReferrals: true` ile açılır.
- Kullanıcı arayüzü, framework entegrasyonu, oturum/veritabanı içermez.

## Kapsam sınırı

Depo tek pakettir: `src/` kütüphane, `bin/whois` CLI, `resources/servers.json` veri, `tests/` testler,
`docs/agents/` ajan bağlamı. Başka depo veya servis bağımlılığı yoktur.

## Sözlük

| Terim | Anlam |
|---|---|
| Registry (sicil) | TLD'yi yöneten kuruluş; `.com` için Verisign. |
| Registrar (kayıt operatörü) | Alan adını son kullanıcıya satan kuruluş. |
| Thin answer | Yalnızca `Registrar WHOIS Server` gibi yönlendirme içeren kısa sicil yanıtı. |
| Referral | Thin yanıttaki kayıt operatörü sunucusuna tekrar sorulan sorgu. |
| Not-found pattern | Yanıtta göründüğünde "alan adı müsait" anlamına gelen düz metin kalıbı. |
| IDN | Unicode alan adı; ASCII karşılığı punycode (`xn--...`). |
| Punycode | `xn--trkiye-3ya.com` biçimindeki ASCII gösterim. |
