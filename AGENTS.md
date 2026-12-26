# AGENTS.md — Yönlendirici

Bu deponun **bağlam belgeleri `docs/agents/` altındadır**. Bu dosya içerik taşımaz; yalnızca doğru
bölüme yönlendirir. Çelişki olursa `docs/agents/` ve kod geçerlidir.

> **Tek kaynak:** [`docs/agents/README.md`](docs/agents/README.md) — bölüm dizini ve okuma sırası.

## İlk üç adım

1. [`docs/agents/00-genel-bakis.md`](docs/agents/00-genel-bakis.md) ve
   [`docs/agents/README.md`](docs/agents/README.md) oku.
2. `git log --oneline -5` ve `git status` ile mevcut durumu doğrula
   ([`01-depo-ve-ortam.md`](docs/agents/01-depo-ve-ortam.md)).
3. Kod yazmadan önce [`06-tuzaklar.md`](docs/agents/06-tuzaklar.md) ve
   [`08-kod-kurallari.md`](docs/agents/08-kod-kurallari.md) oku.

## Hızlı harita

| İhtiyaç | Bölüm |
|---------|-------|
| Projeyi 10 satırda anlamak | [`00-genel-bakis.md`](docs/agents/00-genel-bakis.md) |
| Depo/ortam/komutlar | [`01-depo-ve-ortam.md`](docs/agents/01-depo-ve-ortam.md) |
| Mimari ve sorgu akışı | [`02-mimari.md`](docs/agents/02-mimari.md) |
| Hangi dosya ne yapar | [`03-dosya-sorumluluk.md`](docs/agents/03-dosya-sorumluluk.md) |
| Genel API sözleşmesi | [`04-api-sozlesmesi.md`](docs/agents/04-api-sozlesmesi.md) |
| `servers.json` biçimi ve bakımı | [`05-sunucu-listesi.md`](docs/agents/05-sunucu-listesi.md) |
| Kritik tuzaklar | [`06-tuzaklar.md`](docs/agents/06-tuzaklar.md) |
| Test ve doğrulama | [`07-test-ve-dogrulama.md`](docs/agents/07-test-ve-dogrulama.md) |
| Kod kuralları | [`08-kod-kurallari.md`](docs/agents/08-kod-kurallari.md) |
| Teslim öncesi kontrol | [`09-kontrol-listesi.md`](docs/agents/09-kontrol-listesi.md) |
| Kullanıcı dokümanı (EN/TR) | [`README.md`](README.md) |

## Değişmezler (özet)

- **PHP 8.5 altına inilmez.** `composer.json` içindeki `"php": ">=8.5"` düşürülmez; tipli sabit
  (`public const string`) ve `readonly` sınıf kullanımı geri alınmaz.
- **PSR-4 ad alanı `Epiksel\Whois\` → `src/`** eşlemesi korunur; `src/` altında tek sınıf tek dosyada
  ve dosya adı sınıf adıyla aynıdır.
- **Metot gövdesinin `{` parantezi imza satırıyla aynı satırdadır** (`public function x(): void {`);
  sınıf/enum/arayüz gövdesi ayrı satırda kalır ([`08-kod-kurallari.md`](docs/agents/08-kod-kurallari.md)).
- **Ağ erişimi testlerde yoktur.** Testler `tests/Fixtures/FakeTransport.php` kullanır; canlı sorgu
  yalnız elle `bin/whois` ile yapılır.
- **CI'da `actions/checkout@v7` kullanılır.** Depo SHA-256 nesne biçimindedir; v6.0.3 altındaki sürümler
  `couldn't find remote ref` ile düşer ([`01-depo-ve-ortam.md`](docs/agents/01-depo-ve-ortam.md)).
- **`servers.json` kalıpları düz metindir**, düzenli ifade olarak derlenmez
  ([`05-sunucu-listesi.md`](docs/agents/05-sunucu-listesi.md)).
- **Yönlendirme takibi varsayılan kapalıdır**; bir sorgu varsayılan olarak tek ağ isteğidir.
- **Kullanıcı açıkça istemedikçe commit/push yapılmaz;** her değişiklik turunda commit mesajı önerilir.
- **Kullanıcı açıkça istemedikçe geriye uyumluluk kodu yazılmaz** (eski `Whois` sınıfı, eski global
  fonksiyonlar, eski `whois.php` dosyası geri getirilmez).
- **`documents` deposu güncelliğini yitirirse** gerekli tüm güncellemeler aynı turda yapılır; `documents`
  değişen turlarda ona **ayrı bir commit mesajı** önerilir.

Ayrıntı ve gerekçeler: [`docs/agents/`](docs/agents/README.md).
