/**
 * Lightweight client-side i18n for the Member area.
 * - Defaults to English; toggles to Bahasa Indonesia.
 * - Preference persisted in localStorage (`kz_lang`).
 * - Only reachable UI text is translated via `data-i18n*` attributes
 *   (no dependencies, no routing changes).
 */
(function () {
  'use strict';

  var KEY = 'kz_lang';

  var DICT = {
    // Sidebar (member)
    brand_caption: { en: 'LICENSE PORTAL', id: 'PORTAL LISENSI' },
    nav_dashboard: { en: 'Dashboard', id: 'Dashboard saya' },
    nav_games: { en: 'My Games', id: 'Game Saya' },
    nav_orders: { en: 'Orders', id: 'Pesanan' },
    nav_key: { en: 'License Key', id: 'Kunci Lisensi' },
    works_caption: { en: 'WORKSPACE', id: 'RUANG KERJA' },
    profile_manage: { en: 'Manage profile', id: 'Kelola profil' },
    nav_caption_main: { en: 'GENERAL', id: 'UMUM' },
    sidebar_note: { en: 'Keys are validated at the injector. Keep the current HWID.', id: 'Key divalidasi di injector. Pertahankan HWID saat ini.' },
    // Header / topbar
    menu_toggle: { en: 'Open menu', id: 'Buka menu' },
    topbar_workspace: { en: 'MEMBER WORKSPACE', id: 'MEMBER WORKSPACE' },
    lang_toggle_en: { en: 'Switch to Bahasa Indonesia', id: 'Beralih ke Bahasa Inggris' },
    logout: { en: 'Sign out', id: 'Keluar' },
    // Dashboard
    badge_active: { en: 'Active license', id: 'Lisensi aktif' },
    badge_unbound: { en: 'Awaiting device', id: 'Menunggu perangkat' },
    badge_expired: { en: 'Expired', id: 'Kedaluwarsa' },
    badge_revoked: { en: 'Revoked', id: 'Dicabut' },
    unit0: { en: 'Days', id: 'Hari' },
    unit1: { en: 'Hours', id: 'Jam' },
    unit2: { en: 'Minutes', id: 'Menit' },
    unit3: { en: 'Seconds', id: 'Detik' },
    kicker_identity: { en: 'LICENSE IDENTITY', id: 'IDENTITAS LISENSI' },
    kicker_duration: { en: 'VALIDITY', id: 'MASA BERLAKU' },
    kicker_overview: { en: 'MEMBER WORKSPACE / OVERVIEW', id: 'MEMBER WORKSPACE / OVERVIEW' },
    license_key_title: { en: 'Your license key', id: 'License key Anda' },
    license_key_help: { en: 'Keep this key safe. Use the same key after renewal.', id: 'Simpan key ini dengan aman. Gunakan key yang sama setelah perpanjangan.' },
    copy_key: { en: 'Copy key', id: 'Salin key' },
    duration_realtime: { en: 'Realtime duration', id: 'Durasi realtime' },
    duration_help_on: { en: 'Time keeps running since first activation.', id: 'Waktu terus berjalan sejak aktivasi pertama.' },
    duration_help_off: { en: 'Countdown begins once the injector activates the license.', id: 'Hitung mundur dimulai setelah aktivasi di injector.' },
    unit_not_active: { en: 'Not activated yet · duration not running', id: 'Belum diaktifkan · durasi belum berjalan' },
    unit_expired: { en: 'Validity has ended', id: 'Masa berlaku sudah habis' },
    unit_running: { en: 'Following server time', id: 'Mengikuti waktu server' },
    unit_day_24: { en: '1 day = 24 hours', id: '1 hari = 24 jam' },
    section_manage: { en: '02 / LICENSE MANAGEMENT', id: '02 / PENGELOLAAN LISENSI' },
    section_manage_title: { en: 'Devices & renewal', id: 'Perangkat & perpanjangan' },
    devices_title: { en: 'Connected devices', id: 'Perangkat terhubung' },
    devices_help: { en: 'One key is bound to one HWID.', id: 'Satu key terikat ke satu HWID.' },
    hwid_label: { en: 'CURRENT HWID', id: 'HWID SAAT INI' },
    hwid_empty: { en: 'No device bound yet', id: 'Belum ada perangkat terikat' },
    fact_activated: { en: 'First activation', id: 'Aktivasi pertama' },
    fact_activated_empty: { en: 'Not activated', id: 'Belum aktif' },
    fact_last_seen: { en: 'Last seen', id: 'Terakhir terhubung' },
    fact_last_seen_empty: { en: 'Never', id: 'Belum ada' },
    fact_resets: { en: 'Total resets', id: 'Total reset' },
    reset_btn: { en: 'Reset my HWID', id: 'Reset HWID saya' },
    reset_help: { en: 'Resetting does not add duration. Close the injector on the old device, then reopen it to bind the new one. Max one reset per minute.', id: 'Reset tidak menambah durasi. Tutup injector di perangkat lama, lalu buka kembali injector untuk mengikat perangkat. Maksimal satu reset per menit.' },
    count_unit: { en: 'times', id: 'kali' },
    library_kicker: { en: 'YOUR GAME LIBRARY', id: 'YOUR GAME LIBRARY' },
    library_title: { en: 'Your games & downloads', id: 'Game & unduhan Anda' },
    library_help: { en: 'Games and downloads available for your license.', id: 'Daftar game dan unduhan yang tersedia untuk lisensi Anda.' },
    library_count: { en: 'games', id: 'game' },
    game_access_badge: { en: 'KEY ACCESS', id: 'AKSES KEY' },
    game_exclusive: { en: 'EXCLUSIVE ACCESS', id: 'EXCLUSIVE ACCESS' },
    game_desc: { en: 'Access is linked to your license and device.', id: 'Akses terhubung ke lisensi dan perangkat Anda.' },
    game_win: { en: 'Windows', id: 'Windows' },
    game_verified: { en: 'Key verified', id: 'Key terverifikasi' },
    game_no_release: { en: 'No release yet', id: 'Belum ada rilis' },
    game_download: { en: 'Download Injector', id: 'Unduh Injector' },
    game_demo_lock: { en: 'Demo · production downloads unavailable', id: 'Demo · unduhan produksi tidak tersedia' },
    game_lock_renew: { en: 'Extend your key to download', id: 'Perpanjang key untuk mengunduh' },
    game_preparing: { en: 'Injector being prepared', id: 'Injector sedang disiapkan' },
    game_foot: { en: 'Downloads only for key owners', id: 'Unduhan khusus pemilik key' },
    game_checksum: { en: 'Verify injector SHA-256', id: 'Verifikasi SHA-256 injector' },
    lib_empty_caption: { en: 'GAME LIBRARY / 00', id: 'GAME LIBRARY / 00' },
    lib_empty_title: { en: 'No game access yet', id: 'Belum ada akses game' },
    lib_empty_body: { en: 'Games registered to your license will appear here. Contact admin if access is missing.', id: 'Game yang terdaftar pada lisensi Anda akan muncul di sini. Hubungi admin jika akses belum tersedia.' },
    lib_empty_status: { en: 'Not available yet', id: 'Belum tersedia' },
    // Renewal panel (awaiting)
    await_kicker: { en: 'RENEWAL / AWAITING', id: 'PERPANJANGAN / MENUNGGU' },
    await_title: { en: 'Finish your renewal', id: 'Selesaikan perpanjangan' },
    await_count: { en: 'unfinished invoice(s).', id: 'invoice belum selesai.' },
    await_notice: { en: 'Your key duration has not changed. Continue the invoices you created and wait for payment confirmation.', id: 'Durasi key belum berubah. Lanjutkan invoice yang sudah dibuat dan tunggu konfirmasi pembayaran.' },
    await_status_verify: { en: 'Gateway verification', id: 'Verifikasi gateway' },
    await_status_review: { en: 'Needs review', id: 'Perlu ditinjau' },
    await_status_pending: { en: 'Awaiting payment', id: 'Menunggu pembayaran' },
    await_view: { en: 'View invoice status', id: 'Lihat status invoice' },
    await_continue: { en: 'Continue payment', id: 'Lanjutkan pembayaran' },
    await_step1: { en: 'Invoice created', id: 'Invoice dibuat' },
    await_step2: { en: 'Payment', id: 'Pembayaran' },
    await_step3: { en: 'Duration added', id: 'Durasi bertambah' },
    await_other_packs: { en: 'See other duration packs', id: 'Lihat paket durasi lainnya' },
    await_note: { en: 'Duration is only added after the payment is verified.', id: 'Durasi bertambah hanya setelah pembayaran terverifikasi.' },
    renew_title: { en: 'Need more time?', id: 'Butuh waktu lebih?' },
    renew_help: { en: 'Pick a pack for the key you are using.', id: 'Pilih paket untuk key yang sedang Anda gunakan.' },
    renew_body: { en: 'Choose a pack that matches your key access, continue payment, and track its status. Duration is added after the payment is verified.', id: 'Pilih paket yang sesuai dengan akses key Anda, lanjutkan pembayaran, dan pantau statusnya. Durasi ditambahkan setelah pembayaran terverifikasi.' },
    renew_pick: { en: 'Choose renewal duration', id: 'Pilih durasi perpanjangan' },
    renew_step1: { en: 'Pick a renewal pack', id: 'Pilih paket perpanjangan' },
    renew_step2: { en: 'Pick a duration & pay', id: 'Pilih durasi & lakukan pembayaran' },
    renew_step3: { en: 'Same key gains extra time', id: 'Key yang sama mendapat tambahan waktu' },
    renew_whatsapp: { en: 'Extend via WhatsApp', id: 'Perpanjang via WhatsApp' },
    renew_wa_notset: { en: 'Admin WhatsApp number not configured', id: 'Nomor WhatsApp admin belum diatur' },
    renew_note: { en: 'Online payments are gateway-confirmed. Manual payments are verified by the admin.', id: 'Pembayaran online dikonfirmasi gateway. Pembayaran manual diverifikasi administrator.' },
    // Renewal dialog
    renew_dialog_kicker: { en: 'MEMBER / RENEWAL', id: 'MEMBER / RENEWAL' },
    renew_dialog_title: { en: 'Extend license', id: 'Perpanjang lisensi' },
    renew_dialog_close: { en: 'Close', id: 'Tutup' },
    renew_dialog_desc: { en: 'Add duration to your key. HWID and game access stay unchanged.', id: 'Pilih tambahan durasi untuk key Anda. HWID dan akses game tetap sama.' },
    renew_dialog_keylabel: { en: 'Target license key', id: 'License key tujuan' },
    renew_dialog_pending: { en: 'Unfinished renewal invoices', id: 'Invoice perpanjangan belum selesai' },
    renew_dialog_games_head: { en: 'Current game access', id: 'Akses game saat ini' },
    renew_dialog_games_empty: { en: 'No game access registered', id: 'Belum ada akses game terdaftar' },
    renew_dialog_games_note: { en: 'Renewal only adds duration; it does not add or remove game access.', id: 'Perpanjangan hanya menambah durasi, tidak menambah atau mengurangi akses game.' },
    renew_dialog_legend: { en: 'Choose additional duration', id: 'Pilih durasi tambahan' },
    renew_dialog_search: { en: 'Search packs or duration', id: 'Cari paket atau durasi' },
    renew_dialog_filter_all: { en: 'All durations', id: 'Semua durasi' },
    renew_dialog_filter_short: { en: 'Up to 24 hours', id: 'Hingga 24 jam' },
    renew_dialog_filter_medium: { en: '2–7 days', id: '2–7 hari' },
    renew_dialog_filter_long: { en: 'More than 7 days', id: 'Lebih dari 7 hari' },
    renew_dialog_avail: { en: 'packs available', id: 'paket tersedia' },
    renew_dialog_prev: { en: 'Previous pack', id: 'Paket sebelumnya' },
    renew_dialog_next: { en: 'Next pack', id: 'Paket berikutnya' },
    renew_pkg_label: { en: 'RENEWAL PACK', id: 'PAKET PERPANJANGAN' },
    renew_pkg_fact_dur_label: { en: 'Added duration', id: 'Tambahan durasi' },
    renew_pkg_fact_dur_val: { en: 'Key renewal', id: 'Perpanjangan key' },
    renew_pkg_fact_tx_label: { en: 'Transaction type', id: 'Jenis transaksi' },
    renew_pkg_fact_tx_val: { en: 'Key renewal', id: 'Perpanjangan key' },
    renew_pkg_fact_dev_label: { en: 'Device', id: 'Perangkat' },
    renew_pkg_fact_dev_val: { en: 'HWID stays', id: 'HWID tetap' },
    renew_pkg_fact_act_label: { en: 'Activation', id: 'Aktivasi' },
    renew_pkg_fact_act_val: { en: 'After payment verified', id: 'Setelah pembayaran terverifikasi' },
    renew_pkg_access_caption: { en: 'GAMES IN THIS PACK', id: 'GAME DALAM KONFIGURASI PAKET' },
    renew_pkg_games_empty: { en: 'No games in this pack yet', id: 'Belum ada game pada paket ini' },
    renew_pkg_games_note: { en: 'Game access on your key stays the same.', id: 'Akses game pada key tetap sama.' },
    renew_pkg_price_label: { en: 'Total pack price', id: 'Total harga paket' },
    renew_empty: { en: 'No active packs. Contact admin.', id: 'Belum ada paket aktif. Hubungi admin.' },
    renew_no_results: { en: 'No packs match your filter.', id: 'Tidak ada paket yang cocok dengan filter.' },
    renew_note_foot: { en: 'Duration is added after the payment is verified. Prices follow admin packs.', id: 'Durasi ditambahkan setelah pembayaran terverifikasi. Harga mengikuti paket admin.' },
    renew_cancel: { en: 'Cancel', id: 'Batal' },
    renew_submit: { en: 'Continue to payment', id: 'Lanjut ke pembayaran' },
    renew_short: { en: 'Renew', id: 'Perpanjang' },
    // Shop (orders)
    shop_title: { en: 'Your orders & licenses', id: 'Pesanan & lisensi Anda' },
    shop_sub: { en: 'Track every purchase and new key here.', id: 'Setiap pembelian dan key baru dapat Anda lacak di sini.' },
    shop_chip: { en: 'Manual payment', id: 'Pembayaran manual' },
    shop_step1: { en: 'Pick a pack', id: 'Pilih paket' },
    shop_step2: { en: 'Confirm payment to admin', id: 'Konfirmasi pembayaran ke admin' },
    shop_step3: { en: 'Receive key in order history', id: 'Terima key di riwayat pesanan' },
    shop_catalog_kicker: { en: '01 / CATALOG', id: '01 / KATALOG' },
    shop_catalog_title: { en: 'License packs', id: 'Paket lisensi' },
    shop_pkg_eyebrow: { en: 'LICENSE PACKAGE', id: 'LICENSE PACKAGE' },
    shop_pkg_desc: { en: 'Premium access with device validation and realtime duration.', id: 'Akses premium dengan validasi perangkat dan durasi realtime.' },
    shop_pkg_order: { en: 'Order key', id: 'Pesan key' },
    shop_empty_title: { en: 'Catalog coming soon.', id: 'Katalog segera hadir.' },
    shop_empty_body: { en: 'Admin has not published packs yet. Contact admin for purchase info.', id: 'Admin belum menerbitkan paket. Hubungi admin untuk informasi pembelian.' },
    shop_history_title: { en: 'Your order history', id: 'Riwayat pesanan Anda' },
    shop_history_help: { en: 'Payment status and purchased keys are always recorded.', id: 'Status pembayaran dan key hasil pembelian selalu tercatat.' },
    shop_badge_pending: { en: 'Awaiting payment', id: 'Menunggu pembayaran' },
    shop_badge_paid: { en: 'Paid', id: 'Lunas' },
    shop_badge_cancelled: { en: 'Cancelled', id: 'Dibatalkan' },
    shop_copy_key: { en: 'Copy new key', id: 'Salin key baru' },
    shop_key_help: { en: 'Sign in with the new key to access this purchase. Duration does not start until injector activation.', id: 'Login dengan key baru untuk mengakses library pembelian ini. Durasi belum dimulai sebelum aktivasi injector.' },
    shop_view_payment: { en: 'View payment', id: 'Lihat pembayaran' },
    shop_continue_payment: { en: 'Continue payment', id: 'Lanjut ke pembayaran' },
    shop_cancel: { en: 'Cancel order', id: 'Batalkan pesanan' },
    shop_contact_wa: { en: 'Contact admin via WhatsApp', id: 'Hubungi admin via WhatsApp' },
    shop_wa_notset: { en: 'Waiting for admin payment instructions. WhatsApp number is not configured.', id: 'Menunggu instruksi pembayaran admin. Nomor WhatsApp belum dikonfigurasi.' },
    shop_empty_orders: { en: 'No orders yet.', id: 'Belum ada pesanan.' },
    shop_empty_orders_body: { en: 'Packs you order will appear here.', id: 'Paket yang dipesan akan muncul di sini.' },
    // Footer
    footer_meta: { en: 'Member portal', id: 'Portal member' },
    footer_status: { en: 'Member workspace', id: 'Ruang kerja member' },
    footer_sub: { en: 'Orders and license access', id: 'Pesanan dan akses lisensi' },
    footer_server: { en: 'Server time', id: 'Waktu server' },
    works_license: { en: 'My license', id: 'Lisensi saya' },
    side_note_sub: { en: 'Access via license key', id: 'Akses melalui license key' },
    close_nav: { en: 'Close navigation', id: 'Tutup navigasi' },
    welcome_help: { en: 'Manage your validity period, devices, and license access in one place.', id: 'Kelola masa berlaku, perangkat, dan akses lisensi Anda dalam satu ruang.' },
    // Live status UX
    live_loading: { en: 'Loading live status…', id: 'Memuat status realtime…' },
    live_error: { en: 'Offline — failed to load live status.', id: 'Offline — gagal memuat status realtime.' },
    // Confirm dialogs
    dlg_title: { en: 'Continue this action?', id: 'Lanjutkan tindakan ini?' },
    dlg_action: { en: 'Continue', id: 'Lanjutkan' },
    dlg_hint: { en: 'Review before continuing.', id: 'Periksa kembali sebelum melanjutkan.' },
    dlg_eyebrow: { en: 'CONFIRM ACTION', id: 'KONFIRMASI TINDAKAN' },
    dlg_reset_title: { en: 'Reset your device?', id: 'Reset perangkat Anda?' },
    dlg_reset_action: { en: 'Yes, reset HWID', id: 'Ya, reset HWID' },
    dlg_reset_hint: { en: 'Resetting does not add or restart your duration.', id: 'Reset tidak menambah atau mengulang durasi.' },
    dlg_reset_msg: { en: 'Reset the HWID of your device? After resetting, the first device that validates in the injector will be bound. Remaining duration is unchanged.', id: 'Reset HWID perangkat Anda? Setelah reset, perangkat pertama yang melakukan validasi di injector akan terikat. Sisa durasi tidak berubah.' },
    dlg_cancel_title: { en: 'Cancel your order?', id: 'Batalkan pesanan Anda?' },
    dlg_cancel_action: { en: 'Yes, cancel order', id: 'Ya, batalkan pesanan' },
    dlg_cancel_msg: { en: 'Order {order}, which is unpaid, will be cancelled.', id: 'Pesanan {order} yang belum lunas akan dibatalkan.' },
    // Notifications
    notify_title: { en: 'Notifications', id: 'Notifikasi' },
    notify_live: { en: 'Connected · auto updates', id: 'Terhubung · update otomatis' },
    notify_markread: { en: 'Mark as read', id: 'Tandai dibaca' },
    notify_loading: { en: 'Loading recent activity…', id: 'Memuat aktivitas terbaru…' },
    notify_empty: { en: 'No notifications yet.', id: 'Belum ada notifikasi.' },
    notify_view: { en: 'View details: ', id: 'Lihat detail: ' }
  };

  function current() { return localStorage.getItem(KEY) || 'en'; }
  function setL(l) { localStorage.setItem(KEY, l === 'id' ? 'id' : 'en'); }
  function tr(k, l) { var d = DICT[k]; return d ? (d[l] || d.en) : null; }

  function apply() {
    var l = document.querySelector('.czo[data-force-english]') ? 'en' : (current() === 'id' ? 'id' : 'en');
    document.documentElement.lang = l;
    document.querySelectorAll('[data-shortlink-en][data-shortlink-id]').forEach(element => {
      element.textContent = element.getAttribute('data-shortlink-' + l);
    });
    var els = document.querySelectorAll('[data-i18n],[data-i18n-ph],[data-i18n-title],[data-i18n-aria],[data-i18n-confirm],[data-i18n-confirm-title],[data-i18n-confirm-action],[data-i18n-confirm-hint]');
    Array.prototype.forEach.call(els, function (el) {
      if (el.closest('.czo[data-force-english]')) return;
      var k = el.getAttribute('data-i18n');
      if (k) { var t = tr(k, l); if (t && el.childElementCount === 0) el.textContent = t; }
      var ph = el.getAttribute('data-i18n-ph');
      if (ph) { var p = tr(ph, l); if (p) el.setAttribute('placeholder', p); }
      var ti = el.getAttribute('data-i18n-title');
      if (ti) { var q = tr(ti, l); if (q) el.setAttribute('title', q); }
      var ar = el.getAttribute('data-i18n-aria');
      if (ar) { var r = tr(ar, l); if (r) el.setAttribute('aria-label', r); }
      var cf = el.getAttribute('data-i18n-confirm');
      if (cf) { var c = tr(cf, l); if (c) el.setAttribute('data-confirm', c.replace(/\{(\w+)\}/g, function (m, k) { return el.dataset[k] || ''; })); }
      var ct = el.getAttribute('data-i18n-confirm-title');
      if (ct) { var c2 = tr(ct, l); if (c2) el.setAttribute('data-confirm-title', c2); }
      var ca = el.getAttribute('data-i18n-confirm-action');
      if (ca) { var c3 = tr(ca, l); if (c3) el.setAttribute('data-confirm-action', c3); }
      var ch = el.getAttribute('data-i18n-confirm-hint');
      if (ch) { var c4 = tr(ch, l); if (c4) el.setAttribute('data-confirm-hint', c4); }
    });
    var tg = document.getElementById('lang-toggle');
    if (tg) {
      tg.textContent = l === 'en' ? 'ID' : 'EN';
      tg.setAttribute('aria-label', tr('lang_toggle_en', l));
    }
  }

  function init() {
    apply();
    var tg = document.getElementById('lang-toggle');
    if (tg) {
      tg.addEventListener('click', function () {
        setL(current() === 'en' ? 'id' : 'en');
        apply();
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  window.KZI18N = { current: current, setL: setL, apply: apply, tr: tr, DICT: DICT };
})();
