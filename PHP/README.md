# PHP Source Code Review Cheat Sheet (OSWE odaklı + secure code review)

> **Kural:** PHP white-box'ta önce **source'u** (superglobal: kullanıcı girdisi nereden giriyor) bul, sonra **sink'e** (tehlikeli fonksiyon) kadar veri akışını izle. Jenerik zafiyet mantığı diğer cheat sheet'lerde; burası **PHP'ye özel** olan: tehlikeli fonksiyonlar, type juggling, magic method'lar. "Ne grep'leyeceğin" listesi.

---

## 0. Sources — kullanıcı girdisi nereden giriyor
```php
$_GET  $_POST  $_REQUEST  $_COOKIE  $_FILES  $_SERVER  php://input
```
- `$_REQUEST` tehlikeli: GET+POST+COOKIE karışık → beklenmedik kaynak.
- `$_SERVER['HTTP_*']` → header'lar (X-Forwarded-For, User-Agent, Referer) da girdidir.
- `file_get_contents('php://input')` → ham request body (JSON API'lerde).

Review refleksi: bu anahtarları grep'le, her birini sink'e kadar takip et.

---

## 1. Tehlikeli fonksiyonlar (sink listesi — grep hedefleri)

### 1a. Code execution (RCE)
| Fonksiyon | Risk |
|-----------|------|
| `eval()` | string'i PHP kodu olarak çalıştırır |
| `assert()` | string arg'ı eval gibi çalıştırır (eski sürüm) |
| `preg_replace('/.../e', ...)` | `/e` modifier → replacement eval edilir (PHP<7) |
| `create_function()` | gövde eval edilir |
| `call_user_func($_GET['f'])` | kullanıcı fonksiyon adını seçerse |
| `$func()` / `$$var` | variable function / variable variable |

### 1b. OS command
`system()`, `exec()`, `shell_exec()`, `passthru()`, `` `backtick` ``, `popen()`, `proc_open()`
→ bkz. command-injection-cheat-sheet. Fix: `escapeshellarg()`/`escapeshellcmd()` ama en iyisi shell'siz.

### 1c. File inclusion (LFI/RFI)
`include`, `include_once`, `require`, `require_once` + kullanıcı girdisi
→ LFI, `allow_url_include=On` ise RFI. `php://filter`, `data://`, `phar://` wrapper'ları. Bkz. path-traversal.

### 1d. File operations
`file_get_contents`, `fopen`, `readfile`, `file`, `unlink`, `move_uploaded_file`, `copy`
→ path traversal, arbitrary read/write/delete, upload → webshell.

### 1e. Deserialization
`unserialize($_COOKIE[...])` → POP chain (bkz. 3. magic methods). `phar://` ile `unserialize`'sız tetikleme.

### 1f. SQL
`mysqli_query`, `$pdo->query`, `->exec` + string concat → SQLi. Prepared statement yoksa kırmızı bayrak.

### 1g. SSRF / XXE
`curl_exec`, `file_get_contents(url)` → SSRF. `simplexml_load_string`, `DOMDocument->load` + `LIBXML_NOENT` → XXE.

---

## 2. Type juggling (PHP'nin imzası — auth bypass)

PHP `==` (loose) tipleri zorlayarak karşılaştırır; `===` (strict) tip + değer karşılaştırır.

### 2a. Loose comparison tuzakları
```php
0 == "abc"      // PHP<8: true (string → 0'a cast)   | PHP8+: false (düzeltildi)
"0" == false    // true
0 == ""         // PHP<8: true
"1abc" == 1     // true (leading number)
null == false   // true
```
⚠️ **PHP 8** çoğu string↔int juggling'ini düzeltti; sürüm kritik. Review'da PHP sürümünü kontrol et.

### 2b. Magic hashes (`==` ile hash karşılaştırma)
`0e` ile başlayıp devamı tamamen rakam olan hash'ler **bilimsel gösterim → 0** olarak yorumlanır. İki farklı "0e...." hash'i `==` ile **eşit** sayılır.
```php
md5($pass) == md5($stored)   // ikisi de 0e... ise → 0==0 → true
```
Örnek magic MD5 girdileri: `240610708` (`0e462097...`), `QNKCDZO` (`0e830400...`).
→ Fix: **`===`** kullan, hash'i string olarak karşılaştır (`hash_equals()`).

### 2c. Diğer juggling bypass'ları
```php
strcmp($_GET['p'], $secret)   // arg array verilirse (?p[]=) → PHP<8: NULL/warning, 0 gibi → bypass
in_array($x, $arr)            // 3. param (strict) yoksa loose → "1abc" eşleşebilir
switch($x)                     // case'ler loose == kullanır
```

---

## 3. Magic methods (deserialization POP chain)
`unserialize()` saldırgan nesneyi canlandırınca otomatik tetiklenen method'lar:
| Method | Ne zaman |
|--------|----------|
| `__wakeup()` | unserialize sırasında |
| `__destruct()` | nesne yok edilirken (script sonu) |
| `__toString()` | nesne string'e çevrilince |
| `__call()` / `__get()` | tanımsız method/property erişimi |

POP chain: bu method'ların içindeki tehlikeli çağrıları (`system`, `file_put_contents`, `->` çağrıları) zincirleyerek RCE. `__wakeup` bypass: eski PHP'de property sayısını bozarak atla. Bkz. deserialization-cheat-sheet.

---

## 4. Konfigürasyon kırmızı bayrakları (php.ini / kod)
- `allow_url_include=On` → RFI mümkün
- `allow_url_fopen=On` → SSRF kolaylaşır
- `display_errors=On` → bilgi sızıntısı (path, query)
- `register_globals` (çok eski) → değişken enjeksiyonu
- `extract($_GET)` / `import_request_variables` → superglobal'den değişken üretir, overwrite saldırısı
- Zayıf randomness: `rand()`, `mt_rand()`, `uniqid()` → token tahmini (bkz. weak token)

---

## 5. Framework-aware review (Laravel / Symfony)
- **Routing:** Laravel `routes/web.php` + Controller; Symfony `#[Route]` attribute / YAML. Girdi controller method parametrelerine map'lenir.
- **Mass assignment:** Laravel `$fillable`/`$guarded` yoksa `Model::create($request->all())` → beklenmedik alan set.
- **Blade `{!! !!}`** → auto-escape KAPALI → XSS. `{{ }}` escape'li.
- **`env()` / debug:** `APP_DEBUG=true` prod'da → stack trace, config sızıntısı (Laravel Ignition RCE CVE'leri).
- **Eloquent raw:** `DB::raw`, `whereRaw` + concat → SQLi.

---

## 6. Review metodolojisi (PHP-özel akış)
1. **Entry point'leri bul:** `index.php`, router, `routes/`. Request nereye düşüyor.
2. **Source'ları grep'le:** `$_GET|_POST|_REQUEST|_COOKIE|_FILES|php://input`.
3. **Sink'leri grep'le:** yukarıdaki 1. bölüm listesi (`eval|system|include|unserialize|query|preg_replace`).
4. **Data flow:** source → sink arası sanitization var mı (`htmlspecialchars`, `intval`, prepared stmt, allowlist)?
5. **Auth mantığı:** login/reset kodunda `==` var mı → type juggling/magic hash.
6. **Deserialization:** `unserialize` + magic method tanımlı class'lar → POP chain.
7. PHP sürümü (type juggling PHP8'de farklı) ve php.ini bayrakları.

---

## 7. Secure code review (mülakat)
**Fix özetleri:**
- Karşılaştırmada **`===`** ve `hash_equals()` (type juggling/magic hash kapanır).
- **Prepared statement** (PDO `prepare`/`execute`) — SQL concat yok.
- `eval`/dinamik include'dan kaçın; include yolunu **allowlist** ile sabitle.
- OS komutunda shell'siz çalıştırma veya `escapeshellarg`.
- `unserialize` yerine **JSON** (`json_decode`); mecbursa `allowed_classes` kısıtla.
- Output'ta `htmlspecialchars()` (XSS), Blade'de `{{ }}`.
- Güçlü randomness: `random_bytes()`/`random_int()` (`rand`/`mt_rand` değil).

**Mülakat cümlesi:** *"PHP code review'da önce superglobal'lerden girdiyi, sonra eval/system/include/unserialize/query gibi sink'lere akışı izlerim. PHP'ye özel iki klasik: `==` loose comparison ile type juggling/magic hash auth bypass — fix `===` ve `hash_equals`; ve `unserialize` + magic method POP chain — fix JSON veya `allowed_classes`. Config tarafında `allow_url_include`, `display_errors`, debug mode'a bakarım."*

---

## Çalışır örnekler (`Examples/`)
`php <dosya>` ile çalıştır. PHP sürümü davranışı değiştirir (type juggling PHP8'de kısmen kapalı).
| Dosya | Gösterdiği |
|-------|-----------|
| `type_juggling.php` | `==` vs `===` loose comparison auth bypass |
| `magic_hash.php` | `0e...` hash collision (`==` ile eşit) — PHP8'de de geçerli |
| `strcmp_bypass.php` | `strcmp(array,...)` NULL → bypass (PHP<8); PHP8'de TypeError |
| `pop_chain.php` | `unserialize` + `__destruct` ile webshell yazma |

> `pop_chain.php` çalışınca `shell.php`/`app.log` oluşturur → `rm shell.php app.log` ile temizle.

---

## Uçtan uca lab'lar (`Labs/`)
`Examples/` tek dosyalık kavramsal demolar; `Labs/` ise bir "vulnerable server"
(`php -S` ile ayağa kalkan) + ayrı bir exploit client script'inden (`exploit.php`
veya `exploit.py`) oluşan, gerçek HTTP isteğiyle tetiklenen senaryolar. Her
klasörün kendi `README.md`'si çalıştırma adımlarını ve fix'i içerir.

| Klasör | Gösterdiği |
|--------|-----------|
| `pop_chain_rce/` | `session` cookie → `unserialize()` → `__destruct` gadget ile arbitrary file write → webshell RCE |
| `lfi_to_rce/` | `?page=` → doğrulamasız `include()` + `User-Agent` log poisoning → RCE |
| `capstone/` | Zincir: magic-hash auth bypass → object injection → webshell RCE (tek script) |

---

## Kaynaklar
- TryHackMe — Source Code Review: PHP, Web Frameworks: Code Review
- PHP manual — security + `unserialize`/`==` davranışı
- OWASP — PHP Security Cheat Sheet, Code Review Guide
- PayloadsAllTheThings — type juggling, PHP magic hashes

---

## Çalışılan
- TryHackMe: Source Code Review PHP ✓, Web Frameworks Code Review ✓
- [ ] Type juggling lab (magic hash auth bypass)
- [ ] PHP deserialization POP chain (custom)
- [ ] Laravel/Symfony kaynak okuma (gerçek açık kaynak CMS CVE)