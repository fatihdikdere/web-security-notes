# PHP Object Injection → Arbitrary File Write → RCE

`login.php`, `session` cookie'sini base64 decode edip doğrudan `unserialize()` eder.
Herhangi bir `allowed_classes` kısıtlaması veya input validation yok.

`Session` sınıfının `__destruct()` metodu, nesne yok edilirken
`file_put_contents($this->logfile, $this->data)` çalıştırır. `logfile` ve `data`
public property oldukları için, serialize edilen nesnenin bu alanları saldırgan
tarafından serbestçe set edilebilir → attacker-controlled path + attacker-controlled
content ile dosya yazma (webshell drop).

## Çalıştırma

```bash
# 1) vulnerable "server"i ayağa kaldır
cd PHP/Labs/pop_chain_rce
php -S localhost:8000

# 2) ayrı terminalde exploit'i çalıştır (pip install requests)
python3 exploit.py

# 3) webshell'i doğrula
curl "http://localhost:8000/shell.php?command=id"
```

## Temizlik

```bash
rm -f shell.php session.log
```
(`.gitignore` ile zaten commit'lenmiyorlar.)

## Fix

- `unserialize()` yerine `json_decode()` kullan.
- Mecbur kalınırsa `unserialize($data, ['allowed_classes' => false])`.
- `__destruct`/`__wakeup` gibi magic method'larda kullanıcı girdisinden gelen
  değerlerle dosya sistemi/komut çağrısı yapma.
