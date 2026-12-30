# VulnHub — Gerçek Makine Çözümleri

Diğer klasörler PortSwigger Web Security Academy lab'ları veya kendi kurduğum
sentetik lab'lar (`Labs/`, `Capstone/`); burası [VulnHub](https://www.vulnhub.com/)'dan
indirilen gerçek, gömülü zafiyetli sanal makinelerin çözümleri. Her makine kendi
klasöründe: exploit script'i + o makineye özel `README.md` (zincir, kaynak link, fix).

| Klasör | Makine | Zincir |
|--------|--------|--------|
| `Pipe/` | [devRandom: PIPE](https://www.vulnhub.com/entry/devrandom-pipe,124/) | PHP object injection → webshell → reverse shell (named pipe) |
