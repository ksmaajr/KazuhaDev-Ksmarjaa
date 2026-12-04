import './i18n';
import './shortlink';
import {loadView,getViewUrl} from './navigation';
import './sidebar';
import './ui-icons';
import './currency';
import './controls';
import './details';
import './dll-versions';
import { notify as toast, confirmAction } from './feedback';
import './live';
import './promo';
const $=selector=>document.querySelector(selector);
const approvedForms=new WeakSet(),pendingForms=new WeakSet();
document.addEventListener('click',async event=>{
 const target=event.target.closest('button,a');if(!target)return;
 if(target.matches('[data-copy]')){
  const value=target.dataset.copy;let copied=false;
  try{await navigator.clipboard.writeText(value);copied=true;}catch{
   const input=document.createElement('textarea');input.value=value;input.style.cssText='position:fixed;opacity:0';document.body.append(input);input.select();
   try{copied=document.execCommand('copy');}catch{}input.remove();
  }
  if(copied)toast('Berhasil disalin ke clipboard.');else await confirmAction({title:'Salin teks secara manual',message:'Tekan Ctrl+C atau tahan teks lalu pilih Salin.',action:'Selesai',tone:'info',icon:'copy',copyValue:value});
 }
 if(target.matches('[data-open-dialog]'))document.getElementById(target.dataset.openDialog)?.showModal();
 if(target.matches('[data-close-dialog]'))target.closest('dialog')?.close();
 if(target.matches('[data-chart-toggle]')){const chart=target.closest('.finance-chart'),on=target.getAttribute('aria-pressed')!=='true';target.setAttribute('aria-pressed',String(on));chart.querySelectorAll('[data-chart-series="'+target.dataset.chartToggle+'"]').forEach(node=>node.style.display=on?'':'none');}
 if(target.matches('.btn')&&!target.disabled&&!matchMedia('(prefers-reduced-motion: reduce)').matches){const box=target.getBoundingClientRect(),size=Math.max(box.width,box.height),ripple=document.createElement('span');ripple.className='ripple';ripple.style.width=ripple.style.height=size+'px';ripple.style.left=(event.clientX-box.left-size/2)+'px';ripple.style.top=(event.clientY-box.top-size/2)+'px';target.append(ripple);setTimeout(()=>ripple.remove(),600);}
});
document.addEventListener('click',event=>{
 const dialog=event.target;
 if(!dialog.matches('dialog:not(#universal-confirm)'))return;
 const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();
});
document.addEventListener('submit',async event=>{
 const form=event.target;if(!form.matches('form[data-confirm]'))return;
 if(approvedForms.has(form))return;event.preventDefault();if(pendingForms.has(form)||form.dataset.submitting)return;
 pendingForms.add(form);const submitter=event.submitter;
 const accepted=await confirmAction({title:form.dataset.confirmTitle||'Lanjutkan tindakan ini?',message:form.dataset.confirm,action:form.dataset.confirmAction||'Ya, lanjutkan',tone:form.dataset.confirmTone||'warning',icon:form.dataset.confirmIcon||'warning',hint:form.dataset.confirmHint||'Periksa kembali sebelum melanjutkan.'});
 pendingForms.delete(form);if(!accepted||!form.isConnected)return;approvedForms.add(form);
 try{form.dataset.ajaxConfirmed='true';form.requestSubmit(submitter?.isConnected?submitter:undefined);}finally{approvedForms.delete(form);delete form.dataset.ajaxConfirmed;}
});
document.addEventListener('submit',event=>{
 const form=event.target;if(event.defaultPrevented||!form.matches('form[data-confirm]'))return;
 if(form.dataset.submitting){event.preventDefault();return;}form.dataset.submitting='true';
 setTimeout(()=>{if(event.submitter){event.submitter.disabled=true;event.submitter.classList.add('is-submitting');event.submitter.setAttribute('aria-busy','true');}},0);
});
window.addEventListener('pageshow',()=>{document.querySelectorAll('form[data-submitting]').forEach(form=>{delete form.dataset.submitting;form.querySelectorAll('.is-submitting').forEach(b=>{b.disabled=false;b.classList.remove('is-submitting');b.removeAttribute('aria-busy');});});});
document.addEventListener('change',event=>{
 const input=event.target;if(!input.matches('[data-image-preview]'))return;const file=input.files?.[0],box=input.closest('.artwork-upload');if(!file)return;
 if(!['image/jpeg','image/png','image/webp'].includes(file.type)){toast('Gunakan gambar JPG, PNG atau WebP.',{type:'error'});input.value='';return;}
 let preview=box.querySelector('.artwork-preview');if(!preview){preview=document.createElement('img');preview.className='artwork-preview';preview.alt='Preview gambar baru';input.before(preview);}
 if(preview.dataset.objectUrl)URL.revokeObjectURL(preview.dataset.objectUrl);const url=URL.createObjectURL(file);preview.src=url;preview.dataset.objectUrl=url;
});
if($('#reopen-create'))$('#create-key')?.showModal();
$('#password-toggle')?.addEventListener('click', () => {
    const input = $('#password'); const showing = input.type === 'password';
    input.type = showing ? 'text' : 'password';
    $('#password-toggle').setAttribute('aria-label', showing ? 'Sembunyikan password' : 'Tampilkan password');
});
const clock = $('#server-clock');
let serverStart = clock ? Date.parse(clock.dataset.time) : Date.now();
let localStart = Date.now();
function updateTimers() {
    const now = serverStart + Date.now() - localStart;
    if (clock) clock.textContent = new Intl.DateTimeFormat('id-ID', {timeZone:'Asia/Jakarta',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false}).format(now).replaceAll('.', ':');
    document.querySelectorAll('[data-member-expires]').forEach(el => {
        let total = Math.max(0, Math.floor((Date.parse(el.dataset.memberExpires) - now) / 1000));
        const parts = [Math.floor(total/86400), Math.floor(total%86400/3600), Math.floor(total%3600/60), total%60];
        el.querySelectorAll('[data-countdown-part]').forEach((node,i) => {node.textContent = String(parts[i]).padStart(2,'0');});
    });
    document.querySelectorAll('[data-expires]').forEach(el => {
        let seconds = Math.max(0, Math.floor((Date.parse(el.dataset.expires) - now)/1000));
        if (seconds <= 0) { el.textContent = 'Masa berlaku habis'; return; }
        const days = Math.floor(seconds / 86400); seconds %= 86400;
        const hours = Math.floor(seconds / 3600); seconds %= 3600;
        const minutes = Math.floor(seconds / 60); seconds %= 60;
        el.textContent = days + ' hari ' + hours + 'j ' + minutes + 'm ' + seconds + 'd';
    });
}
updateTimers(); setInterval(updateTimers, 1000);
document.addEventListener('submit', async (event) => {
    if(!event.target.matches('#api-tester'))return;
    event.preventDefault();
    const form = event.target, button = $('#send-request'), response = $('#api-response'), status = $('#response-status');
    const method = $('#test-method').value, key = $('#test-key').value.trim(), hwid = $('#test-hwid').value.trim();
    if(button.dataset.pending)return;button.dataset.pending='true';
    if(method==='POST'&&!await confirmAction({title:'Kirim aktivasi perangkat?',message:'Request ini dapat mengikat HWID dan memulai durasi key pada aktivasi pertama. Gunakan key uji untuk playground.',action:'Kirim request',icon:'code',tone:'warning',hint:'Pastikan key, HWID dan game sesuai.'})){delete button.dataset.pending;return;}
    button.disabled = true; status.textContent = 'Mengirim…';
    const controller = new AbortController(); const timeout = setTimeout(() => controller.abort(), 10000);
    try {
        const options = { method, headers: {Accept: 'application/json'}, signal: controller.signal, cache: 'no-store' };
        if (method === 'POST') { options.headers['Content-Type'] = 'application/json'; options.body = JSON.stringify({key,hwid,game_code: $('#test-game').value}); }
        else { options.headers.Authorization = 'Bearer ' + key; options.headers['X-HWID'] = hwid; options.headers['X-Game'] = $('#test-game').value; }
        const result = await fetch(method === 'POST' ? form.dataset.postUrl : form.dataset.getUrl, options);
        const json = await result.json();
        status.textContent = 'HTTP ' + result.status;
        response.textContent = JSON.stringify(json, null, 2);
        toast(json.message||'Respons diterima.',{type:result.ok&&json.success?'success':'error',title:'API · HTTP '+result.status});
    } catch(error) {
        status.textContent = 'Request gagal';
        toast(error.name==='AbortError'?'Server tidak merespons dalam 10 detik.':'Tidak dapat menghubungi server API.',{type:'error',title:'Request gagal'});
        response.textContent = JSON.stringify({success: false, message: error.name === 'AbortError' ? 'Request timeout (10 detik). Tolak akses.' : 'Tidak dapat menghubungi API. Tolak akses.'}, null, 2);
    } finally { clearTimeout(timeout); button.disabled = false; delete button.dataset.pending; }
});

const memberPortal = document.querySelector('[data-member-status-url]');
if (memberPortal) {
    const formatDate = value => value ? new Intl.DateTimeFormat('id-ID',{timeZone:'Asia/Jakarta',dateStyle:'medium',timeStyle:'medium'}).format(new Date(value)) + ' WIB' : KZI18N.tr('fact_activated_empty',KZI18N.current());
    let syncing = false;
    const syncEl = $('#member-sync-status');
    const cdEl = $('.member-countdown');
    const setSync = state => {
      if (!syncEl) return;
      if (state === 'loading') { syncEl.hidden = false; syncEl.textContent = KZI18N.tr('live_loading',KZI18N.current()); syncEl.classList.remove('is-error'); cdEl && cdEl.classList.add('is-skeleton'); }
      else if (state === 'ok') { syncEl.hidden = true; cdEl && cdEl.classList.remove('is-skeleton'); }
      else { syncEl.hidden = false; syncEl.textContent = KZI18N.tr('live_error',KZI18N.current()); syncEl.classList.add('is-error'); cdEl && cdEl.classList.remove('is-skeleton'); }
    };
    const syncMember = async () => {
        if (syncing || document.hidden) return;
        syncing = true;
        const controller = new AbortController();
        const timeout = setTimeout(()=>controller.abort(),10000);
        try {
            setSync('loading');
            const response = await fetch(memberPortal.dataset.memberStatusUrl,{headers:{Accept:'application/json'},cache:'no-store',signal:controller.signal});
            if(response.status===401 || response.redirected){location.assign(memberPortal.dataset.memberLoginUrl);return;}
            if(!response.ok) return;
            const json=await response.json(); if(json.success!==true) return;
            const data=json.data;
            serverStart=Date.parse(data.server_time);localStart=Date.now();
            const timer=$('.member-countdown');
            if(data.expires_at){timer.dataset.memberExpires=data.expires_at;}
            else {delete timer.dataset.memberExpires;timer.querySelectorAll('[data-countdown-part]').forEach((el,i)=>{el.textContent=String([Math.floor(data.duration_seconds/86400),Math.floor(data.duration_seconds%86400/3600),Math.floor(data.duration_seconds%3600/60),data.duration_seconds%60][i]).padStart(2,'0');});}
            $('#member-hwid').textContent=data.hwid || KZI18N.tr('hwid_empty',KZI18N.current());
            const copy=$('#member-hwid-copy'); if(copy){copy.hidden=!data.hwid;copy.dataset.copy=data.hwid || '';}
            $('#member-reset-count').textContent=data.reset_count+' '+KZI18N.tr('count_unit',KZI18N.current());
            $('#member-activated').textContent=data.activated_at?formatDate(data.activated_at):KZI18N.tr('fact_activated_empty',KZI18N.current());
            $('#member-last-seen').textContent=data.last_seen_at?formatDate(data.last_seen_at):KZI18N.tr('fact_last_seen_empty',KZI18N.current());
            $('#member-expiry-label').textContent=data.expires_at?'Expired: '+formatDate(data.expires_at):KZI18N.tr('unit_day_24',KZI18N.current());
            $('#member-status').className='badge '+data.status;
            $('#member-status').textContent=(function(k){return k?(KZI18N.tr(k,KZI18N.current())||k):k})({active:'badge_active',unbound:'badge_unbound',expired:'badge_expired'}[data.status] || data.status);
            $('#member-reset-button').disabled=data.status!=='active';
            $('#member-timing-status').textContent=!data.activated_at?KZI18N.tr('unit_not_active',KZI18N.current()):(data.status==='expired'?KZI18N.tr('unit_expired',KZI18N.current()):KZI18N.tr('unit_running',KZI18N.current()));
            updateTimers();
            setSync('ok');
        } catch { setSync('error'); } finally {clearTimeout(timeout);syncing=false;}
    };
    syncMember();
    setInterval(syncMember,10000);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden) syncMember();});
}

function applyTheme(theme) {
    const selected = theme === 'light' ? 'light' : 'dark';
    document.documentElement.dataset.theme = selected;
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
        const destination = selected === 'dark' ? 'light' : 'dark';
        button.setAttribute('aria-label','Gunakan ' + destination + ' mode');
        button.setAttribute('title','Gunakan ' + destination + ' mode');
        button.setAttribute('aria-pressed',String(selected === 'light'));
        const label=button.querySelector('[data-theme-label]');
        if(label) label.textContent=destination==='light'?'Light mode':'Dark mode';
    });
}
applyTheme(document.documentElement.dataset.theme || 'dark');
document.querySelectorAll('[data-theme-toggle]').forEach(button => button.addEventListener('click',() => {
    const next=document.documentElement.dataset.theme==='dark'?'light':'dark';
    try {localStorage.setItem('kazuhadev-theme',next);} catch {}
    applyTheme(next);
    document.documentElement.classList.remove('theme-flash');
    void document.documentElement.offsetWidth;
    document.documentElement.classList.add('theme-flash');
    setTimeout(()=>document.documentElement.classList.remove('theme-flash'),500);
}));
window.addEventListener('storage',event=>{if(event.key==='kazuhadev-theme') applyTheme(event.newValue || 'dark');});

// Prevent repeated checkout submission while the server owns the request.
document.addEventListener('submit',event=>{const form=event.target;if(!form.matches('form[data-once]')||event.defaultPrevented)return;if(form.dataset.pending){event.preventDefault();return;}form.dataset.pending='true';const button=event.submitter;if(button)setTimeout(()=>{button.disabled=true;button.setAttribute('aria-busy','true');button.classList.add('is-submitting');},0);});
window.addEventListener('pageshow',()=>document.querySelectorAll('form[data-once]').forEach(form=>{delete form.dataset.pending;form.querySelectorAll('.is-submitting').forEach(button=>{button.disabled=false;button.removeAttribute('aria-busy');button.classList.remove('is-submitting');});}));
let paymentChecking=false;
async function checkPayment(){const watch=document.querySelector('[data-payment-watch]');if(!watch||watch.dataset.orderStatus!=='pending'||paymentChecking||document.hidden)return;paymentChecking=true;const label=watch.querySelector('[data-payment-poll-label]');try{const response=await fetch(watch.dataset.paymentWatch,{headers:{Accept:'application/json'},cache:'no-store',signal:AbortSignal.timeout(8000)});if(!response.ok)throw Error();const data=await response.json();if(!watch.isConnected)return;if(data.status!==watch.dataset.orderStatus||data.gateway_status!==(watch.dataset.gatewayStatus||null)){await loadView(getViewUrl(),{historyMode:'none'});return;}if(label)label.textContent='Status diperiksa · '+new Intl.DateTimeFormat('id-ID',{timeZone:'Asia/Jakarta',hour:'2-digit',minute:'2-digit',second:'2-digit'}).format(new Date());}catch{if(label)label.textContent='Koneksi terputus · pesanan tersimpan, jangan bayar ulang';}finally{paymentChecking=false;}}
document.addEventListener('click',event=>{if(event.target.closest('[data-payment-refresh]'))checkPayment();});setInterval(checkPayment,10000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)checkPayment();});

// Admin sign-in enhancements; native form submission remains the fallback.
const adminSignIn = document.querySelector('[data-kz-auth-form]');
if (adminSignIn) {
    const password = adminSignIn.querySelector('#password');
    const reveal = adminSignIn.querySelector('#password-toggle');
    const caps = adminSignIn.querySelector('[data-kz-caps]');
    const submit = adminSignIn.querySelector('button[type="submit"]');
    const label = adminSignIn.querySelector('[data-kz-submit-label]');
    const status = adminSignIn.querySelector('[data-kz-auth-status]');
    const updateCaps = event => { caps.hidden = !event.getModifierState('CapsLock'); };
    password.addEventListener('keydown', updateCaps);
    password.addEventListener('keyup', updateCaps);
    password.addEventListener('blur', () => { caps.hidden = true; });
    // The shared password toggle already handles visibility.
    reveal.addEventListener('click', () => {
        reveal.setAttribute('aria-pressed', String(password.type === 'text'));
    });
    let submitting = false;
    adminSignIn.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        if (submitting) { event.preventDefault(); return; }
        submitting = true;
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        label.textContent = 'Memproses akses…';
        status.textContent = 'Sedang masuk ke workspace.';
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        submit.disabled = false;
        submit.removeAttribute('aria-busy');
        label.textContent = 'Masuk ke dashboard';
        status.textContent = '';
    });
}

// Delegated overview chart controls also work after live navigation.
document.addEventListener('click', event => {
    const toggle = event.target.closest('[data-ov-series-toggle]');
    if (!toggle) return;
    const panel = toggle.closest('.chart-panel');
    if (!panel) return;
    const show = toggle.getAttribute('aria-pressed') !== 'true';
    toggle.setAttribute('aria-pressed', String(show));
    panel.querySelectorAll('[data-ov-series]').forEach(node => {
        if (node.dataset.ovSeries === toggle.dataset.ovSeriesToggle) {
            node.toggleAttribute('hidden', !show);
        }
    });
});

// Package presets are authoritative on the server; the form previews the same values.
function syncLicensePreview(form) {
    const hours = form.querySelector('[name="hours"]');
    const minutes = form.querySelector('[name="minutes"]');
    const count = form.querySelectorAll('[name="game_ids[]"]:checked').length;
    form.querySelector('[data-lk-summary-duration]').textContent = Number(hours.value || 0) + ' jam ' + Number(minutes.value || 0) + ' menit';
    form.querySelector('[data-lk-summary-games]').textContent = count + ' game';
}
function applyLicensePackage(form) {
    const select = form.querySelector('[data-license-product]');
    const option = select.selectedOptions[0];
    const fields = form.querySelector('[data-lk-package-fields]');
    const chosen = Boolean(select.value);
    const hours = form.querySelector('[name="hours"]');
    const minutes = form.querySelector('[name="minutes"]');
    if (chosen) {
        const seconds = Number(option.dataset.duration);
        const ids = (option.dataset.games || '').split(',');
        hours.value = Math.floor(seconds / 3600);
        minutes.value = Math.floor(seconds % 3600 / 60);
        form.querySelectorAll('[name="game_ids[]"]').forEach(input => { input.checked = ids.includes(input.value); });
        hours.dispatchEvent(new Event('input', {bubbles: true}));
    }
    fields.classList.toggle('is-package', chosen);
    fields.querySelectorAll('input,button').forEach(input => { input.disabled = chosen; });
    form.querySelector('[data-lk-package-hint]').textContent = chosen ? 'Durasi dan akses game mengikuti paket. Harga katalog dicatat sebagai pemasukan manual, tanpa invoice.' : 'Atur durasi dan akses game secara manual. Tidak mencatat pemasukan.';
    const finance = form.querySelector('[data-lk-finance-label]');
    if (finance) finance.textContent = chosen && Number(option.dataset.price)>0 ? 'Pemasukan manual: Rp '+Number(option.dataset.price).toLocaleString('id-ID') : 'Penerbitan manual · tanpa pemasukan';
    syncLicensePreview(form);
}
function initializeLicenseCreation() {
    document.querySelectorAll('[data-lk-create]').forEach(applyLicensePackage);
}
document.addEventListener('change', event => {
    const form = event.target.closest('[data-lk-create]');
    if (!form) return;
    if (event.target.matches('[data-license-product]')) applyLicensePackage(form);
    else syncLicensePreview(form);
});
document.addEventListener('input', event => {
    const form = event.target.closest('[data-lk-create]');
    if (form) syncLicensePreview(form);
});
document.addEventListener('click', event => {
    const preset = event.target.closest('[data-duration-hours]');
    const form = preset?.closest('[data-lk-create]');
    if (form) syncLicensePreview(form);
});
document.addEventListener('live:updated', initializeLicenseCreation);
initializeLicenseCreation();

// Package cards keep the native select as the single submitted value.
const initializedPackageBrowsers = new WeakSet();
function refreshPackageArrows(browser) {
    const track = browser.querySelector('[data-lk-track]');
    const prev = browser.querySelector('[data-lk-scroll="-1"]');
    const next = browser.querySelector('[data-lk-scroll="1"]');
    prev.disabled = track.scrollLeft <= 2;
    next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
}
function syncPackageCards(browser) {
    const select = browser.querySelector('[data-license-product]');
    browser.querySelectorAll('[data-lk-option]').forEach(card => card.setAttribute('aria-pressed', String(card.dataset.lkOption === select.value)));
    browser.querySelector('[data-lk-current]').textContent = select.selectedOptions[0]?.textContent.trim() || 'Custom / tanpa paket';
}
function initializePackageBrowsers() {
    document.querySelectorAll('[data-lk-browser]').forEach(browser => {
        if (initializedPackageBrowsers.has(browser)) return;
        initializedPackageBrowsers.add(browser);
        const select = browser.querySelector('[data-license-product]');
        const track = browser.querySelector('[data-lk-track]');
        const details = browser.querySelector('[data-lk-package-details]');
        browser.classList.add('is-enhanced');
        select.addEventListener('change', () => syncPackageCards(browser));
        track.addEventListener('scroll', () => refreshPackageArrows(browser), {passive:true});
        details.addEventListener('toggle', () => {
            if (details.open) requestAnimationFrame(() => {
                const card = track.querySelector('[aria-pressed="true"]');
                if (card) track.scrollLeft = card.offsetLeft - track.offsetLeft;
                refreshPackageArrows(browser);
            });
        });
        browser.addEventListener('click', event => {
            const card = event.target.closest('[data-lk-option]');
            const arrow = event.target.closest('[data-lk-scroll]');
            if (card) {
                select.value = card.dataset.lkOption;
                select.dispatchEvent(new Event('change', {bubbles:true}));
            }
            if (arrow) {
                const width = track.querySelector('[data-lk-option]')?.offsetWidth || 170;
                track.scrollBy({left:Number(arrow.dataset.lkScroll)*(width+10),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
            }
        });
        syncPackageCards(browser);
    });
}
window.addEventListener('resize', () => document.querySelectorAll('[data-lk-browser]').forEach(refreshPackageArrows));
document.addEventListener('live:updated', initializePackageBrowsers);
initializePackageBrowsers();

// Product editor summary reuses native and formatted currency inputs.
// Discount/final are a client-side *preview* only; the server is authoritative.
function refreshProductPreview(form) {
    const read = name => form.querySelector('[name="'+name+'"]')?.value || '';
    form.querySelector('[data-pk-name]').textContent = read('name').trim() || 'Paket baru';
    const price = Number(read('price')) || 0;
    const pct = Number(read('discount_percent')) || 0;
    const active = pct > 0 && pct < 100;
    const finalIdr = active ? Math.round(price * (100 - pct) / 100) : price;
    form.querySelector('[data-pk-price]').textContent = price ? 'Rp '+price.toLocaleString('id-ID') : '—';
    form.querySelector('[data-pk-discount]').textContent = active ? '- '+pct+'% (Rp '+Math.round(price*pct/100).toLocaleString('id-ID')+')' : 'Tidak ada';
    form.querySelector('[data-pk-final]').textContent = price ? 'Rp '+finalIdr.toLocaleString('id-ID') : '—';
    const usd = Number(read('price_usd')) || 0;
    form.querySelector('[data-pk-usd]').textContent = usd ? '$'+(usd/100).toFixed(2) : 'Tidak tersedia';
    const hours = Number(read('hours') || 0), minutes = Number(read('minutes') || 0);
    form.querySelector('[data-pk-duration]').textContent = hours+' jam '+minutes+' menit';
    form.querySelector('[data-pk-games]').textContent = form.querySelectorAll('[name="game_ids[]"]:checked').length+' game';
}
for (const eventName of ['input','change','click']) {
    document.addEventListener(eventName, event => {
        const form = event.target.closest('[data-pk-editor]');
        if (form) refreshProductPreview(form);
        if (eventName === 'click') {
            const opener = event.target.closest('[data-open-dialog]');
            const editor = opener && document.getElementById(opener.dataset.openDialog)?.querySelector('[data-pk-editor]');
            if (editor) refreshProductPreview(editor);
        }
    });
}

function updateFinancePreview(form){
 const get=name=>form.querySelector('[name="'+name+'"]')?.value||'';
 const amount=Number(get('amount'))||0,fee=Number(get('fee'))||0;
 const net=get('direction')==='expense'?-amount:amount-fee;
 form.querySelector('[data-fin-net]').textContent=(net<0?'−':'')+'Rp '+Math.abs(net).toLocaleString('id-ID');
}
for(const eventName of ['input','change','click']){
 document.addEventListener(eventName,event=>{
 const form=event.target.closest('[data-fin-editor]');
 if(form)updateFinancePreview(form);
 if(eventName==='click'&&event.target.closest('[data-open-dialog="record-transaction"]')){
 const editor=document.querySelector('[data-fin-editor]');if(editor)updateFinancePreview(editor);
 }
 });
}


// Renewal carousel: filters only the presentation, never the submitted price or duration.
function refreshRenewalCards(dialog) {
    const track = dialog.querySelector('[data-renew-track]');
    if (!track) return;
    const search = (dialog.querySelector('[data-renew-search]')?.value || '').trim().toLocaleLowerCase('id-ID');
    const filter = dialog.querySelector('[data-renew-filter]')?.value || 'all';
    const cards = [...track.querySelectorAll('[data-renew-card]')];
    let count = 0;
    for (const card of cards) {
        const seconds = Number(card.dataset.duration);
        const matchesDuration = filter === 'all' || (filter === 'short' && seconds <= 86400) || (filter === 'medium' && seconds > 86400 && seconds <= 604800) || (filter === 'long' && seconds > 604800);
        const matchesSearch = card.textContent.toLocaleLowerCase('id-ID').includes(search);
        const visible = matchesDuration && matchesSearch;
        const radio = card.querySelector('input[type="radio"]');
        if (!visible) radio.checked = false;
        radio.disabled = !visible;
        card.hidden = !visible;
        if (visible) count++;
    }
    const counter = dialog.querySelector('[data-renew-count]');
    if (counter) counter.textContent = count + ' dari ' + cards.length + ' paket';
    const empty = dialog.querySelector('[data-renew-no-results]');
    if (empty) empty.hidden = count !== 0 || cards.length === 0;
    track.scrollLeft = 0;
    updateRenewalControls(dialog);
}
function updateRenewalControls(dialog) {
    const track = dialog.querySelector('[data-renew-track]');
    if (!track) return;
    const prev = dialog.querySelector('[data-renew-scroll="-1"]');
    const next = dialog.querySelector('[data-renew-scroll="1"]');
    if (prev) prev.disabled = track.scrollLeft <= 2;
    if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
    const submit = dialog.querySelector('.ms-renew-submit');
    if (submit && !submit.dataset.submitting) submit.disabled = !dialog.querySelector('[data-renew-card] input:checked:not(:disabled)');
}
document.addEventListener('input', event => {
    if (event.target.matches('[data-renew-search]')) refreshRenewalCards(event.target.closest('dialog'));
});
document.addEventListener('change', event => {
    const dialog = event.target.closest('#member-renew-dialog');
    if (!dialog) return;
    if (event.target.matches('[data-renew-filter]')) refreshRenewalCards(dialog);
    else if (event.target.matches('input[name="product_id"]')) updateRenewalControls(dialog);
});
document.addEventListener('click', event => {
    const opener = event.target.closest('[data-open-dialog="member-renew-dialog"]');
    if (opener) requestAnimationFrame(() => {
        const dialog = document.getElementById('member-renew-dialog');
        if (dialog) refreshRenewalCards(dialog);
    });
    const arrow = event.target.closest('[data-renew-scroll]');
    if (!arrow) return;
    const track = arrow.closest('dialog').querySelector('[data-renew-track]');
    const width = track.querySelector('[data-renew-card]:not([hidden])')?.getBoundingClientRect().width || track.clientWidth;
    track.scrollBy({left:Number(arrow.dataset.renewScroll)*(width+10),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
});
document.addEventListener('scroll', event => {
    if (event.target.matches?.('[data-renew-track]')) updateRenewalControls(event.target.closest('dialog'));
}, true);
window.addEventListener('resize', () => {
    const dialog = document.querySelector('#member-renew-dialog[open]');
    if (dialog) updateRenewalControls(dialog);
});

function updateToolsPreview(form) {
    const game = form.elements.game_id.selectedOptions[0];
    const version = form.elements.version.value.trim();
    const type = form.elements.type.value;
    const types = {maintenance: 'Maintenance', release: 'New Release', restored: 'Service Restored'};
    const panel = form.querySelector('.discord-ops-card');
    panel.dataset.kind = type;
    form.querySelector('[data-tools-kind]').textContent = types[type];
    form.querySelector('[data-tools-destination]').textContent = type === 'release' ? '#latest-releases' : '#service-status';
    form.querySelector('[data-tools-title]').textContent = form.elements.title.value.trim() || 'Update title';
    form.querySelector('[data-tools-identity]').textContent = game.text + ' · ' + (version || 'Version pending');
    const details = form.elements.details.value.trim() || 'Your update details appear here.';
    const impact = form.elements.impact.value.trim();
    form.querySelector('[data-tools-details]').textContent = impact ? details + '\n\nExpected impact: ' + impact : details;
    const window = [form.elements.starts_at.value, form.elements.ends_at.value].filter(Boolean);
    form.querySelector('[data-tools-window]').textContent = window.length ? window.join(' → ').replaceAll('T', ' ') + ' WIB' : '';
}

function updateToolsVersions(form) {
    const game = form.elements.game_id.selectedOptions[0];
    const versions = new Set([game.dataset.version, ...JSON.parse(game.dataset.versions)]);
    form.querySelector('#tools-versions').replaceChildren(...[...versions].filter(Boolean).map(version => {
        const option = document.createElement('option');
        option.value = version;
        return option;
    }));
}

document.addEventListener('input', event => {
    const form = event.target.closest('[data-tools-update]');
    if (!form) return;
    if (event.target === form.elements.game_id) {
        form.elements.version.value = event.target.selectedOptions[0].dataset.version || '';
        updateToolsVersions(form);
    }
    updateToolsPreview(form);
});
document.querySelectorAll('[data-tools-update]').forEach(form => {
    updateToolsVersions(form);
    updateToolsPreview(form);
});

// Upload preview — screenshot gallery admin
document.addEventListener('change', event => {
    const input = event.target.closest('[data-upload-input]');
    if (!input || !input.files || !input.files[0]) return;

    const key = input.dataset.uploadInput;
    const preview = document.querySelector(`[data-upload-preview="${key}"]`);
    if (!preview) return;

    const file = input.files[0];
    if (!file.type.startsWith('image/')) return;

    preview.innerHTML = '';
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    img.alt = '';
    img.loading = 'lazy';
    preview.appendChild(img);
    img.onload = () => URL.revokeObjectURL(img.src);
});

function updatePublicationPreview(form) {
    const fields = form.elements;
    form.querySelector('[data-publication-target]').textContent = '#' + fields.channel.value;
    form.querySelector('[data-publication-card]').dataset.kind = fields.type.value;
    form.querySelector('[data-publication-type]').textContent = fields.type.selectedOptions[0].text;
    form.querySelector('[data-publication-title]').textContent = fields.title.value.trim() || 'Publication title';
    form.querySelector('[data-publication-english]').textContent = fields.english.value.trim() || 'Your English message appears here.';
    form.querySelector('[data-publication-indonesian]').textContent = fields.indonesian.value.trim() || 'Your Indonesian message appears here.';
}

document.addEventListener('input', event => {
    const form = event.target.closest('[data-discord-publication]');
    if (form) updatePublicationPreview(form);
});
document.querySelectorAll('[data-discord-publication]').forEach(updatePublicationPreview);
