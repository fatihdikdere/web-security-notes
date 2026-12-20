# Prototype Pollution Cheat Sheet (OSWE odaklı + secure code review)

> **Kural:** Tek başına "prototype'ı kirletmek" zafiyet değil. Zincir 3 parçalı: **Source** (kullanıcı input'u prototype'a ulaşıyor) → **Gadget** (kod, tanımlanmamış bir property'yi okuyup tehlikeli yere koyuyor) → **Sink** (eval, script.src, innerHTML...). Üçü birden olmadan impact yok.

---

## 0. Tanım
JavaScript'te her nesne bir prototype'a (`Object.prototype`) zincirlenir. Saldırgan `__proto__` üzerinden **tüm nesnelerin ortak atasına** property eklerse, kod daha sonra tanımlanmamış bir property okuduğunda saldırganın değerini alır. Node'da (server-side) RCE'ye, tarayıcıda (client-side) DOM XSS'e gider.

```js
obj.__proto__.foo = "bar";   // Object.prototype.foo = "bar"
({}).foo                      // "bar"  — HER nesne artık foo görüyor
```

---

## 1. Zincirin 3 parçası

| Parça | Ne | Örnek |
|-------|-----|-------|
| **Source** | Input'un prototype'a aktığı giriş | `?__proto__[x]=y`, JSON merge, `location.hash` parse |
| **Gadget** | Tanımsız property'yi okuyup sink'e taşıyan kod | `manager.sequence`, `config.transport_url` |
| **Sink** | Kodun/HTML'in çalıştığı tehlikeli nokta | `eval`, `script.src`, `innerHTML`, `child_process` |

**Gadget adı keyfi değil** — kaynakta hangi property okunuyorsa odur. `testproperty` gibi rastgele isim kirlense bile hiçbir sink onu okumadığı için impact olmaz.

---

## 2. Sources (client-side)
Prototype'a ulaşmanın yolları:
```
?__proto__[gadget]=value
?__proto__.gadget=value
?constructor[prototype][gadget]=value
```
- URL query/hash parse eden kod (`URLSearchParams` → recursive merge)
- JSON `JSON.parse` + deep merge/extend
- `location.hash`, `postMessage`, cookie parse

**Üç anahtar:** `__proto__`, `constructor`, `prototype`. Biri filtrelenirse diğerini dene.

---

## 3. Sinks + exploit kalıpları

### 3a. `script.src` → `data:` URI
Gadget değeri `<script src>`'ye giriyorsa, harici dosya yerine `data:` ile kodu göm:
```
?__proto__[transport_url]=data:,alert(1)
```
Üretilen: `<script src="data:,alert(1)"></script>` → tarayıcı içeriği script olarak çalıştırır.
`data:[mediatype][;base64],<içerik>` — mediatype boşsa `text/plain`, virgülden sonrası içerik.

### 3b. `eval` → sacrificial operator
Gadget değeri bir string'e concat edilip eval'e giriyorsa, **syntax'ı bozmadan** kapat.
```js
// kaynak:
eval('if(manager && manager.sequence){ manager.macro('+manager.sequence+') }');
```
```
?__proto__[sequence]=alert(1)
```
→ `manager.macro(alert(1))`. Değerin sonuna/çevresine kalıntı karakter geliyorsa **sacrificial operator** ekle (`-`, `+`, bazen `//`):
```
?__proto__[sequence]=alert(1)-
```
Arkadan gelen istenmeyen karakter `-` ile birleşir, senin `alert(1)` ifaden bütün kalır.

### 3c. Diğer sink'ler
`innerHTML`, `insertAdjacentHTML` (HTML injection), Node'da `child_process` options / template engine (RCE).

---

## 4. Sanitizer bypass'ları
Filtre `__proto__`'yu **özyinelemesiz (bir kez)** siliyorsa → iç içe yaz:
```
__pro__proto__to__[gadget]=value
```
Ortadaki `__proto__` silinince `__pro` + `to__` birleşir → `__proto__`. (Tüm "kelimeyi bir kez sil" filtrelerinin klasik bypass'ı — code review'da **özyineleme var mı** diye bak.)
- `__proto__` bloklu → `constructor[prototype]` dene.
- Nokta bloklu → bracket notation `[...]`, veya tersi.

---

## 5. DOM Invader ile keşif (Burp'ün gömülü tarayıcısı)
1. Burp browser → eklenti menüsü → **DOM Invader on** + **Prototype pollution** + **Augmented DOM** aç.
2. Sayfayı gez → DevTools **DOM Invader** sekmesi source'ları listeler.
3. **Scan for gadgets** → sink + gadget adını bulur (örn. `transport_url` → `script.src`).
4. **Test**/**Exploit** ile doğrula.

> ⚠️ **OSWE sınavı:** Otomatik tarama/sömürü araçları kısıtlı. DOM Invader'ın Scan/Exploit'i otomatik keşif sayılır. Öğrenmek için kullan; sınavda gadget'ı **kaynak okuyup kendin bul**, payload'ı **elle yaz**. Exam Guide'daki güncel araç listesini doğrula.

---

## 6. Secure code review (mülakat)
Prototype pollution JS/Node konusu (.NET'te doğrudan karşılığı yok — ama "güvenilmeyen veriyi derin birleştirme" mantığı evrensel).

Tehlikeli — recursive merge saldırgan key'ini prototype'a yazıyor:
```js
// TEHLİKELİ
function merge(target, src){ for(let k in src){ if(typeof src[k]==='object') merge(target[k], src[k]); else target[k]=src[k]; } }
merge({}, JSON.parse(userInput));   // {"__proto__":{"isAdmin":true}}
```

**Fix:**
- Merge/clone sırasında **`__proto__`, `constructor`, `prototype`** key'lerini atla (allowlist key).
- `Object.create(null)` ile prototype'sız nesne kullan (map olarak).
- `Object.freeze(Object.prototype)` — prototype'ı kilitle.
- JSON şemasını doğrula (beklenen alanlar).
- Güvenli kütüphane kullan (lodash güncel sürüm, vb.) — eski `merge`/`defaultsDeep` CVE'li.

**Mülakat cümlesi:** *"Prototype pollution, güvenilmeyen input'un `__proto__` üzerinden `Object.prototype`'a property yazması. Tek başına değil; bir gadget o property'yi okuyup eval/script.src gibi bir sink'e taşıyınca client'ta DOM XSS, Node'da RCE olur. Fix: derin birleştirmede `__proto__`/`constructor`/`prototype` key'lerini reddetmek, `Object.create(null)`, prototype'ı freeze etmek. Code review'da recursive merge/extend fonksiyonlarına bakarım — key filtresi var mı."*

---

## 7. Metodoloji
1. Input prototype'a ulaşıyor mu? → `?__proto__[test]=x` at, Console'da `({}).test` kontrol et.
2. Filtre varsa bypass (`__pro__proto__to__`, `constructor[prototype]`).
3. Gadget bul → DOM Invader scan **veya** kaynakta tanımsız property okuyan kodu ara.
4. Gadget'ın gittiği sink'e göre payload kur (`script.src`→`data:`, `eval`→sacrificial operator).
5. URL'ye koy + **reload** (çoğu gadget `load` event'inde tetiklenir, console'dan sonradan kirletmek çalışmaz).

---

## Çözülen lab'lar
- DOM XSS via client-side prototype pollution (`__proto__[transport_url]=data:,alert(1)`)
- Prototype pollution → `eval` sink, sacrificial operator (`__proto__[sequence]=alert(1)-`)
- Sanitizer bypass — non-recursive `__proto__` strip (`__pro__proto__to__[...]`)

## Sıradaki
- [ ] Prototype pollution via constructor
- [ ] Client-side via browser APIs
- [ ] Prototype pollution via JSON spoofing
- [ ] Server-side (Node) prototype pollution → RCE