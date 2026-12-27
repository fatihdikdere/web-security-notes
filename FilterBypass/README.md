# Regex & Character Restriction Bypass Cheat Sheet (OSWE odaklı + secure code review)

> **Kural:** Bir filtre (regex veya karakter kara listesi) payload'ını engelliyorsa, zafiyeti bırakma — filtreyi aş. İki ayrı konu: (1) regex doğrulamasını atlatmak, (2) yasaklı karakterleri başka gösterimle üretmek. İkisi de diğer zafiyetlerin (SQLi, command inj, LFI, auth) içine girer.

---

## 1. Regex bypass

### 1a. Eksik anchor (`^` / `$`)
`preg_match('/admin/', $x)` → `admin` **alt dizisini** arar, formatı kısıtlamaz. `xadminy` de geçer.
- Allowlist (`^...$`) yoksa, araya/önüne/sonuna istediğini ekle.
- Blocklist `preg_match('/badword/', $x)` ise → kelimeyi parçala/encode et, regex'e uymasın ama sink'e ulaşsın.

### 1b. Newline bypass (en klasik, OSWE favorisi)
PCRE'de varsayılan: `$` satır sonundaki `\n`'den **önce** de eşleşir; `.` newline'ı eşlemez.
```php
preg_match('/^[a-z]+$/', $input)   // "abc\n<payload>" → VALID sayılır!
```
`$` ilk satırın sonunu görür, doğrulama geçer; ama `$input` hâlâ payload'ı içeriyor ve sink onu işler. Payload'ı `%0a` (newline) sonrasına koy.
→ Fix: `/D` modifier veya `\z` anchor (gerçek string sonu).

### 1c. preg_match "fail open" (backtrack limit)
Çok uzun/karmaşık girdi PCRE backtrack limitini aşarsa `preg_match` **`false` döner** (hata), `0` değil.
```php
if (preg_match('/karmaşık-pattern/', $x)) { reject(); }  // false → reddetme ÇALIŞMAZ → bypass
```
Devasa input gönder → regex hata verir → kontrol fail-open olur.
→ Fix: `preg_match`'in dönüşünü `=== 1` ile kontrol et, `false`'u reddet.

### 1d. Mod/flag eksikleri
- Case: `/admin/` var ama `/i` yok → `ADMIN` geçer.
- Multiline `/m` beklenmedik davranış.
- Unicode: `/u` yoksa çok baytlı karakterlerle şaşırt.

---

## 2. Karakter kısıt bypass
Belirli karakterler yasaklıysa, aynı anlamı **başka gösterimle** üret.

### 2a. SQLi — tırnak yasak
```sql
0x61646d696e          -- hex string (MySQL)
CHAR(97,100,109,105,110)
$$string$$            -- PostgreSQL dollar-quoting
```

### 2b. Command injection — boşluk yasak
```bash
cat${IFS}/etc/passwd      # ${IFS} = internal field separator (boşluk)
{cat,/etc/passwd}         # brace expansion
cat</etc/passwd           # < redirection
X=$'\x20'                 # tab/alternatif
```
- Slash yasak: `${PATH:0:1}` → `/`, veya `base64 -d` ile komutu çöz.
- Belirli komut adı yasak: `/bin/c?t`, `c''at`, `c\at`, `$@` araya sok.

### 2c. PHP — harf/rakam/karakter yasak
- String'i `chr()`, hex (`"\x61"`), concatenation (`'sy'.'stem'`) ile kur.
- Variable function: `$f='system'; $f('id');` → yasaklı anahtar kelimeyi kaçır.
- İleri: harfsiz PHP (XOR, `++`, `~` ile karakter üretme) — webshell gizleme klasiği.

### 2d. Genel encoding katmanları
- URL encode / **double URL encode** (`%2527` → `%27` → `'`).
- Unicode / overlong UTF-8.
- HTML entity, base64, case variation.
- Null byte (`%00`) — eski PHP'de string kesme.

---

## 3. Tespit refleksi
1. Payload reddedildi → **tam olarak ne engelleniyor?** Tek karakter mi (`'`, boşluk), kelime mi (`union`), format mı (regex)?
2. Regex'se: anchor var mı? newline (`%0a`) deneyebilir miyim? uzun input fail-open yapar mı?
3. Karakter kara listesiyse: aynı şeyi hangi alternatif gösterimle üretebilirim?
4. Blocklist genelde allowlist'ten zayıf — bir eksik varyant bulmak yeter.

---

## 4. Secure code review (mülakat)
**Grep/incele:**
- `preg_match(` → anchor (`^...$`/`\A...\z`) var mı, dönüş `=== 1` ile mi kontrol ediliyor, `/D` var mı.
- Blacklist filtreleri (`str_replace`, karakter çıkarma) → allowlist'e çevrilmeli.
- Input validation ile sink arasındaki dönüşümler (decode) → **doğrulamadan sonra** decode ediliyorsa bypass açık.

**Fix prensipleri:**
- **Allowlist > blacklist.** İzin verileni tanımla, gerisini reddet.
- Regex'te gerçek string sonu anchor'ları (`\A`, `\z`, `/D`), newline'a dikkat.
- `preg_match` dönüşünü `=== 1` kontrol et (false = fail-closed).
- Doğrulamayı **canonical form** üzerinde yap (önce decode, sonra validate — bir kez).
- Parametreli sorgu / shell'siz exec gibi **yapısal** savunmalar filtreye güvenmekten iyidir.

**Mülakat cümlesi:** *"Filtre bypass'ında iki şeye bakarım: regex ise anchor'ları (`^...$` newline'da yanıltıcı, `\z`/`/D` lazım) ve dönüşün `=== 1` kontrol edilip edilmediğini; karakter kara listesiyse aynı payload'ı başka gösterimle (hex, `${IFS}`, `chr()`, double encoding) üretmeyi denerim. Kök fix her zaman allowlist ve yapısal savunma — blacklist er geç bir varyantla aşılır."*

---

## Kaynaklar
- PCRE docs — anchors, modifiers, backtrack limit
- PayloadsAllTheThings — bypass teknikleri (command injection, SQLi, WAF)
- OWASP — Input Validation Cheat Sheet

## Çalışılan
- [ ] preg_match newline bypass (kendi PHP lab'ı)
- [ ] command injection boşluk/slash bypass
- [ ] preg_match fail-open (uzun input)