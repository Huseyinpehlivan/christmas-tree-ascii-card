# Changelog / Değişiklik Günlüğü

## [v1.0.0] — 2026-12-27

### Added / Eklenenler
- **WebGL2 3D ASCII Christmas Tree Engine:** Full 9-shader GPU pipeline (shadow map, 240 fairy lights, 4-level Gaussian bloom, depth-tested bokeh snowflakes, 6-zone ASCII glyph matching).
- **Bilingual UI (`TR | EN`):** Instant Turkish & English switcher with localized presets, card salutations, Open Graph tags, and persistent `?lang=` support.
- **2-Line Glowing Snow Wish:** Main headline (`MUTLU YILLAR` / `MERRY CHRISTMAS`) + optional glowing recipient name underneath with full Turkish character support (`Ç, Ğ, İ, Ö, Ş, Ü`).
- **Music Selector:** Default original Carol (`carol.mp3`) + automatic discovery of optional `mp3/1.mp3`..`11.mp3` tracks.
- **30-Day Persistent Short Links & Local QR Code:** Hardened `api.php`, web-root-outside `storage.php`, CLI-only `cleanup.php` cron, and pure-JS ISO/IEC 18004 QR generator with PNG card export & WhatsApp sharing.
- **Offline Single-File HTML & PNG Export:** One-click standalone `.html` card download (audio embedded) and `1080×1920` PNG export.
