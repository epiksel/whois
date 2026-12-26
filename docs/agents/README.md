# docs/agents/README.md — Bölüm dizini

Bu dizin, `epiksel/whois` deposunda çalışan yapay zekâ ajanları için **tek bağlam kaynağıdır**.
`AGENTS.md` ve `CLAUDE.md` yalnızca buraya yönlendirir.

## Okuma sırası (atlanmaz)

| # | Dosya | Ne için |
|---|---|---|
| 1 | [`00-genel-bakis.md`](00-genel-bakis.md) | Proje nedir, kapsamı nedir |
| 2 | [`01-depo-ve-ortam.md`](01-depo-ve-ortam.md) | Depo, PHP sürümü, komutlar |
| 3 | [`02-mimari.md`](02-mimari.md) | Katmanlar ve sorgu akışı |
| 4 | [`08-kod-kurallari.md`](08-kod-kurallari.md) | Bağlayıcı kod kuralları |
| 5 | Göreve özel **tek** dosya | Aşağıdaki tablo |

Tamamını baştan sona okumak gerekmez; göreve göre hedef dosyaya gidilir.

## Görev → dosya

| Görev | Dosya |
|---|---|
| Projeyi anlamak | [`00-genel-bakis.md`](00-genel-bakis.md) |
| Ortam/kurulum/komutlar | [`01-depo-ve-ortam.md`](01-depo-ve-ortam.md) |
| Sorgu akışı, taşıyıcı seçimi, yönlendirme | [`02-mimari.md`](02-mimari.md) |
| Sınıf/dosya sorumluluğu | [`03-dosya-sorumluluk.md`](03-dosya-sorumluluk.md) |
| Genel API (`Whois`, `Response`, `Domain`, istisnalar) | [`04-api-sozlesmesi.md`](04-api-sozlesmesi.md) |
| `servers.json` biçimi, yeni TLD, kalıp düzeltmesi | [`05-sunucu-listesi.md`](05-sunucu-listesi.md) |
| Bilinen tuzaklar ve yanlış varsayımlar | [`06-tuzaklar.md`](06-tuzaklar.md) |
| Test, lint, canlı doğrulama | [`07-test-ve-dogrulama.md`](07-test-ve-dogrulama.md) |
| Kod kuralları ve yasaklar | [`08-kod-kurallari.md`](08-kod-kurallari.md) |
| Teslim öncesi kontrol listesi | [`09-kontrol-listesi.md`](09-kontrol-listesi.md) |

## Kapsam dışı

- Kullanıcıya dönük kullanım dokümanı [`README.md`](../../README.md) (İngilizce + Türkçe) dosyasındadır;
  burada tekrarlanmaz.
- Lisans metni [`LICENSE`](../../LICENSE).

## Güncelleme kuralı

Kod davranışı değiştiğinde **aynı turda** ilgili bölüm güncellenir. Hangi değişikliğin hangi dosyayı
etkilediği [`08-kod-kurallari.md`](08-kod-kurallari.md) §9 tablosundadır.
