---
name: Dev mode tanpa build
description: Saat mode dev aktif, jangan jalankan npm run build setelah mengubah kode; andalkan npm run dev/hot reload
type: feedback
---

Saat mode dev aktif, jangan menjalankan `npm run build` setiap kali mengubah kode.

**Why:** Pengguna menjalankan `npm run dev` (Vite dev server, file `public/hot` aktif) agar perubahan CSS/JS langsung hot-reload tanpa build. Build hanya perlu untuk produksi/deploy.

**How to apply:** Pada proyek ini (KazuhaDev), setelah mengubah `resources/css/*` atau `resources/js/*`, cukup andalkan hot reload dari `npm run dev`; untuk perubahan Blade cukup refresh browser. Hanya jalankan `npm run build` saat diminta untuk produksi atau sebelum deploy. Verifikasi umum tetap boleh (mis. `view:cache`, tes, atau cek HTTP), tapi bukan build Vite.
