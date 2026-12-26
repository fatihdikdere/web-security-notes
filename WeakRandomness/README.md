# Weak Random Token Generation Cheat Sheet (OSWE odaklı + secure code review)

> **Kural:** Token / session ID / reset kodu güvenli rastgele değilse tahmin edilebilir → auth bypass, session hijacking. Kaynakta güvensiz üreteç (`rand`, `mt_rand`, `random`, `Math.random`) + güvenlik amaçlı kullanım gördüğünde kırmızı bayrak.

---

## 0. TRNG / PRNG / CSPRNG
| Tür | Nedir | Güvenli mi |
|-----|-------|-----------|
| **TRNG** | Gerçek rastgelelik, fiziksel kaynak (donanım gürültüsü) | Evet ama yavaş/donanıma bağlı |
| **PRNG (istatistiksel)** | Algoritma + seed; aynı seed → aynı dizi | **Hayır** — güvenlik için asla |
| **CSPRNG** | Kriptografik PRNG; tahmini uygulanamaz | **Evet** — token/key/session için bunu kullan |

**Entropy** = öngörülemezlik miktarı. Düşük entropy (zayıf seed, küçük değer aralığı) → brute-force/tahmin kolay. Örn. 4 haneli token = sadece 10.000 ihtimal.

---

## 1. İki temel zafiyet

### 1a. Zayıf üreteç (predictable PRNG)
Güvensiz PRNG yeterli çıktı görülünce iç durumu çözülüp **sonraki değerler hesaplanır**.
- **PHP:** `rand()`, `mt_rand()` (Mersenne Twister)
- **Python:** `random.*` (`randint`, `getrandbits`)
- **JS:** `Math.random()`
- **Java:** `java.util.Random`

### 1b. Tahmin edilebilir seed
Üreteç **zamanla** (ya da başka bilinebilir değerle) seed'leniyorsa, saldırgan seed'i deneyerek aynı diziyi/token'ı yeniden üretir.
- `mt_srand(time())`, `srand(time())` → seed = üretim anı (saniye).
- Token = `md5(time())`, `md5(microtime())`, timestamp tabanlı hash.
- Saldırgan üretim anını bilir/tahmin eder (HTTP `Date` header, mail zamanı) → dar bir pencerede brute-force.

---

## 2. Tespit refleksleri (black-box)
- **Token/session ID topla:** art arda birkaç tane al, **desen** ara — sıralı mı (`1001,1002`), artan mı, sabit önek/sonek mi, kısa mı?
- **Decode dene:** base64/hex çöz — içinde `username:timestamp` gibi yapı var mı.
- **Zaman ilişkisi:** iki isteği aynı anda at, token'lar aynı/yakın mı → zaman tabanlı (bkz. PortSwigger "time-sensitive" lab).
- **Uzunluk/alfabe:** kısa veya dar alfabe → düşük entropy → brute-force.

## 3. Sömürü kalıpları
- **Timestamp seed:** reset tetikle → üretim anını not et → `hash(t)` for t in [now-N, now+N] → geçerli token'ı bul.
- **Collision (time-based):** kurban + kendi hesabın için reset'i **eşzamanlı** gönder → aynı saniyede aynı token → kendi mailindeki token kurbanda da geçerli.
- **PRNG state recovery:** yeterli ardışık çıktı topla → üretecin iç durumunu çöz (ör. MT için 624 çıktı) → sonraki token'ları hesapla.
- **Küçük uzay:** 4-6 haneli reset kodu → doğrudan brute-force.

---

## 4. Secure code review (mülakat)
**Grep hedefleri:** `rand(`, `mt_rand(`, `random.`, `Math.random`, `new Random()`, `uniqid(`, `microtime(`
→ Bu değer **güvenlik amaçlı mı** kullanılıyor (token, session, key, nonce, salt, reset code)? Evetse zafiyet.

**Güvenli alternatifler:**
| Dil | Güvensiz | Güvenli (CSPRNG) |
|-----|----------|------------------|
| PHP | `rand`, `mt_rand`, `uniqid` | `random_bytes()`, `random_int()` |
| Python | `random.*` | `secrets.token_hex()`, `secrets.token_bytes()` |
| Node | `Math.random()` | `crypto.randomBytes()` |
| Java | `java.util.Random` | `java.security.SecureRandom` |

**Diğer fix'ler:** yeterli uzunluk/entropy (session ID ≥ 128 bit), token'ı kısa ömürlü yap ve kullanımdan sonra geçersiz kıl, tahmin edilebilir girdiyle (time, username) seed'leme.

**Mülakat cümlesi:** *"Token veya session ID güvenli üretilmezse tahmin edilebilir — auth bypass veya session hijacking. İki klasik: güvensiz PRNG (`mt_rand`, `Math.random`) ve zamanla seed'leme (`md5(time())`). Fix: dile göre CSPRNG — PHP'de `random_bytes`/`random_int`, Python'da `secrets`, Node'da `crypto.randomBytes` — ve yeterli entropy. Code review'da `rand`/`mt_rand`/`Math.random`'ı grep'leyip güvenlik amaçlı kullanılıp kullanılmadığına bakarım."*

---

## Çalışır lab
`Labs/predictable_token/` — timestamp-seed'li reset token üreten hedef + Python predictor iskeleti.

## Kaynaklar
- TryHackMe — Insecure Randomness
- PortSwigger — Exploiting time-sensitive vulnerabilities (Race conditions topic)
- DVWA — Weak Session IDs modülü
- CWE-330/331/338 — Use of Insufficiently Random Values / Weak PRNG

## Çalışılan
- TryHackMe: Insecure Randomness ✓ (task'lar okundu)
- [ ] PortSwigger time-sensitive lab (token collision)
- [ ] DVWA Weak Session IDs
- [ ] predictable_token lab (kendi exploit'in)