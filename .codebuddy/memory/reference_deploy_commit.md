---
name: Panduan deploy VPS & commit GitHub
description: Cara lengkap (1) commit+push perubahan kode lokal ke repo GitHub, dan (2) deploy ke VPS live + rebuild asset + verifikasi. Dipakai setiap mengubah kode yang sesuai request.
type: reference
---

# Panduan Deploy VPS & Commit GitHub (KazuhaDev Store)

Ringkasan alur wajib untuk setiap perubahan kode lokal yang nyata: **commit+push ke GitHub** DAN **deploy ke VPS live**. Jangan tunda sampai diminta user.

## Informasi kunci

- Repo GitHub: `https://github.com/ksmaajr/KazuhaDev-Ksmarjaa.git` (private)
- Branch: kerja di lokal `contribution/local-updates`, push ke `origin/main`
- VPS: `ubuntu@54.151.144.125`, key `~/.ssh/id_ed25519_laptop`
- Path web VPS: `/var/www/kazuhadev` (file milik root → pakai `sudo mv` dari /tmp)
- Live site: `https://ros.kazuhadev.com`

---

## Langkah 1 — Commit + push ke GitHub

Jalankan dari root project lokal (`C:\xampp\htdocs\kazuhadevros`):

```powershell
cd C:\xampp\htdocs\kazuhadevros

# 1a. Stage file yang relevan (jangan commit artefak sampah/temp)
git add <file1> <file2> ...

# 1b. Lihat apa yang ter-stage
git status --short

# 1c. Commit dengan pesan deskriptif
git commit -m "feat(landing): <deskripsi singkat>"

# 1d. Push ke main
git push origin HEAD:main

# 1e. Verifikasi sinkron (lokal harus sama dengan remote)
git fetch origin
git rev-parse HEAD
git rev-parse origin/main
```

### Aturan commit
- Pesan commit deskriptif & ringkas; ikuti konvensi (feat/fix/chore/docs).
- Jangan commit: file temp/debug, tangkapan layar, arsip .rar, dump DB, hasil "nyoba".
- Jangan paksa push (`--force`) ke main, jangan ubah config git.

---

## Langkah 2 — Deploy ke VPS

### 2A. Upload file yang berubah

File milik root (`resources/views`, dll.) → upload ke /tmp dulu, lalu `sudo mv`. Aset publik (`public/...`) → langsung ke `public/`.

```powershell
$key="$env:USERPROFILE\.ssh\id_ed25519_laptop"
$H='ubuntu@54.151.144.125'
$dst="${H}:/var/www/kazuhadev"
$sshOpts=@('-i',$key,'-o','StrictHostKeyChecking=no','-o','BatchMode=yes')
$Local='C:\xampp\htdocs\kazuhadevros'

# Contoh: view milik root
scp @sshOpts "$Local\resources\views\landing.blade.php" "${dst}/tmp_landing.blade.php"
ssh @sshOpts $H "cd /var/www/kazuhadev && sudo mv tmp_landing.blade.php resources/views/landing.blade.php"

# Contoh: aset publik
scp @sshOpts "$Local\public\images\hero\ros.jpg" "${dst}/public/images/hero/ros.jpg"

# Contoh: file JS/CSS (milik ubuntu, bisa langsung)
scp @sshOpts "$Local\resources\js\landing.js" "${dst}/resources/js/landing.js"
scp @sshOpts "$Local\resources\css\landing.css" "${dst}/resources/css/landing.css"
```

### 2B. Rebuild asset (wajib jika ubah JS/CSS/view yang pakai Vite)

```powershell
ssh @sshOpts $H "cd /var/www/kazuhadev && sudo npm run build 2>&1 | tail -3"
```

Catatan: **build terjadi di VPS** (bundle dibuat dari sumber di server). Jadi jika ubah `resources/js/*` atau `resources/css/*`, WAJIB upload file sumbernya dulu, lalu rebuild di VPS — jangan hanya mengandalkan bundle lokal.

### 2C. Verifikasi live

```powershell
curl.exe -s -o NUL -w 'HTTP %{http_code}\n' "https://ros.kazuhadev.com/"
curl.exe -s "https://ros.kazuhadev.com/" | Select-String -Pattern 'data-autoplay-interval="3000"'
```

Cek: HTTP 200, fitur baru tampil, asset bundle baru termuat.

---

## Aturan pendukung

- Query DB baru: bungkus `try/catch` + `Schema::hasTable()` agar tidak 500 saat tabel belum ada.
- Jika controller di server beda dengan lokal → patch minimal (sisipkan bagian yang perlu) alih-alih menimpa seluruh file.
- Setelah selesai, beri tahu user status deploy + commit (hash & hasil verifikasi).

## Referensi

- Memori terkait: `feedback_auto_commit.md` (kewajiban dua-duanya: commit+push DAN deploy).
