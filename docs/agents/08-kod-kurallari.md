# 08 — Kod kuralları

Bu dosya **bağlayıcıdır**. Çelişki olursa kod ve bu dosya geçerlidir; `AGENTS.md` yalnız yönlendirir.

## 1. Dil sürümü ve sözdizimi

1. `composer.json` içindeki `"php": ">=8.5"` **düşürülmez**.
2. Her PHP dosyası `<?php` + `declare(strict_types=1);` ile başlar; kapanış `?>` yazılmaz.
3. Tipli sabit (`public const string VERSION`), `readonly` sınıf/özellik, `enum`, first-class callable
   (`trim(...)`), named argument kullanımı serbesttir ve korunur.
4. Tüm parametre, dönüş ve özellik tipleri yazılır; `mixed` yalnız zorunlu hâllerde.
5. Global fonksiyon tanımlanmaz; yardımcılar `final` sınıflarda `static` metot olur.
6. Metot gövdesinin açılış süslü parantezi **imza satırıyla aynı satırdadır**; parantez tek başına
   satıra yazılmaz. Çok satırlı imzada parantez, kapanış `)` satırının sonuna eklenir.

   ```php
   public function itAcceptsADomainInstance(): void {
       // ...
   }

   public function __construct(
       float $timeout = 10.0,
   ) {
       // ...
   }
   ```

   Sınıf/enum/arayüz gövdesinin parantezi ayrı satırda kalır (PSR-12); kural yalnız metot ve
   fonksiyon gövdelerini kapsar.

## 2. PSR-4 ve dosya düzeni

1. Ad alanı kökü `Epiksel\Whois\` → `src/`; testler `Epiksel\Whois\Tests\` → `tests/`.
2. Bir dosyada tek sınıf/enum/arayüz; dosya adı tam nitelikli adla aynı.
3. Alt dizinler sorumluluğa göre: `Registry/`, `Transport/`, `Support/`, `Exception/`.
4. Yeni sınıf eklerken `03-dosya-sorumluluk.md` tablosuna satır eklenir.

## 3. Sınıf tasarımı

1. Somut sınıflar `final`; genişletme gerekiyorsa arayüz çıkarılır (`Transport` gibi).
2. Değişmez veri taşıyan sınıflar `readonly` (`Response`, `ServerDefinition`).
3. Ağ, dosya ve saat erişimi enjekte edilir; sınıf içinde `new` ile gizli bağımlılık kurulmaz
   (varsayılanlar `Whois` içinde açıkça atanır).
4. Durum tutan sınıf yok; `Whois` örneği tekrar kullanılabilir.

## 4. Hata yönetimi

1. Kütüphane `RuntimeException` türevi `WhoisException` ailesini fırlatır; `false`/`null` ile sessiz
   hata yutulmaz (istisna: `tryLookup`, `tryFromString`).
2. `@` ile bastırılan her çağrının dönüşü kontrol edilir ve anlamlı istisnaya çevrilir.
3. İstisna mesajları İngilizce, tek cümle, hangi değerin sorunlu olduğunu içerir.
4. `catch` bloklarında geniş `\Throwable` yakalanmaz; beklenen tür yazılır.

## 5. Güvenlik ve çıktı

1. Ham yanıt `text()` ile döner; HTML'e basılacaksa `html()` kullanılır.
2. `htmlspecialchars` çağrısı `ENT_QUOTES | ENT_SUBSTITUTE` ve `'UTF-8'` ile yapılır.
3. TLS doğrulaması (`CURLOPT_SSL_VERIFYPEER`, `verify_peer`) kapatılmaz.
4. Kullanıcı girdisiyle dosya yolu oluşturulmaz; `serversFile` yalnız okuma amaçlıdır.
5. Sır, anahtar, kimlik bilgisi depoya yazılmaz.

## 6. Geriye uyumluluk

1. Kullanıcı açıkça istemedikçe **geriye uyumluluk kodu yazılmaz**.
2. Kaldırılan yüzey: `whois.php`, global `Whois` sınıfı, `getClientIp()`, `cacert()`,
   `utf8_convert_encoding()`, kökteki `servers.json`. Bunlar geri getirilmez, "kaldırıldı" notu
   bırakılmaz.
3. Taşıma tam taşımadır: eski yer ve artıkları kalmaz.

## 7. Veri dosyası

1. `resources/servers.json` biçimi `05-sunucu-listesi.md` ile sabittir.
2. Kalıplar düz metindir; regex meta karakterleri kaçırılmaz, regex olarak yorumlanmaz.
3. Kayıt eklerken anahtar küçük harf ve alfabetik sırada tutulur.

## 8. Test

1. Ağ erişimi yok; `FakeTransport` kullanılır.
2. Yeni davranış için test yazılır; test adı `it...` biçiminde ve davranışı anlatır.
3. `phpunit.xml` katı modları kapatılmaz.
4. `composer lint` ve `composer test` teslimden önce çalıştırılır.

## 9. Doküman güncelleme tablosu

| Değişiklik | Güncellenecek dosya |
|---|---|
| Yeni/Değişen genel API | `04-api-sozlesmesi.md`, `README.md` (EN + TR) |
| Sorgu akışı, taşıyıcı, yönlendirme | `02-mimari.md`, gerekirse `06-tuzaklar.md` |
| Yeni sınıf/dosya/sorumluluk | `03-dosya-sorumluluk.md` |
| `servers.json` biçimi veya sayıları | `05-sunucu-listesi.md`, `README.md` |
| Test sayısı/komutları | `07-test-ve-dogrulama.md`, `09-kontrol-listesi.md` |
| PHP sürümü, bağımlılık, komut | `01-depo-ve-ortam.md`, `README.md` |
| CI/workflow veya action sürümü | `01-depo-ve-ortam.md` (§ CI), `06-tuzaklar.md`, `09-kontrol-listesi.md` |
| Yeni kural/yasak | bu dosya + `AGENTS.md` özet maddesi |
| Kullanıcıya dönük kullanım | `README.md` (İngilizce ve Türkçe bölüm birlikte) |

## 10. Git

1. Kullanıcı açıkça istemedikçe `git add/commit/push` yapılmaz.
2. Her değişiklik turunda **kısa** commit mesajı önerilir: tek satır başlık + en fazla 3 madde.
3. `composer.lock`, `vendor/`, `.phpunit.cache/`, `.cptr` commit edilmez.
4. `/gitrepos/documents` güncelliğini yitirirse gerekli tüm güncellemeler aynı turda yapılır ve o depo
   için **ayrı** commit mesajı önerilir.

## 11. Dil ve üslup

1. Kod, yorum ve istisna mesajları İngilizce; ajan dokümanları Türkçe.
2. Kullanıcı dokümanı `README.md` içinde İngilizce ve Türkçe bölüm olarak birlikte güncellenir.
3. Yorumlar "ne" değil "neden" anlatır; tekrar eden açıklama yazılmaz.
