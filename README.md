# web-security-notes

Manual web application security notes and lab solutions — part of my OSWE preparation.
Everything here is solved by hand (no automated tools like sqlmap); the goal is to
understand each vulnerability class deeply enough to write exploitation code from scratch.

## Structure

| Folder            | Topic |
|-------------------|-------|
| `Authentication/` | Authentication vulnerabilities (enumeration, brute-force, 2FA, password reset) |
| `Capstone/`        | Zincirleme senaryolar (birden fazla zafiyeti tek exploit'te birleştirme) |
| `CommandInjection/` | OS command injection (simple, blind time/OAST) |
| `Csrf/`            | CSRF (token/SameSite/Referer bypasses, PoC) |
| `Deserialization/` | Insecure deserialization (PHP/Java/.NET, gadget chains) |
| `FileUpload/`      | File upload (web shell RCE, extension/content-type bypass) |
| `FilterBypass/`    | Regex & character restriction bypass (anchors, newline, preg fail-open, encoding) |
| `PathTraversal/`   | File path traversal (bypasses, encoding, null byte) |
| `PHP/`             | PHP source code review (dangerous sinks, type juggling, magic hashes, POP chains) |
| `PostgreSQL/`      | PostgreSQL injection → RCE (COPY PROGRAM, large objects, UDF, dblink) |
| `PrototypePollution/` | Prototype pollution (source/gadget/sink, DOM XSS, sanitizer bypass) |
| `Sqli/`           | SQL injection (PortSwigger Web Security Academy labs) |
| `Ssrf/`           | Server-side request forgery (basic, filter bypass, blind) |
| `Ssti/`            | Server-side template injection (ERB, Jinja2, Razor) |
| `VulnHub/`         | VulnHub gerçek makine çözümleri (end-to-end exploit chain'leri) |
| `WeakRandomness/`  | Weak random tokens (PRNG/CSPRNG, predictable seed, session/reset prediction) |
| `WebLlm/`          | Web LLM attacks (excessive agency, prompt injection) |
| `WebSockets/`      | WebSocket attacks (message manipulation, handshake, CSWSH, WS→injection) |
| `Xss/`            | Cross-site scripting (reflected, stored, DOM, WAF bypass, contexts) |
| `Xxe/`             | XML external entity (files, SSRF, blind, XInclude) |

More topics (access control, business logic, ...) will be added as I work through them.

## Notes

- Scripts target [PortSwigger Web Security Academy](https://portswigger.net/web-security) labs.
- Lab instances are ephemeral: the `url`, `TrackingId`, and `session` values in each script
  are placeholders from a past instance. Replace them with values from your own live lab
  session before running.

## Disclaimer

For educational use and authorized testing only (my own lab instances).
Do not use any of this against systems you are not permitted to test.