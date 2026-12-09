# Insecure Deserialization Cheat Sheet (OSWE odaklı + .NET secure code review)

> **Kural:** Deserialization'da sadece **veri** değil, nesnenin **tipi ve davranışı** da saldırgan kontrolüne girebilir. Serialized veri kullanıcıdan geliyorsa ve doğrulanmadan deserialize ediliyorsa → risk. En hafifi alan kurcalama, en ağırı gadget chain → RCE.

---

## 0. Tanım

- **Serialization:** Nesneyi saklanabilir/iletilebilir formata çevirmek (byte dizisi, JSON, PHP/Java serialized string).
- **Deserialization:** Tersi — formattan nesneyi geri kurmak.
- **Insecure deserialization:** Uygulamanın **kullanıcı kontrollü** serialized veriyi, doğrulamadan deserialize etmesi.
- **Neden tehlikeli:** Saldırgan serialized veriyi kurcalar → alan değerleri, nesne tipi, hatta otomatik çalışan kod (magic method) kontrolüne girer.

---

## 1. Identifying — serialized veriyi tanı

**PHP format:**
```
O:4:"User":3:{s:8:"username";s:6:"wiener";s:12:"access_token";s:32:"...";s:11:"avatar_link";s:19:"/home/carlos/avatar";}
│   │      │ │  │           │ │          │
│   │      │ │  │           │ │          └─ string, 6 byte, "wiener"
│   │      │ │  └─ string key, 8 byte, "username"
│   │      │ └─ property sayısı (3)
│   │      └─ sınıf adı uzunluğu bitişi
│   └─ sınıf adı "User" (4 harf)
└─ Object
```
- `s:N:"..."` → string, **N = byte uzunluğu**
- `i:N;` → integer, `b:1;`/`b:0;` → boolean, `a:N:{...}` → array
- Alanlar `;` ile ayrılır, nesne `}` ile biter

**Java format:** base64 genelde `rO0AB...` ile başlar, hex `AC ED 00 05` (magic bytes). Content-Type `application/x-java-serialized-object`.

**.NET format:** `BinaryFormatter` → `AAEAAAD/////` ile başlayan base64; ya da JSON'da `"$type":"..."` (Json.NET TypeNameHandling).

---

## 2. Exploiting

### 2a. Manipulating serialized objects
En temel: serialized cookie/veriyi decode et, bir alanı değiştir, yetki yükselt.
- `admin` / `isAdmin` `b:0;` → `b:1;`
- ⚠️ **PHP length gotcha:** String değiştirince `s:N:` içindeki N'i **yeni byte uzunluğuna** güncelle, yoksa patlar.

### 2b. Using application functionality (çözülen lab)
Uygulamanın mevcut bir özelliği, serialized nesnedeki veriye tehlikeli bir işlem uygular.
> **Lab çözümü:** User nesnesinde `avatar_link` = avatar dosya yolu. "Delete account" o path'teki dosyayı siler. avatar_link'i `/home/carlos/morale.txt` yap (+ `s:23` length düzelt), hesabı sil → dosya silinir. = deserialized path'e güvenmek → **arbitrary file deletion**.
>
> **Gerçekte keşif:** path field + ilgili tehlikeli özellik gör → kontrol edebileceğin path'e çevirip test et.

### 2c. Magic methods ⭐
Nesne yaşam döngüsünde **otomatik tetiklenen** metodlar — deserialization'ı asıl tehlikeli yapan şey.
- PHP: `__wakeup()` (deserialize sırasında), `__destruct()` (nesne yok olurken), `__toString()`
- Saldırgan bu metodları olan bir nesneyi deserialize ettirirse, kod **otomatik** çalışır.

### 2d. Gadget chains ⭐ (asıl OSWE/mülakat konusu)
Uygulamada/kütüphanede **zaten var olan** sınıfların magic method'larını **zincirleyerek** istenmeyen davranışa (dosya yazma, RCE) ulaşmak.
- Tek bir sınıf yetmez → birinin metodu diğerini çağırır → zincir sonunda tehlikeli işlem.
- Hazır araçlar: **ysoserial** (Java), **PHPGGC** (PHP gadget chains).

### 2e. Diğer
- **Injecting arbitrary objects:** beklenmeyen bir tipte nesne enjekte et.
- **PHAR deserialization** (PHP-niş): dosya işlemi fonksiyonlarına `phar://` ile tetikleme.
- **Memory corruption** (Expert, niş).

---

## 3. .NET / secure code review (mülakat altını ⭐)

PortSwigger PHP/Java odaklı — ama senin asıl değerin .NET sink'leri:

| Tehlikeli | Neden / Fix |
|-----------|-------------|
| **`BinaryFormatter`** | RCE vektörü, Microsoft **deprecate etti** → asla kullanma |
| **`Json.NET` `TypeNameHandling.All/Auto/Objects`** | Saldırgan `$type` ile keyfi tip enjekte eder → gadget. Fix: `TypeNameHandling.None` (default) |
| `NetDataContractSerializer`, `SoapFormatter`, `LosFormatter`, `ObjectStateFormatter` | Tip bilgisi taşır → tehlikeli |
| `JavaScriptSerializer` + custom `SimpleTypeResolver` | tip çözümleme → risk |

**Güvenli:** `System.Text.Json`, `DataContractJsonSerializer`, `XmlSerializer` (tip sabitken) — çünkü **tip'i saldırgan belirleyemez.**

**Fix prensipleri:**
- Kullanıcı verisini **hiç** native deserialize etme; mümkünse sadece **basit veri formatı** (tipsiz JSON) kullan
- **Tip allowlist** (SerializationBinder ile izinli tipleri kısıtla)
- Deserialize edilen nesneyi **doğrula** (integrity: imza/HMAC ile serialized veriyi imzala — kurcalanmışsa reddet)
- Deserialization mantığını düşük yetkiyle çalıştır

**Mülakat sorusu — "Insecure deserialization nasıl önlenir?"** → *"Kullanıcı verisini native serializer ile deserialize etmem. Mecbursam: tipsiz format (System.Text.Json), tip allowlist (SerializationBinder), ve serialized veriyi HMAC ile imzalayıp bütünlüğünü doğrularım. BinaryFormatter / TypeNameHandling.Auto asla."*

---

## 4. Metodoloji
1. Serialized veri nerede kullanıcıya açık? (cookie, hidden field, parametre, header)
2. Format'ı tanı (PHP `O:`, Java `rO0`/`AC ED`, .NET `AAEAAAD`/`$type`)
3. Decode → alanları incele (path, rol, tip bilgisi var mı)
4. Hafif saldırı: alan kurcala (rol yükselt, path değiştir) — **length'i düzelt**
5. Ağır: magic method tetikleyen gadget chain (PHPGGC/ysoserial)
6. .NET'te: tehlikeli serializer + TypeNameHandling ara

---

## Çözülen lab'lar
- Using application functionality to exploit insecure deserialization (avatar_link → morale.txt, length fix)

## Sıradaki
- [ ] Modifying serialized objects (temel alan kurcalama)
- [ ] Modifying serialized data types
- [ ] Arbitrary object injection in PHP
- [ ] Magic methods lab
- [ ] Gadget chains (PHPGGC / ysoserial)