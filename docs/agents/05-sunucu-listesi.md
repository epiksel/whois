# 05 — Sunucu listesi (`resources/servers.json`)

## Biçim

```json
{
    "<tld>": ["<sunucu>", "<kayıtlıDeğilKalıbı>"]
}
```

| Alan | Kural |
|---|---|
| `<tld>` | Küçük harf, nokta içerebilir (`co.uk`, `ac.jp`, `xn--p1ai`) |
| `<sunucu>` | WHOIS ana makinesi (`whois.nic.uk`) veya `http(s)://` ile başlayan uç |
| `<kayıtlıDeğilKalıbı>` | Yanıtta göründüğünde "müsait" anlamına gelen **düz metin**; ya da `MAXCHARS:<n>` |

Kurallar:

- Anahtar tekrarı yoktur; dosya `json_decode(..., JSON_THROW_ON_ERROR)` ile okunur.
- Sunucu alanı boş olamaz (`ServerDefinition::fromArray()` hata verir).
- `http(s)://` uçlarında sorgu parametresi anahtara **dahildir**; alan adı sonuna eklenir:
  `"gr": ["http://grwhois.ics.forth.gr:800/plainwhois/plainWhois?domainName=", "not exist"]`.
- `MAXCHARS:<n>`: alan adı çıkarıldıktan sonra kalan yanıt `n` karakterden kısaysa `Available`.
  Şu an dosyada `MAXCHARS` kaydı yoktur; biçim desteklenir.
- Kalıplar **düz metin** olarak aranır (`mb_stripos`), regex olarak derlenmez. `Domain not found.`
  gibi nokta içeren kalıplar bu yüzden yanlış eşleşmez.

## Çözümleme sırası

`example.co.uk` için `Domain::tldCandidates()` → `["example.co.uk", "co.uk", "uk"]`; ilk bulunan anahtar
kullanılır. Yani `co.uk` kaydı `uk` kaydından önce gelir.

## Güncelleme prosedürü

1. Kaydı ekle/düzelt; anahtarı küçük harf ve alfabetik konumda tut.
2. `composer test` — `itLoadsTheBundledRegistry` sayıyı ve `com` kaydını doğrular.
3. Elle doğrula: `php bin/whois --json <örnek>.<tld>` ve kayıtlı/kayıtsız iki örnekle `status` kontrolü.
4. Davranış değiştiyse `README.md` (EN + TR) ve gerekirse bu dosya aynı turda güncellenir.

## Mevcut durum

| Ölçü | Değer |
|---|---|
| Kayıt sayısı | 978 |
| HTTP(S) uç sayısı | 26 |
| `MAXCHARS` kaydı | 0 |
| Kalıbı olmayan kayıt | 0 |

## Bilinen veri düzeltmeleri

- `build` kaydındaki sunucu adındaki sondaki boşluk temizlendi (`whois.nic.build`).
- `com` ve `net` kayıtları Verisign'ın thin sunucusunu (`whois.crsnic.net`) gösterir; kayıt operatörü
  bilgisi için `followReferrals` gerekir.
