<x-shortlink-admin title="Overview" description="Monitor verification, key issuance, and download traffic." description-id="Pantau verifikasi, penerbitan key, dan trafik unduhan.">
    <form action="{{ route('shortlink.overview') }}" method="get" class="panel shortlink-card shortlink-filters" data-shortlink-period>
        <label><x-shortlink-text en="Period" id="Periode"/>
            <select name="period">
                @foreach(['today' => ['Today','Hari ini'], 'yesterday' => ['Yesterday','Kemarin'], 'week' => ['Last 7 days','7 hari terakhir'], 'month' => ['Last 30 days','30 hari terakhir'], 'all' => ['All time','Semua waktu'], 'custom' => ['Custom range','Rentang khusus']] as $value => [$en, $id])
                    <option value="{{ $value }}" data-shortlink-en="{{ $en }}" data-shortlink-id="{{ $id }}" @selected($period === $value)>{{ $en }}</option>
                @endforeach
            </select>
        </label>
        <label data-shortlink-date><x-shortlink-text en="From" id="Mulai"/> <input type="date" name="from" value="{{ request('from') }}"></label>
        <label data-shortlink-date><x-shortlink-text en="To" id="Sampai"/> <input type="date" name="to" value="{{ request('to') }}"></label>
        <button type="submit" class="btn secondary"><x-shortlink-text en="Apply" id="Terapkan"/></button>
    </form>
    @php
        $metricLabels = [
            'Total Clicks' => 'Total klik',
            'Unique Sessions' => 'Sesi unik',
            'Completed Checkpoints' => 'Checkpoint selesai',
            'Generated Download Keys' => 'Key unduhan terbit',
            'Active Keys' => 'Key aktif',
            'Expired Keys' => 'Key kedaluwarsa',
            'Download Clicks' => 'Klik unduhan',
            'Conversion Rate' => 'Rasio konversi',
        ];
        $eventLabels = [
            'verification_started' => 'Verifikasi dimulai',
            'checkpoint_completed' => 'Checkpoint selesai',
            'ticket_issued' => 'Key unduhan terbit',
            'download_clicked' => 'Unduhan diklik',
            'provider_unavailable' => 'Provider tidak tersedia',
            'provider_unauthorized' => 'Autentikasi provider ditolak',
            'verification_failed' => 'Verifikasi gagal',
            'session_expired' => 'Sesi kedaluwarsa',
            'ticket_revoked' => 'Key dicabut',
            'ticket_expiry_updated' => 'Masa berlaku key diperbarui',
        ];
    @endphp
    <div class="stats-grid shortlink-metrics">
        @foreach($metrics as $label => $value)
            <article class="stat-card">
                <div class="stat-top"><x-shortlink-text :en="$label" :id="$metricLabels[$label]"/><span class="stat-icon"><x-icon name="{{ str_contains($label, 'Key') ? 'key' : 'link' }}" size="16"/></span></div>
                <strong class="stat-number">{{ is_numeric($value) ? number_format($value) : $value }}</strong>
            </article>
        @endforeach
    </div>
    <div class="shortlink-admin-grid">
        <section class="panel shortlink-card">
            <h2><x-shortlink-text en="Traffic and key issuance" id="Trafik dan penerbitan key"/></h2>
            <p><x-shortlink-text en="Daily Work.ink redirects and generated keys, up to 31 days." id="Redirect Work.ink dan key terbit per hari, hingga 31 hari."/></p>
            @php($counts = collect($trend)->flatMap(fn ($day) => $day->values())->max() ?: 1)
            @if($trend && collect($trend)->contains(fn ($day) => $day->isNotEmpty()))
                <div class="shortlink-chart" data-no-ui-icon role="group" aria-label="Daily Work.ink redirects and generated keys">
                    @foreach($trend as $date => $day)
                        @php($redirects = $day->get('verification_started', 0))
                        @php($issued = $day->get('ticket_issued', 0))
                        <div class="shortlink-chart-day">
                            <button type="button" class="shortlink-chart-point" aria-label="{{ $date }} · {{ $redirects }} redirects · {{ $issued }} keys">
                                <i style="--point:{{ $redirects / $counts * 100 }}%"></i><i style="--point:{{ $issued / $counts * 100 }}%"></i>
                            </button>
                            <span class="shortlink-chart-tooltip">{{ $date }} · {{ $redirects }} ↗ · {{ $issued }} <x-icon name="key" size="13"/></span>
                        </div>
                    @endforeach
                </div>
                <div class="shortlink-chart-legend"><span><x-shortlink-text en="Redirects" id="Redirect"/></span><span><x-shortlink-text en="Keys issued" id="Key terbit"/></span></div>
            @else
                <div class="empty-inline"><x-shortlink-text en="No activity in this period." id="Tidak ada aktivitas pada periode ini."/></div>
            @endif
        </section>
        <section class="panel shortlink-card">
            <h2><x-shortlink-text en="Verification funnel" id="Funnel verifikasi"/></h2>
            <p><x-shortlink-text en="Unique sessions that started verification in this period." id="Sesi unik yang memulai verifikasi pada periode ini."/></p>
            @foreach([['Started','Dimulai',$started],['Verified a checkpoint','Checkpoint terverifikasi',$verified],['Received a key','Menerima key',$converted]] as [$en,$id,$amount])
                <div class="shortlink-funnel">
                    <div class="shortlink-card-title"><x-shortlink-text :en="$en" :id="$id"/><strong>{{ number_format($amount) }}</strong></div>
                    <progress class="shortlink-progress" aria-label="{{ $en }}" max="{{ max($started, 1) }}" value="{{ $amount }}"></progress>
                </div>
            @endforeach
        </section>
        <section class="panel shortlink-card">
            <h2><x-shortlink-text en="Recent activity" id="Aktivitas terbaru"/></h2>
            @forelse($recent as $event)
                <div class="shortlink-event"><x-shortlink-text :en="(string) str($event->event)->headline()" :id="$eventLabels[$event->event] ?? $event->event"/><time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->timezone('Asia/Jakarta')->format('d M, H:i') }} WIB</time></div>
            @empty
                <div class="empty-inline"><x-shortlink-text en="No activity yet." id="Belum ada aktivitas."/></div>
            @endforelse
        </section>
        <section class="panel shortlink-card">
            <div class="shortlink-card-title"><h2>Work.ink</h2><span class="badge"><x-shortlink-text :en="$settings?->enabled ? 'Enabled' : 'Disabled'" :id="$settings?->enabled ? 'Aktif' : 'Nonaktif'"/></span></div>
            <p>{{ $settings?->provider_link_id ? 'Link ID '.$settings->provider_link_id : 'Link ID —' }}</p>
            <p>{{ $settings?->ticket_checkpoints ?? 1 }} + {{ $settings?->download_checkpoints ?? 0 }} <x-shortlink-text en="checkpoints" id="checkpoint"/></p>
            <h3><x-shortlink-text en="Recent verification errors" id="Kegagalan verifikasi terbaru"/></h3>
            @forelse($errors as $event)
                <div class="shortlink-event"><x-shortlink-text :en="(string) str($event->event)->headline()" :id="$eventLabels[$event->event] ?? $event->event"/><time>{{ $event->created_at->timezone('Asia/Jakarta')->format('d M, H:i') }} WIB</time></div>
            @empty
                <p><x-shortlink-text en="No verification errors in this period." id="Tidak ada kegagalan verifikasi pada periode ini."/></p>
            @endforelse
        </section>
    </div>
</x-shortlink-admin>
