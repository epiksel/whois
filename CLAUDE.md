# CLAUDE.md

Bu dosya **yalnızca işaretçidir**. Kural ve bağlam metni `docs/agents/` altında tutulur; burada
tekrarlanmaz.

- Giriş kapısı: [`AGENTS.md`](AGENTS.md)
- Bölüm dizini ve okuma sırası: [`docs/agents/README.md`](docs/agents/README.md)
- Kod kuralları: [`docs/agents/08-kod-kurallari.md`](docs/agents/08-kod-kurallari.md)
- Tuzaklar: [`docs/agents/06-tuzaklar.md`](docs/agents/06-tuzaklar.md)
- Doğrulama: [`docs/agents/07-test-ve-dogrulama.md`](docs/agents/07-test-ve-dogrulama.md)

## Görev → bölüm

| Görev | Bölüm |
|---|---|
| Yeni sınıf/metot ekleme | [`08-kod-kurallari.md`](docs/agents/08-kod-kurallari.md) → [`03-dosya-sorumluluk.md`](docs/agents/03-dosya-sorumluluk.md) |
| Yeni TLD veya kalıp düzeltmesi | [`05-sunucu-listesi.md`](docs/agents/05-sunucu-listesi.md) |
| Genel API değişikliği | [`04-api-sozlesmesi.md`](docs/agents/04-api-sozlesmesi.md) |
| Sorgu akışı / taşıyıcı değişikliği | [`02-mimari.md`](docs/agents/02-mimari.md) |
| Test ekleme | [`07-test-ve-dogrulama.md`](docs/agents/07-test-ve-dogrulama.md) |
| Teslim öncesi kontrol | [`09-kontrol-listesi.md`](docs/agents/09-kontrol-listesi.md) |

## Kısa akış

1. İlgili `docs/agents/` bölümünü oku.
2. Değişikliği tek amaçla, en az dosyada yap.
3. `composer lint` + `composer test` çalıştır.
4. Aynı turda ilgili doküman bölümünü güncelle.
5. Ne değişti, ne doğrulandı, ne yapılmadı — açıkça raporla; commit mesajı öner.
