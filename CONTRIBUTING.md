# Contributing / Katkıda Bulunma

Thank you for your interest in contributing to **3D ASCII Christmas & New Year Greeting Card**!  
**3D ASCII Yılbaşı Kartı** projesine katkıda bulunmak istediğiniz için teşekkürler!

## How to Contribute / Nasıl Katkı Sağlayabilirsiniz?

1. **Fork** the repository and create a clean feature branch (`git checkout -b improve-shaders`).
2. **Test locally** using PHP's built-in server:
   ```bash
   php -S 127.0.0.1:2027
   ```
3. **Verify PHP syntax** before opening a PR:
   ```bash
   php -l index.php
   php -l api.php
   php -l storage.php
   php -l cleanup.php
   php cleanup.php
   ```
4. Keep security rules intact (no unvalidated file paths, no raw IP logging, no external QR/tracking APIs, and keep `mp3/*.mp3` out of Git).
5. Open a clear **Pull Request** describing what changed and why.

## Code Style & License / Kod Standardı ve Lisans

- Keep PHP files `declare(strict_types=1);` and preserve the MIT license header.
- All contributions are licensed under the project's [MIT License](LICENSE).
