# 09 — Teslim öncesi kontrol listesi

## Zorunlu

- [ ] `composer validate --strict` → `./composer.json is valid`
- [ ] `composer lint` → tüm dosyalar `No syntax errors detected`
- [ ] `composer test` → `OK (45 tests, 92 assertions)` (test eklendiyse sayı güncellendi)
- [ ] `php bin/whois --timeout=10 example.com` → `registered`
- [ ] `php bin/whois --timeout=10 "test-$(date +%s).com"` → `available`
- [ ] `php bin/whois --timeout=8 example.unknown; echo $?` → mesaj + `1`
- [ ] `php bin/whois --help` → kullanım metni, çıkış `0`

## Kod

- [ ] Yeni/değişen dosyalarda `declare(strict_types=1);` var, kapanış `?>` yok
- [ ] PSR-4: dosya adı = sınıf adı, ad alanı `Epiksel\Whois\`
- [ ] Somut sınıflar `final`, veri taşıyanlar `readonly`
- [ ] İstisnalar `WhoisException` ailesinden; mesajlar İngilizce ve tek cümle
- [ ] `@` ile bastırılan çağrıların dönüşü kontrol ediliyor
- [ ] Metot gövdesinin `{` parantezi imza satırıyla aynı satırda (`08-kod-kurallari.md` §1.6)
- [ ] TLS doğrulaması açık
- [ ] Ağ erişimi yalnız taşıyıcılarda

## Veri

- [ ] `resources/servers.json` geçerli JSON, anahtarlar küçük harf
- [ ] Yeni TLD kaydı alfabetik yerde, sunucu alanı boş değil
- [ ] Kalıp düz metin (regex değil)

## Doküman

- [ ] `README.md` İngilizce **ve** Türkçe bölüm aynı turda güncellendi
- [ ] `docs/agents/` içinde davranış değişikliğine karşılık gelen dosya güncellendi
      (`08-kod-kurallari.md` §9 tablosu)
- [ ] `AGENTS.md` özet maddeleri hâlâ doğru
- [ ] `/gitrepos/documents` etkilendiyse güncellendi ve ayrı commit mesajı önerildi

## CI

- [ ] `.github/workflows/tests.yml` içinde `actions/checkout@v7` (SHA-256 depo; v6.0.3 altına inilmez)
- [ ] `python3 -c "import yaml;yaml.safe_load(open('.github/workflows/tests.yml'))"` → hatasız
- [ ] Push sonrası `tests` işi yeşil; checkout adımı `couldn't find remote ref` vermiyor

## Git

- [ ] `git status` incelendi; `vendor/`, `composer.lock`, `.phpunit.cache/`, `.cptr` listede değil
- [ ] Commit/push **yapılmadı** (açık talep yoksa)
- [ ] Kısa commit mesajı önerildi (tek satır başlık + en fazla 3 madde)

## Rapor

- [ ] Ne değişti, ne doğrulandı, ne yapılmadı açıkça yazıldı
- [ ] Bilinen sınırlar (ör. HTTP WHOIS uçlarının kırılganlığı) belirtildi
