<?php
/**
 * TopNotchAds affiliate panel (login required): Dashboard, Offers, Link Builder, Clicks, Conversions, Postback,
 * Finance, Settings. The page is a shell; each section loads its data from aff/api.php (JSON, CSRF header).
 * Every time is shown in the affiliate's own time zone (Settings).
 */
require_once __DIR__ . '/_lib.php';
$me = aff_require();

const AFF_MENU = [
    'dashboard' => ['Dashboard', '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>'],
    'offers' => ['Offers', '<path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
    'links' => ['Link Builder', '<path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/>'],
    'clicks' => ['Clicks', '<path d="M9 9l11 4-5 2-2 5z"/><path d="M5 3v3M3 5h3"/>'],
    'conversions' => ['Conversions', '<circle cx="12" cy="12" r="9"/><polyline points="8 12 11 15 16 9"/>'],
    'postback' => ['Postback', '<path d="M4 12h12"/><polyline points="12 8 16 12 12 16"/><path d="M20 5v14"/>'],
    'finance' => ['Finance', '<rect x="2" y="6" width="20" height="13" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/>'],
    'settings' => ['Settings', '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>'],
];
$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : '';
$page = isset(AFF_MENU[$p]) ? $p : 'dashboard';

header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
no_cache_headers();
$e = 'aff_esc';
$initials = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($me['name'])), 0, 2))));
$boot = ['page' => $page, 'csrf' => aff_csrf(), 'tz' => aff_tz($me['timezone'] ?? ''), 'name' => $me['name'], 'id' => (int) $me['id'], 'contact' => AFF_CONTACT];
?><!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $e(AFF_MENU[$page][0]) ?> · TopNotchAds</title>
<link rel="icon" type="image/svg+xml" href="/images/brand/favicon.svg">
<link rel="apple-touch-icon" href="/images/brand/icon-180.png">
<style>
  *{box-sizing:border-box}
  :root{--navy:#0b1533;--navy2:#13204a;--teal:#079a95;--blue:#0a63e6;--grad:linear-gradient(90deg,#079a95,#0a63e6);--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--bg:#f3f6fb;--card:#fff;--green:#16a34a;--red:#dc2626;--amber:#d97706}
  body{margin:0;background:var(--bg);color:var(--ink);font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif}
  a{color:var(--blue);text-decoration:none} button,input,select,textarea{font:inherit;color:inherit}
  .side{position:fixed;inset:0 auto 0 0;width:244px;background:var(--navy);color:#cbd5e1;display:flex;flex-direction:column;z-index:20}
  .side .lg{padding:22px 18px 16px;display:flex;align-items:center;gap:10px} .side .lg img{width:38px;height:38px} .side .lg b{color:#fff;font-size:17px;letter-spacing:-.01em} .side .lg b span{background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent}
  .nav{flex:1;overflow:auto;padding:6px 12px}
  .nav a{display:flex;align-items:center;gap:11px;padding:10px 12px;border-radius:10px;color:#cbd5e1;font-weight:500;margin-bottom:3px}
  .nav a:hover{background:rgba(255,255,255,.06);color:#fff} .nav a.on{background:var(--grad);color:#fff;font-weight:600;box-shadow:0 8px 20px -10px rgba(10,99,230,.7)}
  .nav svg,.ic{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:none}
  .me{border-top:1px solid rgba(255,255,255,.08);padding:14px;display:flex;align-items:center;gap:10px}
  .av{width:36px;height:36px;border-radius:50%;background:var(--grad);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex:none}
  .me b{display:block;font-size:13px;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis} .me small{color:#94a3b8;font-size:11.5px}
  .me .who{flex:1;min-width:0} .me a.out{color:#94a3b8;padding:6px;border-radius:8px} .me a.out:hover{background:rgba(220,38,38,.15);color:#fca5a5}
  main{margin-left:244px;padding:24px 30px 60px;max-width:1360px}
  .top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px;flex-wrap:wrap}
  h1{font-size:22px;margin:0;letter-spacing:-.01em;color:var(--navy)} .top small{color:var(--muted)}
  .card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px 22px;margin-bottom:16px}
  .card h3{margin:0 0 12px;font-size:15px;color:var(--navy)} .card h3 small{font-weight:500;color:var(--muted);margin-left:6px;font-size:12px}
  .kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px}
  .kpi{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:14px 16px;position:relative;overflow:hidden}
  .kpi::before{content:'';position:absolute;inset:0 0 auto 0;height:3px;background:var(--grad)}
  .kpi small{display:block;color:var(--muted);font-weight:600;font-size:12px} .kpi b{display:block;font-size:24px;margin-top:4px;color:var(--navy);font-variant-numeric:tabular-nums} .kpi span{font-size:11.5px;color:var(--muted)}
  .kpi.money b{background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent}
  .seg{display:inline-flex;background:#fff;border:1px solid var(--line);border-radius:11px;padding:3px;gap:2px;flex-wrap:wrap}
  .seg button{border:0;background:none;padding:7px 13px;border-radius:8px;cursor:pointer;color:#475569;font-weight:500}
  .seg button.on{background:var(--grad);color:#fff}
  table{width:100%;border-collapse:collapse} th{text-align:left;font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);font-weight:600;padding:9px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
  td{padding:10px;border-bottom:1px solid #eef2f7;vertical-align:top} td small{display:block;color:var(--muted);font-size:11.5px} .n{text-align:right;font-variant-numeric:tabular-nums} .tw{overflow-x:auto}
  .pill{display:inline-block;padding:2px 9px;border-radius:99px;font-size:11.5px;font-weight:600} .pill.ok{background:#dcfce7;color:#166534} .pill.pe{background:#fef3c7;color:#92400e} .pill.no{background:#fee2e2;color:#991b1b} .pill.ev{background:#e0f2fe;color:#075985} .pill.gr{background:#f1f5f9;color:#475569}
  .btn{display:inline-flex;align-items:center;gap:7px;border:0;border-radius:10px;padding:9px 15px;background:var(--grad);color:#fff;font-weight:600;cursor:pointer} .btn:disabled{opacity:.6;cursor:default}
  .btn.ghost{background:#fff;color:var(--navy);border:1px solid var(--line)} .btn.sm{padding:6px 11px;font-size:12.5px}
  label.f{display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:12px} label.f input,label.f select,label.f textarea{display:block;width:100%;margin-top:5px;padding:9px 11px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;outline:none}
  label.f input:focus,label.f select:focus{border-color:var(--blue);box-shadow:0 0 0 3px rgba(10,99,230,.14)} label.f small{display:block;font-weight:500;color:var(--muted);margin-top:4px}
  .g2{display:grid;grid-template-columns:1fr 1fr;gap:0 16px} .g3{display:grid;grid-template-columns:repeat(3,1fr);gap:0 14px}
  .muted{color:var(--muted)} .empty{color:var(--muted);text-align:center;padding:34px 10px}
  .msg{border-radius:10px;padding:10px 12px;font-size:13px;margin:0 0 12px} .msg.err{background:#fef2f2;color:#991b1b} .msg.ok{background:#f0fdf4;color:#166534} .msg.info{background:#eff6ff;color:#1e40af}
  .offers{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px}
  .oc{background:#fff;border:1px solid var(--line);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;transition:transform .15s,box-shadow .15s} .oc:hover{transform:translateY(-2px);box-shadow:0 14px 30px -18px rgba(11,21,51,.4)}
  .oc .im{height:150px;background:linear-gradient(135deg,#eef6ff,#e6fbf9);display:flex;align-items:center;justify-content:center} .oc .im img{max-height:130px;max-width:85%;object-fit:contain} .oc .im .ph{width:56px;height:56px;border-radius:14px;background:var(--grad);opacity:.35}
  .oc .bd{padding:13px 14px;display:flex;flex-direction:column;gap:8px;flex:1} .oc b{font-size:14px;color:var(--navy)} .oc .cpa{font-size:20px;font-weight:800;background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent} .oc .cpa small{font-size:11px;color:var(--muted);-webkit-text-fill-color:var(--muted);font-weight:600}
  .oc .ft{margin-top:auto}
  .code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px;background:#0b1533;color:#e2e8f0;border-radius:10px;padding:12px 14px;word-break:break-all;line-height:1.6}
  .mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px}
  .bar{height:10px;border-radius:99px;background:#e2e8f0;overflow:hidden} .bar i{display:block;height:100%;background:var(--grad);border-radius:99px}
  .chart{display:flex;align-items:flex-end;gap:3px;height:150px;padding-top:8px} .chart div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:2px;min-width:0;height:100%} .chart i{display:block;width:100%;background:var(--grad);border-radius:5px 5px 2px 2px;min-height:2px;opacity:.9} .chart span{font-size:9.5px;color:var(--muted);white-space:nowrap}
  .burger{display:none;border:1px solid var(--line);background:#fff;border-radius:10px;padding:7px 10px;cursor:pointer;margin-right:6px}
  .toast{position:fixed;bottom:22px;left:50%;transform:translateX(-50%);background:var(--navy);color:#fff;padding:10px 16px;border-radius:10px;font-size:13px;z-index:50;opacity:0;transition:opacity .2s;pointer-events:none} .toast.on{opacity:1}
  @media(max-width:900px){.g2,.g3{grid-template-columns:1fr}}
  .scrim{display:none}
  .chart span{overflow:hidden;text-overflow:clip}
  @media(max-width:860px){.side{transform:translateX(-100%);transition:transform .2s}.open .side{transform:none;box-shadow:0 0 60px rgba(0,0,0,.35)}.open .scrim{display:block;position:fixed;inset:0;background:rgba(11,21,51,.45);z-index:15}main{margin-left:0;padding:16px 14px 50px}.burger{display:inline-block}.chart span{display:none}}
</style></head>
<body>
<aside class="side">
  <a class="lg" href="/panel"><img src="/images/brand/favicon.svg" alt=""><b>TopNotch<span>Ads</span></b></a>
  <nav class="nav">
    <?php foreach (AFF_MENU as $k => [$label, $icon]): ?>
      <a href="/panel?p=<?= $k ?>" class="<?= $k === $page ? 'on' : '' ?>"><svg viewBox="0 0 24 24"><?= $icon ?></svg><?= $e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="me">
    <div class="av"><?= $e($initials ?: 'A') ?></div>
    <div class="who"><b><?= $e($me['name']) ?></b><small>Affiliate ID <?= (int) $me['id'] ?></small></div>
    <a class="out" href="/logout" title="Log out"><svg viewBox="0 0 24 24" class="ic"><path d="M10 4H5v16h5"/><polyline points="15 8 19 12 15 16"/><line x1="19" y1="12" x2="9" y2="12"/></svg></a>
  </div>
</aside>
<main>
  <div class="top">
    <div style="display:flex;align-items:center"><button class="burger" onclick="document.body.classList.toggle('open')">☰</button><h1><?= $e(AFF_MENU[$page][0]) ?></h1></div>
    <div id="tools"></div>
  </div>
  <div id="app"><div class="empty">Loading…</div></div>
</main>
<div class="toast" id="toast"></div>
<div class="scrim" onclick="document.body.classList.remove('open')"></div>
<script>
const B = <?= json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const $ = id => document.getElementById(id);
const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const money = v => '$' + (+v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const num = v => (+v || 0).toLocaleString('en-US');
const tfmt = (iso, o) => { try { return new Date(iso).toLocaleString('en-US', Object.assign({ timeZone: B.tz }, o || { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })); } catch (e) { return iso; } };
const toast = t => { const x = $('toast'); x.textContent = t; x.classList.add('on'); clearTimeout(toast.t); toast.t = setTimeout(() => x.classList.remove('on'), 1800); };
const copy = (t, msg) => navigator.clipboard.writeText(t).then(() => toast(msg || 'Copied ✓')).catch(() => prompt('Copy:', t));
const EV = { lead: 'Form filled', prospect: 'Form filled', bundle: 'Bundle selected', checkout: 'Checkout', sale: 'Sale' };
const evName = k => EV[k] || (k ? k[0].toUpperCase() + k.slice(1) : '');
const pill = st => `<span class="pill ${st === 'approved' ? 'ok' : st === 'declined' ? 'no' : 'pe'}">${esc(st)}</span>`;
async function api(a, q, body) {
  const r = await fetch('/aff/api.php?' + new URLSearchParams(Object.assign({ a }, q || {})), body ? { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': B.csrf }, body: JSON.stringify(body) } : {});
  if (r.status === 401) { location.href = '/login'; throw new Error('Logged out'); }
  const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'Something went wrong (' + r.status + ')'); return j;
}
const RANGES = [['today', 'Today'], ['yesterday', 'Yesterday'], ['this_week', 'This week'], ['last_week', 'Last week'], ['7d', '7 days'], ['30d', '30 days']];
let range = sessionStorage.getItem('tna-range') || 'today';
function rangeBar(onPick) {
  $('tools').innerHTML = `<div class="seg" id="rg">${RANGES.map(([k, l]) => `<button type="button" data-r="${k}" class="${k === range ? 'on' : ''}">${l}</button>`).join('')}</div>`;
  $('rg').onclick = e => { const b = e.target.closest('[data-r]'); if (!b) return; range = b.dataset.r; sessionStorage.setItem('tna-range', range); document.querySelectorAll('#rg button').forEach(x => x.classList.toggle('on', x === b)); onPick(); };
}
const fail = e => { $('app').innerHTML = `<div class="msg err">${esc(e.message)}</div>`; };

// ---------- pages ----------
const P = {
  async dashboard() {
    rangeBar(() => P.dashboard());
    let d; try { d = await api('dashboard', { range }); } catch (e) { return fail(e); }
    const t = d.totals, ev = t.events || {};
    const kpi = (l, v, s, cls) => `<div class="kpi ${cls || ''}"><small>${l}</small><b>${v}</b><span>${s || ''}</span></div>`;
    const evKeys = Object.keys(ev);
    const mx = Math.max(1, ...d.series.map(x => x.clicks));
    $('app').innerHTML = `<div class="kpis">
        ${kpi('Clicks', num(t.valid), num(t.clicks) + ' total · ' + num(t.clicks - t.valid) + ' filtered')}
        ${kpi('Form filled', num(ev.lead || 0), t.valid ? ((ev.lead || 0) / t.valid * 100).toFixed(1) + '% of clicks' : '')}
        ${kpi('Bundle selected', num(ev.bundle || 0), t.valid ? ((ev.bundle || 0) / t.valid * 100).toFixed(1) + '% of clicks' : '')}
        ${kpi('Sales', num(t.approved), num(t.pending) + ' pending · ' + num(t.declined) + ' declined')}
        ${kpi('Earnings', money(t.earned), money(t.pendingUsd) + ' pending', 'money')}
        ${kpi('CR · EPC', t.cr + '%', 'EPC ' + money(t.epc))}
      </div>
      <div class="card"><h3>Clicks <small>${d.byDay ? 'per day' : 'per hour'} · ${esc(B.tz)}</small></h3>
        <div class="chart">${d.series.map(x => `<div title="${esc(x.key)}: ${x.clicks} clicks · ${x.sales} sales · ${money(x.earned)}"><i style="height:${Math.round(x.clicks / mx * 100)}%"></i><span>${esc(d.byDay ? x.key.slice(5) : x.key)}</span></div>`).join('')}</div></div>
      <div class="card"><h3>By offer</h3><div class="tw">${d.offers.length ? `<table><thead><tr><th>Offer</th><th class="n">Clicks</th>${evKeys.map(k => `<th class="n">${esc(evName(k))}</th>`).join('')}<th class="n">Sales</th><th class="n">Pending</th><th class="n">Declined</th><th class="n">CR</th><th class="n">Earnings</th></tr></thead><tbody>
        ${d.offers.map(o => `<tr><td><b>${esc(o.title)}</b><small class="mono">${esc(o.code)}</small></td><td class="n">${num(o.valid)}<small>${num(o.clicks)} total</small></td>${evKeys.map(k => `<td class="n">${num((o.events || {})[k] || 0)}</td>`).join('')}<td class="n">${num(o.approved)}</td><td class="n">${num(o.pending)}</td><td class="n">${num(o.declined)}</td><td class="n">${o.cr}%</td><td class="n"><b>${money(o.earned)}</b></td></tr>`).join('')}
        </tbody></table>` : '<div class="empty">No traffic in this range yet. Get your links in <a href="/panel?p=links">Link Builder</a>.</div>'}</div></div>`;
  },

  async offers() {
    let d; try { d = await api('offers'); } catch (e) { return fail(e); }
    let tab = 'all';
    const ask = o => d.telegram ? `https://t.me/${encodeURIComponent(d.telegram)}?text=${encodeURIComponent(`Hi, I'd like to run "${o.title}". My affiliate ID: ${d.affId}`)}`
      : `mailto:${d.contact}?subject=${encodeURIComponent('Offer request: ' + o.title)}&body=${encodeURIComponent(`Hi, I'd like to run "${o.title}". My affiliate ID: ${d.affId}`)}`;
    const draw = () => {
      const l = d.offers.filter(o => tab === 'all' || o.approved);
      $('tools').innerHTML = `<div class="seg" id="ot"><button type="button" data-t="all" class="${tab === 'all' ? 'on' : ''}">All Offers (${d.offers.length})</button><button type="button" data-t="approved" class="${tab === 'approved' ? 'on' : ''}">Approved Offers (${d.offers.filter(o => o.approved).length})</button></div>`;
      $('ot').onclick = e => { const b = e.target.closest('[data-t]'); if (b) { tab = b.dataset.t; draw(); } };
      $('app').innerHTML = l.length ? `<div class="offers">${l.map(o => `<div class="oc"><div class="im">${o.image ? `<img src="${esc(o.image)}" alt="" loading="lazy">` : '<div class="ph"></div>'}</div>
        <div class="bd"><b>${esc(o.title)}</b><div class="cpa">${money(o.cpa)} <small>CPA</small></div>
        <div class="ft">${o.approved ? `<a class="btn sm" href="/panel?p=links&code=${encodeURIComponent(o.code)}">✓ Approved · Get link</a>` : `<a class="btn sm ghost" href="${esc(ask(o))}" target="_blank" rel="noopener">Request approval</a>`}</div></div></div>`).join('')}</div>`
        : `<div class="card empty">${tab === 'approved' ? 'No approved offers yet. Pick one in All Offers and request approval.' : 'No offers right now. Check back soon.'}</div>`;
    };
    draw();
  },

  async links() {
    let d; try { d = await api('links'); } catch (e) { return fail(e); }
    if (!d.links.length) { $('app').innerHTML = '<div class="card empty">No approved offers yet. Request one in <a href="/panel?p=offers">Offers</a>; once approved it shows up here.</div>'; return; }
    const want = new URLSearchParams(location.search).get('code');
    const cur = d.links.find(x => x.code === want) || d.links[0];
    $('app').innerHTML = `<div class="card"><h3>Build your tracking link</h3>
      <div class="g2"><label class="f">Offer<select id="lb-o">${d.links.map(x => `<option value="${esc(x.code)}"${x.code === cur.code ? ' selected' : ''}>${esc(x.title)} · ${money(x.cpa)} CPA</option>`).join('')}</select></label>
      <label class="f">Click ID <small style="display:inline">(required, your tracker's macro)</small><input id="lb-c" value="{clickid}" placeholder="e.g. {clickid}"></label></div>
      <div class="g3">${[1, 2, 3, 4, 5].map(i => `<label class="f">sub${i} <small style="display:inline">optional</small><input data-sub="${i}" placeholder="${['campaign', 'adset', 'ad', 'placement', 'creative'][i - 1]}"></label>`).join('')}</div>
      <label class="f" id="lb-plw" style="display:none"><span style="display:flex;align-items:center;gap:8px;font-weight:500"><input type="checkbox" id="lb-pl" style="width:auto;margin:0"> Show the pre-lander first</span></label>
      <div class="code" id="lb-out"></div>
      <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap"><button class="btn" id="lb-copy">Copy link</button><span class="muted" id="lb-cap" style="align-self:center"></span></div></div>
      <div class="card"><h3>How it works</h3><div class="muted" style="font-size:13px;line-height:1.7">
        Put your tracker's click id macro in <b>click_id</b>. We send it back in your postback as <span class="mono">{click_id}</span>, together with sub1 to sub5.<br>
        Only US traffic is accepted. Set up your postback in <a href="/panel?p=postback">Postback</a> to get every partial and sale in real time.</div></div>`;
    const build = () => {
      const x = d.links.find(l => l.code === $('lb-o').value) || cur;
      $('lb-plw').style.display = x.prelander ? '' : 'none';
      const q = [['click_id', $('lb-c').value.trim()]];
      document.querySelectorAll('[data-sub]').forEach(i => { if (i.value.trim()) q.push(['sub' + i.dataset.sub, i.value.trim()]); });
      if (x.prelander && $('lb-pl').checked) q.push(['prelander', '1']);
      // Macros keep their braces readable; only other characters are encoded.
      const enc = v => encodeURIComponent(v).replace(/%7B/gi, '{').replace(/%7D/gi, '}').replace(/%5B/gi, '[').replace(/%5D/gi, ']').replace(/%25/g, '%');
      const qs = q.filter(([, v]) => v !== '').map(([k, v]) => k + '=' + enc(v)).join('&');
      const url = d.base + x.code + (qs ? '?' + qs : '');
      $('lb-out').textContent = url; $('lb-copy').dataset.u = url;
      $('lb-cap').textContent = [x.capDaily ? 'Daily cap ' + x.capDaily + ' sales' : '', x.capWeekly ? 'Weekly cap ' + x.capWeekly + ' sales' : ''].filter(Boolean).join(' · ');
    };
    $('app').oninput = build; $('app').onchange = build; build();
    $('lb-copy').onclick = () => { if (!$('lb-c').value.trim()) { toast('Add your click id macro first'); return; } copy($('lb-copy').dataset.u, 'Link copied ✓'); };
  },

  async clicks(pg) {
    rangeBar(() => P.clicks(1));
    let d; try { d = await api('clicks', { range, page: pg || 1 }); } catch (e) { return fail(e); }
    const subs = s => Object.entries(s || {}).map(([k, v]) => `${esc(k)}=${esc(v)}`).join(' · ');
    $('app').innerHTML = `<div class="card"><h3>Clicks <small>${num(d.total)} in this range</small></h3><div class="tw">${d.rows.length ? `<table><thead><tr><th>Time</th><th>Offer</th><th>Click ID · subs</th><th>Location</th><th>Device</th><th>Result</th></tr></thead><tbody>
      ${d.rows.map(c => `<tr><td>${esc(tfmt(c.ts))}</td><td>${esc(c.offer)}</td><td><span class="mono">${esc(c.clickId || '—')}</span><small class="mono">${subs(c.subs)}</small></td>
        <td>${esc([c.city, c.region].filter(Boolean).join(', ') || c.country || '—')}</td><td>${esc(c.device)}<small>${esc(c.os)} · ${esc(c.browser)}</small></td>
        <td><span class="pill ${c.result === 'Valid' ? 'ok' : c.result === 'Bot' ? 'gr' : 'no'}">${esc(c.result)}</span></td></tr>`).join('')}</tbody></table>` : '<div class="empty">No clicks in this range.</div>'}</div>${pager(d, 'clicks')}</div>`;
  },

  async conversions(pg, kind) {
    kind = kind === undefined ? (P._kind || '') : kind;
    rangeBar(() => P.conversions(1, kind));
    let d; try { d = await api('conversions', { range, page: pg || 1, kind }); } catch (e) { return fail(e); }
    P._kind = kind;
    $('app').innerHTML = `<div class="card"><h3 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">Conversions <small>${num(d.total)} in this range</small><span class="seg" id="ck" style="margin-left:auto">${[['', 'All'], ['sale', 'Sales'], ['event', 'Partials']].map(([k, l]) => `<button type="button" data-k="${k}" class="${k === kind ? 'on' : ''}">${l}</button>`).join('')}</span></h3><div class="tw">${d.rows.length ? `<table><thead><tr><th>Time</th><th>Offer</th><th>Type</th><th>Status</th><th class="n">Payout</th><th>Click ID · subs</th><th>Transaction</th></tr></thead><tbody>
      ${d.rows.map(c => `<tr><td>${esc(tfmt(c.ts))}${c.lastTs !== c.ts ? `<small>updated ${esc(tfmt(c.lastTs))}</small>` : ''}</td><td>${esc(c.offer)}</td><td>${c.kind === 'sale' ? '<b>Sale</b>' : `<span class="pill ev">${esc(evName(c.event))}</span>`}</td>
        <td>${c.kind === 'sale' ? pill(c.status) : '<span class="muted">—</span>'}</td><td class="n">${c.kind === 'sale' ? `<b>${money(c.payout)}</b>` : '—'}</td>
        <td><span class="mono">${esc(c.clickId || '—')}</span><small class="mono">${Object.entries(c.subs || {}).map(([k, v]) => esc(k + '=' + v)).join(' · ')}</small></td><td class="mono">${esc(c.id)}</td></tr>`).join('')}</tbody></table>` : '<div class="empty">No conversions in this range.</div>'}</div>${pager(d, 'conversions')}</div>`;
    $('ck').onclick = e => { const b = e.target.closest('[data-k]'); if (b) P.conversions(1, b.dataset.k); };
  },

  async postback() {
    let d; try { d = await api('postback'); } catch (e) { return fail(e); }
    const M = [['{click_id}', 'Your click id from the link'], ['{sub1} … {sub5}', 'Your sub ids from the link'], ['{status}', 'approved, pending or declined'], ['{event}', 'sale, lead (form filled) or bundle'], ['{payout}', 'Your payout for the sale (0 for partials)'], ['{txid}', 'Our id for this conversion'], ['{offer_id}', 'The offer code in your link'], ['{offer_name}', 'Offer name'], ['{currency}', 'USD']];
    $('app').innerHTML = `<div class="card"><h3>Your postback</h3><div id="pb-msg"></div>
      <label class="f">Postback URL <small style="display:inline">(sales and status changes; also partials when the next box is empty)</small><input id="pb-u" value="${esc(d.url)}" placeholder="https://your-tracker.com/postback?cid={click_id}&payout={payout}&status={status}&event={event}"></label>
      <label class="f">Partials URL <small style="display:inline">(optional: form filled / bundle selected)</small><input id="pb-e" value="${esc(d.eventUrl)}" placeholder="https://your-tracker.com/postback?cid={click_id}&event={event}"></label>
      <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn" id="pb-save">Save</button><button class="btn ghost" id="pb-t1">Send test (sale)</button><button class="btn ghost" id="pb-t2">Send test (partial)</button></div></div>
      <div class="card"><h3>Macros</h3><table><tbody>${M.map(([k, v]) => `<tr><td class="mono" style="width:190px">${esc(k)}</td><td class="muted">${esc(v)}</td></tr>`).join('')}</tbody></table></div>
      <div class="card"><h3>Last sends</h3><div class="tw">${d.log.length ? `<table><thead><tr><th>Time</th><th>What</th><th>Result</th><th>URL</th></tr></thead><tbody>${d.log.map(r => `<tr><td>${esc(tfmt(r.ts))}</td><td>${esc(r.what)}</td><td><span class="pill ${r.ok ? 'ok' : 'no'}">${r.code || 'failed'}</span><small>${r.ms} ms${r.error ? ' · ' + esc(r.error) : ''}</small></td><td class="mono" style="word-break:break-all">${esc(r.url)}</td></tr>`).join('')}</tbody></table>` : '<div class="empty">Nothing sent yet.</div>'}</div></div>`;
    const msg = (t, c) => $('pb-msg').innerHTML = `<div class="msg ${c}">${esc(t)}</div>`;
    $('pb-save').onclick = async () => { try { await api('postback_save', {}, { url: $('pb-u').value.trim(), eventUrl: $('pb-e').value.trim() }); msg('Saved ✓', 'ok'); } catch (e) { msg(e.message, 'err'); } };
    const test = async (which, partial) => { try {
      await api('postback_save', {}, { url: $('pb-u').value.trim(), eventUrl: $('pb-e').value.trim() });   // tests what is in the boxes
      const r = (await api('postback_test', {}, { which, partial })).result; msg(r.ok ? `Test sent ✓ Your server answered ${r.code} in ${r.ms} ms.` : `Test failed: ${r.code || ''} ${r.error || ''}`.trim(), r.ok ? 'ok' : 'err'); setTimeout(() => P.postback(), 1500); } catch (e) { msg(e.message, 'err'); } };
    $('pb-t1').onclick = () => test('url', false); $('pb-t2').onclick = () => test($('pb-e').value.trim() ? 'eventUrl' : 'url', true);
  },

  async finance() {
    let d; try { d = await api('finance'); } catch (e) { return fail(e); }
    const ST = { open: ['pe', 'This week'], net7: ['pe', 'Net-7'], due: ['ok', 'Due'], rollover: ['gr', 'Rolls over'], paid: ['ok', 'Paid'], none: ['gr', '—'] };
    const wk = w => { const a = new Date(w + 'T12:00:00Z'), b = new Date(a.getTime() + 6 * 864e5), f = x => x.toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' }); return f(a) + ' – ' + f(b); };
    const pct = Math.min(100, d.due / d.min * 100);
    $('app').innerHTML = `<div class="kpis">
        <div class="kpi money"><small>Due now</small><b>${money(d.due)}</b><span>${d.payable ? 'Will be paid in the next payout run' : d.due > 0 ? 'Below the ' + money(d.min) + ' minimum: rolls over' : 'Nothing due yet'}</span></div>
        <div class="kpi"><small>Balance</small><b>${money(d.balance)}</b><span>earned, not yet paid</span></div>
        <div class="kpi"><small>Total earned</small><b>${money(d.earned)}</b><span>approved sales</span></div>
        <div class="kpi"><small>Total paid</small><b>${money(d.paid)}</b><span>${d.payouts.length} payout${d.payouts.length === 1 ? '' : 's'}</span></div></div>
      <div class="card"><h3>Minimum payout <small>${money(d.due)} of ${money(d.min)}</small></h3><div class="bar"><i style="width:${pct}%"></i></div>
        <div class="muted" style="font-size:12.5px;margin-top:8px">Weekly payouts, Net-7 (weeks run Monday to Sunday, New York time), by Wire or USDT. ${d.method ? 'Your method: <b>' + esc(d.method.toUpperCase()) + '</b>.' : '<a href="/panel?p=settings">Add your payment details</a> to get paid.'}</div></div>
      <div class="card"><h3>Weekly statements</h3><div class="tw"><table><thead><tr><th>Week</th><th class="n">Sales</th><th class="n">Pending</th><th class="n">Declined</th><th class="n">Earned</th><th>Status</th><th>Due date</th></tr></thead><tbody>
        ${d.weeks.map(w => `<tr><td><b>${esc(wk(w.week))}</b></td><td class="n">${num(w.approved)}</td><td class="n">${num(w.pending)}${w.pendingUsd ? `<small>${money(w.pendingUsd)}</small>` : ''}</td><td class="n">${num(w.declined)}</td><td class="n"><b>${money(w.earned)}</b>${w.unpaid > 0 && w.unpaid < w.earned ? `<small>${money(w.unpaid)} unpaid</small>` : ''}</td><td><span class="pill ${(ST[w.status] || ST.none)[0]}">${(ST[w.status] || ST.none)[1]}</span></td><td>${w.earned ? esc(new Date(w.dueDate + 'T12:00:00Z').toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' })) : '—'}</td></tr>`).join('')}
      </tbody></table></div></div>
      <div class="card"><h3>Payouts</h3>${d.payouts.length ? `<table><thead><tr><th>Paid</th><th class="n">Amount</th><th>Method</th><th>Reference</th></tr></thead><tbody>${d.payouts.map(p => `<tr><td>${esc(tfmt(p.paidAt, { dateStyle: 'medium' }))}</td><td class="n"><b>${money(p.amount)}</b></td><td>${esc((p.method || '').toUpperCase())}</td><td class="mono" style="word-break:break-all">${esc(p.ref)}</td></tr>`).join('')}</tbody></table>` : '<div class="empty">No payouts yet.</div>'}</div>`;
  },

  async settings() {
    let d; try { d = await api('me'); } catch (e) { return fail(e); }
    const m = d.me, pay = m.payment || {}, det = pay.details || {};
    const inp = (id, label, val, ph, extra) => `<label class="f">${label}<input id="${id}" value="${esc(val || '')}" placeholder="${esc(ph || '')}" ${extra || ''}></label>`;
    $('app').innerHTML = `<div class="card"><h3>Profile</h3><div id="st-msg"></div>
        <div class="g2">${inp('st-name', 'Full name', m.name)}${inp('st-email', 'Email (login)', m.email, '', 'disabled')}</div>
        <div class="g3">${inp('st-tg', 'Telegram', m.telegram, '@yourname')}${inp('st-co', 'Company (optional)', m.company)}${inp('st-cty', 'Country', m.country)}</div>
        <label class="f">Time zone<input id="st-tz" list="tzl" value="${esc(m.timezone)}"><datalist id="tzl">${d.zones.map(z => `<option value="${esc(z)}">`).join('')}</datalist><small>Every time and date in your panel shows in this zone. Now: <b id="st-now"></b></small></label>
      </div>
      <div class="card"><h3>Payment details <small>Weekly · Net-7 · $1,000 minimum</small></h3>
        <label class="f">Method<select id="st-pm"><option value="">Choose…</option><option value="wire"${pay.method === 'wire' ? ' selected' : ''}>Wire transfer</option><option value="usdt"${pay.method === 'usdt' ? ' selected' : ''}>USDT</option></select></label>
        <div id="st-wire" class="g2">${inp('pw-beneficiary', 'Beneficiary name', det.beneficiary)}${inp('pw-bank', 'Bank name', det.bank)}${inp('pw-account', 'Account number / IBAN', det.account)}${inp('pw-swift', 'SWIFT / BIC', det.swift)}${inp('pw-bankAddress', 'Bank address', det.bankAddress)}${inp('pw-beneficiaryAddress', 'Beneficiary address', det.beneficiaryAddress)}</div>
        <div id="st-usdt" class="g2"><label class="f">Network<select id="pu-network">${['TRC20', 'ERC20', 'BEP20'].map(n => `<option${det.network === n ? ' selected' : ''}>${n}</option>`).join('')}</select></label>${inp('pu-address', 'Wallet address', det.address)}</div>
        <button class="btn" id="st-save">Save settings</button>
      </div>
      <div class="card"><h3>Change password</h3><div id="pw-msg"></div><div class="g3"><label class="f">Current password<input type="password" id="pw-c" autocomplete="current-password"></label><label class="f">New password<input type="password" id="pw-n" autocomplete="new-password"><small>At least 8 characters</small></label><label class="f">Repeat new password<input type="password" id="pw-r" autocomplete="new-password"></label></div><button class="btn ghost" id="pw-save">Change password</button></div>`;
    const sw = () => { const v = $('st-pm').value; $('st-wire').style.display = v === 'wire' ? '' : 'none'; $('st-usdt').style.display = v === 'usdt' ? '' : 'none'; };
    $('st-pm').onchange = sw; sw();
    const now = () => { try { $('st-now').textContent = new Date().toLocaleString('en-US', { timeZone: $('st-tz').value, dateStyle: 'medium', timeStyle: 'short' }); } catch (e) { $('st-now').textContent = 'unknown zone'; } };
    $('st-tz').oninput = now; now();
    const msg = (id, t, c) => { $(id).innerHTML = `<div class="msg ${c}">${esc(t)}</div>`; };
    $('st-save').onclick = async () => {
      const method = $('st-pm').value, p = {};
      if (method === 'wire') ['beneficiary', 'bank', 'account', 'swift', 'bankAddress', 'beneficiaryAddress'].forEach(k => p[k] = $('pw-' + k).value.trim());
      if (method === 'usdt') { p.network = $('pu-network').value; p.address = $('pu-address').value.trim(); }
      try {
        const r = await api('settings', {}, { name: $('st-name').value, telegram: $('st-tg').value, company: $('st-co').value, country: $('st-cty').value, timezone: $('st-tz').value.trim(), payMethod: method, pay: p });
        msg('st-msg', 'Saved ✓', 'ok'); if (r.me.timezone !== B.tz) setTimeout(() => location.reload(), 700); window.scrollTo(0, 0);
      } catch (e) { msg('st-msg', e.message, 'err'); window.scrollTo(0, 0); }
    };
    $('pw-save').onclick = async () => {
      if ($('pw-n').value !== $('pw-r').value) return msg('pw-msg', 'The new passwords do not match.', 'err');
      try { await api('password', {}, { current: $('pw-c').value, new: $('pw-n').value }); msg('pw-msg', 'Password changed ✓', 'ok'); ['pw-c', 'pw-n', 'pw-r'].forEach(i => $(i).value = ''); }
      catch (e) { msg('pw-msg', e.message, 'err'); }
    };
  },
};
function pager(d, page) {
  if (d.pages <= 1) return '';
  return `<div style="display:flex;gap:8px;align-items:center;justify-content:flex-end;margin-top:12px"><button class="btn sm ghost" ${d.page <= 1 ? 'disabled' : ''} onclick="P.${page}(${d.page - 1})">‹ Prev</button><span class="muted">Page ${d.page} of ${d.pages}</span><button class="btn sm ghost" ${d.page >= d.pages ? 'disabled' : ''} onclick="P.${page}(${d.page + 1})">Next ›</button></div>`;
}
P[B.page]();
</script>
</body></html>
