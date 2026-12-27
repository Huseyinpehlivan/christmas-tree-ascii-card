# Security Policy / Güvenlik Politikası

## Supported Versions / Desteklenen Sürümler

| Version / Sürüm | Supported / Destek |
| :--- | :---: |
| `v1.x` (`main`) | ✅ Active / Aktif |

## Built-in Security Controls / Yerleşik Güvenlik Önlemleri

- **External Data Storage:** Card JSON files are stored outside the web root (`YENILYIL_DATA_DIR` or `../yenilyil-data`, `chmod 750`) whenever available, with `.htaccess` and `403` guards as fallback.
- **Strict API Hardening (`api.php`):** POST-only `application/json`, 4 KB payload cap, Same-Origin verification, strict field whitelist & UTF-8 sanitization, hashed-IP rate limiting (15 cards/hour/IP), and a 5,000 active card disk quota.
- **CLI-Only Cron (`cleanup.php`):** Returns `HTTP 403 Forbidden` if ever accessed over HTTP.
- **Zero External QR Leaks:** QR codes are generated 100% locally in the browser using pure JavaScript.
- **HTTP Headers:** `CSP`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: no-referrer`, and `noindex, nofollow`.

## Reporting a Vulnerability / Güvenlik Açığı Bildirimi

If you discover a security vulnerability, please **do not** open a public issue. Report it privately via email:

- **Email:** `huseyin@huseyinpehlivan.com`
- **Response target:** Within 48 hours.
