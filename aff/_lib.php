<?php
/**
 * TopNotchAds affiliate side: shared helpers for the public pages (login, signup, forgot) and the panel.
 *
 * - Own session (cookie TNA_SESS, files in data/aff-sessions), never the CRM admin session.
 * - Affiliates live in data/affiliates.json (gitignored). Passwords are stored only as password_hash().
 * - Every form carries a CSRF token; login and signup are rate limited per IP (data/aff-limits.json).
 * - An affiliate can log in only when the admin has approved the account (status "approved").
 *
 * Statuses: pending (signed up, waiting) → approved | rejected; approved ↔ blocked.
 */
require_once __DIR__ . '/../includes/db.php';

// These pages belong to topnotchads.com only; on any other domain they don't exist (the two brands never link).
if (!preg_match('/^(www\.)?topnotchads\.com(:\d+)?$/i', (string) ($_SERVER['HTTP_HOST'] ?? ''))) { http_response_code(404); exit; }

const AFF_FILE = 'affiliates.json';
const AFF_BRAND = 'TopNotchAds';
const AFF_CONTACT = 'contact@topnotchads.com';
// Telegram username for offer requests (without @). Empty: requests go by email to AFF_CONTACT.
const AFF_TELEGRAM = 'TopNotchAdsSupport';
const AFF_FIRST_ID = 1001;
const AFF_SESSION_DAYS = 30;
const AFF_TRAFFIC = ['Facebook / Meta', 'Google', 'TikTok', 'Native', 'Push', 'Email', 'SEO', 'Snapchat', 'YouTube', 'Other'];
const AFF_VOLUMES = ['Under $5k / month', '$5k – $20k / month', '$20k – $50k / month', '$50k – $100k / month', 'Over $100k / month'];
// Country picker: the usual ones first, then A–Z.
const AFF_COUNTRIES_TOP = ['United States', 'United Kingdom', 'Canada', 'Australia', 'Pakistan', 'India', 'Bangladesh', 'United Arab Emirates', 'Saudi Arabia', 'Germany', 'France', 'Netherlands', 'Spain', 'Italy', 'Philippines', 'Indonesia', 'Nigeria', 'Egypt', 'Turkey', 'Brazil', 'Mexico'];
const AFF_COUNTRIES = ['United States', 'United Kingdom', 'Canada', 'Australia', 'Pakistan', 'India', 'Bangladesh', 'United Arab Emirates', 'Saudi Arabia', 'Germany', 'France', 'Netherlands', 'Spain', 'Italy', 'Philippines', 'Indonesia', 'Nigeria', 'Egypt', 'Turkey', 'Brazil', 'Mexico', 'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Argentina', 'Armenia', 'Austria', 'Azerbaijan', 'Bahamas', 'Bahrain', 'Belarus', 'Belgium', 'Belize', 'Benin', 'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Brunei', 'Bulgaria', 'Burkina Faso', 'Cambodia', 'Cameroon', 'Chile', 'China', 'Colombia', 'Costa Rica', 'Croatia', 'Cuba', 'Cyprus', 'Czech Republic', 'Denmark', 'Dominican Republic', 'Ecuador', 'El Salvador', 'Estonia', 'Ethiopia', 'Fiji', 'Finland', 'Georgia', 'Ghana', 'Greece', 'Guatemala', 'Honduras', 'Hong Kong', 'Hungary', 'Iceland', 'Iran', 'Iraq', 'Ireland', 'Israel', 'Ivory Coast', 'Jamaica', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kuwait', 'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Libya', 'Lithuania', 'Luxembourg', 'Macau', 'Madagascar', 'Malaysia', 'Maldives', 'Malta', 'Mauritius', 'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Morocco', 'Mozambique', 'Myanmar', 'Namibia', 'Nepal', 'New Zealand', 'Nicaragua', 'North Macedonia', 'Norway', 'Oman', 'Palestine', 'Panama', 'Paraguay', 'Peru', 'Poland', 'Portugal', 'Puerto Rico', 'Qatar', 'Romania', 'Russia', 'Rwanda', 'Senegal', 'Serbia', 'Singapore', 'Slovakia', 'Slovenia', 'South Africa', 'South Korea', 'Sri Lanka', 'Sudan', 'Sweden', 'Switzerland', 'Syria', 'Taiwan', 'Tajikistan', 'Tanzania', 'Thailand', 'Tunisia', 'Turkmenistan', 'Uganda', 'Ukraine', 'Uruguay', 'Uzbekistan', 'Venezuela', 'Vietnam', 'Yemen', 'Zambia', 'Zimbabwe', 'Other'];
const AFF_EXPERIENCE = ['Under 1 year', '1 – 2 years', '3 – 5 years', '5+ years'];

// ---------- session ----------
function aff_session_start() {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $life = AFF_SESSION_DAYS * 86400;
    ini_set('session.gc_maxlifetime', (string) $life);
    ini_set('session.use_strict_mode', '1');
    // Clean old session files now and then (shared hosts often switch this off).
    ini_set('session.gc_probability', '1'); ini_set('session.gc_divisor', '100');
    session_name('TNA_SESS');
    session_set_cookie_params(['lifetime' => $life, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
    $dir = DATA_DIR . '/aff-sessions';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (is_dir($dir) && is_writable($dir)) session_save_path($dir);
    session_start();
}

/** The logged-in affiliate (fresh from the file), or null. A blocked/removed account is logged out at once. */
function aff_current() {
    aff_session_start();
    $id = (int) ($_SESSION['aff_id'] ?? 0);
    if (!$id) return null;
    $a = aff_find_by_id($id);
    // Logged out when the account is no longer approved, or its password changed since this login.
    if (!$a || ($a['status'] ?? '') !== 'approved' || ($_SESSION['aff_pv'] ?? '') !== aff_pass_version($a)) {
        aff_logout();
        return null;
    }
    return $a;
}

/** For panel pages: the affiliate, or a redirect to the login page. */
function aff_require() {
    $a = aff_current();
    if (!$a) { header('Location: /login'); exit; }
    return $a;
}

function aff_login_as($a) {
    aff_session_start();
    session_regenerate_id(true);
    $_SESSION['aff_id'] = (int) $a['id'];
    $_SESSION['aff_pv'] = aff_pass_version($a);
}

function aff_logout() {
    aff_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'domain' => $p['domain'], 'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => 'Lax']);
    }
    @session_destroy();
}

/** Changes whenever the password changes, so old sessions stop working after a reset. */
function aff_pass_version($a) { return substr(hash('sha256', (string) ($a['passHash'] ?? '')), 0, 16); }

// ---------- CSRF ----------
function aff_csrf() {
    aff_session_start();
    if (empty($_SESSION['aff_csrf'])) $_SESSION['aff_csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['aff_csrf'];
}
function aff_csrf_field() { return '<input type="hidden" name="csrf" value="' . aff_csrf() . '">'; }
function aff_csrf_ok() {
    aff_session_start();
    $t = (string) ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? ''));
    return !empty($_SESSION['aff_csrf']) && $t !== '' && hash_equals($_SESSION['aff_csrf'], $t);
}

// ---------- rate limits (per IP, per action) ----------
/** The visitor's IP as the server saw it. Never X-Forwarded-For: the visitor can write anything there. */
function aff_ip() { return (string) ($_SERVER['REMOTE_ADDR'] ?? ''); }
/** How many times this IP did $action in the last $window seconds. */
function aff_hits($action, $window) {
    $now = time(); $k = $action . '|' . aff_ip();
    $l = db_read('aff-limits.json', []);
    return count(array_filter($l[$k] ?? [], fn($t) => $t > $now - $window));
}
function aff_hit($action, $window) {
    $now = time(); $k = $action . '|' . aff_ip();
    db_update('aff-limits.json', function ($l) use ($k, $now, $window) {
        foreach ($l as $key => $ts) { $l[$key] = array_values(array_filter($ts, fn($t) => $t > $now - 86400)); if (!$l[$key]) unset($l[$key]); }
        $l[$k][] = $now;
        return $l;
    });
}
function aff_clear_hits($action) {
    $k = $action . '|' . aff_ip();
    db_update('aff-limits.json', function ($l) use ($k) { unset($l[$k]); return $l; });
}

/** A real bcrypt hash of nothing, made once: login checks it when the email has no account, so both cases take the same time. */
function aff_dummy_hash() {
    $f = DATA_DIR . '/aff-dummy-hash.txt';
    $h = is_file($f) ? trim((string) @file_get_contents($f)) : '';
    if (strpos($h, '$2y$') !== 0) { $h = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT); @file_put_contents($f, $h, LOCK_EX); }
    return $h;
}

// ---------- affiliates ----------
function aff_all() { return db_read(AFF_FILE, []); }
function aff_norm_email($e) { return strtolower(trim((string) $e)); }
function aff_find_by_email($email) {
    $e = aff_norm_email($email);
    foreach (aff_all() as $a) if (($a['email'] ?? '') === $e) return $a;
    return null;
}
function aff_find_by_id($id) {
    foreach (aff_all() as $a) if ((int) ($a['id'] ?? 0) === (int) $id) return $a;
    return null;
}
/** Change one affiliate under the file lock; $fn gets the record and returns it. */
function aff_update($id, callable $fn) {
    $out = null;
    $ok = db_update(AFF_FILE, function ($list) use ($id, $fn, &$out) {
        foreach ($list as &$a) if ((int) ($a['id'] ?? 0) === (int) $id) { $a = $fn($a); $out = $a; }
        unset($a);
        return $list;
    });
    return $ok ? $out : null;
}

/** Valid IANA time zone, else New York. */
function aff_tz($tz) {
    $tz = trim((string) $tz);
    return in_array($tz, DateTimeZone::listIdentifiers(), true) ? $tz : 'America/New_York';
}

// ---------- page shell (public pages) ----------
function aff_esc($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function aff_head($title) {
    header('Content-Type: text/html; charset=utf-8');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    no_cache_headers();
    $t = aff_esc($title . ' · ' . AFF_BRAND);
    echo <<<HTML
<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{$t}</title>
<link rel="icon" type="image/svg+xml" href="/images/brand/favicon.svg?v=3"><link rel="icon" type="image/png" sizes="32x32" href="/images/brand/favicon-32.png?v=3">
<link rel="apple-touch-icon" href="/images/brand/icon-180.png?v=3">
<style>
  *{box-sizing:border-box}
  :root{--navy:#010b20;--teal:#018c96;--blue:#0054de;--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--bg:#f4f7fb;--red:#dc2626;--green:#15803d}
  body{margin:0;min-height:100vh;background:var(--bg);color:var(--ink);font:15px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;display:flex;flex-direction:column;align-items:center;padding:40px 16px}
  .logo{display:block;width:230px;max-width:70vw;margin:6px auto 22px}
  .card{width:100%;max-width:420px;background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 20px 50px -20px rgba(15,23,42,.18);padding:30px 28px}
  .card.wide{max-width:640px}
  h1{font-size:22px;margin:0 0 4px;letter-spacing:-.01em} .sub{color:var(--muted);margin:0 0 22px;font-size:14px}
  label{display:block;font-size:13px;font-weight:600;margin:0 0 14px} label span.o{color:var(--muted);font-weight:500}
  input,select,textarea{display:block;width:100%;margin-top:6px;padding:11px 12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit;background:#fff;color:var(--ink);outline:none;transition:border-color .15s,box-shadow .15s}
  input:focus,select:focus,textarea:focus{border-color:var(--blue);box-shadow:0 0 0 3px rgba(0,84,222,.15)}
  select{appearance:none;-webkit-appearance:none;padding-right:40px;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 14px center}
  .cb{position:relative;margin-top:6px} .cb-btn{display:flex;align-items:center;width:100%;padding:11px 40px 11px 12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 14px center;font:inherit;color:var(--ink);text-align:left;cursor:pointer;font-weight:400}
  .cb-btn.ph{color:#94a3b8} .cb.open .cb-btn,.cb-btn:focus{outline:none;border-color:var(--blue);box-shadow:0 0 0 3px rgba(0,84,222,.15)}
  .cb-pop{display:none;position:absolute;left:0;right:0;top:calc(100% + 6px);background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 16px 40px -12px rgba(15,23,42,.25);z-index:30;overflow:hidden} .cb.open .cb-pop{display:block}
  .cb-pop input{margin:8px;width:calc(100% - 16px);padding:9px 11px;border-radius:8px} .cb-list{max-height:240px;overflow:auto;padding:0 6px 6px}
  .cb-list div{padding:8px 10px;border-radius:6px;cursor:pointer;font-weight:400;font-size:14px} .cb-list div:hover,.cb-list div.hl{background:#eef4ff;color:var(--blue)} .cb-list div.sel{font-weight:600} .cb-list .gh{font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;cursor:default;padding:8px 10px 4px} .cb-list .gh:hover{background:none;color:var(--muted)} .cb-none{padding:12px;color:var(--muted);font-size:13px}
  .done-ic{width:60px;height:60px;border-radius:50%;background:var(--blue);display:flex;align-items:center;justify-content:center;margin:4px auto 16px;box-shadow:0 0 0 8px rgba(0,84,222,.1)}
  .rq{color:#dc2626;font-weight:700;margin-left:3px}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:0 14px} @media(max-width:560px){.row{grid-template-columns:1fr}}
  .chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px} .chips label{margin:0;font-weight:500;display:flex;align-items:center;gap:6px;border:1px solid #cbd5e1;border-radius:99px;padding:6px 12px;cursor:pointer;font-size:13px}
  .chips input{width:auto;margin:0} .chips label:has(input:checked){border-color:var(--blue);background:#eff6ff;color:var(--blue)}
  .btn{display:block;width:100%;padding:12px;border:0;border-radius:4px;background:var(--blue);color:#fff;font:600 15px/1 inherit;font-family:inherit;cursor:pointer;margin-top:6px}
  .btn:hover{filter:brightness(1.05)} .btn.ghost{background:#fff;color:var(--navy);border:1px solid var(--line)} .btn:disabled{opacity:.6;cursor:default}
  .msg{border-radius:10px;padding:11px 13px;font-size:13.5px;margin:0 0 16px} .msg.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca} .msg.ok{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0} .msg.info{background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe}
  .alt{text-align:center;margin:18px 0 0;font-size:14px;color:var(--muted)} a{color:var(--blue);text-decoration:none;font-weight:600} a:hover{text-decoration:underline}
  .foot{margin-top:26px;color:var(--muted);font-size:12.5px;text-align:center}
  .hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
  .pw{position:relative} .pw input{padding-right:42px} .pw button{position:absolute;right:6px;bottom:6px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;border:0;background:none;color:var(--muted);cursor:pointer;padding:0;border-radius:4px} .pw button:hover{color:var(--blue);background:#f1f5f9}
  .big{font-size:40px;text-align:center;margin:0 0 8px}
</style></head><body>
<a href="/login"><img class="logo" src="/images/brand/logo-900.png" alt="TopNotchAds"></a>
HTML;
}

function aff_foot() {
    $c = aff_esc(AFF_CONTACT); $y = date('Y'); $b = AFF_BRAND; $tg = aff_esc(AFF_TELEGRAM);
    echo <<<HTML
<div class="foot">© {$y} {$b} · Performance CPA Network · <a href="https://t.me/{$tg}" target="_blank" rel="noopener">Telegram @{$tg}</a> · <a href="mailto:{$c}">{$c}</a></div>
<script>const EYE='<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>',EYE_OFF='<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.9 17.9A10.4 10.4 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 4.2-5.1M9.9 5.2A9.8 9.8 0 0 1 12 5c6.5 0 10 7 10 7a18.6 18.6 0 0 1-2.2 3.2M14.1 14.1a3 3 0 1 1-4.2-4.2"/><line x1="2" y1="2" x2="22" y2="22"/></svg>';
document.querySelectorAll('.pw button').forEach(b=>b.onclick=()=>{const i=b.previousElementSibling,show=i.type==='password';i.type=show?'text':'password';b.innerHTML=show?EYE_OFF:EYE;b.title=b.ariaLabel=show?'Hide password':'Show password';});
// Searchable dropdown for <select data-search>: the select stays the form value; this only shows it with a search box.
document.querySelectorAll('select[data-search]').forEach(sel=>{
  const w=document.createElement('div');w.className='cb';
  w.innerHTML='<button type="button" class="cb-btn"></button><div class="cb-pop"><input type="text" placeholder="Search…" autocomplete="off"><div class="cb-list"></div></div>';
  sel.style.display='none';sel.after(w);
  const btn=w.querySelector('.cb-btn'),q=w.querySelector('input'),list=w.querySelector('.cb-list');
  const items=[];[...sel.children].forEach(n=>{if(n.tagName==='OPTGROUP'){items.push({g:n.label});[...n.children].forEach(o=>items.push({v:o.value,t:o.textContent}));}else if(n.value)items.push({v:n.value,t:n.textContent});});
  const ph=(sel.querySelector('option[value=""]')||{}).textContent||'Choose…';
  const show=()=>{btn.textContent=sel.value||ph;btn.classList.toggle('ph',!sel.value);};
  let hl=-1;
  const draw=()=>{const f=q.value.trim().toLowerCase();let h='',n=0,lastG='';
    items.forEach(it=>{if(it.g){lastG=it.g;return;}if(f&&!it.t.toLowerCase().includes(f))return;if(!f&&lastG){h+='<div class="gh">'+lastG+'</div>';lastG='';}h+='<div data-v="'+it.v.replace(/"/g,'&quot;')+'" class="'+(it.v===sel.value?'sel':'')+'">'+it.t.replace(/</g,'&lt;')+'</div>';n++;});
    list.innerHTML=h||'<div class="cb-none">No match</div>';hl=-1;};
  const open=o=>{w.classList.toggle('open',o);if(o){q.value='';draw();q.focus();const s=list.querySelector('.sel');if(s)s.scrollIntoView({block:'center'});}};
  const pick=v=>{sel.value=v;sel.dispatchEvent(new Event('change',{bubbles:true}));show();open(false);btn.focus();};
  btn.onclick=()=>open(!w.classList.contains('open'));
  w.addEventListener('click',e=>{if(e.target!==btn)e.preventDefault();});   // inside a <label>: clicks in the list must not re-press the button
  q.oninput=draw;
  q.onkeydown=e=>{const opts=[...list.querySelectorAll('[data-v]')];if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();hl=Math.max(0,Math.min(opts.length-1,hl+(e.key==='ArrowDown'?1:-1)));opts.forEach((o,i)=>o.classList.toggle('hl',i===hl));if(opts[hl])opts[hl].scrollIntoView({block:'nearest'});}
    else if(e.key==='Enter'){e.preventDefault();const o=opts[hl]||(opts.length===1?opts[0]:null);if(o)pick(o.dataset.v);}else if(e.key==='Escape')open(false);};
  list.onmousedown=e=>{const o=e.target.closest('[data-v]');if(o){e.preventDefault();pick(o.dataset.v);}};
  document.addEventListener('click',e=>{if(!w.contains(e.target))open(false);});
  const need=sel.required;sel.required=false;   // a hidden required field would block the form silently; checked here instead
  sel.closest('form')&&sel.closest('form').addEventListener('submit',e=>{if(need&&!sel.value){e.preventDefault();open(true);}});
  show();
});
document.querySelectorAll('form[data-once]').forEach(f=>f.addEventListener('submit',e=>{if(e.defaultPrevented)return;const b=f.querySelector('.btn');if(b){b.disabled=true;b.textContent='Please wait…';}}));</script>
</body></html>
HTML;
}
