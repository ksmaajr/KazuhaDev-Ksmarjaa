# Acuan upgrade website KazuhaDev

## Versi acuan

- `86533f2` adalah versi kode yang sudah diverifikasi di VPS pada 5 Desember 2026 WIB. Mulai upgrade dari `main` terbaru dan catat SHA yang aktif di VPS sebelum deploy.
- `764aad8` adalah acuan checkout, dashboard admin, dan pengaturan gateway. Versi pemulihan `3bf93ef` mengambil bagian terkait sambil mempertahankan hero landing dan rute `/shop`.
- `86533f2` menghubungkan kartu paket dan popup pembelian di landing ke formatter harga yang sama dengan checkout.

## Aturan harga

- Gunakan `App\Support\StorefrontPricing` untuk deteksi negara dan label harga. Server menerima `CF-IPCountry` dari jaringan proxy tepercaya.
- Indonesia dan negara yang tidak terdeteksi melihat IDR. Pengunjung luar Indonesia melihat USD ketika PayPal tersedia untuk negara tersebut dan kurs USD ke IDR valid.
- Landing harus memakai `$usdRate` untuk kartu paket dan popup. Checkout menetapkan kurs saat invoice baru dibuat, lalu memakai kurs yang tersimpan pada invoice itu.
- Pada verifikasi terakhir, PayPal terdeteksi siap dan SumoPod belum siap. Cek konfigurasi gateway saat memverifikasi pembayaran.

## Sebelum push dan deploy

1. Bandingkan SHA GitHub dan VPS. Periksa perubahan lokal di VPS sebelum menyelaraskan keduanya.
2. Tinjau diff untuk checkout, dashboard admin, landing, layout bersama, dan rute pembayaran bila salah satunya disentuh. Saat rollback satu bagian, ambil perubahan yang relevan beserta dependensinya dan verifikasi bagian lain terhadap SHA aktif.
3. Uji landing dan checkout sebagai Indonesia, luar Indonesia, dan negara tidak terdeteksi. Pastikan kartu, popup, dan invoice baru sesuai. Verifikasi juga invoice lama dengan kurs yang tersimpan, tampilan mobile dan desktop, login admin, dan pengaturan gateway.
4. Untuk deploy yang menyentuh dependensi atau database, bangun aset dan periksa migrasi sebelum cutover. Simpan backup database dan checkout sebelumnya. Setelah deploy, cek SHA aktif, `/up`, landing, shop, login, dan alur invoice uji sebelum menyatakan selesai.
