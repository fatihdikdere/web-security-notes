# Pipe — PHP Object Injection → Webshell → Reverse Shell

VulnHub makinesi: [devRandom: PIPE](https://www.vulnhub.com/entry/devrandom-pipe,124/).

`index.php`'nin `param` POST parametresi doğrulamasız `unserialize()` ediliyor.
`Log{filename, data}` nesnesinin bir magic method'u (`__destruct`/`__wakeup`) nesne
yok edilirken `file_put_contents($filename, $data)` benzeri bir sink çağırıyor — bu
da `/var/www/html/scriptz/shell.php` yoluna attacker-controlled içerik yazılmasını
sağlıyor (klasik POP chain, bkz. [PHP/Labs/pop_chain_rce](../../PHP/Labs/pop_chain_rce)).

## Zincir

1. **Object injection → webshell yazma**: `Log` nesnesini elle serialize edip
   `index.php`'ye POST et → `scriptz/shell.php` diske yazılır.
2. **RCE**: `scriptz/shell.php?c=<komut>` ile komut çalıştır.
3. **Reverse shell**: webshell üzerinden named-pipe (`mkfifo`) tekniğiyle `nc`'ye
   interaktif shell gönder, `pwntools` ile dinleyip TTY'yi yükselt (`pty.spawn`).

## Çalıştırma

```bash
pip install pwntools requests
```
`exploit.py`'deki `BASE` (hedef IP) ve `ATTACKER_IP`/`ATTACKER_PORT` (kendi dinleyici
IP/port'un) değerlerini kendi VM/lab ağına göre düzenle, sonra çalıştır:
```bash
python3 exploit.py
```

## Tekrar denemek için (revert)
VulnHub makinesini snapshot'tan geri al veya yeniden başlat (webshell/`pwn` tablosu
gibi kalıcı iz bırakmaz, ama makine ilk recon'dan beri değişmiş olabilir), IP'leri
güncelle, tekrar çalıştır.

## Fix

- `unserialize()` yerine `json_decode()`.
- Mecbursa `unserialize($data, ['allowed_classes' => false])`.
- Web root'a yazılabilir dizinlerde script çalıştırmayı engelle (`scriptz/` için
  `php_admin_flag engine off` veya ayrı bir static-only dizin).
