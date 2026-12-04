---
name: Cakupan penuh i18n member
description: Saat menangani toggle bahasa member, semua string terlihat harus dianotasi, termasuk tombol header/breadcrumb/sidebar
type: feedback
---

Saat mengimplementasikan toggle bahasa (EN/ID) di area member, SEMUA string antar yang terlihat wajib dianotasi `data-i18n` — termasuk tombol aksi di topbar (Perpanjang/Keluar), breadcrumb judul halaman (Dashboard saya), aria-label menu, serta caption sidebar.

**Why:** User dua kali melaporkan masih ada teks Indonesia setelah memilih ENG, karena string-header di header yang belum dianotasi (Perpanjang, Keluar, Dashboard saya). User mengeceknya dengan men-toggle k dan mengharapkan hasil bersih tanpa sisa.

**How to apply:** Setelah menambah/mengubah teks UI di member, verifikasi dengan grep teks Indonesia yang tersisa di view member + cek semua kunci `data-i18n` terpakai ada di kamus, baru build. Jangan hanya anotasi blok utama; set juga tombol/action/breadcrumb/aria.
