# 02 — Mimari

## Katmanlar

```
bin/whois (CLI)
      │
      ▼
Whois  ──────────────►  ServerRegistry ──► resources/servers.json
  │  lookup()                 │
  │                           └─ resolve(Domain) → ServerDefinition
  ├─ Domain::fromString()  (ayrıştırma + IDN → punycode)
  ├─ Transport::query()    (SocketTransport | HttpTransport)
  ├─ Text::toUtf8()        (kodlama normalizasyonu)
  ├─ AvailabilityMatcher   (Status: registered | available | unknown)
  └─ Referral::detect()    (opsiyonel, followReferrals)
      │
      ▼
Response (readonly) — text, status, server, referralServer, registryText
```

## Sorgu akışı (`Whois::lookup`)

1. Girdi `string` ise `Domain::fromString()` ile ayrıştırılır; `Domain` ise doğrudan kullanılır.
2. `ServerRegistry::resolve()` en özel anahtarı arar: `a.b.co.uk` → `b.co.uk` → `co.uk` → `uk`.
   Bulunamazsa `UnsupportedTldException`.
3. `ServerDefinition::isHttp()` ise `HttpTransport`, değilse `SocketTransport` kullanılır.
4. Yanıt `Text::toUtf8()` + `trim()` ile normalize edilir.
5. `AvailabilityMatcher::detect()` durumu belirler.
6. `followReferrals` açık ve durum `Registered` ise `Referral::detect()` ile kayıt operatörü sunucusu
   bulunur, sorgu oraya tekrarlanır; hata olursa sicil yanıtı korunur.
7. `Response` döner.

## Taşıyıcılar

| Taşıyıcı | Ne zaman | Ayrıntı |
|---|---|---|
| `SocketTransport` | Sunucu `http(s)://` ile başlamıyorsa | `fsockopen` + 43 portu, `domain\r\n` sorgusu, 1 MiB üst sınır, `stream_set_timeout` |
| `HttpTransport` | Sunucu `http(s)://` ile başlıyorsa | `curl` varsa curl, yoksa stream context; `strip_tags`, HTTP ≥ 400 hata |

Her ikisi de `Transport` arayüzünü uygular; testlerde `tests/Fixtures/FakeTransport.php` geçirilir.

## Durum belirleme

| Girdi | Sonuç |
|---|---|
| `maxChars` tanımlı | Alan adı çıkarılmış yanıt uzunluğu ≤ `maxChars` → `Available`, değilse `Registered` |
| `notFoundPattern` tanımlı | Kalıp yanıtta (büyük/küçük harf duyarsız, boşluklar sadeleştirilmiş) varsa `Available`, yoksa `Registered` |
| İkisi de yok veya yanıt boş | `Unknown` |

## Değişmezler

- `Whois` sınıfı `final` ve durumsuzdur (sadece `readonly` bağımlılıklar); aynı örnek tekrar kullanılabilir.
- `Response` ve `ServerDefinition` `readonly`; sorgu sonucu sonradan değiştirilemez.
- Ağ erişimi yalnız taşıyıcılarda; diğer sınıflar saf fonksiyoneldir.
- Varsayılan olarak tek `lookup()` = tek ağ isteği.
