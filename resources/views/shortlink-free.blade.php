<x-shortlink-public-layout>
    @php
        $required = $configuration['ticket_checkpoints'] ?? 1;
        $total = $required + ($configuration['download_checkpoints'] ?? 0);
        $status = session('shortlink_status');
        $downloadReady = $ticketActive && $completed === $total;
        $messages = [
            'discord_required' => ['Join the Discord server to continue.', 'Gabung ke server Discord untuk melanjutkan.'],
            'discord_joined' => ['Discord membership verified. Your access is ready.', 'Keanggotaan Discord terverifikasi. Akses Anda siap.'],
            'discord_pending' => ['Finish Discord server screening, then verify again.', 'Selesaikan screening server Discord, lalu verifikasi kembali.'],
            'discord_not_member' => ['You are not a member of the KazuhaDev Discord server yet. Join the server, then verify again.', 'Kamu belum bergabung ke server Discord KazuhaDev. Join server, lalu verifikasi kembali.'],
            'discord_retry' => ['Discord authorization expired or was canceled. Try again.', 'Otorisasi Discord kedaluwarsa atau dibatalkan. Coba lagi.'],
            'discord_unavailable' => ['Discord membership could not be verified. Your progress is saved.', 'Keanggotaan Discord belum bisa diverifikasi. Progres tetap tersimpan.'],
            'saved' => ['Progress saved.', 'Progres tersimpan.'],
            'expired' => ['This checkpoint or session expired. Start again to continue.', 'Checkpoint atau sesi kedaluwarsa. Mulai lagi untuk melanjutkan.'],
            'verification_failed' => ['Verification failed. Start a new checkpoint and try again.', 'Verifikasi gagal. Mulai checkpoint baru dan coba lagi.'],
            'provider_unavailable' => ['Work.ink is temporarily unavailable. Please try again.', 'Work.ink sedang tidak tersedia. Coba lagi nanti.'],
            'provider_unauthorized' => ['Verification is temporarily unavailable.', 'Verifikasi sedang tidak tersedia.'],
            'download_locked' => ['Your download is locked. Check your progress and key status.', 'Unduhan terkunci. Periksa progres dan status key.'],
            'disabled' => ['Free Access is currently unavailable.', 'Free Access sedang tidak tersedia.'],
        ];
    @endphp
    <div class="overview-studio shortlink-surface shortlink-public" data-no-ui-icon @if($available) data-shortlink-ad-check="{{ asset('ads-check.js') }}" @endif>
        @if($available)
            <section class="panel shortlink-card shortlink-ad-notice" data-shortlink-ad-notice role="status">
                <h1>Free Access</h1>
                <p data-shortlink-ad-checking><x-shortlink-text en="Checking browser settings…" id="Memeriksa pengaturan browser…"/></p>
                <div data-shortlink-ad-blocked hidden>
                    <strong><x-shortlink-text en="Turn off your ad blocker for this site" id="Nonaktifkan pemblokir iklan untuk situs ini"/></strong>
                    <p><x-shortlink-text en="The ad check did not pass. Turn off ad or content blocking and check again." id="Pemeriksaan iklan belum lolos. Nonaktifkan pemblokir iklan atau konten, lalu periksa lagi."/></p>
                    <button type="button" class="btn secondary" data-shortlink-ad-retry><x-shortlink-text en="Check again" id="Periksa lagi"/></button>
                </div>
            </section>
            <noscript><p class="shortlink-message"><x-shortlink-text en="Enable JavaScript to continue." id="Aktifkan JavaScript untuk melanjutkan."/></p></noscript>
        @endif
        <div class="shortlink-surface" data-shortlink-ad-content @if($available) hidden @endif>
            <header class="ov-hero shortlink-hero shortlink-access-hero">
                <div class="ov-hero-copy">
                    <div class="ov-kicker"><span></span><div><x-shortlink-text en="FREE DOWNLOAD" id="UNDUHAN GRATIS"/></div></div>
                    <h1>{{ $configuration['application_name'] ?? 'Free Access' }}<span>.</span></h1>
                    <p><x-shortlink-text en="Complete the checkpoints to issue your free license and unlock the download." id="Selesaikan checkpoint untuk menerbitkan lisensi gratis dan membuka unduhan."/></p>
                </div>
                @if($active)
                    <div class="shortlink-package">
                        <span class="shortlink-package-icon"><x-icon name="package" size="19"/></span>
                        <div><strong>{{ $configuration['package_name'] ?? 'Free 1 Day' }}</strong>
                        <span class="ov-muted">@php($validity = $configuration['ticket_minutes'] ?? 1440)<x-shortlink-text :en="intdiv($validity, 60).' h '.($validity % 60).' min from issuance'" :id="intdiv($validity, 60).' jam '.($validity % 60) .' menit sejak terbit'"/></span></div>
                    </div>
                @endif
            </header>

            @if(isset($messages[$status]))
                <div class="shortlink-message" role="status">
                    <x-shortlink-text :en="$messages[$status][0]" :id="$messages[$status][1]"/>
                </div>
            @endif

            @if(!$available)
                <section class="panel shortlink-card shortlink-empty-state" aria-labelledby="shortlink-unavailable-title">
                    <div class="shortlink-empty-visual" aria-hidden="true">
                        <span class="shortlink-empty-orbit shortlink-empty-orbit-one"></span>
                        <span class="shortlink-empty-orbit shortlink-empty-orbit-two"></span>
                        <span class="shortlink-empty-icon"><x-icon name="package" size="34"/></span>
                        <span class="shortlink-empty-spark shortlink-empty-spark-one"></span>
                        <span class="shortlink-empty-spark shortlink-empty-spark-two"></span>
                    </div>
                    <div class="shortlink-empty-copy">
                        <span class="shortlink-empty-eyebrow"><span class="shortlink-status-dot"></span> ACCESS STATUS</span>
                        <h2 id="shortlink-unavailable-title">No free packages available</h2>
                        <p>There are currently no published Free Access packages. Please check back soon — new access options may be added at any time.</p>
                        <div class="shortlink-empty-status"><x-icon name="clock" size="16"/> <span>Temporarily unavailable</span></div>
                    </div>
                </section>
            @else
                @if(!$active)
                    <section class="panel shortlink-card">
                        <h2><x-shortlink-text en="Choose your Free Access package" id="Pilih paket Free Access"/></h2>
                        <p><x-shortlink-text en="Select a package to view its verification progress and unlock your download." id="Pilih paket untuk memulai verifikasi dan membuka unduhan."/></p>
                        <div class="shortlink-package-list">
                            @foreach($packages as $package)
                                    <article class="shortlink-package-option" style="--package-index: {{ $loop->index }}" aria-label="{{ $package->name }} free access package">
                                        <div class="shortlink-package-option-topline">
                                            <span class="shortlink-package-tag"><span></span> AVAILABLE · FREE PLAN</span>
                                            <span class="shortlink-package-number">PASS {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                        </div>
                                        <div class="shortlink-package-option-main">
                                            <span class="shortlink-package-icon"><x-icon name="package" size="22"/></span>
                                            <div class="shortlink-package-option-copy">
                                                <strong>{{ $package->name }}</strong>
                                                <span>Instant access <span aria-hidden="true">·</span> No payment required</span>
                                            </div>
                                            <span class="shortlink-package-spark" aria-hidden="true"><x-icon name="sparkles" size="19"/></span>
                                        </div>
                                        <div class="shortlink-package-metrics">
                                            <div class="shortlink-package-metric shortlink-package-metric-verification">
                                                <span class="shortlink-package-metric-icon"><x-icon name="shield-check" size="15"/></span>
                                                <span><small>VERIFICATION</small><strong>{{ (int) $package->ticket_checkpoints + (int) $package->download_checkpoints }} {{ ((int) $package->ticket_checkpoints + (int) $package->download_checkpoints) === 1 ? 'step' : 'steps' }}</strong></span>
                                            </div>
                                            <div class="shortlink-package-metric">
                                                <span class="shortlink-package-metric-icon"><x-icon name="key" size="15"/></span>
                                                <span><small>KEY VALIDITY</small><strong>{{ (int) $package->ticket_minutes >= 1440 ? intdiv((int) $package->ticket_minutes, 1440).'d '.intdiv((int) $package->ticket_minutes % 1440, 60).'h' : ((int) $package->ticket_minutes >= 60 ? intdiv((int) $package->ticket_minutes, 60).'h '.((int) $package->ticket_minutes % 60).'m' : (int) $package->ticket_minutes.'m') }}</strong></span>
                                            </div>
                                        </div>
                                        @if(!empty($package->game_ids))
                                            <div class="shortlink-package-games"><small>INCLUDED GAMES</small><div>@foreach($package->game_ids as $gameId) @if($packageGames->has($gameId))<span>{{ $packageGames->get($gameId)->name }}</span>@endif @endforeach</div></div>
                                        @endif
                                        <form method="post" action="{{ route('shortlink.start') }}" data-shortlink-progress-form>
                                            @csrf
                                            <input type="hidden" name="package_id" value="{{ $package->id }}">
                                            <button class="btn primary shortlink-action shortlink-package-choose" type="submit" data-shortlink-ad-action disabled>
                                                <span><x-shortlink-text en="Select this package" id="Pilih paket ini"/></span>
                                                <x-icon name="arrow-up-right" size="17"/>
                                            </button>
                                        </form>
                                    </article>
                            @endforeach
                        </div>
                        <p class="shortlink-package-swipe-hint" aria-hidden="true"><x-icon name="arrow-left-right" size="14"/> Swipe to explore packages</p>
                    </section>
                @else
                <div class="shortlink-public-grid">
                    <section class="panel shortlink-card shortlink-verification" aria-labelledby="shortlink-progress-title">
                        <div class="shortlink-progress-heading">
                            <div>
                                <h2 id="shortlink-progress-title" class="shortlink-inline-heading"><x-icon name="shield" size="17"/><x-shortlink-text en="Verification" id="Verifikasi"/></h2>
                                <p><x-shortlink-text en="Checkpoints completed" id="Checkpoint selesai"/></p>
                            </div>
                            <strong class="shortlink-progress-count" style="--completion: {{ round($completed / $total * 100) }}%"><span>{{ $completed }}/{{ $total }}</span></strong>
                        </div>
                        <progress class="sr-only" max="{{ $total }}" value="{{ $completed }}" aria-labelledby="shortlink-progress-title"></progress>
                        @if($active)
                            <p><x-shortlink-text en="Progress saved in this browser." id="Progres tersimpan di browser ini."/></p>
                        @elseif($session)
                            <p><x-shortlink-text en="Start a new session to continue." id="Mulai sesi baru untuk melanjutkan."/></p>
                        @endif
                        @if(!$discordRequired && $completed < $total && (!$ticket || $ticketActive))
                            <div class="shortlink-next-step">
                                <div>
                                    <strong><x-shortlink-text :en="'Checkpoint '.($completed + 1)" :id="'Checkpoint '.($completed + 1)"/></strong>
                                    @if($completed < $required)
                                        <small><x-shortlink-text en="Issue your free license" id="Buka akses key"/></small>
                                    @else
                                        <small><x-shortlink-text en="Unlock your download" id="Buka akses unduhan"/></small>
                                    @endif
                                </div>
                                <x-icon :name="$completed < $required ? 'key' : 'download'" size="20"/>
                            </div>
                            <form method="post" action="{{ route('shortlink.start') }}" data-shortlink-progress-form>
                                @csrf
                                <button class="btn primary shortlink-action" type="submit" data-shortlink-ad-action disabled>
                                    <x-icon name="arrow" size="16"/>
                                    <span data-shortlink-ready>
                                        @if($completed > 0)
                                            <x-shortlink-text :en="'Continue to checkpoint '.($completed + 1)" :id="'Lanjut ke checkpoint '.($completed + 1)"/>
                                        @else
                                            <x-shortlink-text en="Continue to Work.ink" id="Lanjut ke Work.ink"/>
                                        @endif
                                    </span>
                                    <span data-shortlink-busy hidden><x-shortlink-text en="Opening Work.ink…" id="Membuka Work.ink…"/></span>
                                </button>
                            </form>
                        @endif
                        <details class="shortlink-step-details">
                            <summary>
                                <x-shortlink-text en="View checkpoints" id="Lihat checkpoint"/>
                                <x-icon name="chevron" size="16"/>
                            </summary>
                            <ol class="shortlink-steps">
                                @for($position = 1; $position <= $total; $position++)
                                    <li @class(['is-complete' => $position <= $completed, 'is-current' => $position === $completed + 1]) @if($position === $completed + 1) aria-current="step" @endif>
                                        <span class="shortlink-step-number">
                                            @if($position <= $completed)<x-icon name="check" size="16"/>@else{{ $position }}@endif
                                        </span>
                                        <span>
                                            <strong><x-shortlink-text en="Checkpoint" id="Checkpoint"/> {{ $position }}</strong>
                                            <small>
                                                @if($position <= $required)
                                                    <x-shortlink-text en="Verification checkpoint" id="Verifikasi key akses"/>
                                                @else
                                                    <x-shortlink-text en="Download verification" id="Verifikasi unduhan"/>
                                                @endif
                                            </small>
                                        </span>
                                        @if($position <= $completed)
                                            <small><x-shortlink-text en="Complete" id="Selesai"/></small>
                                        @endif
                                    </li>
                                @endfor
                            </ol>
                        </details>
                    </section>
                    <section @class(['panel', 'shortlink-card', 'shortlink-result', 'is-ready' => $ticketActive, 'is-complete' => $downloadReady]) aria-labelledby="shortlink-result-title">
                        @if($downloadReady)
                            <div class="shortlink-success-heading">
                                <span class="shortlink-success-mark"><x-icon name="check" size="27"/></span>
                                <div>
                                    <h2 id="shortlink-result-title"><x-shortlink-text en="Your download is ready" id="Unduhan siap"/></h2>
                                    <p>{{ $configuration['application_name'] ?? 'Free Access' }}@if(!empty($configuration['application_version'])) · {{ $configuration['application_version'] }}@endif</p>
                                </div>
                            </div>
                            <ul class="shortlink-success-checks">
                                <li><x-icon name="shield" size="15"/><x-shortlink-text en="Checkpoints verified" id="Checkpoint terverifikasi"/></li>
                                @if(!empty($configuration['discord_invite_url']))
                                    <li><x-icon name="message" size="15"/><x-shortlink-text en="Discord verified" id="Discord terverifikasi"/></li>
                                @endif
                            </ul>
                        @else
                            <div class="shortlink-result-heading">
                                <span class="shortlink-package-icon"><x-icon :name="$discordRequired ? 'message' : 'key'" size="19"/></span>
                                <h2 id="shortlink-result-title"><x-shortlink-text en="Download access" id="Akses unduhan"/></h2>
                            </div>
                        @endif
                        @if($discordRequired)
                            <p><x-shortlink-text en="Join the Discord server to continue your verification." id="Gabung ke server Discord untuk melanjutkan verifikasi."/></p>
                            <form method="post" action="{{ route('shortlink.discord.authorize') }}">
                                @csrf
                                <button type="submit" class="btn primary shortlink-action" data-shortlink-ad-action disabled>
                                    <x-icon name="message" size="16"/> <x-shortlink-text en="Verify Discord Membership" id="Verifikasi Keanggotaan Discord"/>
                                </button>
                            </form>
                            @if(in_array($status, ['discord_not_member', 'discord_pending', 'discord_unavailable'], true) || filled($configuration['discord_invite_url'] ?? null))
                                <a class="btn secondary shortlink-action" href="{{ $configuration['discord_invite_url'] }}" target="_blank" rel="noopener noreferrer"><x-shortlink-text en="Join KazuhaDev Discord Server" id="Gabung Server Discord KazuhaDev"/></a>
                            @endif
                        @elseif($ticketActive)
                            <p><x-shortlink-text en="Your free license is ready. Use this license key for the Member Portal and ROS Tools. Download access is unlocked separately after all checkpoints are complete." id="Lisensi gratis Anda siap. Gunakan license key ini untuk Member Portal dan ROS Tools. Akses download dibuka terpisah setelah semua checkpoint selesai."/></p>
                            @if($ticket->licenseKey?->key_value)
                                <div class="shortlink-key"><span class="badge">FREE LICENSE</span><code>{{ $ticket->licenseKey->key_value }}</code></div>
                                <button type="button" class="btn secondary shortlink-action" data-copy="{{ $ticket->licenseKey->key_value }}"><x-icon name="copy" size="16"/> <x-shortlink-text en="Copy license key" id="Salin license key"/></button>
                            @endif
                        @elseif($ticket)
                            <p><x-shortlink-text en="This verification session has expired. Start again to continue." id="Sesi verifikasi ini telah kedaluwarsa. Mulai kembali untuk melanjutkan."/></p>
                        @else
                            <p><x-shortlink-text en="Complete the verification checkpoints to receive your free license and unlock the download." id="Selesaikan checkpoint verifikasi untuk menerima lisensi gratis dan membuka unduhan."/></p>
                        @endif
                        @if($downloadReady)
                            <form method="post" action="{{ route('shortlink.download') }}">
                                @csrf
                                <button type="submit" class="btn primary shortlink-action" data-shortlink-ad-action disabled>
                                    <x-icon name="download" size="18"/>
                                    @if(($configuration['download_button'] ?? 'Download') === 'Download')
                                        <x-shortlink-text en="Download" id="Unduh"/>
                                    @else
                                        {{ $configuration['download_button'] }}
                                    @endif
                                </button>
                            </form>
                            <p><x-shortlink-text en="Opens the file host. The host controls access to its download URL." id="Membuka host file. Akses ke URL unduhan dikelola oleh host."/></p>
                        @else
                            <button type="button" class="btn secondary shortlink-action" disabled><x-icon name="lock" size="16"/> <x-shortlink-text en="Download locked" id="Unduhan terkunci"/></button>
                        @endif
                    </section>
                </div>
                @endif
            @endif
                <section class="panel shortlink-card shortlink-howto" aria-labelledby="shortlink-howto-title">
                    <div class="shortlink-howto-heading">
                        <span class="shortlink-howto-kicker">QUICK GUIDE</span>
                        <h2 id="shortlink-howto-title">How Free Access works</h2>
                        <p>Follow these three simple steps to get your free download.</p>
                    </div>
                    <ol class="shortlink-howto-steps">
                        <li><span class="shortlink-howto-number">01</span><span class="shortlink-howto-icon"><x-icon name="package" size="19"/></span><div><strong>Choose a package</strong><p>Pick the access duration that suits you.</p></div></li>
                        <li><span class="shortlink-howto-number">02</span><span class="shortlink-howto-icon"><x-icon name="shield" size="19"/></span><div><strong>Complete the checkpoints</strong><p>Follow each verification step to issue your free license.</p></div></li>
                        <li><span class="shortlink-howto-number">03</span><span class="shortlink-howto-icon"><x-icon name="download" size="19"/></span><div><strong>Get your download</strong><p>Once verification is complete, continue directly to the download.</p></div></li>
                    </ol>
                    <p class="shortlink-howto-footnote"><x-icon name="info" size="15"/> Your progress is saved in this browser while your session remains valid.</p>
                </section>
        </div>
    </div>
    @if(!empty($discordInviteUrl))
        <section class="panel shortlink-card shortlink-discord-community" aria-labelledby="shortlink-discord-title">
            <div class="shortlink-discord-art" aria-hidden="true">
                <span class="shortlink-discord-glow"></span>
                <span class="shortlink-discord-logo">
                    <svg viewBox="0 0 24 24" role="img" aria-hidden="true"><path fill="currentColor" d="M19.7 5.3A18.7 18.7 0 0 0 15.1 4l-.6 1.2a17.2 17.2 0 0 0-5 0L8.9 4a18.7 18.7 0 0 0-4.6 1.3C1.4 9.5.6 13.6 1 17.7a18.8 18.8 0 0 0 5.7 2.9l1.2-2a12 12 0 0 1-1.9-.9l.5-.4a13.4 13.4 0 0 0 11 0l.5.4a12 12 0 0 1-1.9.9l1.2 2a18.8 18.8 0 0 0 5.7-2.9c.5-4.8-.8-8.8-3.3-12.4ZM8.7 14.8c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Zm6.6 0c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Z"/></svg>
                </span>
            </div>
            <div class="shortlink-discord-copy">
                <span class="shortlink-discord-kicker">STAY CONNECTED</span>
                <h2 id="shortlink-discord-title">Get the latest updates on Discord</h2>
                <p>Join our community for the latest announcements, updates, release news, and support.</p>
                <a class="btn primary shortlink-discord-cta" href="{{ $discordInviteUrl }}" target="_blank" rel="noopener noreferrer">
                    <x-icon name="message" size="17"/> Join our Discord <x-icon name="arrow-up-right" size="16"/>
                </a>
            </div>
        </section>
        <a class="shortlink-discord-float" href="{{ $discordInviteUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Join our Discord community" title="Join our Discord community">
            <span class="shortlink-discord-float-pulse"></span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19.7 5.3A18.7 18.7 0 0 0 15.1 4l-.6 1.2a17.2 17.2 0 0 0-5 0L8.9 4a18.7 18.7 0 0 0-4.6 1.3C1.4 9.5.6 13.6 1 17.7a18.8 18.8 0 0 0 5.7 2.9l1.2-2a12 12 0 0 1-1.9-.9l.5-.4a13.4 13.4 0 0 0 11 0l.5.4a12 12 0 0 1-1.9.9l1.2 2a18.8 18.8 0 0 0 5.7-2.9c.5-4.8-.8-8.8-3.3-12.4ZM8.7 14.8c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Zm6.6 0c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Z"/></svg>
        </a>
    @endif
</x-shortlink-public-layout>