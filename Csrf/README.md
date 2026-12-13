# CSRF Cheat Sheet (OSWE odaklı + .NET secure code review)

> **Kural:** Token "var" olması yetmez — **doğrulaması sağlam mı?** CSRF token session'a bağlı + tahmin edilemez + her state-changing istekte doğrulanmalı. Code review refleksi: "token var ama method/varlık/session kontrolü yeterli mi?"

---

## 0. Tanım + 3 şart
CSRF = kurbanın tarayıcısını, giriş yaptığı siteye **onun adına** istek atmaya kandırmak. Cookie otomatik gittiği için işlem kurban adına yapılır.
**Şartlar:** (1) state değiştiren işlem · (2) **cookie tabanlı** oturum · (3) **tahmin edilebilir** istek (unguessable token yok).

---

## 1. Basic CSRF (savunma yok)
Otomatik submit eden form, exploit server'da:
```html
<form action="https://LAB.web-security-academy.net/my-account/change-email" method="POST">
  <input type="hidden" name="email" value="attacker@evil.com">
</form>
<script>document.forms[0].submit();</script>
```
Store → Deliver to victim → kurbanın cookie'siyle gönderilir → email değişir.

> Lab çözüldü: CSRF with no defenses.

---

## 2. Token validation bypass'ları (token var ama kusurlu)

### 2a. Method'a bağlı doğrulama
Token **POST'ta** kontrol ediliyor ama **GET'te edilmiyor** → POST→GET çevir, token'ı sil. PoC GET form veya `<img src>`.

### 2b. Token yoksa kontrol atlanıyor
Token parametresini **tamamen sil** (boş değil, yok) → "token yoksa doğrulama yapma" hatası.

### 2c. Token session'a bağlı değil
Uygulama token'ın **geçerli olduğunu** kontrol ediyor ama **kime ait** olduğunu değil → kendi geçerli token'ını al, kurbanın isteğinde kullan (herkese geçer).

### 2d. Token non-session cookie'ye bağlı
Token bir cookie'ye bağlı ama o cookie **session cookie'si değil** → kendi token+cookie çiftini al, **cookie injection** (örn. başka bir CRLF/header injection gadget'ıyla) ile kurbana set et.

### 2e. Token cookie'de duplicate (flawed double-submit)
Token hem parametre hem cookie'de, sunucu **ikisi eşit mi** diye bakıyor (değeri doğrulamıyor) → cookie injection ile `csrf=fake` set et, parametreye de `fake` yaz → eşit → geçer.

---

## 3. SameSite bypass'ları
- **SameSite=Lax (modern default):** cross-site **GET + top-level navigation**'da cookie **yine gönderilir** → istek GET ile yapılabiliyorsa veya `window.location`/link ile top-level navigation yaparsan CSRF çalışır. (POST + Lax çoğu CSRF'i durdurur.)
- **Method override:** POST isteğini `_method=POST` veya GET'e çevirip Lax'ı aş.
- **SameSite=Strict:** cross-site hiç gönderilmez → **on-site gadget** gerekir (sitedeki bir client-side redirect/open-redirect üzerinden isteği aynı-site bağlamında tetikle).
- **Sibling domain:** SameSite site'i (eTLD+1) bazında → alt/kardeş domain'de XSS varsa same-site sayılır.

---

## 4. Referer-based bypass'ları
- **Referer yoksa kontrol atlanıyor** → Referer'ı bastır: `<meta name="referrer" content="no-referrer">` → "Referer yok, geç" hatası.
- **Referer substring/prefix kontrolü** → hedef domain'i kendi URL'ine göm:
  - İçerir kontrolü: `https://evil.com/?hedef.com` 
  - Prefix kontrolü: `https://hedef.com.evil.com`
  - `history.pushState` ile Referer'ı manipüle et.

---

## 5. Doğru savunma
- **Anti-CSRF token:** tahmin edilemez + **session'a bağlı** + her state-changing istekte **doğrulanır** (varlık + sahiplik). Senkronizasyon token pattern.
- **SameSite=Strict/Lax** cookie.
- **Double-submit** doğru yapılırsa (token değeri doğrulanır, sadece eşitlik değil).
- **Custom header + CORS preflight** (JS sadece kendi origin'inde header set edebilir).

---

## 6. .NET / secure code review (mülakat)
- **`[ValidateAntiForgeryToken]`** attribute + **`@Html.AntiForgeryToken()`** → ASP.NET built-in CSRF token.
- **`[AutoValidateAntiforgeryToken]`** → tüm unsafe method'lara otomatik uygula.
- **SameSite:** `CookiePolicyOptions` / cookie `SameSite = SameSiteMode.Lax/Strict`.
- ⚠️ Code review: state değiştiren POST/PUT/DELETE action'da antiforgery kontrolü **var mı**? GET ile state değiştiren action (kötü pratik) → CSRF'e açık.

**Mülakat cümlesi:** *"CSRF cookie otomatik gittiği için istek forge etmek. Savunma anti-CSRF token (session'a bağlı, doğrulanan) + SameSite. Bypass'lar token doğrulamasının kusurundan: method'a bağlı, yoksa atlanıyor, session'a bağlanmamış. .NET'te [ValidateAntiForgeryToken] + SameSite. Code review'da 'token var mı' değil 'doğrulaması sağlam mı' bakarım."*

---

## 7. Metodoloji
1. State değiştiren istek bul (change email/password)
2. CSRF token var mı?
3. Yoksa → direkt PoC
4. Varsa doğrulamayı sına: method değiştir (POST→GET), token'ı sil, başka hesabın token'ını kullan, cookie'deki token'ı oyna
5. SameSite/Referer savunması varsa → GET+top-level nav / Referer bastır veya domain göm

---

## Çözülen lab'lar
- CSRF vulnerability with no defenses (auto-submit form PoC)

## Sıradaki
- [ ] Token validation depends on request method (POST→GET)
- [ ] Token validation depends on token being present (sil)
- [ ] Token not tied to user session
- [ ] Token tied to non-session cookie
- [ ] Token duplicated in cookie
- [ ] SameSite Lax/Strict bypass
- [ ] Referer-based bypass