---
name: Auto-commit & deploy ke VPS
description: Setiap perubahan kode lokal yang benar-benar baru & sesuai request wajib (1) di-upload/deploy ke VPS, dan (2) di-commit + push ke repo secara otomatis.
type: feedback
---

Setiap pekerjaan yang menghasilkan perubahan kode di PC lokal (yang benar-benar baru dan sesuai permintaan) wajib di-commit ke repo secara otomatis, serta perubahan yang relevan juga dideploy ke VPS — tanpa menunggu diminta.

**Why:** User membiasakan alur kerja: perubahan nyata di lokal harus dua-duanya masuk — ke VPS (agar langsung live di https://ros.kazuhadev.com) dan ke repo GitHub (agar riwayat rapi). Meminta menunda deploy/push hingga diminta.

**How to apply:**
- Setelah menyelesaikan perubahan yang koheren (fitur/perbaikan/aturan), jalankan `git add <file>` + `git commit` dengan pesan deskriptif (branch aktif `contribution/local-updates`), lalu push ke `origin` bila aman (jangan force-push / ganti config git).
- Untuk perubahan yang memengaruhi produksi (view, controller, CSS, aset publik), upload/deploy file terkait ke VPS `ubuntu@54.151.144.125` di `/var/www/kazuhadev` (file milik root via `sudo mv` dari /tmp; aset publik langsung ke `public/`), lalu rebuild asset (`npm run build`) dan verifikasi halaman live.
- Tambahkan statistik/query DB dengan try/catch + `Schema::hasTable()` guard agar tidak 500 saat tabel belum ada.
- Bersihkan: hanya commit file relevan & bersih; jangan commit artefak sampah/temp, hasil debugging, atau jedak (mis. `all())`, `dropColumn(...)`, tangkapan layar, arsip .rar).
- Setelah commit/push/deploy, beri tahu user status yang dibuat.
