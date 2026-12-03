@props(['license'])
<button class="sidebar-backdrop" type="button" data-sidebar-backdrop aria-label="Tutup navigasi" data-i18n-aria="close_nav" tabindex="-1" hidden></button>
<aside class="sidebar member-sidebar" id="sidebar" aria-label="Navigasi member"><a class="brand" href="{{ route('member.dashboard') }}"><img class="brand-mark kz-brand-image" src="{{ asset('kz-brand.webp') }}" width="38" height="38" alt=""><span class="ms-brand-copy"><strong>KazuhaDev<span class="brand-dot">.</span></strong><small data-i18n="brand_caption">MEMBER WORKSPACE</small></span></a><button type="button" class="icon-btn sidebar-close" data-sidebar-close aria-label="Tutup sidebar"><x-icon name="close" size="17"/></button><div class="workspace"><span class="workspace-avatar"><x-icon name="key" size="17"/></span><div><strong data-i18n="works_license">Lisensi saya</strong><small>{{ $license->key_hint }}</small><span class="ms-workspace-tag">PERSONAL ACCESS</span></div></div><nav aria-label="Menu member"><div class="ms-nav-caption" data-i18n="works_caption">WORKSPACE</div><a href="{{ route('member.dashboard') }}" class="nav-item {{ request()->routeIs('member.dashboard')?'selected':'' }}"><x-icon name="grid" size="18"/><span data-i18n="nav_dashboard">Dashboard saya</span></a><a href="{{ route('discord.account.member') }}" class="nav-item {{ request()->routeIs('discord.account.member*')?'selected':'' }}"><x-icon name="settings" size="18"/><span>Discord</span></a></nav><div class="sidebar-bottom"><div class="ms-sidebar-note"><x-icon name="shield" size="17"/><span data-i18n="footer_status">Member workspace<small data-i18n="side_note_sub">Akses melalui license key</small></span></div><div class="profile"><div class="avatar">{{ strtoupper(substr($license->member_name ?: $license->label,0,1)) }}</div><div><strong>{{ $license->member_name ?: $license->label }}</strong><small data-i18n="footer_meta">Member portal</small></div><form method="post" action="{{ route('member.logout') }}" data-once data-member-logout>@csrf<button class="icon-btn" aria-label="Keluar" data-i18n-aria="logout"><x-icon name="logout" size="17"/></button></form></div></div></aside>
<style>
.member-sidebar{padding:20px 12px 0;font-family:'Manrope','Plus Jakarta Sans','Segoe UI',system-ui,sans-serif}
.member-sidebar .brand{gap:8px}.member-sidebar .brand-mark{width:38px;height:38px;object-fit:cover;border-radius:10px;flex:none}
.member-sidebar .workspace{padding:12px;border-radius:12px;margin:20px 0;background:var(--soft);border:1px solid var(--line)}
.member-sidebar .workspace small{overflow-wrap:anywhere}
.member-sidebar .ms-nav-caption{font-size:10px;letter-spacing:1.2px;color:var(--muted);font-weight:700;margin:18px 9px 8px}
.member-sidebar .nav-item{border-radius:10px;min-height:44px;transition:background .18s,color .18s}
.member-sidebar .nav-item.selected{background:var(--mint-bg);color:var(--mint);border-color:var(--mint)}
.member-sidebar .sidebar-bottom .profile{padding:10px 6px;gap:9px}
:root[data-theme="light"] .member-sidebar{background:var(--panel);color:var(--text);border-color:var(--line)}
:root[data-theme="light"] .member-sidebar .brand,:root[data-theme="light"] .member-sidebar .profile strong{color:var(--text)}
:root[data-theme="light"] .member-sidebar .nav-item{color:var(--muted)}
:root[data-theme="light"] .member-sidebar .nav-item.selected{color:var(--accent)}
@media(prefers-reduced-motion:reduce){.member-sidebar .nav-item{transition:none}}

.member-sidebar{background:var(--panel);border-right:1px solid var(--line);color:var(--text);padding:20px 14px 12px}
.member-sidebar .brand{padding:5px 2px;min-width:0;color:var(--text);gap:10px}
.member-sidebar .brand-mark{width:42px;height:42px;box-shadow:0 4px 16px rgba(0,0,0,.25)}
.ms-brand-copy{display:grid;gap:4px;min-width:0}
.ms-brand-copy strong{font-size:18px;letter-spacing:-.045em;line-height:1.2;color:var(--text)}
.ms-brand-copy small{font-size:8px;letter-spacing:1.3px;color:var(--muted);font-weight:650}
.member-sidebar .workspace{position:relative;margin:20px 0 8px;padding:13px 10px;background:var(--soft);border-color:var(--line);gap:10px}
.ms-workspace-tag{display:block;font-size:8px;letter-spacing:.8px;color:var(--accent);margin-top:7px;font-weight:650}
.member-sidebar .nav-item{margin:3px 0;gap:10px;padding:10px 11px;color:var(--muted)}
.member-sidebar .nav-item.selected{background:var(--accent-bg);border-color:color-mix(in srgb,var(--accent) 40%,var(--line));box-shadow:inset 2px 0 0 var(--accent);color:var(--accent)}
.member-sidebar .nav-item:hover{background:var(--soft);color:var(--text)}
.member-sidebar .ms-nav-caption{margin:23px 8px 8px;color:var(--muted)}
.member-sidebar .sidebar-bottom .profile{background:var(--soft);border:1px solid var(--line);border-radius:12px;padding:11px 8px;margin-bottom:4px;color:var(--text)}
.member-sidebar .profile small{color:var(--muted)}
.ms-sidebar-note{display:flex;gap:9px;align-items:center;padding:12px 5px;color:var(--accent);font-size:11px}
.ms-sidebar-note small{display:block;color:var(--muted);font-size:10px;margin-top:3px}
.member-sidebar .nav-item:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
</style>