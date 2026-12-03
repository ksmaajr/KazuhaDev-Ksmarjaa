# Aturan Agent

Aturan ini berlaku untuk semua agent (AI asisten coding) yang bekerja di repo ini.

## 1. Auto-commit setiap perubahan
- Setiap selesai mengubah file (fitur, perbaikan, atau aturan), **wajib commit ke repo secara otomatis** sebelum sesi selesai — tanpa menunggu diminta user.
- Commit ke branch aktif (`contribution/local-updates`) dengan pesan deskriptif.
- Push ke `origin` bila branch punya upstream dan aman (tanpa force-push, tanpa mengubah config git).

## 2. Kebersihan commit
- Hanya commit file yang relevan & bersih.
- **Jangan commit** artefak sampah/temp, hasil debugging, jedak seperti:
  - File aneh (`all())`, `dropColumn(...)`, `title)`, dll.)
  - Tangkapan layar / gambar mentah yang tak dipakai
  - Arsip (`*.rar`) dan cadangan (`storage/backups/`)
- Saat ragu apakah sebuah file layak ikut, tanyakan atau kecualikan.

## 3. Lapor
- Setelah commit/push, beri tahu user commit apa yang dibuat (isi + hash).
