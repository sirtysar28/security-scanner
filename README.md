# 🛡️ Website Security Scanner

Aplikasi **Website Malware Scanner & Security Monitoring** berbasis **Laravel 12 + PHP 8.2** — dashboard security center untuk memindai file website (malware, webshell, backdoor), memantau integritas file, memeriksa security headers/SSL, hingga menghitung **Website Security Score**.

Dibangun mengikuti arsitektur: **Laravel sebagai dashboard + orchestrator**, engine scanning berlapis **ClamAV + YARA + Custom Rule Engine**.

---

## ✨ Fitur

| Fitur | Keterangan |
|---|---|
| 🔐 **Auth lengkap** | Login dengan **intip password**, **CAPTCHA gambar** (GD, one-time, bisa refresh), **lupa password** via email token (60 menit), registrasi, remember me |
| 📊 **Dashboard** | Kartu status AMAN/RENDAH/SEDANG/TINGGI/KRITIS, postur keamanan (gauge + tren skor 10 scan), event terbaru, quick scan |
| 🦠 **File Malware Scan** | Pattern matching `eval`, `base64_decode`, `gzinflate`, `shell_exec`, dll. + signature webshell terkenal (WSO, c99, r57, b374k, Alfa) + **context analysis** (bukan langsung dianggap malware) |
| 🧬 **ClamAV** | Bridge otomatis ke `clamscan`/`clamdscan` — terdeteksi saat binary tersedia, dilewati bila tidak |
| 📐 **YARA-style Rules** | Rule engine kustom multi-pattern (logika AND) dikelola via UI, dikompilasi ke `.yar` saat binary `yara` tersedia |
| 📁 **File Integrity Monitoring** | Baseline SHA-256 → deteksi file **MODIFIED / NEW / REMOVED** |
| ⚠️ **Deteksi file mencurigakan** | PHP executable di dalam direktori `uploads/` = CRITICAL |
| 🌐 **URL Scanner** | HTTP status, DNS, redirect chain, **SSL certificate** (issuer/kedaluwarsa), **Google Safe Browsing** (opsional) |
| 🚦 **Security Header Scanner** | CSP, X-Frame-Options, HSTS, dst. + rekomendasi konfigurasi |
| 💯 **Risk Score 0–100** | `0-20 SAFE` · `21-40 LOW` · `41-60 MEDIUM` · `61-80 HIGH` · `81-100 CRITICAL` dengan breakdown per kategori |
| ⏱️ **Scan otomatis** | Scheduler per 5 menit dengan frekuensi per website: 5min/jam/6jam/harian/mingguan |
| 🔔 **Notifikasi** | Event log + email otomatis saat ancaman ditemukan (deteksi → karantina → review → action, **tidak auto-delete**) |
| 🔒 **Karantina file** | File berbahaya dipindah keluar dari webroot ke `storage/app/quarantine` (chmod 0600, proteksi path traversal) — bisa **dipulihkan** atau **dihapus permanen** (admin) dari menu Karantina |
| 📱 **Full Responsive + PWA** | Sidebar & bottom-nav mobile, manifest, service worker (offline page), installable ke homescreen |
| 🎨 **Logo & favicon custom** | Upload sendiri via menu **Pengaturan → Tampilan** (default: logo Security Scanner) |
| 🔌 **REST API** | `/api/v1/*` dengan Sanctum token |
| 📄 **Export PDF laporan** | Laporan scan lengkap siap cetak. Pakai DomPDF bila tersedia; bila belum ter-install di server, otomatis pakai **engine PDF bawaan** (`SimplePdf` murni PHP, tanpa dependensi) — hasilnya tetap **file .pdf asli yang diunduh** |

---

## 🚀 Menjalankan

```bash
# 1. Instal dependensi
composer install
npm install && npm run build

# 2. Konfigurasi
cp .env.example .env
php artisan key:generate

# 3. Database (default: SQLite — siap pakai; MySQL lihat catatan)
touch database/database.sqlite
php artisan migrate --seed

# 4. Jalankan
php artisan serve
# buka http://localhost:8000
```


### Uji coba cepat
1. Login → dashboard → tombol **Scan** pada kartu *Demo Website (uji scanner)*
2. Lihat laporan: webshell WSO **CRITICAL**, obfuscation `chr()`, cryptominer, hidden iframe, spam mailer, dll.
3. Scan kedua → file integrity menunjukkan semua **OK** (baseline terbentuk)
4. Edit salah satu file di `demo-site/` → scan lagi → **⚠ FILE MODIFIED**

---

## ⚙️ Konfigurasi lanjutan

### MySQL / MariaDB (.env)
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wss
DB_USERNAME=root
DB_PASSWORD=
```

### 🚀 Deploy ke shared hosting (cPanel)
Setelah upload/pull kode terbaru, **wajib jalankan composer install** agar paket baru (mis. DomPDF untuk export PDF kualitas tertinggi) terpasang:

```bash
cd ~/public_html/demo/security-scanner.trijayasolution.com
composer install --no-dev --optimize-autoloader   # atau composer2 bila composer v1
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache
```

> **Alternatif tanpa SSH:** upload folder `vendor/` dari komputer lokal (hasil `composer install`) via FTP/File Manager, lalu `php artisan migrate --force`.
>
> **Catatan Export PDF:** bila DomPDF belum terpasang, export otomatis memakai **engine PDF bawaan aplikasi** (`App\Services\Pdf\SimplePdf`, murni PHP tanpa dependensi) — hasilnya **tetap file .pdf asli yang diunduh**, bukan mode cetak halaman dan bukan error. Setelah `composer install` selesai, DomPDF langsung dipakai kembali tanpa perubahan kode.

### Queue worker (produksi)
Default `QUEUE_CONNECTION=sync` agar langsung jalan tanpa worker. Untuk produksi:
```
QUEUE_CONNECTION=database
```
```bash
php artisan queue:listen --timeout=1800
```

### Scan otomatis (cron)
```bash
* * * * * cd /path-ke-aplikasi && php artisan schedule:run >> /dev/null 2>&1
```

### ClamAV & YARA (opsional, direkomendasikan di VPS)
```bash
# Debian/Ubuntu
sudo apt install clamav clamav-daemon yara
sudo freshclam
```
Aplikasi **mendekteksi binary secara otomatis** dan menampilkan status engine (`ok`/`skipped`) pada setiap laporan scan.

### Email notifikasi (.env)
```
SCANNER_NOTIFY_EMAIL=security@perusahaan.com   # penerima global
MAIL_MAILER=smtp ...                           # konfigurasi SMTP
```

### Blacklist check (opsional)
```
SAFEBROWSING_API_KEY=<google-api-key>
```

---

## 🔌 REST API (Sanctum)

```bash
# Buat token: Pest/Postman login belum API — gunakan token dari UI user (Sanctum)
curl -H "Authorization: Bearer <token>" http://localhost:8000/api/v1/websites
curl -X POST -H "Authorization: Bearer <token>" \
     -d "type=full" http://localhost:8000/api/v1/websites/1/scan
curl -H "Authorization: Bearer <token>" http://localhost:8000/api/v1/scans/1
# Tanpa auth:
curl http://localhost:8000/api/v1/health   # status engine
```

---

## 🧱 Struktur inti

```
app/
├── Http/Controllers/          # Auth (captcha), Dashboard, Website, Scan, Rule, Event, Quarantine, Setting, Api
├── Jobs/RunScanJob.php        # Queue job scanning
├── Models/                    # Website, Scan, ScanFile, Threat, FileIntegrity, DetectionRule, SecurityEvent, QuarantinedFile, Setting
├── Notifications/             # ThreatsFound (mail+db), ResetPasswordNotification
└── Services/
    ├── CaptchaService.php     # CAPTCHA GD (distorsi + noise, one-time)
    ├── QuarantineService.php  # Karantina file (pindah keluar webroot, restore, hapus permanen)
    └── Scanner/
        ├── ScanOrchestrator.php  # Pipeline: discovery → engine → integrity → risk → report → notifikasi
        ├── PatternScanner.php    # Custom rule engine (risky functions + signatures + triples webshell)
        ├── ClamAvService.php     # Bridge clamscan/clamdscan
        ├── YaraService.php       # Bridge binary yara (kompilasi rule dari DB)
        ├── UrlScanner.php        # HTTP/DNS/SSL/headers/blacklist
        └── RiskAnalyzer.php      # Skor 0-100 + klasifikasi
demo-site/                     # Target scan percobaan (BERISI contoh malware — jangan dideploy!)
public/
├── manifest.webmanifest · sw.js · offline.html   # PWA
└── images/                    # logo + ikon (digenerate dari logo custom Anda)
```

## 🎨 Ganti Logo & Favicon
**Pengaturan → Tampilan & Logo** → upload logo/favicon/nama aplikasi/warna tema PWA. Tersimpan di `storage/app/public/branding` (jalankan `php artisan storage:link`). Ikon PWA 192/512 & apple-touch-icon dapat diganti di `public/images/`.

## ✅ Testing
```bash
php artisan test    # 28 test: alur auth+captcha, lupa password, engine scanner, integrity, karantina, export PDF, render halaman
```

---

## 🔒 Workflow Karantina
Alur penanganan ancaman: **detect → review → quarantine → action**.

1. **Detect** — scan menemukan file berbahaya (webshell, malware, dsb.)
2. **Review** — buka laporan scan, periksa cuplikan kode & severity
3. **Karantina** — klik tombol **🔒 Karantina** pada ancaman bersaldo file:
   - file dipindah dari webroot ke `storage/app/quarantine/{website_id}/` (chmod 0600, tidak bisa diakses web)
   - hash SHA-256, alasan, dan aktor dicatat di tabel `quarantined_files`
   - Security Event **file_quarantined** tercatat; ancaman otomatis berstatus *Ditinjau*
4. **Action** — dari menu **Karantina**:
   - **↩ Pulihkan** — kembalikan file ke lokasi asal (ditolak bila sudah ada file di tujuan, tidak pernah menimpa)
   - **🗑 Hapus Permanen** — khusus admin, menghapus file dari karantina secara permanen (selalu manual, tidak pernah otomatis)

> Karantina aman dari *path traversal*: path relatif yang berisi `../` dan mencoba keluar dari scan path ditolak. Aksi karantina/pulihkan hanya untuk admin atau pemilik website; hapus permanen hanya admin.

> **Catatan keamanan:** sesuai workflow, aplikasi **tidak pernah menghapus file otomatis**. Alur yang disarankan: *detect → review → quarantine → action* — gunakan menu **Karantina** untuk memindahkan file berbahaya keluar dari webroot, lalu pulihkan/hapus permanen setelah review. Folder `demo-site/` sengaja berisi kode berbahaya untuk pengujian — jangan pernah ditempatkan di webroot publik.
# security-scanner
