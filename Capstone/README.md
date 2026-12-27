# Capstone — Zincirleme Senaryolar

Diğer klasörler tek bir zafiyet sınıfına (SQLi, XSS, deserialization, ...) odaklanır.
Burası farklı: birden fazla zafiyeti **tek bir uygulamada zincirleyip**, tamamını tek
bir exploit script'inde otomatikleştiriyor — OSWE sınavının asıl sınadığı beceri.

Her alt klasör kendi vulnerable server + exploit script + `README.md` ile gelir.

| Klasör | Zincir |
|--------|--------|
| `chain1_auth_to_rce/` | Magic-hash auth bypass → PHP object injection → webshell RCE |

## Sıradaki capstone fikirleri
- Weak token (reset) → auth bypass → LFI → RCE
- SQLi → kimlik bilgisi sız → PostgreSQL COPY FROM PROGRAM RCE
