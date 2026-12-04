---
name: checkout design direction
description: Tampilan checkout — halaman konfirmasi terpusat, bukan invoice panjang di kiri
type: feedback
---

Checkout harus berupa halaman konfirmasi terpusat: container ±840px, stepper di atas, status menunggu gateway/server terpusat (ikon/title/deskripsi + tombol Check now + auto-refresh, tanpa spinner besar), ringkasan pesanan horizontal (nama/meta kiri, total+badge kanan, invoice+copy), detail Pembeli/Transaksi 2 kolom desktop / 1 kolom mobile.

**Why:** user menolak layout invoice tinggi di kiri dengan status menggantung di kanan; ingin status tidak tampil sebagai sukses/gagal saat belum pasti (pakai kondisi backend, bukan teks inter).

**How to apply:** saat mengedit checkout — bg ungu kehitaman (bukan abu kebiruan, override `.checkout-shell{background:var(--ck-bg)` scoped), panel plum datar, violet untuk aksi, amber pending, hijau hanya terverifikasi, tanpa glow/gradient/shadow berwarna, body 14–16px, label ±12px. Perubahan desain saja: jangan ubah status/harga/polling/aktivasi.
