<?php

namespace App\Services;

use App\Models\Game;
use Illuminate\Support\Facades\DB;

class DiscordPanelActions
{
    private const FAQ = [
        'purchase' => ['Pembelian', 'Pilih paket aktif di katalog dan periksa harga serta durasi. Konfirmasi membuat invoice.'],
        'payment' => ['Pembayaran', 'Buka Invoice saya, pilih invoice dan lanjutkan QRIS. Status hanya berubah setelah verifikasi gateway.'],
        'license' => ['Lisensi', 'Tautkan akun, lalu buka Lisensi saya. Simpan license key dan data perangkat dari percakapan Discord.'],
        'renewal' => ['Perpanjangan', 'Pilih paket renewal untuk memperpanjang lisensi yang terhubung. Periksa transaksi lama sebelum membuat invoice lain.'],
        'account' => ['Akun', 'Mulai dari Tautkan akun. Otorisasi Discord dilakukan melalui portal resmi.'],
        'device' => ['Perangkat / HWID', 'Jika perangkat berubah, periksa opsi reset di portal atau buka tiket. Jangan kirim pengenal perangkat ke kanal publik.'],
        'technical' => ['Bantuan teknis', 'Siapkan versi aplikasi, langkah reproduksi dan pesan error yang sudah disamarkan, lalu buka tiket privat.'],
    ];

    public function __construct(private readonly DiscordChannelPanels $panels) {}

    public function handles(string $action): bool
    {
        return in_array($action, ['guide', 'rules', 'faq', 'faq:topic', 'releases', 'health'], true);
    }

    public function respond(string $action, mixed $topic): array
    {
        $description = match ($action) {
            'rules' => 'Baca aturan server sebelum ikut komunitas. Tombol pengajuan membuka proses review yang berlaku.',
            'faq:topic' => is_string($topic) && isset(self::FAQ[$topic]) ? self::FAQ[$topic][1] : 'Topik tidak tersedia. Pilih ulang dari menu FAQ.',
            'faq' => 'Pilih topik untuk melihat panduan.',
            'releases' => $this->releases(),
            'health' => DB::selectOne('select 1') !== null ? 'Laravel merespons dan database terhubung. Status gateway, VPS dan scheduler belum diperiksa oleh tombol ini.' : 'Status database tidak diketahui.',
            default => 'Pilih alur yang ingin Anda gunakan.',
        };
        $buttons = match ($action) {
            'rules' => [['label' => 'Ajukan keanggotaan', 'id' => 'kz:join']],
            'guide' => [
                ['label' => 'Katalog paket', 'id' => 'kz:member:buy'], ['label' => 'Dashboard member', 'id' => 'kz:member:open'],
                ['label' => 'Renewal', 'id' => 'kz:member:renew'], ['label' => 'Lihat rilis', 'id' => 'kz:releases'],
                ['label' => 'Buka tiket', 'id' => 'kz:support'],
            ],
            default => [['label' => 'Buka tiket privat', 'id' => 'kz:support']],
        };
        $components = $this->panels->components($buttons);
        if ($action === 'rules') {
            $rulesChannel = $this->panels->definitions()['rules']['channel'];
            $components[0]['components'][] = ['type' => 2, 'style' => 5, 'label' => 'Buka kanal aturan',
                'url' => 'https://discord.com/channels/'.config('discord.guild_id').'/'.$rulesChannel];
        }
        if (str_starts_with($action, 'faq')) {
            $options = [];
            foreach (self::FAQ as $key => [$label]) {
                $options[] = ['label' => $label, 'value' => $key];
            }
            array_unshift($components, ['type' => 1, 'components' => [
                ['type' => 3, 'custom_id' => 'kz:faq:topic', 'placeholder' => 'Pilih topik', 'options' => $options],
            ]]);
        }

        return ['type' => 4, 'data' => ['flags' => 64, 'allowed_mentions' => ['parse' => []], 'content' => $description, 'components' => $components]];
    }

    private function releases(): string
    {
        $releases = Game::whereNotNull('release_version')->where('release_version', '<>', '')
            ->latest('updated_at')->limit(10)->get(['name', 'release_version']);
        if ($releases->isEmpty()) {
            return 'Belum ada versi pada metadata rilis yang tersedia.';
        }

        return $releases->map(fn (Game $game): string => '• '.mb_substr($game->name, 0, 75).' · '.mb_substr($game->release_version, 0, 40))->join("\n");
    }
}
