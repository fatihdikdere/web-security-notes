# SSRF Cheat Sheet (OSWE odaklı + .NET secure code review)

> **Kural:** Blacklist asla yeterli değil (sonsuz bypass var). Doğru savunma allowlist + çözümlenen IP kontrolü. Saldırıda: URL'yi nereye çevirebiliyorum, parser'ın gerçek host'u neresi sayıyor?

---

## 0. Tanım ve impact

**SSRF (Server-Side Request Forgery):** Sunucuyu kandırıp **onun adına** istek attırmak. Kullanıcı bir URL parametresini kontrol ediyorsa (örn. `stockApi=...`), onu iç/yasak hedefe çevirirsin.

**Neden tehlikeli:**
- İç servisler: `http://localhost/admin` (firewall arkası, dışarıdan erişilemez ama sunucudan erişilir)
- Cloud metadata: `http://169.254.169.254/` (AWS/GCP credential sızıntısı — **Capital One ihlali** bu)
- İç ağ taraması: `192.168.0.X`, `10.0.0.X` (gizli servis keşfi)
- Protokol kötüye kullanımı: `file://`, `gopher://`, `dict://`

---

## 1. Basic SSRF — against the server itself

URL parametresini localhost'a çevir:
```
stockApi=http://localhost/admin
```
→ iç admin paneline eriş → sonra işlem yap (örn. `http://localhost/admin/delete?username=carlos`).

> Lab "Basic SSRF against the local server": `stockApi` → `http://localhost/admin` → delete user.

---

## 2. Basic SSRF — against another back-end system

İç IP aralığını **tara** (Burp Intruder ile):
```
stockApi=http://192.168.0.§X§:8080/admin
```
- Intruder Sniper, pozisyon son oktet (0-255), payload Numbers
- Farklı status/uzunluk dönen IP = canlı iç servis
- Bulunca aynı yerde admin işlemini çalıştır

> Lab "Basic SSRF against another back-end system": 192.168.0.X:8080/admin brute → delete user.

---

## 3. Circumventing defenses (filtre aşma)

### 3a. Blacklist-based (kara liste)
Uygulama `127.0.0.1`, `localhost` engeller. Aşmak = **aynı yeri farklı yazmak**:
| Teknik | Örnek |
|--------|-------|
| Kısa form | `http://127.1` |
| Sıfır | `http://0` / `http://0.0.0.0` |
| IPv6 | `http://[::1]` |
| Decimal | `http://2130706433` |
| Hex | `http://0x7f000001` |
| Octal | `http://0177.0.0.1` |
| DNS | 127.0.0.1'e çözümlenen domain |

Ek: büyük/küçük harf (`LOCALHOST`), engellenen kelimeyi çift URL-encode (`admin` → `admi%6e` → `admi%256e`).

> **Lab çözümü (blacklist filter):** İKİ savunma vardı → host için `127.1` (veya decimal) ile `127.0.0.1`/`localhost` bypass + `admin` de bloklu olduğu için **double URL-encode**: `a` → `%2561` (çünkü `%25`=`%`, bir decode sonra `%61`, iki decode sonra `a`). Payload: `http://127.1/%2561dmin`. İki parser/decode katmanı uyumsuzluğu.

### 3b. Whitelist-based (beyaz liste)
URL'nin **izinli domaini içermesi** şart. Aşmak = **URL parser'ı aldat** (gerçek host neresi?):
- **`@` (credentials):** `http://izinli-domain@gerçek-hedef/` → `@`'dan önce kullanıcı adı, host sonrası. `http://stock.site@localhost/`
- **`#` (fragment):** `http://localhost#izinli-domain` → `#` sonrası host'tan atılır
- **Kombinasyon:** `http://localhost:80%23@stock.site/admin` (`%23`=`#`)
- **Subdomain:** `http://izinli-domain.saldırgan.com`

**userinfo = `username:password`** (URL'de `@`'dan önce, eski HTTP Basic Auth kalıntısı). Parser `@` öncesini anlamsız credential sayıp umursamaz, host diye `@` sonrasını okur — trick'in temeli bu.

**Parser differential (URL parsing confusion):** Aynı URL'ye bakan İKİ kod var → **filtre** (host stock mi?) ve **fetcher** (asıl isteği atan `HttpClient`). Double-encoded `#` ile ikisini çeliştirirsin:
- Filtre `%23`'ü düz harf sanar → `@`'a göre böler → host = **stock** (✅ geçer)
- Fetcher bir decode daha yapar → `%23`→`#` → fragment başlar → host = **localhost** (içeri gider)

> **Lab çözümü (whitelist filter):** `stockApi=http://localhost:80%2523@stock.weliketoshop.net/admin/delete?username=carlos`. `%2523`→`%23`→`#`. Tek/double encode'u decode katmanına göre deneyerek bul.

### 3c. Open redirection ile bypass
Hem kara hem beyaz liste güçlüyse: **izinli domaindeki open-redirect**'i kullan.
```
stockApi=https://izinli-site/product/nextProduct?path=http://192.168.0.12:8080/admin
```
Sunucu izinli URL'ye gider (filtre memnun) → 302 redirect alır → iç hedefe **takip eder**.

**Kritik:** İç URL'yi **doğrudan** SSRF parametresine koyma (filtre engeller). İzinli bir open-redirect endpoint'ine işaret et, onun `path` parametresini iç hedefe çevir — sunucu redirect'i takip eder.

> **Lab çözümü (filter bypass via open redirection):** Önce open redirect'i bul (ürün sayfasındaki "next product" → `path=` param'ı keyfi URL'ye sektiriyor mu). Sonra zincirle: `stockApi=/product/nextProduct?currentProductId=X&path=http://192.168.0.12:8080/admin/delete?username=carlos`. Sunucu izinli nextProduct'ı çeker → 302 → iç admin'e takip eder.
>
> **Bulma sezgisi:** Redirect/`path`/`url`/`next` gibi parametre gör → keyfi bir yere yönlendiriyor mu diye dene-yanıl.

---

## 4. Blind SSRF

Cevap görünmez; istek gittiğini **out-of-band** doğrularsın (Burp Collaborator). 
- `Referer` header veya URL parametresine Collaborator domainini koy → DNS/HTTP pingi gelirse SSRF var.
- Impact: iç servis keşfi, bazen RCE'ye zincir. SQLi OAST mantığının aynısı.

---

## 5. Gizli saldırı yüzeyi (hidden attack surface)
- **Partial URL:** sadece host/path parametresi kontrol edilse bile denenebilir
- **URL within data formats:** XML (XXE ile birleşir), JSON içindeki URL alanları
- **Referer header:** analytics/log sistemleri Referer'daki URL'yi ziyaret edebilir → SSRF

---

## 6. .NET / secure code review (mülakat)

SSRF genelde `HttpClient` / `WebRequest` / `WebClient`'a **kullanıcı kontrollü URL** verince olur:
```csharp
// TEHLİKELİ
var resp = await httpClient.GetAsync(userProvidedUrl);
```

**Fix:**
- **Katı allowlist** (sadece belirli host + port), blacklist DEĞİL
- URL'yi **çözümleyip IP'yi kontrol et** → private/iç aralıkları reddet (127/8, 10/8, 172.16/12, 192.168/16, 169.254/16)
- **Redirect'leri takip etme:** `new HttpClientHandler { AllowAutoRedirect = false }`
- **DNS rebinding'e karşı:** çözümlenen IP'yi istek anında doğrula (TOCTOU)
- Metadata endpoint'ini (`169.254.169.254`) ağ seviyesinde engelle

**Mülakat — "SSRF nasıl önlenir?"** → Blacklist yetmez (decimal/hex/IPv6/redirect ile aşılır). Allowlist + IP doğrulama + redirect kapatma.

---

## 7. Metodoloji
1. URL/host/path alan tüm parametreleri bul (gizli olanlar dahil — Referer, XML, JSON)
2. localhost/iç IP dene → cevap farkına bak
3. Filtre varsa → blacklist (alternatif gösterim) / whitelist (`@` `#`) / open-redirect
4. Cevap görünmüyorsa → Collaborator ile blind doğrula
5. Erişilen iç serviste admin/işlem endpoint'ini çalıştır

---

## Çözülen lab'lar
- Basic SSRF against the local server
- Basic SSRF against another back-end system (Intruder IP tarama)
- SSRF with blacklist-based input filter (127.1 + `%2561dmin` double-encode)
- SSRF with whitelist-based input filter (parser differential, `%2523@`)
- SSRF with filter bypass via open redirection (nextProduct `path` zincirleme)

## Sıradaki (opsiyonel)
- [ ] Blind SSRF with Burp Collaborator
- [ ] Blind SSRF with Shellshock exploitation