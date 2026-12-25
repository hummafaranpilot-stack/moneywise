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
  .rg-w{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end} .rg-c{display:inline-flex;align-items:center;gap:6px} .rg-c[hidden]{display:none} .rg-c input{height:36px;padding:0 8px;border:1px solid var(--line);border-radius:6px;background:#fff;font:inherit;font-size:13px} .rg-c .btn{padding:8px 14px}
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
  .oc{border-radius:8px} .oc .im{border-bottom:1px solid var(--line)}
  .oc-meta .oc-cc{font-size:12.5px;color:var(--ink);font-weight:700}
  .oc-t{display:flex;align-items:flex-start;justify-content:space-between;gap:8px} .oc-t b{font-size:16px;font-weight:800;letter-spacing:-.02em;line-height:1.25;color:var(--navy);font-family:ui-rounded,'SF Pro Rounded',system-ui,sans-serif}
  .oc-cpa{flex:none;text-align:right;font-size:17px;font-weight:800;color:var(--blue);letter-spacing:-.02em;line-height:1.1;font-variant-numeric:tabular-nums} .oc-cpa small{display:block;font-size:9.5px;font-weight:700;letter-spacing:.08em;color:var(--muted)}
  .oc-lp{width:100%;border-collapse:collapse;border:1px solid var(--line);border-radius:6px;overflow:hidden;border-style:hidden;box-shadow:0 0 0 1px var(--line);font-size:12px}
  .oc-lp th{background:#f8fafc;text-transform:uppercase;letter-spacing:.05em;font-size:10px;padding:6px 8px;color:var(--muted)} .oc-lp th span{float:right;color:var(--blue)}
  .oc-lp td{padding:5px 8px;border-top:1px solid #eef2f7;color:var(--ink);font-weight:500} .oc-lp td:first-child{width:18px;color:var(--muted);font-variant-numeric:tabular-nums}
  .oc .ft .oc-pend{display:flex;justify-content:center;padding:9px 12px;border-radius:6px;font-size:13px}
  .oc .ft .btn{display:flex;width:100%;justify-content:center;align-items:center;gap:6px;border-radius:6px;padding:9px 12px;font-size:13px;font-weight:700}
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
  .ckp{font-size:13px} .ckp .card{padding:14px 16px;margin-bottom:12px;border-radius:12px} .ckp .card h3{font-size:14px;margin:0 0 6px} .ckp .card h3 small{font-size:11.5px}
  .ckp .kpis{gap:10px;margin-bottom:12px} .ckp .kpi{padding:10px 14px;border-radius:12px} .ckp .kpi small{font-size:11.5px} .ckp .kpi b{font-size:20px;margin:2px 0} .ckp .kpi span{font-size:11.5px}
  .ckp .vchart{height:120px;padding-bottom:18px} .ckp .vchart span{font-size:10px;bottom:-17px}
  .ckp .brks{gap:12px;margin-bottom:12px} .ckp .bk{font-size:12.5px;margin-top:8px} .ckp .bk em{font-size:11px} .ckp .brk .bar{height:4px;margin-top:4px} .ckp .brk .empty{padding:12px 6px;font-size:12px}
  .ckp th{font-size:10.5px;padding:7px 8px} .ckp td{padding:7px 8px;font-size:12.5px} .ckp td small{font-size:11px} .ckp .ck-of img{width:26px;height:26px} .ckp .br-ic,.ckp .br-ic svg{width:22px;height:22px} .ckp .ck-dv>svg{width:16px;height:16px}
  .kpl.k6{grid-template-columns:repeat(6,1fr)} @media(max-width:1200px){.kpl.k6{grid-template-columns:repeat(3,1fr)}}
  .dch{margin-top:10px} .dch+.dch{margin-top:22px} .dch-h{display:flex;align-items:center;gap:14px;font-size:13px;color:var(--muted);margin-bottom:6px} .dch-h b{color:var(--ink);font-size:14px} .dch-h i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:5px;vertical-align:-1px} .dch-h em{margin-left:auto;font-style:normal}
  .dch-g{position:relative;display:flex;align-items:stretch;height:150px;margin-bottom:22px;border-bottom:1px solid var(--line);background:linear-gradient(var(--line) 1px,transparent 1px) 0 0/100% 50%} .dch-g>small{position:absolute;left:0;top:-2px;font-size:10.5px;color:var(--muted)}
  .dch-c{flex:1;position:relative;display:flex;flex-direction:column;min-width:0;cursor:default} .dch-c:hover::before{content:'';position:absolute;top:0;bottom:0;left:50%;border-left:1px dashed #94a3b8;pointer-events:none} .dch-s{position:absolute;inset:0;width:100%;height:100%;overflow:visible;pointer-events:none}
  .dch-c>b{position:absolute;z-index:2;left:50%;width:8px;height:8px;margin:0 0 -4px -4px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1px var(--blue);display:none} .dch-c:hover>b{display:block}
  .dch-c>span{position:absolute;top:100%;left:50%;transform:translateX(-50%);margin-top:5px;font-size:10.5px;color:var(--muted);white-space:nowrap}
  .dch-c:hover::after{content:attr(data-t);position:absolute;bottom:calc(100% + 6px);left:50%;transform:translateX(-50%);background:#010b20;color:#fff;font-size:12px;padding:6px 10px;border-radius:6px;white-space:nowrap;z-index:5;pointer-events:none}
  .dch-c:first-child:hover::after{left:0;transform:none} .dch-c:last-child:hover::after{left:auto;right:0;transform:none}
  .kpl{grid-template-columns:repeat(4,1fr)} .kpl .kpi{border-radius:14px;padding:16px 20px} .kpl .kpi::before{display:none} .kpl .kpi b{font-size:28px;margin:6px 0 4px} .kpl .kpi span{font-size:12.5px}
  @media(max-width:900px){.kpl{grid-template-columns:repeat(2,1fr)}}
  .br-ic{display:inline-grid;place-items:center;width:30px;height:30px;border-radius:8px} .br-ic svg{width:28px;height:28px;display:block}
  .ck-dv{display:flex;align-items:center;gap:10px} .ck-dv>svg{width:20px;height:20px;color:var(--muted);flex:none} .ck-dv small{display:block}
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
  if (q && q.range === 'custom') q = Object.assign({ from: sessionStorage.getItem('tna-from') || '', to: sessionStorage.getItem('tna-to') || '' }, q);
  const r = await fetch('/aff/api.php?' + new URLSearchParams(Object.assign({ a }, q || {})), body ? { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': B.csrf }, body: JSON.stringify(body) } : {});
  if (r.status === 401) { location.href = '/login'; throw new Error('Logged out'); }
  const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'Something went wrong (' + r.status + ')'); return j;
}
const RANGES = [['today', 'Today'], ['yesterday', 'Yesterday'], ['this_week', 'This week'], ['last_week', 'Last week'], ['7d', '7 days'], ['30d', '30 days'], ['custom', 'Custom']];
let range = sessionStorage.getItem('tna-range') || 'today';
function rangeBar(onPick) {
  if (!RANGES.some(([k]) => k === range)) range = 'today';
  const ymd = d => d.toISOString().slice(0, 10), td = new Date();
  if (!sessionStorage.getItem('tna-to')) { sessionStorage.setItem('tna-to', ymd(td)); sessionStorage.setItem('tna-from', ymd(new Date(td - 6 * 864e5))); }
  $('tools').innerHTML = `<div class="rg-w"><span class="rg-c" id="rgc"${range === 'custom' ? '' : ' hidden'}><input type="date" id="rgf" value="${sessionStorage.getItem('tna-from')}"><span class="muted">to</span><input type="date" id="rgt" value="${sessionStorage.getItem('tna-to')}"><button type="button" class="btn" id="rga">Apply</button></span>
    <div class="seg" id="rg">${RANGES.map(([k, l]) => `<button type="button" data-r="${k}" class="${k === range ? 'on' : ''}">${l}</button>`).join('')}</div></div>`;
  $('rg').onclick = e => { const b = e.target.closest('[data-r]'); if (!b) return; range = b.dataset.r; sessionStorage.setItem('tna-range', range); document.querySelectorAll('#rg button').forEach(x => x.classList.toggle('on', x === b)); $('rgc').hidden = range !== 'custom'; onPick(); };
  $('rga').onclick = () => { if (!$('rgf').value || !$('rgt').value) return; sessionStorage.setItem('tna-from', $('rgf').value); sessionStorage.setItem('tna-to', $('rgt').value); onPick(); };
}
const fail = e => { $('app').innerHTML = `<div class="msg err">${esc(e.message)}</div>`; };

// ---------- pages ----------
const BR = {
    facebook: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#0866FF"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z"/></g></svg>',
    instagram: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#E1306C"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M7.0301.084c-1.2768.0602-2.1487.264-2.911.5634-.7888.3075-1.4575.72-2.1228 1.3877-.6652.6677-1.075 1.3368-1.3802 2.127-.2954.7638-.4956 1.6365-.552 2.914-.0564 1.2775-.0689 1.6882-.0626 4.947.0062 3.2586.0206 3.6671.0825 4.9473.061 1.2765.264 2.1482.5635 2.9107.308.7889.72 1.4573 1.388 2.1228.6679.6655 1.3365 1.0743 2.1285 1.38.7632.295 1.6361.4961 2.9134.552 1.2773.056 1.6884.069 4.9462.0627 3.2578-.0062 3.668-.0207 4.9478-.0814 1.28-.0607 2.147-.2652 2.9098-.5633.7889-.3086 1.4578-.72 2.1228-1.3881.665-.6682 1.0745-1.3378 1.3795-2.1284.2957-.7632.4966-1.636.552-2.9124.056-1.2809.0692-1.6898.063-4.948-.0063-3.2583-.021-3.6668-.0817-4.9465-.0607-1.2797-.264-2.1487-.5633-2.9117-.3084-.7889-.72-1.4568-1.3876-2.1228C21.2982 1.33 20.628.9208 19.8378.6165 19.074.321 18.2017.1197 16.9244.0645 15.6471.0093 15.236-.005 11.977.0014 8.718.0076 8.31.0215 7.0301.0839m.1402 21.6932c-1.17-.0509-1.8053-.2453-2.2287-.408-.5606-.216-.96-.4771-1.3819-.895-.422-.4178-.6811-.8186-.9-1.378-.1644-.4234-.3624-1.058-.4171-2.228-.0595-1.2645-.072-1.6442-.079-4.848-.007-3.2037.0053-3.583.0607-4.848.05-1.169.2456-1.805.408-2.2282.216-.5613.4762-.96.895-1.3816.4188-.4217.8184-.6814 1.3783-.9003.423-.1651 1.0575-.3614 2.227-.4171 1.2655-.06 1.6447-.072 4.848-.079 3.2033-.007 3.5835.005 4.8495.0608 1.169.0508 1.8053.2445 2.228.408.5608.216.96.4754 1.3816.895.4217.4194.6816.8176.9005 1.3787.1653.4217.3617 1.056.4169 2.2263.0602 1.2655.0739 1.645.0796 4.848.0058 3.203-.0055 3.5834-.061 4.848-.051 1.17-.245 1.8055-.408 2.2294-.216.5604-.4763.96-.8954 1.3814-.419.4215-.8181.6811-1.3783.9-.4224.1649-1.0577.3617-2.2262.4174-1.2656.0595-1.6448.072-4.8493.079-3.2045.007-3.5825-.006-4.848-.0608M16.953 5.5864A1.44 1.44 0 1 0 18.39 4.144a1.44 1.44 0 0 0-1.437 1.4424M5.8385 12.012c.0067 3.4032 2.7706 6.1557 6.173 6.1493 3.4026-.0065 6.157-2.7701 6.1506-6.1733-.0065-3.4032-2.771-6.1565-6.174-6.1498-3.403.0067-6.156 2.771-6.1496 6.1738M8 12.0077a4 4 0 1 1 4.008 3.9921A3.9996 3.9996 0 0 1 8 12.0077"/></g></svg>',
    messenger: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#0084FF"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12 0C5.24 0 0 4.952 0 11.64c0 3.499 1.434 6.521 3.769 8.61a.96.96 0 0 1 .323.683l.065 2.135a.96.96 0 0 0 1.347.85l2.381-1.053a.96.96 0 0 1 .641-.046A13 13 0 0 0 12 23.28c6.76 0 12-4.952 12-11.64S18.76 0 12 0m6.806 7.44c.522-.03.971.567.63 1.094l-4.178 6.457a.707.707 0 0 1-.977.208l-3.87-2.504a.44.44 0 0 0-.49.007l-4.363 3.01c-.637.438-1.415-.317-.995-.966l4.179-6.457a.706.706 0 0 1 .977-.21l3.87 2.505c.15.097.344.094.491-.007l4.362-3.008a.7.7 0 0 1 .364-.13"/></g></svg>',
    safari: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#006CFF"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0zm-.004.953h.006c.063 0 .113.05.113.113v1.842c0 .063-.05.113-.113.113h-.006a.112.112 0 0 1-.113-.113V1.066c0-.063.05-.113.113-.113zm-.941.041c.056.001.104.046.11.104l.077.918a.112.112 0 0 1-.101.12h-.01a.11.11 0 0 1-.12-.1l-.08-.919a.112.112 0 0 1 .102-.12h.01l.012-.003zm1.892 0H12.965a.113.113 0 0 1 .103.121l-.08.92a.111.111 0 0 1-.12.102h-.009a.111.111 0 0 1-.101-.121l.078-.92a.112.112 0 0 1 .111-.102zm-2.838.123a.11.11 0 0 1 .106.092l.32 1.818c.01.06-.03.119-.09.13l-.01.001a.111.111 0 0 1-.128-.09l-.32-1.818a.111.111 0 0 1 .09-.129l.01-.002a.103.103 0 0 1 .022-.002zm3.784.002h.021l.008.002c.061.01.102.07.092.131l-.32 1.814c-.011.062-.07.101-.132.09h-.005a.113.113 0 0 1-.092-.13l.32-1.815a.111.111 0 0 1 .108-.092zm-4.715.203c.048.002.09.035.103.084l.239.893a.112.112 0 0 1-.079.139l-.005.001a.114.114 0 0 1-.14-.08l-.237-.894a.11.11 0 0 1 .078-.137l.006-.002a.123.123 0 0 1 .035-.004zm5.644 0a.11.11 0 0 1 .033.004l.006.002c.06.016.097.079.08.139l-.24.892a.112.112 0 0 1-.137.08l-.005-.002a.114.114 0 0 1-.08-.138l.24-.893a.112.112 0 0 1 .103-.084zm-6.562.285a.11.11 0 0 1 .107.073L9 3.42a.107.107 0 0 1-.064.139l-.012.005a.11.11 0 0 1-.14-.066L8.15 1.76a.11.11 0 0 1 .065-.14l.014-.005a.106.106 0 0 1 .03-.008zm7.469.002c.014 0 .028.001.042.006l.012.006c.057.02.087.082.067.139l-.633 1.738a.11.11 0 0 1-.14.066l-.013-.003A.11.11 0 0 1 15 3.42l.633-1.738a.108.108 0 0 1 .096-.073zm-8.352.366a.112.112 0 0 1 .105.064l.393.838a.112.112 0 0 1-.055.148l-.008.004a.11.11 0 0 1-.146-.054l-.395-.838a.112.112 0 0 1 .055-.149l.008-.004a.11.11 0 0 1 .043-.01zm9.246 0a.11.11 0 0 1 .043.01l.006.003a.11.11 0 0 1 .053.149l-.391.838a.112.112 0 0 1-.148.054l-.006-.002a.112.112 0 0 1-.055-.148l.393-.84a.112.112 0 0 1 .105-.064zm-10.092.44c.04-.002.08.018.102.056l.922 1.597a.113.113 0 0 1-.041.155l-.006.002a.113.113 0 0 1-.154-.041l-.922-1.598a.113.113 0 0 1 .04-.154l.007-.002a.11.11 0 0 1 .052-.016zm10.94.001c.018 0 .035.004.052.014l.004.002a.114.114 0 0 1 .041.156l-.923 1.596a.114.114 0 0 1-.157.04l-.004-.001a.112.112 0 0 1-.04-.155l.925-1.595a.113.113 0 0 1 .102-.057zM5.729 2.93a.11.11 0 0 1 .093.047l.532.753a.114.114 0 0 1-.028.159l-.004.002a.114.114 0 0 1-.158-.028l-.531-.752a.114.114 0 0 1 .027-.158l.006-.002a.113.113 0 0 1 .063-.021zm12.542 0a.11.11 0 0 1 .063.02l.006.003a.112.112 0 0 1 .027.156l-.531.756a.112.112 0 0 1-.156.028l-.006-.004a.112.112 0 0 1-.028-.157l.532-.755a.11.11 0 0 1 .093-.047zm.747.578a.11.11 0 0 1 .08.027l.006.004c.047.04.053.111.013.158L17.932 5.11a.11.11 0 0 1-.157.016l-.005-.006a.11.11 0 0 1-.014-.156l1.185-1.414a.114.114 0 0 1 .077-.041zM4.984 3.51a.11.11 0 0 1 .077.039L6.244 4.96a.112.112 0 0 1-.014.158l-.003.004a.112.112 0 0 1-.159-.014L4.883 3.697a.112.112 0 0 1 .013-.158l.006-.004a.111.111 0 0 1 .082-.025zm-.714.64c.027 0 .055.01.076.032l.658.66a.107.107 0 0 1 0 .152l-.01.01a.107.107 0 0 1-.152 0l-.66-.658a.11.11 0 0 1 0-.155l.01-.01a.111.111 0 0 1 .078-.03zm15.462 0c.028 0 .055.01.077.032l.007.007a.109.109 0 0 1 0 .155l-.658.66a.109.109 0 0 1-.154 0l-.008-.008a.109.109 0 0 1 0-.154l.658-.66a.11.11 0 0 1 .078-.032zm.707.66c.038 0 .071.02.092.075a.112.112 0 0 1-.023.117l-7.606 8.08c-3.084 2.024-6.149 4.04-9.222 6.05-.078.051-.17.082-.211-.028a.112.112 0 0 1 .023-.118l7.594-8.08c3.084-2.023 6.161-4.039 9.234-6.049a.247.247 0 0 1 .12-.046zm-16.824.045a.109.109 0 0 1 .08.026l1.416 1.187a.11.11 0 0 1 .014.157l-.006.005a.11.11 0 0 1-.156.014L3.549 5.057a.109.109 0 0 1-.014-.155l.006-.007a.108.108 0 0 1 .074-.04zm17.336.756c.036 0 .072.017.094.05l.004.003a.114.114 0 0 1-.028.158l-.753.53a.112.112 0 0 1-.157-.028l-.004-.004a.114.114 0 0 1 .028-.158l.754-.53a.113.113 0 0 1 .062-.02zm-17.904.002c.02 0 .042.007.06.02l.76.531c.05.035.06.103.026.152l-.006.01a.109.109 0 0 1-.153.026l-.76-.532a.109.109 0 0 1-.025-.152l.006-.01a.108.108 0 0 1 .092-.045zm-.512.803c.018 0 .036.006.053.016l1.596.923a.111.111 0 0 1 .04.153l-.003.006a.111.111 0 0 1-.153.04L2.473 6.63a.111.111 0 0 1-.041-.152l.004-.006a.11.11 0 0 1 .1-.055zm18.932 0a.11.11 0 0 1 .1.055l.001.004a.113.113 0 0 1-.04.154l-1.596.926a.113.113 0 0 1-.155-.041l-.002-.004a.113.113 0 0 1 .041-.155l1.596-.925a.115.115 0 0 1 .055-.014zm-19.373.846c.014 0 .029.003.043.01l.838.392a.11.11 0 0 1 .052.147l-.004.01a.11.11 0 0 1-.146.052l-.838-.393a.11.11 0 0 1-.053-.146l.004-.01a.109.109 0 0 1 .104-.062zm19.81.002a.11.11 0 0 1 .106.062l.002.008a.11.11 0 0 1-.053.146l-.838.393a.11.11 0 0 1-.146-.053l-.004-.008a.11.11 0 0 1 .052-.146l.838-.393a.11.11 0 0 1 .043-.01zm-20.183.88c.014 0 .028.001.043.006l1.732.631a.112.112 0 0 1 .067.145l-.002.006a.11.11 0 0 1-.143.066l-1.732-.63a.113.113 0 0 1-.069-.145l.002-.004a.115.115 0 0 1 .102-.074zm20.549 0a.113.113 0 0 1 .11.075l.003.004a.115.115 0 0 1-.069.146l-1.732.629a.112.112 0 0 1-.145-.066l-.001-.006a.113.113 0 0 1 .068-.145l1.732-.63a.11.11 0 0 1 .034-.006zm-20.836.909a.11.11 0 0 1 .033.004l.892.24c.06.016.096.077.08.137l-.002.007a.11.11 0 0 1-.136.079l-.895-.239a.113.113 0 0 1-.078-.138l.002-.006a.113.113 0 0 1 .104-.084zm21.13.002a.115.115 0 0 1 .106.084v.004a.112.112 0 0 1-.078.138l-.893.239a.112.112 0 0 1-.138-.079v-.005a.112.112 0 0 1 .078-.14l.892-.237a.11.11 0 0 1 .033-.004zm-21.335.93.023.001 1.814.323c.062.01.101.069.09.13v.006a.111.111 0 0 1-.13.09l-1.815-.322a.113.113 0 0 1-.092-.131l.002-.006a.11.11 0 0 1 .108-.092zm21.519.001h.022c.052.002.1.038.109.092v.006c.01.062-.03.12-.092.13l-1.814.321a.113.113 0 0 1-.131-.092v-.005a.113.113 0 0 1 .092-.131l1.814-.32zm-21.644.944h.011l.922.084a.11.11 0 0 1 .102.119l-.002.01a.11.11 0 0 1-.121.1l-.922-.083a.11.11 0 0 1-.1-.12v-.009a.111.111 0 0 1 .11-.101zm21.779.002h.012c.056 0 .106.043.11.101v.008a.111.111 0 0 1-.1.121l-.923.08a.111.111 0 0 1-.12-.101v-.008a.111.111 0 0 1 .1-.121l.92-.08zm-11.82.73L6.091 16.95c2.02-1.324 4.039-2.646 6.066-3.976l-1.095-1.31zm11.87.219c.063 0 .114.05.114.113v.004c0 .063-.05.113-.113.113l-1.844.004a.113.113 0 0 1-.113-.113v-.004c0-.063.05-.113.113-.113l1.844-.004zm-21.869.002h1.844c.062 0 .112.05.112.111v.008c0 .062-.05.111-.112.111H1.064a.111.111 0 0 1-.11-.111v-.008c0-.061.049-.111.11-.111zm.952.875h.011a.11.11 0 0 1 .11.101v.006a.111.111 0 0 1-.102.121l-.922.08a.11.11 0 0 1-.119-.101l-.002-.006a.111.111 0 0 1 .102-.121l.922-.08zm19.955 0h.011l.922.08a.11.11 0 0 1 .102.119v.008a.112.112 0 0 1-.121.101l-.922-.08a.11.11 0 0 1-.102-.119v-.008a.111.111 0 0 1 .11-.101zm-18.924.705c.053.001.098.04.107.094l.002.004c.011.061-.03.12-.092.13l-1.812.32a.113.113 0 0 1-.13-.091v-.004a.115.115 0 0 1 .09-.133l1.811-.318a.117.117 0 0 1 .024-.002zm17.902 0c.008 0 .016 0 .024.002l1.816.32c.061.011.1.07.09.131v.004a.113.113 0 0 1-.131.092l-1.816-.32a.112.112 0 0 1-.09-.131v-.004a.113.113 0 0 1 .107-.094zM2.332 14.477a.11.11 0 0 1 .104.082l.002.005c.016.06-.02.121-.08.137l-.891.24a.112.112 0 0 1-.137-.08l-.002-.006a.112.112 0 0 1 .08-.136l.89-.239a.112.112 0 0 1 .034-.003zm19.332 0c.011 0 .024 0 .035.003l.893.239c.06.016.096.077.08.136l-.002.006a.111.111 0 0 1-.137.078l-.894-.238a.111.111 0 0 1-.078-.137l.002-.005a.109.109 0 0 1 .101-.082zm-18.213.517a.11.11 0 0 1 .11.074l.002.004a.112.112 0 0 1-.067.145l-1.732.63a.113.113 0 0 1-.145-.068l-.002-.004a.113.113 0 0 1 .069-.144L3.418 15a.11.11 0 0 1 .033-.006zm17.086 0c.015 0 .029 0 .043.006l1.734.63a.111.111 0 0 1 .067.143l-.002.008a.111.111 0 0 1-.143.067l-1.734-.631a.111.111 0 0 1-.066-.143l.002-.008a.111.111 0 0 1 .1-.072zM2.92 16.117a.109.109 0 0 1 .103.063l.004.01a.108.108 0 0 1-.052.144l-.838.393a.11.11 0 0 1-.147-.055l-.004-.008a.11.11 0 0 1 .053-.146l.838-.391a.112.112 0 0 1 .043-.01zm18.158 0a.11.11 0 0 1 .043.01l.838.39c.056.027.08.093.055.149l-.002.004a.112.112 0 0 1-.149.055l-.838-.391a.112.112 0 0 1-.054-.148l.002-.004a.112.112 0 0 1 .105-.065zm-16.957.315c.04-.001.078.02.1.056l.004.004a.11.11 0 0 1-.041.153l-1.596.921a.113.113 0 0 1-.154-.04l-.002-.005a.113.113 0 0 1 .04-.154l1.596-.922a.109.109 0 0 1 .053-.013zm15.756 0c.018 0 .036.004.053.013l1.597.924a.11.11 0 0 1 .041.152l-.002.004a.11.11 0 0 1-.152.041l-1.598-.921a.113.113 0 0 1-.04-.155l.001-.002a.111.111 0 0 1 .1-.056zm.328 1.193a.11.11 0 0 1 .06.021l.758.534c.05.035.061.102.026.152l-.004.008a.111.111 0 0 1-.154.027l-.756-.535a.109.109 0 0 1-.028-.152l.006-.008a.11.11 0 0 1 .092-.047zm-16.412.002c.035 0 .072.016.094.047l.004.008a.109.109 0 0 1-.028.152l-.756.531a.108.108 0 0 1-.152-.025l-.006-.008a.109.109 0 0 1 .028-.152l.755-.534a.107.107 0 0 1 .061-.019zm15.162.102a.112.112 0 0 1 .082.025l1.414 1.187a.11.11 0 0 1 .014.157l-.004.004a.113.113 0 0 1-.158.013L18.89 17.93a.11.11 0 0 1-.014-.157l.004-.005a.108.108 0 0 1 .074-.04zm-12.812 1.12a.11.11 0 0 1 .08.026l.007.008a.11.11 0 0 1 .014.154L5.06 20.451a.11.11 0 0 1-.155.012l-.008-.006a.11.11 0 0 1-.013-.154l1.185-1.414a.11.11 0 0 1 .075-.04zm11.703 0c.032 0 .065.015.088.042l1.181 1.41c.04.048.035.12-.013.16l-.002.002a.114.114 0 0 1-.16-.014l-1.182-1.41a.114.114 0 0 1 .013-.16l.002-.002a.115.115 0 0 1 .073-.027zm-12.928.114c.027 0 .054.01.074.031l.014.012a.107.107 0 0 1 0 .15l-.662.66a.105.105 0 0 1-.149 0l-.011-.011a.105.105 0 0 1 0-.149l.66-.662a.105.105 0 0 1 .074-.031zm14.164 0c.027 0 .053.01.074.031l.66.662a.106.106 0 0 1 0 .15l-.011.012a.106.106 0 0 1-.15-.002l-.66-.66a.106.106 0 0 1 .001-.15l.01-.012a.108.108 0 0 1 .076-.031zm-11.627.797c.018 0 .034.006.05.015l.007.004a.11.11 0 0 1 .04.15l-.921 1.598a.11.11 0 0 1-.15.041l-.008-.004a.111.111 0 0 1-.04-.152l.922-1.596a.113.113 0 0 1 .1-.056zm9.088.002a.11.11 0 0 1 .1.054l.925 1.596a.113.113 0 0 1-.04.154h-.005a.11.11 0 0 1-.152-.039l-.926-1.595a.113.113 0 0 1 .041-.155l.004-.002a.108.108 0 0 1 .053-.013zm-10.285.324c.021 0 .043.008.062.021l.004.002c.051.036.063.106.028.157l-.53.755a.112.112 0 0 1-.156.028l-.004-.002a.112.112 0 0 1-.027-.156l.53-.756a.113.113 0 0 1 .093-.05zm11.484.002c.036 0 .072.015.094.047l.53.756c.035.05.023.12-.028.156l-.004.002a.112.112 0 0 1-.156-.028l-.53-.755a.112.112 0 0 1 .028-.157l.004-.002a.112.112 0 0 1 .062-.02zm-8.863.342a.11.11 0 0 1 .043.006l.012.005c.056.02.084.081.064.137l-.633 1.74a.105.105 0 0 1-.136.063l-.014-.004a.106.106 0 0 1-.065-.137l.633-1.74a.107.107 0 0 1 .096-.07zm6.232 0a.107.107 0 0 1 .106.07l.633 1.738a.107.107 0 0 1-.065.137l-.015.006a.107.107 0 0 1-.137-.065L15 20.578a.107.107 0 0 1 .064-.137l.014-.005a.117.117 0 0 1 .033-.006zm-4.695.41c.008 0 .014 0 .021.002l.006.002c.062.01.101.067.09.129l-.318 1.812a.113.113 0 0 1-.131.092l-.004-.002a.111.111 0 0 1-.092-.129l.32-1.812a.113.113 0 0 1 .108-.094zm3.146.002c.008-.002.015 0 .022 0a.111.111 0 0 1 .107.092l.32 1.812c.012.061-.03.12-.091.131l-.004.002a.113.113 0 0 1-.13-.092l-.321-1.812a.113.113 0 0 1 .092-.131l.005-.002zm-5.79.119a.11.11 0 0 1 .042.01l.004.002a.114.114 0 0 1 .055.15l-.393.834a.112.112 0 0 1-.148.055l-.004-.002a.112.112 0 0 1-.055-.149l.393-.836a.112.112 0 0 1 .105-.064zm8.458 0a.108.108 0 0 1 .104.062l.39.84a.11.11 0 0 1-.052.147l-.008.004a.11.11 0 0 1-.146-.055l-.391-.838a.11.11 0 0 1 .053-.146l.008-.004a.11.11 0 0 1 .042-.01zm-4.236.018H12c.063 0 .115.05.115.113l.002 1.84c0 .063-.05.113-.113.113h-.006a.113.113 0 0 1-.113-.113l-.004-1.838c0-.063.05-.115.113-.115zm-2.592.578c.011 0 .022 0 .034.004l.005.002c.06.016.095.077.079.136l-.24.893a.111.111 0 0 1-.137.078l-.006-.002a.111.111 0 0 1-.078-.137l.24-.89a.113.113 0 0 1 .103-.084zm5.196.002a.11.11 0 0 1 .103.082l.24.89a.11.11 0 0 1-.078.137l-.006.002a.11.11 0 0 1-.136-.078l-.24-.89a.11.11 0 0 1 .078-.138l.005-.002a.112.112 0 0 1 .034-.003zm-3.475.302h.01l.008.002c.061.006.107.06.101.121l-.08.92a.112.112 0 0 1-.121.102h-.008a.11.11 0 0 1-.1-.121l.08-.922a.111.111 0 0 1 .11-.102zm1.736 0h.02a.11.11 0 0 1 .107.102l.08.924a.11.11 0 0 1-.101.119l-.008.002a.11.11 0 0 1-.12-.102l-.08-.924a.112.112 0 0 1 .102-.12z"/></g></svg>',
    chrome: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#4285F4"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12 0C8.21 0 4.831 1.757 2.632 4.501l3.953 6.848A5.454 5.454 0 0 1 12 6.545h10.691A12 12 0 0 0 12 0zM1.931 5.47A11.943 11.943 0 0 0 0 12c0 6.012 4.42 10.991 10.189 11.864l3.953-6.847a5.45 5.45 0 0 1-6.865-2.29zm13.342 2.166a5.446 5.446 0 0 1 1.45 7.09l.002.001h-.002l-5.344 9.257c.206.01.413.016.621.016 6.627 0 12-5.373 12-12 0-1.54-.29-3.011-.818-4.364zM12 16.364a4.364 4.364 0 1 1 0-8.728 4.364 4.364 0 0 1 0 8.728Z"/></g></svg>',
    samsung: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#1428A0"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M19.8166 10.2808l.0459 2.6934h-.023l-.7793-2.6934h-1.2837v3.3925h.8481l-.0458-2.785h.023l.8366 2.785h1.2264v-3.3925zm-16.149 0l-.6418 3.427h.9284l.4699-3.1175h.0229l.4585 3.1174h.9169l-.6304-3.4269zm5.1805 0l-.424 2.6132h-.023l-.424-2.6132H6.5788l-.0688 3.427h.8596l.023-3.0832h.0114l.573 3.0831h.8711l.5731-3.083h.023l.0228 3.083h.8596l-.0802-3.4269zm-7.2664 2.4527c.0343.0802.0229.1949.0114.2522-.0229.1146-.1031.2292-.3324.2292-.2177 0-.3438-.126-.3438-.3095v-.3323H0v.2636c0 .7679.6074.9971 1.2493.9971.6189 0 1.1346-.2178 1.2149-.7794.0458-.298.0114-.4928 0-.5616-.1605-.722-1.467-.9283-1.5588-1.3295-.0114-.0688-.0114-.1375 0-.1834.023-.1146.1032-.2292.3095-.2292.2063 0 .321.126.321.3095v.2063h.8595v-.2407c0-.745-.6762-.8596-1.1576-.8596-.6074 0-1.1117.2063-1.2034.7564-.023.149-.0344.2866.0114.4585.1376.7106 1.364.9169 1.5358 1.3524m11.152 0c.0343.0803.0228.1834.0114.2522-.023.1146-.1032.2292-.3324.2292-.2178 0-.3438-.126-.3438-.3095v-.3323h-.917v.2636c0 .7564.596.9857 1.2379.9857.6189 0 1.1232-.2063 1.2034-.7794.0459-.298.0115-.4814 0-.5616-.1375-.7106-1.4327-.9284-1.5243-1.318-.0115-.0688-.0115-.1376 0-.1835.0229-.1146.1031-.2292.3094-.2292.1948 0 .321.126.321.3095v.2063h.848v-.2407c0-.745-.6647-.8596-1.146-.8596-.6075 0-1.1004.1948-1.192.7564-.023.149-.023.2866.0114.4585.1376.7106 1.341.9054 1.513 1.3524m2.8882.4585c.2407 0 .3094-.1605.3323-.2522.0115-.0343.0115-.0917.0115-.126v-2.533h.871v2.4642c0 .0688 0 .1948-.0114.2292-.0573.6419-.5616.8482-1.192.8482-.6303 0-1.1346-.2063-1.192-.8482 0-.0344-.0114-.1604-.0114-.2292v-2.4642h.871v2.533c0 .0458 0 .0916.0115.126 0 .0917.0688.2522.3095.2522m7.1518-.0344c.2522 0 .3324-.1605.3553-.2522.0115-.0343.0115-.0917.0115-.126v-.4929h-.3553v-.5043H24v.917c0 .0687 0 .1145-.0115.2292-.0573.6303-.596.8481-1.2034.8481-.6075 0-1.1461-.2178-1.2034-.8481-.0115-.1147-.0115-.1605-.0115-.2293v-1.444c0-.0574.0115-.172.0115-.2293.0802-.6419.596-.8482 1.2034-.8482s1.1347.2063 1.2034.8482c.0115.1031.0115.2292.0115.2292v.1146h-.8596v-.1948s0-.0803-.0115-.1261c-.0114-.0802-.0802-.2521-.3438-.2521-.2521 0-.321.1604-.3438.2521-.0115.0458-.0115.1032-.0115.1605v1.5702c0 .0458 0 .0916.0115.126 0 .0917.0917.2522.3323.2522"/></g></svg>',
    edge: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#0C8ED9"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M21.86 17.86q.14 0 .25.12.1.13.1.25t-.11.33l-.32.46-.43.53-.44.5q-.21.25-.38.42l-.22.23q-.58.53-1.34 1.04-.76.51-1.6.91-.86.4-1.74.64t-1.67.24q-.9 0-1.69-.28-.8-.28-1.48-.78-.68-.5-1.22-1.17-.53-.66-.92-1.44-.38-.77-.58-1.6-.2-.83-.2-1.67 0-1 .32-1.96.33-.97.87-1.8.14.95.55 1.77.41.82 1.02 1.5.6.68 1.38 1.21.78.54 1.64.9.86.36 1.77.56.92.2 1.8.2 1.12 0 2.18-.24 1.06-.23 2.06-.72l.2-.1.2-.05zm-15.5-1.27q0 1.1.27 2.15.27 1.06.78 2.03.51.96 1.24 1.77.74.82 1.66 1.4-1.47-.2-2.8-.74-1.33-.55-2.48-1.37-1.15-.83-2.08-1.9-.92-1.07-1.58-2.33T.36 14.94Q0 13.54 0 12.06q0-.81.32-1.49.31-.68.83-1.23.53-.55 1.2-.96.66-.4 1.35-.66.74-.27 1.5-.39.78-.12 1.55-.12.7 0 1.42.1.72.12 1.4.35.68.23 1.32.57.63.35 1.16.83-.35 0-.7.07-.33.07-.65.23v-.02q-.63.28-1.2.74-.57.46-1.05 1.04-.48.58-.87 1.26-.38.67-.65 1.39-.27.71-.42 1.44-.15.72-.15 1.38zM11.96.06q1.7 0 3.33.39 1.63.38 3.07 1.15 1.43.77 2.62 1.93 1.18 1.16 1.98 2.7.49.94.76 1.96.28 1 .28 2.08 0 .89-.23 1.7-.24.8-.69 1.48-.45.68-1.1 1.22-.64.53-1.45.88-.54.24-1.11.36-.58.13-1.16.13-.42 0-.97-.03-.54-.03-1.1-.12-.55-.1-1.05-.28-.5-.19-.84-.5-.12-.09-.23-.24-.1-.16-.1-.33 0-.15.16-.35.16-.2.35-.5.2-.28.36-.68.16-.4.16-.95 0-1.06-.4-1.96-.4-.91-1.06-1.64-.66-.74-1.52-1.28-.86-.55-1.79-.89-.84-.3-1.72-.44-.87-.14-1.76-.14-1.55 0-3.06.45T.94 7.55q.71-1.74 1.81-3.13 1.1-1.38 2.52-2.35Q6.68 1.1 8.37.58q1.7-.52 3.58-.52Z"/></g></svg>',
    firefox: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#FF7139"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M8.824 7.287c.008 0 .004 0 0 0zm-2.8-1.4c.006 0 .003 0 0 0zm16.754 2.161c-.505-1.215-1.53-2.528-2.333-2.943.654 1.283 1.033 2.57 1.177 3.53l.002.02c-1.314-3.278-3.544-4.6-5.366-7.477-.091-.147-.184-.292-.273-.446a3.545 3.545 0 01-.13-.24 2.118 2.118 0 01-.172-.46.03.03 0 00-.027-.03.038.038 0 00-.021 0l-.006.001a.037.037 0 00-.01.005L15.624 0c-2.585 1.515-3.657 4.168-3.932 5.856a6.197 6.197 0 00-2.305.587.297.297 0 00-.147.37c.057.162.24.24.396.17a5.622 5.622 0 012.008-.523l.067-.005a5.847 5.847 0 011.957.222l.095.03a5.816 5.816 0 01.616.228c.08.036.16.073.238.112l.107.055a5.835 5.835 0 01.368.211 5.953 5.953 0 012.034 2.104c-.62-.437-1.733-.868-2.803-.681 4.183 2.09 3.06 9.292-2.737 9.02a5.164 5.164 0 01-1.513-.292 4.42 4.42 0 01-.538-.232c-1.42-.735-2.593-2.121-2.74-3.806 0 0 .537-2 3.845-2 .357 0 1.38-.998 1.398-1.287-.005-.095-2.029-.9-2.817-1.677-.422-.416-.622-.616-.8-.767a3.47 3.47 0 00-.301-.227 5.388 5.388 0 01-.032-2.842c-1.195.544-2.124 1.403-2.8 2.163h-.006c-.46-.584-.428-2.51-.402-2.913-.006-.025-.343.176-.389.206-.406.29-.787.616-1.136.974-.397.403-.76.839-1.085 1.303a9.816 9.816 0 00-1.562 3.52c-.003.013-.11.487-.19 1.073-.013.09-.026.181-.037.272a7.8 7.8 0 00-.069.667l-.002.034-.023.387-.001.06C.386 18.795 5.593 24 12.016 24c5.752 0 10.527-4.176 11.463-9.661.02-.149.035-.298.052-.448.232-1.994-.025-4.09-.753-5.844z"/></g></svg>',
    opera: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#FF1B2D"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M8.051 5.238c-1.328 1.566-2.186 3.883-2.246 6.48v.564c.061 2.598.918 4.912 2.246 6.479 1.721 2.236 4.279 3.654 7.139 3.654 1.756 0 3.4-.537 4.807-1.471C17.879 22.846 15.074 24 12 24c-.192 0-.383-.004-.57-.014C5.064 23.689 0 18.436 0 12 0 5.371 5.373 0 12 0h.045c3.055.012 5.84 1.166 7.953 3.055-1.408-.93-3.051-1.471-4.81-1.471-2.858 0-5.417 1.42-7.14 3.654h.003zM24 12c0 3.556-1.545 6.748-4.002 8.945-3.078 1.5-5.946.451-6.896-.205 3.023-.664 5.307-4.32 5.307-8.74 0-4.422-2.283-8.075-5.307-8.74.949-.654 3.818-1.703 6.896-.205C22.455 5.25 24 8.445 24 12z"/></g></svg>',
    tiktok: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#000000"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></g></svg>',
    snapchat: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#FFFC00"/><g transform="translate(4.5 4.5) scale(.625)" fill="#000"><path d="M12.206.793c.99 0 4.347.276 5.93 3.821.529 1.193.403 3.219.299 4.847l-.003.06c-.012.18-.022.345-.03.51.075.045.203.09.401.09.3-.016.659-.12 1.033-.301.165-.088.344-.104.464-.104.182 0 .359.029.509.09.45.149.734.479.734.838.015.449-.39.839-1.213 1.168-.089.029-.209.075-.344.119-.45.135-1.139.36-1.333.81-.09.224-.061.524.12.868l.015.015c.06.136 1.526 3.475 4.791 4.014.255.044.435.27.42.509 0 .075-.015.149-.045.225-.24.569-1.273.988-3.146 1.271-.059.091-.12.375-.164.57-.029.179-.074.36-.134.553-.076.271-.27.405-.555.405h-.03c-.135 0-.313-.031-.538-.074-.36-.075-.765-.135-1.273-.135-.3 0-.599.015-.913.074-.6.104-1.123.464-1.723.884-.853.599-1.826 1.288-3.294 1.288-.06 0-.119-.015-.18-.015h-.149c-1.468 0-2.427-.675-3.279-1.288-.599-.42-1.107-.779-1.707-.884-.314-.045-.629-.074-.928-.074-.54 0-.958.089-1.272.149-.211.043-.391.074-.54.074-.374 0-.523-.224-.583-.42-.061-.192-.09-.389-.135-.567-.046-.181-.105-.494-.166-.57-1.918-.222-2.95-.642-3.189-1.226-.031-.063-.052-.15-.055-.225-.015-.243.165-.465.42-.509 3.264-.54 4.73-3.879 4.791-4.02l.016-.029c.18-.345.224-.645.119-.869-.195-.434-.884-.658-1.332-.809-.121-.029-.24-.074-.346-.119-1.107-.435-1.257-.93-1.197-1.273.09-.479.674-.793 1.168-.793.146 0 .27.029.383.074.42.194.789.3 1.104.3.234 0 .384-.06.465-.105l-.046-.569c-.098-1.626-.225-3.651.307-4.837C7.392 1.077 10.739.807 11.727.807l.419-.015h.06z"/></g></svg>',
    pinterest: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#E60023"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.401.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.354-.629-2.758-1.379l-.749 2.848c-.269 1.045-1.004 2.352-1.498 3.146 1.123.345 2.306.535 3.55.535 6.607 0 11.985-5.365 11.985-11.987C23.97 5.39 18.592.026 11.985.026L12.017 0z"/></g></svg>',
    google: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#4285F4"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12.48 10.92v3.28h7.84c-.24 1.84-.853 3.187-1.787 4.133-1.147 1.147-2.933 2.4-6.053 2.4-4.827 0-8.6-3.893-8.6-8.72s3.773-8.72 8.6-8.72c2.6 0 4.507 1.027 5.907 2.347l2.307-2.307C18.747 1.44 16.133 0 12.48 0 5.867 0 .307 5.387.307 12s5.56 12 12.173 12c3.573 0 6.267-1.173 8.373-3.36 2.16-2.16 2.84-5.213 2.84-7.667 0-.76-.053-1.467-.173-2.053H12.48z"/></g></svg>',
    webview: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#3DDC84"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M18.4395 5.5586c-.675 1.1664-1.352 2.3318-2.0274 3.498-.0366-.0155-.0742-.0286-.1113-.043-1.8249-.6957-3.484-.8-4.42-.787-1.8551.0185-3.3544.4643-4.2597.8203-.084-.1494-1.7526-3.021-2.0215-3.4864a1.1451 1.1451 0 0 0-.1406-.1914c-.3312-.364-.9054-.4859-1.379-.203-.475.282-.7136.9361-.3886 1.5019 1.9466 3.3696-.0966-.2158 1.9473 3.3593.0172.031-.4946.2642-1.3926 1.0177C2.8987 12.176.452 14.772 0 18.9902h24c-.119-1.1108-.3686-2.099-.7461-3.0683-.7438-1.9118-1.8435-3.2928-2.7402-4.1836a12.1048 12.1048 0 0 0-2.1309-1.6875c.6594-1.122 1.312-2.2559 1.9649-3.3848.2077-.3615.1886-.7956-.0079-1.1191a1.1001 1.1001 0 0 0-.8515-.5332c-.5225-.0536-.9392.3128-1.0488.5449zm-.0391 8.461c.3944.5926.324 1.3306-.1563 1.6503-.4799.3197-1.188.0985-1.582-.4941-.3944-.5927-.324-1.3307.1563-1.6504.4727-.315 1.1812-.1086 1.582.4941zM7.207 13.5273c.4803.3197.5506 1.0577.1563 1.6504-.394.5926-1.1038.8138-1.584.4941-.48-.3197-.5503-1.0577-.1563-1.6504.4008-.6021 1.1087-.8106 1.584-.4941z"/></g></svg>',
    brave: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#FB542B"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M15.68 0l2.096 2.38s1.84-.512 2.709.358c.868.87 1.584 1.638 1.584 1.638l-.562 1.381.715 2.047s-2.104 7.98-2.35 8.955c-.486 1.919-.818 2.66-2.198 3.633-1.38.972-3.884 2.66-4.293 2.916-.409.256-.92.692-1.38.692-.46 0-.97-.436-1.38-.692a185.796 185.796 0 01-4.293-2.916c-1.38-.973-1.712-1.714-2.197-3.633-.247-.975-2.351-8.955-2.351-8.955l.715-2.047-.562-1.381s.716-.768 1.585-1.638c.868-.87 2.708-.358 2.708-.358L8.321 0h7.36zm-3.679 14.936c-.14 0-1.038.317-1.758.69-.72.373-1.242.637-1.409.742-.167.104-.065.301.087.409.152.107 2.194 1.69 2.393 1.866.198.175.489.464.687.464.198 0 .49-.29.688-.464.198-.175 2.24-1.759 2.392-1.866.152-.108.254-.305.087-.41-.167-.104-.689-.368-1.41-.741-.72-.373-1.617-.69-1.757-.69zm0-11.278s-.409.001-1.022.206-1.278.46-1.584.46c-.307 0-2.581-.434-2.581-.434S4.119 7.152 4.119 7.849c0 .697.339.881.68 1.243l2.02 2.149c.192.203.59.511.356 1.066-.235.555-.58 1.26-.196 1.977.384.716 1.042 1.194 1.464 1.115.421-.08 1.412-.598 1.776-.834.364-.237 1.518-1.19 1.518-1.554 0-.365-1.193-1.02-1.413-1.168-.22-.15-1.226-.725-1.247-.95-.02-.227-.012-.293.284-.851.297-.559.831-1.304.742-1.8-.089-.495-.95-.753-1.565-.986-.615-.232-1.799-.671-1.947-.74-.148-.068-.11-.133.339-.175.448-.043 1.719-.212 2.292-.052.573.16 1.552.403 1.632.532.079.13.149.134.067.579-.081.445-.5 2.581-.541 2.96-.04.38-.12.63.288.724.409.094 1.097.256 1.333.256s.924-.162 1.333-.256c.408-.093.329-.344.288-.723-.04-.38-.46-2.516-.541-2.961-.082-.445-.012-.45.067-.579.08-.129 1.059-.372 1.632-.532.573-.16 1.845.009 2.292.052.449.042.487.107.339.175-.148.069-1.332.508-1.947.74-.615.233-1.476.49-1.565.986-.09.496.445 1.241.742 1.8.297.558.304.624.284.85-.02.226-1.026.802-1.247.95-.22.15-1.413.804-1.413 1.169 0 .364 1.154 1.317 1.518 1.554.364.236 1.355.755 1.776.834.422.079 1.08-.4 1.464-1.115.384-.716.039-1.422-.195-1.977-.235-.555.163-.863.355-1.066l2.02-2.149c.341-.362.68-.546.68-1.243 0-.697-2.695-3.96-2.695-3.96s-2.274.436-2.58.436c-.307 0-.972-.256-1.585-.461-.613-.205-1.022-.206-1.022-.206z"/></g></svg>',
    duckduckgo: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#DE5833"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12 0C5.37 0 0 5.37 0 12s5.37 12 12 12 12-5.37 12-12S18.63 0 12 0zm0 .984C18.083.984 23.016 5.916 23.016 12S18.084 23.016 12 23.016.984 18.084.984 12C.984 5.917 5.916.984 12 .984zm0 .938C6.434 1.922 1.922 6.434 1.922 12c0 4.437 2.867 8.205 6.85 9.55-.237-.82-.776-2.753-1.6-6.052-1.184-4.741-2.064-8.606 2.379-9.813.047-.011.064-.064.03-.093-.514-.467-1.382-.548-2.233-.38a.06.06 0 0 1-.07-.058c0-.011 0-.023.011-.035.205-.286.572-.507.822-.64a1.843 1.843 0 0 0-.607-.335c-.059-.022-.059-.12-.006-.144.006-.006.012-.012.024-.012 1.749-.233 3.586.292 4.49 1.448.011.011.023.017.035.023 2.968.635 3.509 4.837 3.328 5.998a9.607 9.607 0 0 0 2.346-.576c.746-.286 1.008-.222 1.101-.053.1.193-.018.513-.28.81-.496.567-1.393 1.01-2.974 1.137-.546.044-1.029.024-1.445.006-.789-.035-1.339-.059-1.633.39-.192.298-.041.998 1.487 1.22 1.09.157 2.078.047 2.798-.034.643-.07 1.073-.118 1.172.069.21.402-.996 1.207-3.066 1.224-.158 0-.315-.006-.467-.011-1.283-.065-2.227-.414-2.816-.735a.094.094 0 0 1-.035-.017c-.105-.059-.31.045-.188.267.07.134.444.478 1.004.776-.058.466.087 1.184.338 2l.088-.016c.041-.009.087-.019.134-.025.507-.082.775.012.926.175.717-.536 1.913-1.294 2.03-1.154.583.694.66 2.332.53 2.99-.004.012-.017.024-.04.035-.274.117-1.783-.296-1.783-.511-.059-1.075-.26-1.173-.493-1.225h-.156c.006.006.012.018.018.03l.052.12c.093.257.24 1.063.13 1.26-.112.199-.835.297-1.284.303-.443.006-.543-.158-.637-.408-.07-.204-.103-.675-.103-.95a.857.857 0 0 1 .012-.216c-.134.058-.333.193-.397.281-.017.262-.017.682.123 1.149.07.221-1.518 1.164-1.74.99-.227-.181-.634-1.952-.459-2.67-.187.017-.338.075-.42.191-.367.508.093 2.933.582 3.248.257.169 1.54-.553 2.176-1.095.105.145.305.158.553.158.326-.012.782-.06 1.103-.158.192.45.423.972.613 1.388 4.47-1.032 7.803-5.037 7.803-9.82 0-5.566-4.512-10.078-10.078-10.078zm1.791 5.646c-.42 0-.678.146-.795.332-.023.047.047.094.094.07.14-.075.357-.161.701-.156.328.006.516.09.67.159l.023.01c.041.017.088-.03.059-.065-.134-.18-.332-.35-.752-.35zm-5.078.198a1.24 1.24 0 0 0-.522.082c-.454.169-.67.526-.67.76 0 .051.112.057.141.011.081-.123.21-.31.617-.478.408-.17.73-.146.951-.094.047.012.083-.041.041-.07a.989.989 0 0 0-.558-.211zm5.434 1.423a.651.651 0 0 0-.655.647.652.652 0 0 0 1.307 0 .646.646 0 0 0-.652-.647zm.283.262h.008a.17.17 0 0 1 .17.17c0 .093-.077.17-.17.17a.17.17 0 0 1-.17-.17c0-.09.072-.165.162-.17zm-5.358.076a.752.752 0 0 0-.758.758c0 .42.338.758.758.758s.758-.337.758-.758a.756.756 0 0 0-.758-.758zm.328.303h.01c.112 0 .2.089.2.2 0 .11-.088.197-.2.197a.195.195 0 0 1-.197-.198c0-.107.082-.194.187-.199z"/></g></svg>',
    other: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#94a3b8"/><circle cx="12" cy="12" r="6.5" fill="none" stroke="#fff" stroke-width="1.5"/><path d="M5.5 12h13M12 5.5c2 2 2 11 0 13M12 5.5c-2 2-2 11 0 13" stroke="#fff" stroke-width="1.3" fill="none"/></svg>',
  };
const brKey = c => {
    const a = (c.app || '').toLowerCase(), b = (c.browser || '').toLowerCase();
    if (a === 'facebook') return 'facebook'; if (a === 'instagram') return 'instagram'; if (a === 'messenger') return 'messenger';
    if (a === 'tiktok') return 'tiktok'; if (a === 'snapchat') return 'snapchat'; if (a === 'pinterest') return 'pinterest'; if (a === 'google app') return 'google';
    for (const k of ['safari', 'chrome', 'samsung', 'edge', 'firefox', 'opera', 'brave', 'duckduckgo']) if (b.startsWith(k)) return k;
    if (b.includes('webview')) return 'webview';
    return 'other';
  };
const DEVI = { Mobile: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/></svg>', Tablet: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M11 18h2"/></svg>', Desktop: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>' };
const agoT = iso => { const s = Math.max(0, (Date.now() - new Date(iso)) / 1000); return s < 60 ? 'just now' : s < 3600 ? Math.floor(s / 60) + ' min ago' : s < 86400 ? Math.floor(s / 3600) + ' h ago' : Math.floor(s / 86400) + ' d ago'; };
// Two-series bar chart (per hour or per day) with a hover tooltip.
const CH_C = ['var(--blue)', '#a9c4f5'];
const dchart = (title, ser, byDay, A, B, CH_C = ['var(--blue)', '#a9c4f5']) => {
  const hl = h => { h = +h; return (h % 12 || 12) + ' ' + (h < 12 ? 'AM' : 'PM'); };
  const dl = k => new Date(k + 'T12:00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
  const lab = k => byDay ? dl(k) : hl(k), tip = k => byDay ? dl(k) : hl(k).replace(' ', ':00 ') + ' – ' + hl((+k + 1) % 24).replace(' ', ':00 ');
  const sa = ser.reduce((x, r) => x + (r[A[0]] || 0), 0), sb = ser.reduce((x, r) => x + (r[B[0]] || 0), 0), pk = Math.max(0, ...ser.map(r => Math.max(r[A[0]] || 0, r[B[0]] || 0))), mx = Math.max(1, pk);
  const step = ser.length > 16 ? Math.ceil(ser.length / 12) : 1;
  return `<div class="dch"><div class="dch-h"><b>${title}</b><span><i style="background:${CH_C[0]}"></i>${A[1]} ${num(sa)}</span><span><i style="background:${CH_C[1]}"></i>${B[1]} ${num(sb)}</span><em>peak ${num(pk)}</em></div>
    <div class="dch-g"><small>${num(mx)}</small>${(() => { const n = ser.length, m = Math.max(1, ser.filter(r => !r.future).length), y = v => 100 - (v || 0) / mx * 96, pts = k => ser.slice(0, m).map((r, i) => `${i + .5},${y(r[k])}`).join(' ');
      return `<svg class="dch-s" viewBox="0 0 ${n} 100" preserveAspectRatio="none"><polygon points="0.5,100 ${pts(A[0])} ${m - .5},100" fill="${CH_C[0]}" opacity=".12"/><polyline points="${pts(B[0])}" fill="none" stroke="${CH_C[1]}" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round"/><polyline points="${pts(A[0])}" fill="none" stroke="${CH_C[0]}" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/></svg>`; })()}
      ${ser.map((r, i) => `<div class="dch-c" data-t="${esc(tip(r.key))}: ${num(r[A[0]] || 0)} ${A[1].toLowerCase()} · ${num(r[B[0]] || 0)} ${B[1].toLowerCase()}">${r.future ? '' : `<b style="bottom:${(r[A[0]] || 0) / mx * 96}%;background:${CH_C[0]}"></b>`}<span>${i % step ? '' : esc(lab(r.key))}</span></div>`).join('')}</div></div>`;
};
// Clicks (blue, left scale) and conversions (green, right scale) in one line graph.
const cchart = (ser, byDay) => {
  const hl = h => { h = +h; return (h % 12 || 12) + ' ' + (h < 12 ? 'AM' : 'PM'); };
  const dl = k => new Date(k + 'T12:00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
  const lab = k => byDay ? dl(k) : hl(k), tip = k => byDay ? dl(k) : hl(k).replace(' ', ':00 ') + ' – ' + hl((+k + 1) % 24).replace(' ', ':00 ');
  const C = r => (r.sales || 0) + (r.pending || 0), V = r => r.valid || 0, n = ser.length;
  const sc = ser.reduce((x, r) => x + V(r), 0), sv = ser.reduce((x, r) => x + C(r), 0), mc = Math.max(1, ...ser.map(V)), mv = Math.max(1, ...ser.map(C));
  const step = n > 16 ? Math.ceil(n / 12) : 1, G = '#16a34a';
  const m = Math.max(1, ser.filter(r => !r.future).length), pts = (f, mx) => ser.slice(0, m).map((r, i) => `${i + .5},${100 - f(r) / mx * 96}`).join(' ');
  return `<div class="dch"><div class="dch-h"><span><i style="background:var(--blue)"></i>Clicks ${num(sc)}</span><span><i style="background:${G}"></i>Conversions ${num(sv)}</span></div>
    <div class="dch-g"><small>${num(mc)}</small><small style="left:auto;right:0;color:${G}">${num(mv)}</small>
      <svg class="dch-s" viewBox="0 0 ${n} 100" preserveAspectRatio="none"><polygon points="0.5,100 ${pts(V, mc)} ${m - .5},100" fill="var(--blue)" opacity=".10"/><polyline points="${pts(V, mc)}" fill="none" stroke="var(--blue)" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/><polyline points="${pts(C, mv)}" fill="none" stroke="${G}" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/></svg>
      ${ser.map((r, i) => `<div class="dch-c" data-t="${esc(tip(r.key))}: ${num(V(r))} clicks · ${num(C(r))} conversions">${r.future ? '' : `<b style="bottom:${V(r) / mc * 96}%;background:var(--blue)"></b>`}${r.future ? '' : `<b style="bottom:${C(r) / mv * 96}%;background:${G};box-shadow:0 0 0 1px ${G}"></b>`}<span>${i % step ? '' : esc(lab(r.key))}</span></div>`).join('')}</div></div>`;
};
// Breakdown cards: [title, subtitle, group key, empty text].
const brkGrid = (B, defs, col) => `<div class="brks">${defs.map(([t, sub, g, empty]) => { const e = Object.entries((B || {})[g] || {}), tot = e.reduce((a, [, n]) => a + n, 0);
  return `<div class="card brk"><h3>${t}${sub ? ` <small>${sub}</small>` : ''}</h3>${e.length ? e.map(([k, n]) => `<div class="bk"><span>${esc(k)}</span><b>${num(n)}</b><em>${Math.round(n / tot * 100)}%</em></div><div class="bar"><i style="width:${Math.round(n / tot * 100)}%${col ? ';background:' + col : ''}"></i></div>`).join('') : `<div class="empty">${empty || 'No data.'}</div>`}</div>`; }).join('')}</div>`;
const P = {
  async dashboard() {
    rangeBar(() => P.dashboard());
    let d; try { d = await api('dashboard', { range }); } catch (e) { return fail(e); }
    const t = d.totals, ev = t.events || {};
    const kpi = (l, v, s, cls) => `<div class="kpi ${cls || ''}"><small>${l}</small><b>${v}</b><span>${s || ''}</span></div>`;
    const evKeys = Object.keys(ev);
    const mx = Math.max(1, ...d.series.map(x => x.clicks));
    const bots = t.bots || 0, blocked = Math.max(0, t.clicks - t.valid - bots), conv = t.approved + t.pending;
    $('app').innerHTML = `<div class="kpis kpl">
        ${kpi('Clicks (valid US)', num(t.valid), num(blocked) + ' blocked · ' + num(bots) + ' bots')}
        ${kpi('Conversions', num(conv), num(t.approved) + ' approved · ' + num(t.pending) + ' pending')}
        ${kpi('Earnings', money(t.earned), money(t.pendingUsd) + ' pending')}
        ${kpi('Conversion rate', (t.valid ? Math.round(conv / t.valid * 1000) / 10 : 0) + '%', 'conversions ÷ valid clicks')}
      </div>
      <div class="card"><h3>Activity <small>${d.byDay ? 'Per day' : 'Per hour'} · ${esc(B.tz)}</small></h3>${cchart(d.series, d.byDay)}</div>
      <div class="card"><h3>By offer</h3><div class="tw">${d.offers.length ? `<table><thead><tr><th>Offer</th><th class="n">Clicks</th>${evKeys.map(k => `<th class="n">${esc(evName(k))}</th>`).join('')}<th class="n">Sales</th><th class="n">Pending</th><th class="n">Declined</th><th class="n">CR</th><th class="n">Earnings</th></tr></thead><tbody>
        ${d.offers.map(o => `<tr><td><span class="ck-of">${o.image ? `<img src="${esc(o.image)}" alt="" loading="lazy">` : ''}<span><b>${esc(o.title)}</b><small class="mono">${esc(o.code)}</small></span></span></td><td class="n">${num(o.valid)}<small>${num(o.clicks)} total</small></td>${evKeys.map(k => `<td class="n">${num((o.events || {})[k] || 0)}</td>`).join('')}<td class="n">${num(o.approved)}</td><td class="n">${num(o.pending)}</td><td class="n">${num(o.declined)}</td><td class="n">${o.cr}%</td><td class="n"><b>${money(o.earned)}</b></td></tr>`).join('')}
        </tbody></table>` : '<div class="empty">No traffic in this range yet. Get your links in <a href="/panel?p=links">Link Builder</a>.</div>'}</div></div>`;
  },

  async offers() {
    let d; try { d = await api('offers'); } catch (e) { return fail(e); }
    let tab = 'all';
    // Apply = a request to our team (no chat): the offer shows "Pending approval" until the admin approves it in the CRM.
    const act = o => o.approved ? `<a class="btn sm" href="/panel?p=links&code=${encodeURIComponent(o.code)}"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>Get tracking link</a>`
      : o.request === 'pending' ? '<span class="pill pe oc-pend">⏳ Pending approval</span>'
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
        <div class="bd"><div class="oc-t"><b>${esc(o.title)}</b><span class="oc-cpa">${money(o.cpa)}<small>CPA</small></span></div>
        <div class="oc-meta"><span>Allowed Countries: <b class="oc-cc">🇺🇸 US</b></span></div>
        ${(o.variations || []).length ? `<table class="oc-lp"><thead><tr><th colspan="2">Landing pages <span>${o.variations.length}</span></th></tr></thead><tbody>${o.variations.map((v, j) => `<tr><td>${j + 1}</td><td>${esc(v.name)}</td></tr>`).join('')}</tbody></table>` : ''}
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
    $('app').innerHTML = `<div class="ckp"><div class="kpis kpl"><div class="kpi"><small>Total clicks</small><b>${num(d.total)}</b><span>${num(S.uniqueIps || 0)} unique IPs</span></div>
      <div class="kpi"><small>Blocked</small><b>${num(S.blocked || 0)}</b><span>${pct(S.blocked || 0, d.total)} of total</span></div>
      <div class="kpi"><small>Bots</small><b>${num(S.bots || 0)}</b><span>${pct(S.bots || 0, d.total)} of total</span></div>
      <div class="kpi"><small>Converted</small><b>${num(S.converted || 0)}</b><span>${pct(S.converted || 0, S.valid || 0)} of valid</span></div></div>
      <div class="card"><h3>Activity <small>${S.byDay ? 'Per day' : 'Per hour'}</small></h3>${dchart('Clicks', S.chart || [], S.byDay, ['valid', 'Valid'], ['blocked', 'Blocked'])}</div>
      ${brkGrid(S.brk, [['Device', '', 'device'], ['Operating system', '', 'os'], ['Browser', '', 'browser'], ['Opened in app', "Ad apps' in-app browsers", 'app'], ['Top states', 'Valid clicks', 'states'], ['Offers', '', 'offers'], ['ISP', '', 'isp'], ['Blocked reasons', '', 'blocked', 'Nothing blocked.'], ['Bots', 'Not counted as valid', 'bots', 'No bots.']])}
      <div class="card"><h3>Clicks <small>${num(d.total)} in this range</small></h3><div class="tw">${d.rows.length ? `<table><thead><tr><th>Time</th><th>Offer</th><th>Click ID</th><th>Location</th><th>Device</th><th>Browser</th><th>IP / ISP</th><th>Result</th></tr></thead><tbody>
      ${d.rows.map((c, i) => { const t = c.det || {}, sb = Object.entries(c.subs || {}).filter(([k]) => k !== 'sub2').map(([k, v]) => esc(k + '=' + v)).join(' · ');
        return `<tr class="ck-r" data-i="${i}" title="Click for details"><td style="white-space:nowrap"><b class="tt">${esc(agoT(c.ts))}</b><small>${esc(tfmt(c.ts))}</small></td>
        <td><span class="ck-of">${c.image ? `<img src="${esc(c.image)}" alt="" loading="lazy">` : ''}<b>${esc(c.offer)}</b></span></td>
        <td><span class="mono"><b>${esc(c.clickId || '—')}</b></span></td>
        <td style="white-space:nowrap">${esc([c.city, c.region].filter(Boolean).join(', ') || c.country || '—')} <span class="muted">${esc(c.zip || '')}</span></td>
        <td style="white-space:nowrap"><span class="ck-dv">${DEVI[c.device] || DEVI.Desktop}<span>${esc(c.device)}<small>${esc([c.os, t.model].filter(Boolean).join(' · '))}</small></span></span></td>
        <td><span class="br-ic" title="${esc([c.browser, c.app ? 'in ' + c.app + ' app' : ''].filter(Boolean).join(' · '))}">${BR[brKey(c)]}</span></td>
        <td><span class="mono">${esc(t.ip || '—')}</span><small>${esc(t.isp || '')}</small></td>
        <td><span class="pill ${c.result === 'Valid' ? 'ok' : c.result === 'Bot' ? 'gr' : 'no'}">${esc(c.result)}</span></td></tr>`; }).join('')}</tbody></table>` : '<div class="empty">No clicks in this range.</div>'}</div>${pager(d, 'clicks')}</div></div>`;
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
    $('app').innerHTML = `<div class="ckp"><div class="kpis kpl"><div class="kpi"><small>Sales</small><b>${num(S.sales || 0)}</b><span>in this range</span></div>
      <div class="kpi"><small>Approved</small><b>${num(S.approved || 0)}</b><span>${num(S.pending || 0)} pending · ${num(S.declined || 0)} declined</span></div>
      <div class="kpi"><small>Partials</small><b>${num(S.partials || 0)}</b><span>form filled, bundle selected…</span></div>
      <div class="kpi"><small>Earned</small><b>${money(S.earned || 0)}</b><span>approved sales</span></div></div>
      <div class="card"><h3>Activity <small>${S.byDay ? 'Per day' : 'Per hour'}</small></h3>${dchart('Conversions', S.chart || [], S.byDay, ['approved', 'Approved'], ['pending', 'Pending'], ['#16a34a', '#9ad7ae'])}</div>
      ${brkGrid(S.brk, [['Device', 'Sales', 'device'], ['Operating system', 'Sales', 'os'], ['Browser', 'Sales', 'browser'], ['Opened in app', 'Sales', 'app'], ['Top states', 'Sales', 'states'], ['Offers', 'Sales', 'offers'], ['ISP', 'Sales', 'isp'], ['Status', 'Sales', 'status', 'No sales.'], ['Partials', 'Form filled, bundle…', 'partials', 'No partials.']], '#16a34a')}
      <div class="card"><h3 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">Conversions <small>${num(d.total)} in this range</small><span class="seg" id="ck" style="margin-left:auto">${[['', 'All'], ['sale', 'Sales'], ['event', 'Partials']].map(([k, l]) => `<button type="button" data-k="${k}" class="${k === kind ? 'on' : ''}">${l}</button>`).join('')}</span></h3><div class="tw">${d.rows.length ? `<table><thead><tr><th>Time</th><th>Offer</th><th>Type</th><th>Status</th><th class="n">Payout</th><th>Click ID · subs</th><th>Transaction</th></tr></thead><tbody>
      ${d.rows.map(c => `<tr><td>${esc(tfmt(c.ts))}${c.lastTs !== c.ts ? `<small>updated ${esc(tfmt(c.lastTs))}</small>` : ''}</td><td>${esc(c.offer)}</td><td>${c.kind === 'sale' ? '<b>Sale</b>' : `<span class="pill ev">${esc(evName(c.event))}</span>`}</td>
        <td>${c.kind === 'sale' ? pill(c.status) : '<span class="muted">—</span>'}</td><td class="n">${c.kind === 'sale' ? `<b>${money(c.payout)}</b>` : '—'}</td>
        <td><span class="mono">${esc(c.clickId || '—')}</span><small class="mono">${Object.entries(c.subs || {}).map(([k, v]) => esc(k + '=' + v)).join(' · ')}</small></td><td class="mono">${esc(c.id)}</td></tr>`).join('')}</tbody></table>` : '<div class="empty">No conversions in this range.</div>'}</div>${pager(d, 'conversions')}</div></div>`;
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
    const pct = Math.min(100, d.balance / d.min * 100);
    $('app').innerHTML = `<div class="kpis">
        <div class="kpi money"><small>Due now</small><b>${money(d.due)}</b><span>${d.payable ? 'Will be paid in the next payout run' : d.due > 0 ? 'Below the ' + money(d.min) + ' minimum: rolls over' : 'Nothing due yet'}</span></div>
        <div class="kpi"><small>Balance</small><b>${money(d.balance)}</b><span>earned, not yet paid</span></div>
        <div class="kpi"><small>Total earned</small><b>${money(d.earned)}</b><span>approved sales</span></div>
        <div class="kpi"><small>Total paid</small><b>${money(d.paid)}</b><span>${d.payouts.length} payout${d.payouts.length === 1 ? '' : 's'}</span></div></div>
      <div class="card"><h3>Minimum payout <small>${money(d.balance)} of ${money(d.min)} · ${money(d.due)} due now</small></h3><div class="bar"><i style="width:${pct}%"></i></div>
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
