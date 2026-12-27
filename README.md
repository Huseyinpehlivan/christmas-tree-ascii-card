<div align="center">

# 🎄 3D ASCII Yılbaşı Kartı / 3D ASCII Holiday Card

**WebGL2 · PHP · Local QR Code · 30-Day Self-Expiring Links · Bilingual (`TR / EN`)**

[🌐 Canlı Demo / Live Demo](https://bildirim.pehlivancore.com/yenilyil/index.php) · [🇬🇧 English](#-english) · [🇹🇷 Türkçe](#-türkçe) · [📄 License](LICENSE)

<br>

<table>
  <tr>
    <td align="center" width="54%">
      <img src="docs/preview-tr.png" alt="3D ASCII Yılbaşı Kartı — Türkçe Arayüz ve Canlı WebGL2 Ağacı" width="100%" />
      <br />
      <sub><b>Türkçe Kart Tasarımı &amp; 3D ASCII Ağaç</b></sub>
    </td>
    <td align="center" width="46%">
      <img src="docs/preview-qr-en.png" alt="3D ASCII Holiday Card — English UI and 30-Day QR Code Modal" width="100%" />
      <br />
      <sub><b>English UI &amp; 30-Day Link / Local QR Share</b></sub>
    </td>
  </tr>
</table>

</div>

---

## 🇹🇷 Türkçe

Tarayıcıda **WebGL2** ile gerçek zamanlı çalışan, müzikli, çift dilli (**TR / EN**), **30 gün sonra otomatik silinen kısa linkli** ve **%100 yerel karekod (QR)** destekli 3D ASCII yılbaşı tebrik kartı.

### Öne Çıkan Özellikler
- **Gerçek Zamanlı WebGL2 3D ASCII Motoru:** Gölge haritası, 240 peri ışığı, 4 katmanlı bloom parlama, derinlikli bokeh kar taneleri ve 6 bölgeli ASCII harf eşleştirmesi doğrudan tarayıcı GPU'sunda çalışır.
- **İki Satırlı Işıklı Kar Yazısı (Tam Türkçe Karakter Desteği):** Ana başlık (varsayılan `MUTLU YILLAR`) + isim girilirse hemen altında alıcının adı (`Ç, Ğ, İ, Ö, Ş, Ü` tam destekli).
- **Çift Dilli Arayüz (`TR | EN`):** Tek tıkla Türkçe / İngilizce geçişi; başlık, butonlar, hazır tebrik mesajları, kart hitabı (`Sevgili ...` / `Dear ...`) ve WhatsApp/Telegram link önizlemeleri otomatik uyarlanır.
- **İki Alt Panel Modu:**
  - **💌 Kart Mesajı:** Alıcı hitabı, çok satırlı kişisel tebrik mesajı ve gönderen imzası.
  - **💻 Kod + Mesaj:** Animasyonla senkronize akan syntax-highlighted kod paneli + altta kişisel kutlama çıktısı.
- **Müzik Seçici:** Varsayılan **Orijinal Müzik (`carol.mp3`)** + `mp3/` klasörüne eklenen isteğe bağlı şarkılar (`1.mp3`..`11.mp3`) otomatik listelenip canlı önizlenebilir.
- **30 Günlük Kalıcı Kısa Link & Yerel Karekod (QR):**
  - `api.php` tahmin edilemez 12 karakterlik kısa link (`?k=...`) üretir; **30 gün** geçerlidir, süresi dolunca `cleanup.php` cron görevi ile otomatik silinir.
  - Harici hiçbir API kullanmadan tarayıcı içinde saf JS ile ISO/IEC 18004 karekod üretir; **Karekod PNG indir**, **Link Kopyala** ve **WhatsApp paylaşımı** içerir.
- **Tek Dosya Çevrimdışı HTML & PNG İndirme:** Müzik gömülü tek bir `.html` dosyası indirip internetsiz PC/telefonda açabilir veya `1080×1920` PNG kart görseli alabilirsiniz.
- **Sertleştirilmiş Güvenlik:** Web root dışı veri klasörü (`../yenilyil-data`), `4 KB` POST sınırı, Same-Origin kontrolü, hash'li IP bazlı hız limiti (`saatlik 15 kart`), `5.000` aktif kart kotası, CLI-only `cleanup.php`, `storage.php`/`cleanup.php` için `403` engeli ve tam HTTP güvenlik başlıkları (`CSP`, `nosniff`, `noindex`).

### Hızlı Kurulum
```bash
# 1) Yerel PHP sunucusu ile çalıştır
php -S 127.0.0.1:2027
# Tarayıcıdan aç: http://127.0.0.1:2027/

# 2) Sunucusuz kullanım: index.html dosyasına doğrudan çift tıklayın.
```

**Canlı Sunucu (Nginx + PHP-FPM + Cron):**
```nginx
autoindex off;
location ~* /(data|storage\.php|cleanup\.php|\.) { deny all; return 403; }
location ~* \.(json|log|bak|swp|sql)$ { deny all; return 403; }
```
```cron
30 3 * * * /usr/bin/php /path/to/yenilyil/cleanup.php >> /var/log/yenilyil-cleanup.log 2>&1
```

---

## 🇬🇧 English

An interactive, musical, bilingual (**TR / EN**) **3D ASCII Christmas & New Year greeting card** running live on the browser GPU via **WebGL2**, featuring **30-day self-expiring short links**, **100% local QR code sharing**, **offline single-file HTML export**, and **hardened PHP/Nginx security**.

### Highlights
- **Real-Time WebGL2 3D ASCII Engine:** Shadow mapping, 240 fairy lights, 4-level Gaussian bloom, depth-tested bokeh snowflakes, and 6-zone ASCII glyph matching rendered smoothly in the browser.
- **2-Line Glowing Snow Text:** Custom headline (default `MERRY CHRISTMAS` / `MUTLU YILLAR`) plus an optional second line for the recipient's name glowing right underneath in the snow (full Latin & Turkish character support).
- **Instant `TR | EN` Language Switcher:** Localizes UI controls, presets, greeting salutation (`Dear ...` / `Sevgili ...`), Open Graph preview tags, and persisted share links (`?lang=en` / `?k=...`).
- **Two Bottom Panel Modes:** Framed **Greeting Card** mode and scrolling syntax-highlighted **Code + Wish** mode.
- **Music Selector:** Defaults to the original **Carol (`carol.mp3`)** and automatically discovers optional tracks (`1.mp3`..`11.mp3`) placed inside `mp3/`.
- **30-Day Short Links + Private Local QR Code:** Cryptographic 12-char IDs (`?k=...`) stored outside the web root with automated CLI cron expiration (`cleanup.php`), paired with a zero-external-API ISO/IEC 18004 QR generator and downloadable QR PNG card.
- **Standalone Offline HTML & `1080×1920` PNG Export:** Export one self-contained `.html` file (with audio embedded) to send via messaging or email with zero server dependency.

### Quick Start
```bash
php -S 127.0.0.1:2027
# Open http://127.0.0.1:2027/?lang=en
```

---

## 📄 License & Credits / Lisans ve Teşekkür

- **WebGL2 / PHP / 30-Day Share / Local QR / Bilingual Card:** Copyright © 2026 **Hüseyin Pehlivan** ([pehlivancore](https://www.huseyinpehlivan.com)) — **MIT License** ([LICENSE](LICENSE)).
- **Third-Party Attributions:** Original 3D ASCII Christmas tree concept & shaders inspired by **Luca Radez** (`@luca_radez`), and **JetBrains Mono** under SIL OFL 1.1. See [NOTICE](NOTICE).
