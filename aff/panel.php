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
<link rel="icon" type="image/svg+xml" href="/images/brand/favicon.svg?v=3"><link rel="icon" type="image/png" sizes="32x32" href="/images/brand/favicon-32.png?v=3">
<link rel="apple-touch-icon" href="/images/brand/icon-180.png?v=3">
<style>
  *{box-sizing:border-box}
  :root{--navy:#010b20;--navy2:#13204a;--teal:#018c96;--blue:#0054de;--grad:#0054de;--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--bg:#f3f6fb;--card:#fff;--green:#16a34a;--red:#dc2626;--amber:#d97706}
  body{margin:0;background:var(--bg);color:var(--ink);font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif}
  a{color:var(--blue);text-decoration:none} button,input,select,textarea{font:inherit;color:inherit}
  .side{position:fixed;inset:0 auto 0 0;width:244px;background:#fff;border-right:1px solid var(--line);color:#334155;display:flex;flex-direction:column;z-index:20}
  .side .lg{padding:20px 18px 14px;display:block} .side .lg img{width:100%;max-width:190px;height:auto;display:block}
  .nav{flex:1;overflow:auto;padding:6px 12px}
  .nav a{display:flex;align-items:center;gap:11px;padding:10px 12px;border-radius:5px;color:#334155;font-weight:500;margin-bottom:3px}
  .nav a:hover{background:#f1f5f9;color:var(--blue)} .nav a.on{background:var(--blue);color:#fff;font-weight:600}
  .nav svg,.ic{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:none}
  .me{border-top:1px solid var(--line);padding:14px;display:flex;align-items:center;gap:10px}
  .av{width:36px;height:36px;border-radius:50%;background:var(--grad);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex:none}
  .me b{display:block;font-size:13px;color:var(--navy);white-space:nowrap;overflow:hidden;text-overflow:ellipsis} .me small{color:var(--muted);font-size:11.5px}
  .me .who{flex:1;min-width:0} .me a.out{color:var(--muted);padding:6px;border-radius:8px} .me a.out:hover{background:#fef2f2;color:#dc2626}
  main{margin-left:244px;padding:24px 30px 60px;max-width:1360px}
  .top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px;flex-wrap:wrap}
  h1{font-size:22px;margin:0;letter-spacing:-.01em;color:var(--navy)} .top small{color:var(--muted)}
  .card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px 22px;margin-bottom:16px}
  .card h3{margin:0 0 12px;font-size:15px;color:var(--navy)} .card h3 small{font-weight:500;color:var(--muted);margin-left:6px;font-size:12px}
  .kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px}
  .kpi{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:14px 16px;position:relative;overflow:hidden}
  .kpi::before{content:'';position:absolute;inset:0 0 auto 0;height:3px;background:var(--grad)}
  .kpi small{display:block;color:var(--muted);font-weight:600;font-size:12px} .kpi b{display:block;font-size:24px;margin-top:4px;color:var(--navy);font-variant-numeric:tabular-nums} .kpi span{font-size:11.5px;color:var(--muted)}
  .kpi.money b{color:var(--blue)}
  .seg{display:inline-flex;background:#fff;border:1px solid var(--line);border-radius:6px;padding:3px;gap:2px;flex-wrap:wrap}
  .seg button{border:0;background:none;padding:7px 13px;border-radius:4px;cursor:pointer;color:#475569;font-weight:500}
  .seg button.on{background:var(--grad);color:#fff}
  table{width:100%;border-collapse:collapse} th{text-align:left;font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);font-weight:600;padding:9px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
  td{padding:10px;border-bottom:1px solid #eef2f7;vertical-align:top} td small{display:block;color:var(--muted);font-size:11.5px} .n{text-align:right;font-variant-numeric:tabular-nums} .tw{overflow-x:auto}
  .pill{display:inline-block;padding:2px 9px;border-radius:99px;font-size:11.5px;font-weight:600} .pill.ok{background:#dcfce7;color:#166534} .pill.pe{background:#fef3c7;color:#92400e} .pill.no{background:#fee2e2;color:#991b1b} .pill.ev{background:#e0f2fe;color:#075985} .pill.gr{background:#f1f5f9;color:#475569}
  .btn{display:inline-flex;align-items:center;gap:7px;border:0;border-radius:4px;padding:9px 15px;background:var(--grad);color:#fff;font-weight:600;cursor:pointer} .btn:disabled{opacity:.6;cursor:default}
  .btn.ghost{background:#fff;color:var(--navy);border:1px solid var(--line)} .btn.sm{padding:6px 11px;font-size:12.5px}
  label.f{display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:12px} label.f input,label.f select,label.f textarea{display:block;width:100%;margin-top:5px;padding:9px 11px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;outline:none}
  label.f input:focus,label.f select:focus{border-color:var(--blue);box-shadow:0 0 0 3px rgba(0,84,222,.14)} label.f small{display:block;font-weight:500;color:var(--muted);margin-top:4px}
  .g2{display:grid;grid-template-columns:1fr 1fr;gap:0 16px} .g3{display:grid;grid-template-columns:repeat(3,1fr);gap:0 14px}
  .muted{color:var(--muted)} .empty{color:var(--muted);text-align:center;padding:34px 10px}
  .msg{border-radius:10px;padding:10px 12px;font-size:13px;margin:0 0 12px} .msg.err{background:#fef2f2;color:#991b1b} .msg.ok{background:#f0fdf4;color:#166534} .msg.info{background:#eff6ff;color:#1e40af}
  .offers{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px}
  .oc{background:#fff;border:1px solid var(--line);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;transition:transform .15s,box-shadow .15s} .oc:hover{transform:translateY(-2px);box-shadow:0 14px 30px -18px rgba(11,21,51,.4)}
  .oc .im{height:150px;background:#f1f5fb;display:flex;align-items:center;justify-content:center} .oc .im img{max-height:130px;max-width:85%;object-fit:contain} .oc .im .ph{width:56px;height:56px;border-radius:14px;background:var(--grad);opacity:.35}
  .oc .bd{padding:13px 14px;display:flex;flex-direction:column;gap:8px;flex:1} .oc b{font-size:14px;color:var(--navy)} .oc .cpa{font-size:20px;font-weight:800;color:var(--blue)} .oc .cpa small{font-size:11px;color:var(--muted);font-weight:600}
  .oc .ft{margin-top:auto}
  .code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px;background:#010b20;color:#e2e8f0;border-radius:10px;padding:12px 14px;word-break:break-all;line-height:1.6}
  .mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px}
  .bar{height:10px;border-radius:99px;background:#e2e8f0;overflow:hidden} .bar i{display:block;height:100%;background:var(--grad);border-radius:99px}
  .chart{display:flex;align-items:flex-end;gap:3px;height:150px;padding-top:8px} .chart div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:2px;min-width:0;height:100%} .chart i{display:block;width:100%;background:var(--grad);border-radius:5px 5px 2px 2px;min-height:2px;opacity:.9} .chart span{font-size:9.5px;color:var(--muted);white-space:nowrap}
  .burger{display:none;border:1px solid var(--line);background:#fff;border-radius:10px;padding:7px 10px;cursor:pointer;margin-right:6px}
  .cb{position:relative;margin-top:5px} .cb-btn{display:block;width:100%;padding:9px 38px 9px 11px;border:1px solid #cbd5e1;border-radius:9px;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 13px center;text-align:left;cursor:pointer;font-weight:500}
  .cb.open .cb-btn,.cb-btn:focus{outline:none;border-color:var(--blue);box-shadow:0 0 0 3px rgba(0,84,222,.14)}
  .cb-pop{display:none;position:absolute;left:0;right:0;top:calc(100% + 6px);background:#fff;border:1px solid var(--line);border-radius:9px;box-shadow:0 16px 40px -12px rgba(15,23,42,.25);z-index:30;overflow:hidden} .cb.open .cb-pop{display:block}
  .cb-pop input{display:block;margin:8px;width:calc(100% - 16px);padding:8px 10px;border:1px solid #cbd5e1;border-radius:7px;outline:none} .cb-pop input:focus{border-color:var(--blue)}
  .cb-list{max-height:260px;overflow:auto;padding:0 6px 6px} .cb-list div{padding:7px 10px;border-radius:5px;cursor:pointer;font-weight:400} .cb-list div:hover,.cb-list div.hl{background:#eef4ff;color:var(--blue)} .cb-list div.sel{font-weight:600}
  .cb-list .gh{font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;cursor:default;padding:8px 10px 4px} .cb-list .gh:hover{background:none;color:var(--muted)} .cb-none{padding:12px;color:var(--muted)}
  label.f select{appearance:none;-webkit-appearance:none;padding-right:38px;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 13px center}
  .st-save{display:flex;gap:8px;margin-top:6px}
  .lb-code{font-size:13.5px;line-height:1.7} .lb-code .u-b{color:#cbd5e1} .lb-code .u-s{color:#64748b} .lb-code .u-k{color:#60a5fa;font-weight:600} .lb-code .u-k.own{color:#c4b5fd} .lb-code .u-m{color:#fbbf24;font-weight:600} .lb-code .u-v{color:#4ade80;font-weight:600} .lb-code .u-o{color:#c4b5fd;font-weight:600}
  .lb-leg{display:flex;flex-wrap:wrap;gap:14px;margin-top:8px;font-size:12px;color:var(--muted)} .lb-leg i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}
  .lb-leg i.u-b{background:#94a3b8} .lb-leg i.u-k{background:#60a5fa} .lb-leg i.u-m{background:#fbbf24} .lb-leg i.u-v{background:#4ade80} .lb-leg i.u-o{background:#c4b5fd}
  .pb-ro{margin-top:12px} .pb-ro small{display:block;font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:5px}
  .lp-list{list-style:none;margin:8px 0 0;padding:0;display:flex;flex-direction:column} .lp-list li{display:flex;align-items:center;gap:10px;padding:8px 0;border-top:1px dashed var(--line)} .lp-list li:first-child{border-top:0;padding-top:2px}
  .lp-list .lp-n{width:22px;height:22px;border-radius:50%;background:#eef4ff;color:var(--blue);font-size:11.5px;font-weight:700;display:flex;align-items:center;justify-content:center;flex:none} .lp-list b{flex:1;font-size:14px;margin:0!important} .lp-list a{font-size:12.5px;font-weight:600;white-space:nowrap}
  .oc-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:12px;color:var(--muted)} .oc-geo{display:inline-flex;align-items:center;gap:4px;border:1px solid var(--line);border-radius:99px;padding:2px 9px;color:var(--ink);font-weight:500} .oc-vn{font-weight:600}
  .oc-vars{display:flex;flex-wrap:wrap;gap:5px} .oc-vars span{font-size:11.5px;font-weight:600;color:var(--blue);background:#eef4ff;border-radius:4px;padding:3px 8px}
  .pvw{display:inline-flex;gap:6px;align-items:center} .pvw select{height:38px;padding:0 30px 0 10px;border:1px solid var(--line);border-radius:4px;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 10px center;appearance:none;-webkit-appearance:none}
  .oc{cursor:pointer}
  .modal-back{position:fixed;inset:0;background:rgba(1,11,32,.5);display:none;align-items:center;justify-content:center;padding:20px;z-index:60} .modal-back.on{display:flex}
  .modal{position:relative;background:#fff;border-radius:16px;width:720px;max-width:100%;max-height:92vh;overflow:auto;display:grid;grid-template-columns:300px 1fr;box-shadow:0 30px 80px -20px rgba(1,11,32,.5)}
  .modal .mx{position:absolute;top:10px;right:10px;border:0;background:#fff;border-radius:50%;width:32px;height:32px;cursor:pointer;color:var(--muted);font-size:15px;z-index:2} .modal .mx:hover{background:#f1f5f9;color:var(--ink)}
  .modal .mi{background:#f1f5fb;display:flex;align-items:center;justify-content:center;padding:24px;min-height:280px} .modal .mi img{max-width:100%;max-height:260px;object-fit:contain} .modal .mi .ph{width:90px;height:90px;border-radius:20px;background:var(--blue);opacity:.25}
  .modal .mb{padding:26px 26px 22px} .modal h2{margin:8px 0 16px;font-size:21px;color:var(--navy);letter-spacing:-.01em}
  .modal .mg{display:grid;grid-template-columns:1fr 1fr;gap:10px} .modal .mg>div{border:1px solid var(--line);border-radius:10px;padding:10px 12px;position:relative} .modal .mg small{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);font-weight:600} .modal .mg b{display:block;margin-top:3px;font-size:14.5px;color:var(--ink)}
  .modal .mg b.pay{font-size:20px;color:var(--blue)} .modal .mg b.pay span{font-size:11px;color:var(--muted)} .modal .cp{position:absolute;top:8px;right:8px;border:0;background:none;cursor:pointer;color:var(--muted);font-size:14px} .modal .cp:hover{color:var(--blue)}
  .modal .ma{display:flex;gap:8px;margin-top:18px;flex-wrap:wrap}
  .vchart{position:relative;display:flex;align-items:flex-end;gap:4px;height:240px;padding:10px 0 22px 18px;border-bottom:1px solid var(--line);background:linear-gradient(var(--line) 1px,transparent 1px) 0 10px/100% 50%} .vchart em{position:absolute;left:0;top:4px;font-style:normal;font-size:11px;color:var(--muted)}
  .vchart div{flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;position:relative;min-width:0} .vchart i{display:block;width:100%;background:var(--blue);border-radius:5px 5px 0 0} .vchart span{position:absolute;bottom:-20px;left:0;font-size:11px;color:var(--muted);white-space:nowrap}
  .brks{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:16px} .brks .card{margin:0} .bk{display:flex;align-items:baseline;gap:8px;margin-top:12px;font-size:14px} .bk span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap} .bk em{font-style:normal;font-size:12px;color:var(--muted);width:38px;text-align:right}
  .brk .bar{height:6px;margin-top:5px} .brk .bar i{background:var(--blue)} @media(max-width:900px){.brks{grid-template-columns:1fr}}
  .kpl{grid-template-columns:repeat(4,1fr)} .kpl .kpi{border-radius:14px;padding:16px 20px} .kpl .kpi::before{display:none} .kpl .kpi b{font-size:28px;margin:6px 0 4px} .kpl .kpi span{font-size:12.5px}
  @media(max-width:900px){.kpl{grid-template-columns:repeat(2,1fr)}}
  .ck-of{display:flex;align-items:center;gap:8px;white-space:nowrap} .ck-of img{width:34px;height:34px;object-fit:contain;border-radius:6px;background:#f1f5fb;flex:none}
  .modal.ckd{width:600px;display:block} .ck-r{cursor:pointer} .ck-r:hover td{background:#f8fafc}
  .kv{width:100%;border-collapse:collapse;font-size:13.5px} .kv th{text-align:left;font-weight:600;color:var(--muted);width:150px;padding:9px 10px 9px 0;border-bottom:1px solid var(--line);vertical-align:top} .kv td{padding:9px 0;border-bottom:1px solid var(--line);color:var(--ink)}
  @media(max-width:700px){.modal{grid-template-columns:1fr}.modal .mi{min-height:200px}}
  .tg-ban{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;border-left:4px solid var(--blue)} .tg-ban b{display:block;color:var(--navy)} .tg-ban span{color:var(--muted);font-size:13px}
  .tg-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap;color:var(--ink)}
  .toast{position:fixed;bottom:22px;left:50%;transform:translateX(-50%);background:var(--navy);color:#fff;padding:10px 16px;border-radius:10px;font-size:13px;z-index:50;opacity:0;transition:opacity .2s;pointer-events:none} .toast.on{opacity:1}
  @media(max-width:900px){.g2,.g3{grid-template-columns:1fr}}
  .scrim{display:none}
  .chart span{overflow:hidden;text-overflow:clip}
  @media(max-width:860px){.side{transform:translateX(-100%);transition:transform .2s}.open .side{transform:none;box-shadow:0 0 60px rgba(0,0,0,.35)}.open .scrim{display:block;position:fixed;inset:0;background:rgba(11,21,51,.45);z-index:15}main{margin-left:0;padding:16px 14px 50px}.burger{display:inline-block}.chart span{display:none}}
</style></head>
<body>
<aside class="side">
  <a class="lg" href="/panel"><img src="/images/brand/logo-900.png" alt="TopNotchAds"></a>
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
    // Apply = a request to our team (no chat): the offer shows "Pending approval" until the admin approves it in the CRM.
    const act = o => o.approved ? `<a class="btn sm" href="/panel?p=links&code=${encodeURIComponent(o.code)}">✓ Approved · Get link</a>`
      : o.request === 'pending' ? '<span class="pill pe" style="padding:6px 11px">⏳ Pending approval</span>'
      : `<button type="button" class="btn sm${o.request === 'rejected' ? ' ghost' : ''}" data-apply="${esc(o.pid)}">${o.request === 'rejected' ? 'Not approved · Apply again' : 'Apply'}</button>`;
    const apply = async (pid, b) => {
      if (b) { b.disabled = true; b.textContent = 'Sending…'; }
      try { await api('apply', {}, { pid }); const o = d.offers.find(x => x.pid === pid); if (o) o.request = 'pending'; toast('Request sent ✓ Our team will review it.'); draw(); if ($('ofm') && $('ofm').classList.contains('on') && o) view(o); }
      catch (e) { toast(e.message); if (b) { b.disabled = false; b.textContent = 'Apply'; } }
    };
    const draw = () => {
      const l = d.offers.filter(o => tab === 'all' || o.approved);
      $('tools').innerHTML = `<div class="seg" id="ot"><button type="button" data-t="all" class="${tab === 'all' ? 'on' : ''}">All Offers (${d.offers.length})</button><button type="button" data-t="approved" class="${tab === 'approved' ? 'on' : ''}">Approved Offers (${d.offers.filter(o => o.approved).length})</button></div>`;
      $('ot').onclick = e => { const b = e.target.closest('[data-t]'); if (b) { tab = b.dataset.t; draw(); } };
      $('app').innerHTML = l.length ? `<div class="offers">${l.map((o, i) => `<div class="oc" data-oi="${d.offers.indexOf(o)}" title="View offer"><div class="im">${o.image ? `<img src="${esc(o.image)}" alt="" loading="lazy">` : '<div class="ph"></div>'}</div>
        <div class="bd"><b>${esc(o.title)}</b><div class="cpa">${money(o.cpa)} <small>CPA</small></div>
        <div class="oc-meta"><span class="oc-geo" title="Allowed country">🇺🇸 ${esc(o.geo || 'United States')}</span>${(o.variations || []).length ? `<span class="oc-vn" title="Landing pages">${o.variations.length} landing page${o.variations.length > 1 ? 's' : ''}</span>` : ''}</div>
        ${(o.variations || []).length ? `<div class="oc-vars">${o.variations.map(v => `<span>${esc(v.name)}</span>`).join('')}</div>` : ''}
        <div class="ft">${act(o)}</div></div></div>`).join('')}</div>`
        : `<div class="card empty">${tab === 'approved' ? 'No approved offers yet. Pick one in All Offers and request approval.' : 'No offers right now. Check back soon.'}</div>`;
      $('app').onclick = e => { const ap = e.target.closest('[data-apply]'); if (ap) { apply(ap.dataset.apply, ap); return; } if (e.target.closest('a, button')) return; const c = e.target.closest('[data-oi]'); if (c) view(d.offers[+c.dataset.oi]); };
    };
    // Offer popup: big image, name, public offer ID, payout, GEO, caps, and Apply / Get link.
    const view = o => {
      let m = $('ofm'); if (!m) { document.body.insertAdjacentHTML('beforeend', '<div class="modal-back" id="ofm"><div class="modal"></div></div>'); m = $('ofm'); m.onclick = e => { if (e.target === m || e.target.closest('[data-x]')) m.classList.remove('on'); }; }
      const caps = [o.capDaily ? o.capDaily + ' sales / day' : '', o.capWeekly ? o.capWeekly + ' sales / week' : ''].filter(Boolean).join(' · ');
      m.firstChild.innerHTML = `<button class="mx" data-x aria-label="Close">✕</button>
        <div class="mi">${o.image ? `<img src="${esc(o.image)}" alt="">` : '<div class="ph"></div>'}</div>
        <div class="mb"><div class="mt">${o.approved ? '<span class="pill ok">Approved</span>' : o.paused ? '<span class="pill pe">Paused</span>' : o.request === 'pending' ? '<span class="pill pe">Pending approval</span>' : o.request === 'rejected' ? '<span class="pill no">Not approved</span>' : '<span class="pill gr">Not applied yet</span>'}</div>
          <h2>${esc(o.title)}</h2>
          <div class="mg"><div><small>Offer ID</small><b class="mono">${esc(o.pid)}</b><button class="cp" data-cp="${esc(o.pid)}" title="Copy">⧉</button></div><div><small>Payout</small><b class="pay">${money(o.cpa)} <span>CPA</span></b></div>
            <div><small>Allowed country</small><b>🇺🇸 ${esc(o.geo || 'United States')}</b></div><div><small>Caps</small><b>${esc(caps || (o.approved ? 'No cap' : '—'))}</b></div>
            ${o.terms ? `<div style="grid-column:1/-1"><small>Payout terms</small><b>${esc(o.terms)}</b></div>` : ''}
            ${o.restriction ? `<div style="grid-column:1/-1;border-color:#fecaca;background:#fef2f2"><small style="color:#b91c1c">Restriction</small><b style="color:#991b1b">⛔ ${esc(o.restriction)}</b></div>` : ''}
            ${(o.variations || []).length ? `<div style="grid-column:1/-1"><small>Landing pages (${o.variations.length})</small><ol class="lp-list">${o.variations.map((v, i) => `<li><span class="lp-n">${i + 1}</span><b>${esc(v.name)}</b><a href="/aff/api.php?a=preview&k=${encodeURIComponent(o.pid)}&v=${encodeURIComponent(v.key)}" target="_blank" rel="noopener noreferrer">Preview ↗</a></li>`).join('')}</ol></div>` : ''}</div>
          <div class="ma">${o.approved ? `<a class="btn" href="/panel?p=links&code=${encodeURIComponent(o.code)}">Get tracking link</a>` : `${o.request === 'pending' ? '<span class="btn" style="opacity:.6;cursor:default">⏳ Pending approval</span>' : `<button type="button" class="btn" data-apply="${esc(o.pid)}">${o.request === 'rejected' ? 'Apply again' : 'Apply for this offer'}</button>`}`}${(o.variations || []).length ? '' : `<a class="btn ghost" href="/aff/api.php?a=preview&k=${encodeURIComponent(o.pid)}" target="_blank" rel="noopener noreferrer">Preview ↗</a>`}</div>
          ${o.approved ? '' : '<p class="muted" style="font-size:12.5px;margin:12px 0 0">Our team reviews every request. Once approved, the offer moves to Approved Offers and you can get your tracking link.</p>'}</div>`;
      if ($('pv-v')) $('pv-v').onchange = () => { $('pv-a').href = '/aff/api.php?a=preview&k=' + encodeURIComponent(o.pid) + ($('pv-v').value ? '&v=' + encodeURIComponent($('pv-v').value) : ''); };
      m.firstChild.onclick = e => { const c = e.target.closest('[data-cp]'); if (c) copy(c.dataset.cp, 'Offer ID copied ✓'); const ap = e.target.closest('[data-apply]'); if (ap) apply(ap.dataset.apply, ap); };
      m.classList.add('on');
    };
    draw();
  },

  async links() {
    let d; try { d = await api('links'); } catch (e) { return fail(e); }
    if (!d.links.length) { $('app').innerHTML = '<div class="card empty">No approved offers yet. Request one in <a href="/panel?p=offers">Offers</a>; once approved it shows up here.</div>'; return; }
    const want = new URLSearchParams(location.search).get('code');
    const cur = d.links.find(x => x.code === want) || d.links[0];
    $('app').innerHTML = `<div class="card"><h3>Build your tracking link</h3>
      <div class="g3"><label class="f">Offer<select id="lb-o">${d.links.map(x => `<option value="${esc(x.code)}"${x.code === cur.code ? ' selected' : ''}>${esc(x.title)} · ${money(x.cpa)} CPA</option>`).join('')}</select></label>
      <label class="f">sub1 <small style="display:inline">(affiliate id)</small><span style="position:relative;display:block"><input value="${esc(d.affId)}" readonly style="background:var(--bg);color:var(--muted);cursor:not-allowed;padding-right:34px"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:var(--muted)"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span></label>
      <label class="f">sub2 <small style="display:inline">(click id, required: your tracker's macro)</small><input id="lb-c" value="{clickid}" placeholder="e.g. {clickid}"></label></div>
      <div class="g3">${[3, 4, 5].map(i => `<label class="f">sub${i}<input data-sub="${i}" placeholder="optional"></label>`).join('')}</div>
      <label class="f" id="lb-vw" style="display:none">Landing page<select id="lb-v"></select></label>
      <label class="f" id="lb-plw" style="display:none"><span style="display:flex;align-items:center;gap:8px;font-weight:500"><input type="checkbox" id="lb-pl" style="width:auto;margin:0"> Show the pre-lander first</span></label>
      <div class="code lb-code" id="lb-out"></div>

      <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap"><button class="btn" id="lb-copy">Copy link</button><span class="muted" id="lb-cap" style="align-self:center"></span></div></div>
      <div class="card"><h3>How it works</h3><div class="muted" style="font-size:13px;line-height:1.7">
        sub1 is your affiliate id. Put your tracker's click id macro in <b>sub2</b>. We send the click id back in your postback as <span class="mono">{click_id}</span>, together with sub1 to sub5.<br>
        Only US traffic is accepted. Set up your postback in <a href="/panel?p=postback">Postback</a> to get every partial and sale in real time.</div></div>`;
    const build = () => {
      const x = d.links.find(l => l.code === $('lb-o').value) || cur;
      $('lb-plw').style.display = x.prelander ? '' : 'none';
      const vs = x.variations || [];
      $('lb-vw').style.display = vs.length ? '' : 'none';
      if ($('lb-v').dataset.for !== x.code) { $('lb-v').dataset.for = x.code; $('lb-v').innerHTML = vs.map(v => `<option value="${esc(v.key)}">${esc(v.name)}</option>`).join(''); }
      const q = [['sub1', String(d.affId)], ['sub2', $('lb-c').value.trim()]];
      document.querySelectorAll('[data-sub]').forEach(i => { if (i.value.trim()) q.push(['sub' + i.dataset.sub, i.value.trim()]); });
      if (x.prelander && $('lb-pl').checked) q.push(['prelander', '1']);

      // Macros keep their braces readable; only other characters are encoded.
      const enc = v => encodeURIComponent(v).replace(/%7B/gi, '{').replace(/%7D/gi, '}').replace(/%5B/gi, '[').replace(/%5D/gi, ']').replace(/%25/g, '%');
      const qs = q.filter(([, v]) => v !== '').map(([k, v]) => k + '=' + enc(v)).join('&');
      const vsel = vs.find(v => v.key === $('lb-v').value);
      const url = d.base + ((vsel && vsel.code) || x.code) + (qs ? '?' + qs : '');   // each landing page has its own code
      // The link in colours: base, parameter names, macros (filled by your tracker), fixed values, and our own switches.
      const qi = url.indexOf('?');
      $('lb-out').innerHTML = `<span class="u-b">${esc(qi < 0 ? url : url.slice(0, qi))}</span>` + (qi < 0 ? '' : '<span class="u-s">?</span>' + url.slice(qi + 1).split('&').map(p => {
        const e = p.indexOf('='), k = p.slice(0, e), v = p.slice(e + 1), own = k === 'variant' || k === 'prelander';
        return `<span class="u-k${own ? ' own' : ''}">${esc(k)}</span><span class="u-s">=</span><span class="${own ? 'u-o' : /[{[%]/.test(v) ? 'u-m' : 'u-v'}">${esc(v)}</span>`;
      }).join('<span class="u-s">&amp;</span>'));
      $('lb-copy').dataset.u = url;
      $('lb-cap').textContent = [x.terms ? 'Payout terms ' + x.terms : '', x.capDaily ? 'Daily cap ' + x.capDaily + ' sales' : '', x.capWeekly ? 'Weekly cap ' + x.capWeekly + ' sales' : ''].filter(Boolean).join(' · ');
    };
    $('app').oninput = build; $('app').onchange = build; build();
    $('lb-copy').onclick = () => { if (!$('lb-c').value.trim()) { toast('Add your click id macro first'); return; } copy($('lb-copy').dataset.u, 'Link copied ✓'); };
  },

  async clicks(pg) {
    rangeBar(() => P.clicks(1));
    let d; try { d = await api('clicks', { range, page: pg || 1 }); } catch (e) { return fail(e); }
    const subs = s => Object.entries(s || {}).map(([k, v]) => `${esc(k)}=${esc(v)}`).join(' · ');
    const S = d.sum || {}, pct = (a, b) => (b ? Math.round(a / b * 100) : 0) + '%';
    $('app').innerHTML = `<div class="kpis kpl"><div class="kpi"><small>Total clicks</small><b>${num(d.total)}</b><span>${num(S.uniqueIps || 0)} unique IPs</span></div>
      <div class="kpi"><small>Blocked</small><b>${num(S.blocked || 0)}</b><span>${pct(S.blocked || 0, d.total)} of total</span></div>
      <div class="kpi"><small>Bots</small><b>${num(S.bots || 0)}</b><span>${pct(S.bots || 0, d.total)} of total</span></div>
      <div class="kpi"><small>Converted</small><b>${num(S.converted || 0)}</b><span>${pct(S.converted || 0, S.valid || 0)} of valid</span></div></div>
      ${(() => { const ch = S.chart || [], mx = Math.max(1, ...ch.map(x => x.valid)), hl = h => { h = +h; return (h % 12 || 12) + (h < 12 ? ' AM' : ' PM'); };
        return `<div class="card"><h3>Clicks over time <small>Valid clicks per ${S.byDay ? 'day' : 'hour'} · hover for blocked</small></h3><div class="vchart"><em>${mx}</em>${ch.map((x, i) => `<div title="${esc(S.byDay ? x.key : hl(x.key))}: ${x.valid} valid · ${x.blocked} blocked"><i style="height:${x.valid ? Math.max(3, Math.round(x.valid / mx * 100)) : 0}%"></i><span>${S.byDay ? esc(x.key.slice(5)) : (i % 2 ? '' : hl(x.key))}</span></div>`).join('')}</div></div>`; })()}
      ${(() => { const B = S.brk || {}, card = (t, sub, g, empty) => { const e = Object.entries(B[g] || {}), tot = e.reduce((a, [, n]) => a + n, 0);
          return `<div class="card brk"><h3>${t}${sub ? ` <small>${sub}</small>` : ''}</h3>${e.length ? e.map(([k, n]) => `<div class="bk"><span>${esc(k)}</span><b>${num(n)}</b><em>${Math.round(n / tot * 100)}%</em></div><div class="bar"><i style="width:${Math.round(n / tot * 100)}%"></i></div>`).join('') : `<div class="empty">${empty || 'No data.'}</div>`}</div>`; };
        return `<div class="brks">${card('Device', '', 'device')}${card('Operating system', '', 'os')}${card('Browser', '', 'browser')}${card('Opened in app', "Ad apps' in-app browsers", 'app')}${card('Top states', 'Valid clicks', 'states')}${card('Offers', '', 'offers')}${card('ISP', '', 'isp')}${card('Blocked reasons', '', 'blocked', 'Nothing blocked.')}${card('Bots', 'Not counted as valid', 'bots', 'No bots.')}</div>`; })()}
      <div class="card"><h3>Clicks <small>${num(d.total)} in this range</small></h3><div class="tw">${d.rows.length ? `<table><thead><tr><th>#</th><th>Time</th><th>Offer</th>${[1, 2, 3, 4, 5].map(i => `<th>sub${i}</th>`).join('')}<th>IP</th><th>Location</th><th>ISP</th><th>Device</th><th>Result</th></tr></thead><tbody>
      ${d.rows.map((c, i) => `<tr class="ck-r" data-i="${i}" title="Click for details"><td class="muted">${num((d.page - 1) * 50 + i + 1)}</td><td>${esc(tfmt(c.ts))}</td><td><span class="ck-of">${c.image ? `<img src="${esc(c.image)}" alt="" loading="lazy">` : ''}${esc(c.offer)}</span></td>${[1, 2, 3, 4, 5].map(i => `<td class="mono">${esc((c.subs || {})['sub' + i] || (i === 2 && c.clickId) || '—')}</td>`).join('')}
        <td><span class="mono">${esc((c.det || {}).ip || '—')}</span><small>${(c.det || {}).unique ? 'Unique' : 'Repeat'}</small></td>
        <td>${esc([c.city, c.region].filter(Boolean).join(', ') || '—')}<small>${esc(c.country || '')}${(c.det || {}).lang ? ' · ' + esc(c.det.lang.split(',')[0]) : ''}</small></td>
        <td>${esc((c.det || {}).isp || '—')}</td>
        <td>${esc(c.device)}${(c.det || {}).brand && c.det.brand !== '—' ? ' · ' + esc([c.det.brand, c.det.model].filter(Boolean).join(' ')) : ''}<small>${esc(c.os)} · ${esc((c.det || {}).browser || c.browser)}</small></td>
        <td><span class="pill ${c.result === 'Valid' ? 'ok' : c.result === 'Bot' ? 'gr' : 'no'}">${esc(c.result)}</span></td></tr>`).join('')}</tbody></table>` : '<div class="empty">No clicks in this range.</div>'}</div>${pager(d, 'clicks')}</div>`;
    document.querySelectorAll('.ck-r').forEach(tr => tr.onclick = () => P.clickInfo(d.rows[+tr.dataset.i]));
  },

  clickInfo(c) {
    let m = $('ckm'); if (!m) { document.body.insertAdjacentHTML('beforeend', '<div class="modal-back" id="ckm"><div class="modal ckd"></div></div>'); m = $('ckm'); m.onclick = e => { if (e.target === m || e.target.closest('[data-x]')) m.classList.remove('on'); }; }
    const t = c.det || {}, v = x => x === '' || x == null ? '<span class="muted">—</span>' : esc(x);
    const R = [['Time', esc(tfmt(c.ts))], ['Offer', v(c.offer)], ['Result', `<span class="pill ${c.result === 'Valid' ? 'ok' : c.result === 'Bot' ? 'gr' : 'no'}">${esc(c.result)}</span>`], ['Click ID', `<span class="mono">${v(c.clickId)}</span>`],
      ['Is unique', t.unique ? '<span class="pill ok">Yes</span>' : '<span class="pill gr">No</span>'], ['Referrer', `<span class="mono" style="word-break:break-all">${v(t.ref)}</span>`],
      ...[1, 2, 3, 4, 5].map(i => ['sub' + i, `<span class="mono">${v((c.subs || {})['sub' + i])}</span>`]),
      ['IP address', `<span class="mono">${v(t.ip)}</span>`], ['Browser', v(t.browser)], ['Brand', v(t.brand)], ['OS version', v(t.os)], ['Model', v(t.model)], ['Platform', v(t.platform)],
      ['Language', v(t.lang)], ['Device type', v(t.device)], ['City', v([t.city, t.region].filter(Boolean).join(', '))], ['Country', v(t.country)], ['ISP', v(t.isp)]];
    m.querySelector('.modal').innerHTML = `<button class="mx" data-x>✕</button><div class="mb" style="grid-column:1/-1"><h2>Click details</h2><table class="kv">${R.map(([k, x]) => `<tr><th>${k}</th><td>${x}</td></tr>`).join('')}</table></div>`;
    m.classList.add('on');
  },

  async conversions(pg, kind) {
    kind = kind === undefined ? (P._kind || '') : kind;
    rangeBar(() => P.conversions(1, kind));
    let d; try { d = await api('conversions', { range, page: pg || 1, kind }); } catch (e) { return fail(e); }
    P._kind = kind;
    const S = d.sum || {};
    $('app').innerHTML = `<div class="kpis"><div class="kpi"><small>Sales</small><b>${num(S.sales || 0)}</b><span>in this range</span></div>
      <div class="kpi"><small>Approved</small><b>${num(S.approved || 0)}</b><span>${num(S.pending || 0)} pending · ${num(S.declined || 0)} declined</span></div>
      <div class="kpi"><small>Partials</small><b>${num(S.partials || 0)}</b><span>form filled, bundle selected…</span></div>
      <div class="kpi money"><small>Earned</small><b>${money(S.earned || 0)}</b><span>approved sales</span></div></div>
      <div class="card"><h3 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">Conversions <small>${num(d.total)} in this range</small><span class="seg" id="ck" style="margin-left:auto">${[['', 'All'], ['sale', 'Sales'], ['event', 'Partials']].map(([k, l]) => `<button type="button" data-k="${k}" class="${k === kind ? 'on' : ''}">${l}</button>`).join('')}</span></h3><div class="tw">${d.rows.length ? `<table><thead><tr><th>Time</th><th>Offer</th><th>Type</th><th>Status</th><th class="n">Payout</th><th>Click ID · subs</th><th>Transaction</th></tr></thead><tbody>
      ${d.rows.map(c => `<tr><td>${esc(tfmt(c.ts))}${c.lastTs !== c.ts ? `<small>updated ${esc(tfmt(c.lastTs))}</small>` : ''}</td><td>${esc(c.offer)}</td><td>${c.kind === 'sale' ? '<b>Sale</b>' : `<span class="pill ev">${esc(evName(c.event))}</span>`}</td>
        <td>${c.kind === 'sale' ? pill(c.status) : '<span class="muted">—</span>'}</td><td class="n">${c.kind === 'sale' ? `<b>${money(c.payout)}</b>` : '—'}</td>
        <td><span class="mono">${esc(c.clickId || '—')}</span><small class="mono">${Object.entries(c.subs || {}).map(([k, v]) => esc(k + '=' + v)).join(' · ')}</small></td><td class="mono">${esc(c.id)}</td></tr>`).join('')}</tbody></table>` : '<div class="empty">No conversions in this range.</div>'}</div>${pager(d, 'conversions')}</div>`;
    $('ck').onclick = e => { const b = e.target.closest('[data-k]'); if (b) P.conversions(1, b.dataset.k); };
  },

  async postback() {
    let d; try { d = await api('postback'); } catch (e) { return fail(e); }
    const M = [['{click_id}', 'Your click id from the link'], ['{sub1} … {sub5}', 'Your sub ids from the link'], ['{status}', 'approved, pending or declined'], ['{event}', 'sale, lead (form filled) or bundle'], ['{payout}', 'Your payout for the sale (0 for partials)'], ['{txid}', 'Our id for this conversion'], ['{offer_id}', 'The offer code in your link'], ['{offer_name}', 'Offer name'], ['{currency}', 'USD']];
    $('app').innerHTML = `<div class="card"><h3>Your postback</h3>
      <div class="msg info">Your postback is set up by our team. Send your postback URL (with the macros below) in your Telegram group and we add it for you.</div>
      <div class="pb-ro"><small>Sales and status changes</small><div class="code">${esc(d.url || 'Not set yet')}</div></div>
      <div class="pb-ro"><small>Partials (form filled / bundle selected)</small><div class="code">${esc(d.eventUrl || (d.url ? 'Same as above' : 'Not set yet'))}</div></div></div>
      <div class="card"><h3>Macros</h3><table><tbody>${M.map(([k, v]) => `<tr><td class="mono" style="width:190px">${esc(k)}</td><td class="muted">${esc(v)}</td></tr>`).join('')}</tbody></table>
        <div class="pb-ro" style="margin-top:14px"><small>Example</small><div class="code">https://your-tracker.com/postback?cid={click_id}&amp;payout={payout}&amp;status={status}&amp;event={event}</div></div></div>
      <div class="card"><h3>Last sends</h3><div class="tw">${d.log.length ? `<table><thead><tr><th>Time</th><th>What</th><th>Result</th><th>URL</th></tr></thead><tbody>${d.log.map(r => `<tr><td>${esc(tfmt(r.ts))}</td><td>${esc(r.what)}</td><td><span class="pill ${r.ok ? 'ok' : 'no'}">${r.code || 'failed'}</span><small>${r.ms} ms${r.error ? ' · ' + esc(r.error) : ''}</small></td><td class="mono" style="word-break:break-all">${esc(r.url)}</td></tr>`).join('')}</tbody></table>` : '<div class="empty">Nothing sent yet.</div>'}</div></div>`;
  },

  async finance() {
    let d; try { d = await api('finance'); } catch (e) { return fail(e); }
    const T = d.terms || { cycle: 'weekly', net: 7, label: 'Weekly · Net-7' };
    const ST = { open: ['pe', 'Open'], net: ['pe', 'Net period'], due: ['ok', 'Due'], rollover: ['gr', 'Rolls over'], paid: ['ok', 'Paid'], none: ['gr', '—'] };
    const pct = Math.min(100, d.due / d.min * 100);
    $('app').innerHTML = `<div class="kpis">
        <div class="kpi money"><small>Due now</small><b>${money(d.due)}</b><span>${d.payable ? 'Will be paid in the next payout run' : d.due > 0 ? 'Below the ' + money(d.min) + ' minimum: rolls over' : 'Nothing due yet'}</span></div>
        <div class="kpi"><small>Balance</small><b>${money(d.balance)}</b><span>earned, not yet paid</span></div>
        <div class="kpi"><small>Total earned</small><b>${money(d.earned)}</b><span>approved sales</span></div>
        <div class="kpi"><small>Total paid</small><b>${money(d.paid)}</b><span>${d.payouts.length} payout${d.payouts.length === 1 ? '' : 's'}</span></div></div>
      <div class="card"><h3>Minimum payout <small>${money(d.due)} of ${money(d.min)}</small></h3><div class="bar"><i style="width:${pct}%"></i></div>
        <div class="muted" style="font-size:12.5px;margin-top:8px">Your payout terms: <b>${esc(T.label)}</b>${d.mixed ? ' (some offers have their own terms, shown per line below)' : ''} (${T.cycle === 'monthly' ? 'calendar months' : 'weeks Monday to Sunday'}, New York time; paid ${T.net} day${T.net === 1 ? '' : 's'} after each ${T.cycle === 'monthly' ? 'month' : 'week'} ends), by Wire or USDT. ${d.method ? 'Your method: <b>' + esc(d.method.toUpperCase()) + '</b>.' : '<a href="/panel?p=settings">Add your payment details</a> to get paid.'}</div></div>
      <div class="card"><h3>${T.cycle === 'monthly' ? 'Monthly' : 'Weekly'} statements</h3><div class="tw"><table><thead><tr><th>${d.mixed ? 'Period' : T.cycle === 'monthly' ? 'Month' : 'Week'}</th>${d.mixed ? '<th>Terms</th>' : ''}<th class="n">Sales</th><th class="n">Pending</th><th class="n">Declined</th><th class="n">Earned</th><th>Status</th><th>Due date</th></tr></thead><tbody>
        ${d.weeks.map(w => `<tr><td><b>${esc(w.label)}</b></td>${d.mixed ? `<td>${esc(w.terms)}</td>` : ''}<td class="n">${num(w.approved)}</td><td class="n">${num(w.pending)}${w.pendingUsd ? `<small>${money(w.pendingUsd)}</small>` : ''}</td><td class="n">${num(w.declined)}</td><td class="n"><b>${money(w.earned)}</b>${w.unpaid > 0 && w.unpaid < w.earned ? `<small>${money(w.unpaid)} unpaid</small>` : ''}</td><td><span class="pill ${(ST[w.status] || ST.none)[0]}">${(ST[w.status] || ST.none)[1]}</span></td><td>${w.earned ? esc(new Date(w.dueDate + 'T12:00:00Z').toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' })) : '—'}</td></tr>`).join('')}
      </tbody></table></div></div>
      <div class="card"><h3>Payouts</h3>${d.payouts.length ? `<table><thead><tr><th>Paid</th><th class="n">Amount</th><th>Method</th><th>Reference</th></tr></thead><tbody>${d.payouts.map(p => `<tr><td>${esc(tfmt(p.paidAt, { dateStyle: 'medium' }))}</td><td class="n"><b>${money(p.amount)}</b></td><td>${esc((p.method || '').toUpperCase())}</td><td class="mono" style="word-break:break-all">${esc(p.ref)}</td></tr>`).join('')}</tbody></table>` : '<div class="empty">No payouts yet.</div>'}</div>`;
  },

  async settings() {
    let d; try { d = await api('me'); } catch (e) { return fail(e); }
    const m = d.me, pay = m.payment || {}, det = pay.details || {};
    const inp = (id, label, val, ph, extra) => `<label class="f">${label}<input id="${id}" value="${esc(val || '')}" placeholder="${esc(ph || '')}" ${extra || ''}></label>`;
    $('app').innerHTML = `<div class="card"><h3>Profile</h3><div id="st-msg"></div>
        <div class="g2">${inp('st-name', 'Full name', m.name)}${inp('st-email', 'Email (login)', m.email, '', 'disabled')}</div>
        <div class="g3">${inp('st-tg', 'Telegram', m.telegram, '@yourname')}${inp('st-co', 'Company (optional)', m.company)}<label class="f">Country<select id="st-cty">${(d.countries || []).concat(d.countries && d.countries.includes(m.country) ? [] : [m.country]).filter(Boolean).map(c => `<option${c === m.country ? ' selected' : ''}>${esc(c)}</option>`).join('')}</select></label></div>
        <label class="f">Time zone<select id="st-tz">${(() => { const top = ['America/New_York', 'America/Chicago', 'America/Denver', 'America/Los_Angeles', 'Europe/London', 'Europe/Berlin', 'Asia/Dubai', 'Asia/Karachi', 'Asia/Kolkata', 'Asia/Manila', 'Australia/Sydney'].filter(z => d.zones.includes(z));
            const o = z => `<option value="${esc(z)}"${z === m.timezone ? ' selected' : ''}>${esc(z.replace(/_/g, ' '))}</option>`;
            return `<optgroup label="Popular">${top.map(o).join('')}</optgroup><optgroup label="All time zones">${d.zones.filter(z => !top.includes(z)).map(o).join('')}</optgroup>`; })()}</select><small>Every time and date in your panel shows in this zone. Now: <b id="st-now"></b></small></label>
        <div class="st-save" id="st-sv1" hidden><button class="btn" data-save>Save changes</button><button class="btn ghost" data-undo>Cancel</button></div>
      </div>
      <div class="card" id="st-pay"><h3>Payment details <small>Payout terms: ${esc((m.terms || {}).label || 'Weekly · Net-7')} · $1,000 minimum</small></h3><div id="st-pmsg"></div>
        <label class="f">Method<select id="st-pm"><option value="">Choose…</option><option value="wire"${pay.method === 'wire' ? ' selected' : ''}>Wire transfer</option><option value="usdt"${pay.method === 'usdt' ? ' selected' : ''}>USDT</option></select></label>
        <div id="st-wire" class="g2">${inp('pw-beneficiary', 'Beneficiary name', det.beneficiary)}${inp('pw-bank', 'Bank name', det.bank)}${inp('pw-account', 'Account number / IBAN', det.account)}${inp('pw-swift', 'SWIFT / BIC', det.swift)}${inp('pw-bankAddress', 'Bank address', det.bankAddress)}${inp('pw-beneficiaryAddress', 'Beneficiary address', det.beneficiaryAddress)}</div>
        <div id="st-usdt" class="g2"><label class="f">Network<select id="pu-network">${['TRC20', 'ERC20', 'BEP20'].map(n => `<option${det.network === n ? ' selected' : ''}>${n}</option>`).join('')}</select></label>${inp('pu-address', 'Wallet address', det.address)}</div>
        <div class="st-save" id="st-sv2" hidden><button class="btn" data-save>Save payment details</button><button class="btn ghost" data-undo>Cancel</button></div>
      </div>
      <div class="card"><h3>Change password</h3><div id="pw-msg"></div><div class="g3"><label class="f">Current password<input type="password" id="pw-c" autocomplete="off"></label><label class="f">New password<input type="password" id="pw-n" autocomplete="new-password"><small>At least 8 characters</small></label><label class="f">Repeat new password<input type="password" id="pw-r" autocomplete="new-password"></label></div><button class="btn ghost" id="pw-save">Change password</button></div>`;
    const sw = () => { const v = $('st-pm').value; $('st-wire').style.display = v === 'wire' ? '' : 'none'; $('st-usdt').style.display = v === 'usdt' ? '' : 'none'; };
    $('st-pm').onchange = sw; sw();
    const now = () => { try { $('st-now').textContent = new Date().toLocaleString('en-US', { timeZone: $('st-tz').value, dateStyle: 'medium', timeStyle: 'short' }); } catch (e) { $('st-now').textContent = 'unknown zone'; } };
    $('st-tz').onchange = now; now();
    cbEnhance($('st-tz')); cbEnhance($('st-cty'));
    const msg = (id, t, c) => { $(id).innerHTML = `<div class="msg ${c}">${esc(t)}</div>`; };
    // Save buttons show up only once something in that card changes.
    const cards = [[$('st-sv1').closest('.card'), $('st-sv1'), 'st-msg'], [$('st-pay'), $('st-sv2'), 'st-pmsg']];
    const snap = c => [...c.querySelectorAll('input:not([disabled]):not(.cb-q),select')].map(i => i.value).join('\u0001');
    cards.forEach(([c, bar]) => { c.dataset.orig = snap(c); const chk = () => { bar.hidden = snap(c) === c.dataset.orig; }; c.addEventListener('input', chk); c.addEventListener('change', chk); });
    cards.forEach(([c, bar, msgId]) => {
      bar.querySelector('[data-undo]').onclick = () => P.settings();
      bar.querySelector('[data-save]').onclick = () => save(msgId);
    });
    const save = async msgId => {
      const method = $('st-pm').value, p = {};
      if (method === 'wire') ['beneficiary', 'bank', 'account', 'swift', 'bankAddress', 'beneficiaryAddress'].forEach(k => p[k] = $('pw-' + k).value.trim());
      if (method === 'usdt') { p.network = $('pu-network').value; p.address = $('pu-address').value.trim(); }
      try {
        const r = await api('settings', {}, { name: $('st-name').value, telegram: $('st-tg').value, company: $('st-co').value, country: $('st-cty').value, timezone: $('st-tz').value.trim(), payMethod: method, pay: p });
        msg(msgId, 'Saved ✓', 'ok'); cards.forEach(([c, bar]) => { c.dataset.orig = snap(c); bar.hidden = true; });
        if (r.me.timezone !== B.tz) setTimeout(() => location.reload(), 700);
      } catch (e) { msg(msgId, e.message, 'err'); }
    };
    $('pw-save').onclick = async () => {
      if ($('pw-n').value !== $('pw-r').value) return msg('pw-msg', 'The new passwords do not match.', 'err');
      try { await api('password', {}, { current: $('pw-c').value, new: $('pw-n').value }); msg('pw-msg', 'Password changed ✓', 'ok'); ['pw-c', 'pw-n', 'pw-r'].forEach(i => $(i).value = ''); }
      catch (e) { msg('pw-msg', e.message, 'err'); }
    };
  },
};
// Searchable dropdown: the <select> stays the real value; this shows it with a search box.
function cbEnhance(sel) {
  if (!sel || sel.dataset.cb) return; sel.dataset.cb = 1;
  const w = document.createElement('div'); w.className = 'cb';
  w.innerHTML = '<button type="button" class="cb-btn"></button><div class="cb-pop"><input type="text" class="cb-q" placeholder="Search…" autocomplete="off"><div class="cb-list"></div></div>';
  sel.style.display = 'none'; sel.after(w);
  const btn = w.querySelector('.cb-btn'), q = w.querySelector('input'), list = w.querySelector('.cb-list');
  const items = []; [...sel.children].forEach(n => { if (n.tagName === 'OPTGROUP') { items.push({ g: n.label }); [...n.children].forEach(o => items.push({ v: o.value, t: o.textContent })); } else items.push({ v: n.value, t: n.textContent }); });
  const show = () => { const o = sel.selectedOptions[0]; btn.textContent = o ? o.textContent : 'Choose…'; };
  let hl = -1;
  const draw = () => { const f = q.value.trim().toLowerCase().replace(/_/g, ' '); let h = '', lastG = '';
    items.forEach(it => { if (it.g) { lastG = it.g; return; } if (f && !it.t.toLowerCase().includes(f)) return; if (!f && lastG) { h += '<div class="gh">' + esc(lastG) + '</div>'; lastG = ''; } h += `<div data-v="${esc(it.v)}" class="${it.v === sel.value ? 'sel' : ''}">${esc(it.t)}</div>`; });
    list.innerHTML = h || '<div class="cb-none">No match</div>'; hl = -1; };
  const open = o => { w.classList.toggle('open', o); if (o) { q.value = ''; draw(); q.focus(); const s = list.querySelector('.sel'); if (s) s.scrollIntoView({ block: 'center' }); } };
  const pick = v => { sel.value = v; sel.dispatchEvent(new Event('change', { bubbles: true })); show(); open(false); btn.focus(); };
  btn.onclick = () => open(!w.classList.contains('open'));
  w.addEventListener('click', e => { if (e.target !== btn) e.preventDefault(); });   // inside a <label>: clicks in the list must not re-press the button
  q.oninput = draw;
  q.onkeydown = e => { const opts = [...list.querySelectorAll('[data-v]')];
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); hl = Math.max(0, Math.min(opts.length - 1, hl + (e.key === 'ArrowDown' ? 1 : -1))); opts.forEach((o, i) => o.classList.toggle('hl', i === hl)); if (opts[hl]) opts[hl].scrollIntoView({ block: 'nearest' }); }
    else if (e.key === 'Enter') { e.preventDefault(); const o = opts[hl] || (opts.length === 1 ? opts[0] : null); if (o) pick(o.dataset.v); } else if (e.key === 'Escape') open(false); };
  list.onmousedown = e => { const o = e.target.closest('[data-v]'); if (o) { e.preventDefault(); pick(o.dataset.v); } };
  document.addEventListener('click', e => { if (!w.contains(e.target)) w.classList.remove('open'); });
  show();
}
function pager(d, page) {
  if (d.pages <= 1) return '';
  return `<div style="display:flex;gap:8px;align-items:center;justify-content:flex-end;margin-top:12px"><button class="btn sm ghost" ${d.page <= 1 ? 'disabled' : ''} onclick="P.${page}(${d.page - 1})">‹ Prev</button><span class="muted">Page ${d.page} of ${d.pages}</span><button class="btn sm ghost" ${d.page >= d.pages ? 'disabled' : ''} onclick="P.${page}(${d.page + 1})">Next ›</button></div>`;
}
P[B.page]();
</script>
</body></html>
