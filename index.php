<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$isLoggedIn = isset($_SESSION['user_id']);
$userName   = $isLoggedIn ? $_SESSION['full_name'] : '';
$userRole   = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>JourneyFinder — Flights, Hotels, Cars, Trains & Holidays</title>
<link href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,300;0,400;0,700;0,900;1,400&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --blue:#008cff;--dark:#1c2b4b;--orange:#f26522;--yellow:#ffcc00;
  --red:#e74c3c;--green:#2ca84c;--bg:#f5f5f5;
  --t1:#333;--t2:#666;--t3:#999;--border:#e8e8e8;
}
html{scroll-behavior:smooth}
body{font-family:'Lato',sans-serif;background:var(--bg);color:var(--t1);overflow-x:hidden;-webkit-font-smoothing:antialiased}
a{text-decoration:none;color:inherit}
button{font-family:'Lato',sans-serif;cursor:pointer;border:none;outline:none;background:none}
input,select,textarea{font-family:'Lato',sans-serif;outline:none;border:none;background:none}
img{display:block;max-width:100%;object-fit:cover}ul{list-style:none}

@keyframes fadeUp{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
@keyframes sDown{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
@keyframes popIn{from{opacity:0;transform:scale(.88)}to{opacity:1;transform:scale(1)}}
@keyframes toastIn{from{opacity:0;transform:translateX(110px)}to{opacity:1;transform:translateX(0)}}
@keyframes marquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}
@keyframes heroPan{from{transform:scale(1.08)}to{transform:scale(1.02) translateX(-2%)}}
::-webkit-scrollbar{width:5px;height:5px}
::-webkit-scrollbar-thumb{background:#ccc;border-radius:3px}

/* ── HEADER ── */
#hdr{background:#1c2b4b;position:sticky;top:0;z-index:900;box-shadow:0 2px 8px rgba(0,0,0,.25)}
.hdr-top{max-width:1400px;margin:0 auto;display:flex;align-items:center;padding:0 20px;height:56px;gap:0}
.mmt-logo{display:flex;align-items:center;gap:0;flex-shrink:0;margin-right:16px;cursor:pointer;text-decoration:none}
.logo-make{font-size:22px;font-weight:400;color:#fff;letter-spacing:-.3px}
.logo-my-box{background:var(--red);color:#fff;font-size:18px;font-weight:900;padding:1px 6px;border-radius:4px;margin:0 2px}
.logo-trip{font-size:22px;font-weight:400;color:#fff;letter-spacing:-.3px}
.hdr-nav-items{display:flex;align-items:center;flex:1;gap:0}
.hni{display:flex;align-items:center;gap:10px;padding:0 20px;height:56px;cursor:pointer;border-right:1px solid rgba(255,255,255,.1);transition:background .15s;position:relative;text-decoration:none}
.hni:hover{background:rgba(255,255,255,.06)}
.hni-icon{width:32px;height:32px;flex-shrink:0;display:flex;align-items:center;justify-content:center}
.hni-text{line-height:1.3}
.hni-title{font-size:13px;font-weight:700;color:#fff;white-space:nowrap}
.hni-sub{font-size:10.5px;color:rgba(255,255,255,.55);white-space:nowrap}
.hdr-right{display:flex;align-items:center;gap:0;flex-shrink:0;margin-left:auto}
.btn-login-hdr{display:flex;align-items:center;gap:8px;background:#2979ff;color:#fff;padding:8px 18px;border-radius:22px;font-size:13px;font-weight:700;margin-right:14px;transition:.2s;white-space:nowrap;border:none;cursor:pointer}
.btn-login-hdr:hover{background:#1565c0}
.btn-login-hdr .login-avatar{width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.25);display:flex;align-items:center;justify-content:center;font-size:14px}
.hdr-lang{display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.8);font-size:12.5px;font-weight:700;padding:0 14px;cursor:pointer;border-left:1px solid rgba(255,255,255,.15);height:56px}

/* ── HERO ── */
.hero{position:relative;min-height:640px;background:#1a2a4a;overflow:hidden}
.hero-bg{position:absolute;inset:0;z-index:0;background:url('https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?w=1800&q=80') center/cover no-repeat;animation:heroPan 22s ease-in-out infinite alternate}
.hero-bg-overlay{position:absolute;inset:0;z-index:1;background:linear-gradient(180deg,rgba(0,0,0,.45) 0%,rgba(0,0,0,.25) 40%,rgba(0,0,0,.55) 100%)}
.hero-panel{position:relative;z-index:2;max-width:1300px;margin:0 auto;padding:28px 24px 40px}

/* ── SERVICE TABS ── */
.svc-tabs{background:#fff;border-radius:16px 16px 0 0;display:flex;align-items:stretch;overflow-x:auto;border-bottom:2px solid #f0f0f0}
.svc-tabs::-webkit-scrollbar{height:0}
.svc-tab{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:16px 22px;cursor:pointer;font-size:12.5px;font-weight:700;color:#666;border-bottom:3px solid transparent;transition:all .18s;gap:6px;white-space:nowrap;position:relative;flex-shrink:0}
.svc-tab:hover{color:var(--blue);background:#f8fbff}
.svc-tab.on{color:var(--blue);border-bottom-color:var(--blue)}
.svc-tab-icon{width:38px;height:38px;display:flex;align-items:center;justify-content:center}
.svc-tab-label{font-size:12px;font-weight:700;text-align:center;line-height:1.3}
.svc-badge{position:absolute;top:6px;right:4px;background:var(--orange);color:#fff;font-size:8.5px;font-weight:900;padding:1px 5px;border-radius:8px}
.svc-badge.blue{background:var(--blue)}

/* ── SEARCH BODY ── */
.search-body{background:#fff;border-radius:0 0 16px 16px;padding:22px 24px 0;box-shadow:0 12px 40px rgba(0,0,0,.2)}
.search-btn-wrap{display:flex;justify-content:center;padding:20px 0 28px}
.btn-search-big{background:linear-gradient(90deg,#2979ff,#1565c0);color:#fff;border:none;border-radius:30px;padding:16px 100px;font-size:18px;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;box-shadow:0 6px 24px rgba(41,121,255,.4);transition:all .22s;cursor:pointer;font-family:'Lato',sans-serif}
.btn-search-big:hover{transform:translateY(-2px);box-shadow:0 10px 36px rgba(41,121,255,.5)}

/* ── ALL SEARCH PANELS HIDDEN BY DEFAULT ── */
.search-panel{display:none}
.search-panel.active{display:block}

/* ── SHARED FIELD STYLES ── */
.trip-row{display:flex;align-items:center;margin-bottom:18px;gap:0}
.trip-opt{display:flex;align-items:center;gap:8px;margin-right:32px;cursor:pointer}
.t-radio{width:20px;height:20px;border-radius:50%;border:2px solid #ccc;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:.15s}
.t-radio.on{border-color:var(--blue);background:var(--blue)}
.t-radio.on::after{content:'';width:7px;height:7px;border-radius:50%;background:#fff;display:block}
.t-label{font-size:14px;font-weight:700;color:#333}
.trip-opt.on .t-label{color:var(--blue)}
.trip-row-right{margin-left:auto;font-size:13px;color:var(--blue);font-weight:700;cursor:pointer}
.fields-row{display:flex;align-items:stretch;border:1px solid #e0e0e0;border-radius:10px;overflow:visible;margin-bottom:14px}
.fld{flex:1;padding:14px 18px 12px;cursor:pointer;position:relative;border-right:1px solid #e8e8e8;transition:background .15s;min-width:0;background:#fff}
.fld:last-child{border-right:none}
.fld:hover{background:#f8fbff}
.fld:first-child{border-radius:10px 0 0 10px}
.fld:last-child{border-radius:0 10px 10px 0}
.fld.open{background:#e8f4ff;z-index:10}
.fld-label{font-size:11.5px;color:#888;font-weight:700;margin-bottom:6px;display:flex;align-items:center;gap:5px}
.fld-label i{font-size:10px;color:#aaa}
.fld-val{font-size:28px;font-weight:900;color:#333;line-height:1;letter-spacing:-.5px}
.fld-val-sm{font-size:16px;font-weight:900}
.fld-sub{font-size:11.5px;color:#666;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fld-sub em{font-style:normal;font-weight:700;color:#333}
.fld-date-big{font-size:42px;font-weight:900;color:#333;line-height:1;display:inline}
.fld-date-month{font-size:20px;font-weight:700;color:#333;margin-left:3px}
.fld-big-num{font-size:36px;font-weight:900;color:#333;line-height:1;display:inline}
.fld-input{width:100%;border:none;font-size:16px;font-weight:700;color:#333;padding:4px 0;background:transparent}
.fld-input:focus{outline:none}
.fld-input::placeholder{color:#bbb;font-weight:400}

/* Swap */
.swap-wrap{display:flex;align-items:center;justify-content:center;width:36px;flex-shrink:0;position:relative;z-index:5;margin:0 -18px}
.swap-circle{width:32px;height:32px;border-radius:50%;background:#fff;border:1.5px solid var(--blue);display:flex;align-items:center;justify-content:center;color:var(--blue);font-size:13px;cursor:pointer;transition:all .3s;box-shadow:0 2px 8px rgba(0,140,255,.2);z-index:5;position:relative}
.swap-circle:hover{background:var(--blue);color:#fff}

/* City dropdown */
.city-drop{position:absolute;top:calc(100% + 6px);left:0;min-width:380px;background:#fff;border:1.5px solid var(--blue);border-radius:12px;box-shadow:0 12px 40px rgba(0,0,0,.18);z-index:999;display:none;animation:sDown .18s ease;overflow:hidden}
.fld.open .city-drop{display:block}
.cd-search{padding:10px 12px;border-bottom:1px solid #eee;position:relative}
.cd-input{width:100%;border:1.5px solid #e0e0e0;border-radius:8px;padding:9px 12px 9px 36px;font-size:13px;font-family:'Lato',sans-serif;color:#333;transition:.15s}
.cd-input:focus{border-color:var(--blue)}
.cd-si{position:absolute;left:22px;top:20px;color:#aaa;font-size:13px}
.cd-grp-lbl{padding:8px 14px 4px;font-size:10px;font-weight:900;color:#aaa;text-transform:uppercase;letter-spacing:.8px}
.cd-item{display:flex;align-items:center;gap:12px;padding:11px 14px;cursor:pointer;transition:.12s}
.cd-item:hover{background:#f5faff}
.cd-ico{width:36px;height:36px;border-radius:9px;background:#e8f3ff;display:flex;align-items:center;justify-content:center;color:var(--blue);font-size:14px;flex-shrink:0}
.cd-city{font-size:13.5px;font-weight:700;color:#333}
.cd-airport{font-size:11px;color:#888}
.cd-code{margin-left:auto;font-size:15px;font-weight:900;color:var(--blue)}

/* Date picker */
.date-drop{position:absolute;top:calc(100% + 6px);left:0;width:320px;background:#fff;border:1.5px solid #e0e0e0;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.16);z-index:999;padding:16px;display:none;animation:sDown .18s ease}
.fld.open .date-drop{display:block}
.dp-hdr{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
.dp-month{font-size:14px;font-weight:900;color:#333}
.dp-nav{width:28px;height:28px;border-radius:7px;border:1.5px solid #e0e0e0;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.15s;font-size:11px;color:#555}
.dp-nav:hover{border-color:var(--blue);color:var(--blue)}
.dp-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:2px}
.dp-dn{text-align:center;font-size:9px;font-weight:900;color:#bbb;padding:4px 0;text-transform:uppercase}
.dp-d{text-align:center;padding:7px 2px;border-radius:7px;cursor:pointer;font-size:12.5px;color:#333;transition:.12s}
.dp-d:hover{background:#e8f4ff;color:var(--blue)}
.dp-d.today{color:var(--blue);font-weight:900}
.dp-d.sel{background:var(--blue);color:#fff;font-weight:900}
.dp-d.past{color:#ddd;cursor:not-allowed}
.dp-d.past:hover{background:none;color:#ddd}
.dp-fares{display:grid;grid-template-columns:repeat(7,1fr);gap:2px;margin-top:2px}
.dp-fare{text-align:center;font-size:8px;font-weight:700;color:#2ca84c;padding-bottom:2px}
.dp-fare.hi{color:#e74c3c}.dp-fare.md{color:var(--orange)}

/* Travellers popup */
.trav-drop{position:absolute;top:calc(100% + 6px);right:0;width:340px;background:#fff;border:1.5px solid #e0e0e0;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.16);z-index:999;padding:18px;display:none;animation:sDown .18s ease}
.fld.open .trav-drop{display:block}
.trav-r{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.trav-type{font-size:14px;font-weight:700;color:#333}
.trav-age{font-size:11px;color:#999;margin-top:1px}
.trav-ctr{display:flex;align-items:center;gap:12px}
.trav-btn{width:30px;height:30px;border-radius:50%;border:1.5px solid #ddd;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:900;color:#666;transition:.15s;cursor:pointer}
.trav-btn:hover:not(:disabled){border-color:var(--blue);color:var(--blue);background:#f0f7ff}
.trav-btn:disabled{opacity:.25;cursor:not-allowed}
.trav-num{font-size:16px;font-weight:900;color:#333;min-width:22px;text-align:center}
.trav-div{border:none;border-top:1px solid #eee;margin:14px 0}
.cabin-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:14px}
.cabin-opt{border:1.5px solid #e0e0e0;border-radius:9px;padding:10px 12px;cursor:pointer;transition:.15s}
.cabin-opt:hover{border-color:var(--blue)}
.cabin-opt.on{border-color:var(--blue);background:#f0f7ff}
.cabin-name{font-size:13px;font-weight:700;color:#333}
.cabin-desc{font-size:10.5px;color:#999;margin-top:2px}
.trav-done{width:100%;background:var(--blue);color:#fff;border-radius:9px;padding:11px;font-size:14px;font-weight:900;transition:.18s}
.trav-done:hover{background:#006be0}

/* Guest / rooms dropdown */
.guest-drop{position:absolute;top:calc(100% + 6px);left:0;width:300px;background:#fff;border:1.5px solid #e0e0e0;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.16);z-index:999;padding:18px;display:none;animation:sDown .18s ease}
.fld.open .guest-drop{display:block}

/* Special fares */
.special-fares{display:flex;align-items:center;gap:10px;margin-bottom:0;padding:14px 0 16px;flex-wrap:wrap}
.sf-label{font-size:12px;font-weight:900;color:#333;text-transform:uppercase;letter-spacing:.5px;margin-right:4px;white-space:nowrap}
.sf-pill{border:1.5px solid #e0e0e0;border-radius:8px;padding:8px 14px;cursor:pointer;transition:.18s;white-space:nowrap;display:flex;flex-direction:column;align-items:flex-start;gap:1px}
.sf-pill:hover{border-color:var(--blue)}
.sf-pill.on{border-color:var(--blue);background:#f0f7ff}
.sf-pill-name{font-size:13px;font-weight:700;color:#333;display:flex;align-items:center;gap:6px}
.sf-pill-sub{font-size:10.5px;color:#777}
.sf-pill-new{background:var(--orange);color:#fff;font-size:8px;font-weight:900;padding:1px 5px;border-radius:6px}
.sf-pill-discount{font-size:10.5px;color:var(--blue);font-weight:700}
.sf-tracker{margin-left:auto;border:1.5px solid #e0e0e0;border-radius:8px;padding:8px 14px;display:flex;align-items:center;gap:8px;cursor:pointer;transition:.18s}
.sf-tracker:hover{border-color:var(--blue)}
.sf-tracker-ico{width:28px;height:28px;background:linear-gradient(135deg,#667eea,#764ba2);border-radius:6px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:13px}
.sf-tracker-label{font-size:12.5px;font-weight:700;color:#333}

/* ZC bar */
.zc-bar{background:#f0f7ff;border-top:1px solid #e0eeff;padding:12px 20px;display:flex;align-items:center;gap:10px;margin:0 -24px}
.zc-checkbox{width:18px;height:18px;border:2px solid #ccc;border-radius:4px;flex-shrink:0;cursor:pointer;display:flex;align-items:center;justify-content:center}
.zc-text{font-size:13px;color:#333}
.zc-text strong{font-weight:900;color:#222}
.zc-link{color:var(--blue);font-weight:700;cursor:pointer}
.zc-logo{margin-left:auto;width:36px;height:36px;background:linear-gradient(135deg,#667eea,#764ba2);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:900;color:#fff}

/* ── HOTEL SEARCH SPECIFIC ── */
.hotel-fields-row{display:flex;align-items:stretch;border:1px solid #e0e0e0;border-radius:10px;overflow:visible;margin-bottom:14px}

/* ── STAR FILTER ── */
.star-filter{display:flex;align-items:center;gap:8px;padding:12px 0 16px;border-top:1px solid #f0f0f0;flex-wrap:wrap}
.star-filter-label{font-size:12px;font-weight:900;color:#333;text-transform:uppercase;letter-spacing:.5px;margin-right:4px}
.star-pill{border:1.5px solid #e0e0e0;border-radius:8px;padding:6px 14px;cursor:pointer;font-size:12.5px;font-weight:700;color:#666;transition:.18s;display:flex;align-items:center;gap:5px}
.star-pill:hover{border-color:var(--blue)}
.star-pill.on{border-color:var(--blue);background:#f0f7ff;color:var(--blue)}
.star-pill i{color:#fbbf24;font-size:11px}

/* ── CAR / TAXI ROW ── */
.car-type-row{display:flex;align-items:center;gap:10px;margin-bottom:14px;flex-wrap:wrap}
.car-type-pill{border:1.5px solid #e0e0e0;border-radius:8px;padding:8px 16px;cursor:pointer;font-size:13px;font-weight:700;color:#666;transition:.18s;display:flex;align-items:center;gap:7px}
.car-type-pill:hover{border-color:var(--blue)}
.car-type-pill.on{border-color:var(--blue);background:#f0f7ff;color:var(--blue)}
.car-type-pill i{font-size:15px}

/* ── ATTRACTION SEARCH ── */
.attr-cats{display:flex;align-items:center;gap:8px;padding:12px 0 16px;flex-wrap:wrap}
.attr-cat{border:1.5px solid #e0e0e0;border-radius:8px;padding:7px 14px;cursor:pointer;font-size:12.5px;font-weight:700;color:#666;transition:.18s;display:flex;align-items:center;gap:6px}
.attr-cat:hover{border-color:var(--blue)}
.attr-cat.on{border-color:var(--blue);background:#f0f7ff;color:var(--blue)}

/* ── TICKER ── */
.ticker-bar{background:#fff;border-bottom:1px solid #eee;overflow:hidden;height:38px;display:flex;align-items:center}
.ticker-lbl{display:flex;align-items:center;gap:6px;padding:0 16px 0 20px;font-size:12px;font-weight:900;color:var(--blue);white-space:nowrap;flex-shrink:0;border-right:2px solid #eee;height:100%;background:#fff}
.ticker-lbl i{color:var(--orange)}
.ticker-track{display:flex;animation:marquee 28s linear infinite;will-change:transform}
.ticker-track:hover{animation-play-state:paused}
.ticker-item{display:flex;align-items:center;gap:7px;padding:0 22px;font-size:12.5px;font-weight:700;color:#333;white-space:nowrap;height:38px;border-right:1px solid #eee}
.ticker-item .tkc{color:var(--orange);font-weight:900}
.ticker-item .tkd{color:#666;font-weight:400}

/* ── PAGE BODY ── */
.page-body{max-width:1300px;margin:0 auto;padding:26px 24px 44px}
.sec-hdr{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.sec-title{font-size:18px;font-weight:900;color:#222;display:flex;align-items:center;gap:10px}
.sec-tag{background:linear-gradient(90deg,var(--orange),#ff9a00);color:#fff;font-size:9.5px;padding:2px 9px;border-radius:12px;font-weight:900}
.sec-cta{font-size:12.5px;font-weight:700;color:var(--blue);display:flex;align-items:center;gap:5px}
.sec-cta:hover{text-decoration:underline}
.trust{background:#fff;border-radius:14px;box-shadow:0 2px 12px rgba(0,0,0,.08);display:flex;align-items:center;justify-content:space-around;padding:18px 28px;margin-bottom:24px;animation:fadeUp .6s .1s ease both;opacity:0;animation-fill-mode:both}
.tsi{text-align:center}.tsn{font-size:22px;font-weight:900;color:var(--blue);line-height:1}.tsl{font-size:11px;font-weight:700;color:#666;margin-top:3px}.tss{width:1px;height:44px;background:#eee}
.bcar{position:relative;border-radius:16px;overflow:hidden;margin-bottom:24px;box-shadow:0 4px 16px rgba(0,0,0,.12);animation:fadeUp .6s .15s ease both;opacity:0;animation-fill-mode:both}
.bctr{display:flex;transition:transform .55s cubic-bezier(.42,0,.2,1)}
.bcs{flex-shrink:0;width:100%;height:215px;position:relative;overflow:hidden}
.bcs img{width:100%;height:100%;object-fit:cover;display:block}
.bcov{position:absolute;inset:0;background:linear-gradient(90deg,rgba(0,20,80,.75) 0%,rgba(0,20,80,.12) 55%,transparent 100%);display:flex;align-items:center;padding:0 44px}
.bccp h2{color:#fff;font-size:24px;font-weight:900;line-height:1.22;margin-bottom:4px}
.bccp p{color:rgba(255,255,255,.82);font-size:12.5px;margin-bottom:12px}
.bcbtn{background:var(--orange);color:#fff;border-radius:20px;padding:8px 22px;font-size:13px;font-weight:900;display:inline-flex;align-items:center;gap:6px;transition:.2s;text-decoration:none}
.bcbtn:hover{background:#d85b1c}
.bcdots{position:absolute;bottom:12px;left:50%;transform:translateX(-50%);display:flex;gap:5px}
.bcdot{width:7px;height:7px;border-radius:50%;background:rgba(255,255,255,.45);cursor:pointer;transition:.2s}
.bcdot.on{background:#fff;width:18px;border-radius:4px}
.bcarr{position:absolute;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.32);color:#fff;border-radius:50%;width:34px;height:34px;font-size:13px;display:flex;align-items:center;justify-content:center;transition:.18s;cursor:pointer}
.bcarr:hover{background:rgba(0,0,0,.58)}.bcprev{left:10px}.bcnext{right:10px}
.g4{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px}
.g6{display:grid;grid-template-columns:repeat(6,1fr);gap:12px;margin-bottom:24px}
.g3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px}
.dc{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.09);cursor:pointer;transition:all .25s;position:relative}
.dc:hover{transform:translateY(-5px);box-shadow:0 10px 30px rgba(0,0,0,.15)}
.dc img{width:100%;height:148px;object-fit:cover;display:block}
.dcbadge{position:absolute;top:9px;left:9px;color:#fff;font-size:9.5px;font-weight:900;padding:3px 9px;border-radius:11px;text-transform:uppercase}
.dcbody{padding:11px 13px 13px}
.dct{font-size:13.5px;font-weight:900;color:#222;margin-bottom:2px}
.dcs{font-size:11.5px;color:#666}
.dcp{font-size:14.5px;font-weight:900;color:var(--blue);margin-top:5px}
.dcp s{color:#aaa;font-size:11.5px;font-weight:400;margin-left:4px}
.dcsa{font-size:10px;color:var(--green);font-weight:700;margin-top:1px}
.dst{border-radius:14px;overflow:hidden;cursor:pointer;box-shadow:0 2px 12px rgba(0,0,0,.09);transition:all .25s;position:relative;aspect-ratio:.68}
.dst:hover{transform:translateY(-5px) scale(1.025);box-shadow:0 10px 30px rgba(0,0,0,.15)}
.dst img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s}
.dst:hover img{transform:scale(1.07)}
.dstov{position:absolute;bottom:0;left:0;right:0;background:linear-gradient(0deg,rgba(0,0,0,.78) 0%,transparent 60%);padding:20px 10px 10px}
.dstn{color:#fff;font-size:13px;font-weight:900}.dstp{color:rgba(255,255,255,.82);font-size:10.5px;margin-top:1px}
.dsttag{position:absolute;top:8px;right:8px;background:rgba(0,0,0,.45);backdrop-filter:blur(6px);color:#fff;font-size:9px;font-weight:900;padding:2px 7px;border-radius:10px}
.wbc{background:#fff;border-radius:14px;padding:18px 16px;display:flex;align-items:flex-start;gap:13px;box-shadow:0 2px 8px rgba(0,0,0,.07);transition:all .22s;border:1.5px solid #eee;cursor:pointer}
.wbc:hover{border-color:var(--blue);box-shadow:0 6px 22px rgba(0,140,255,.1);transform:translateY(-2px)}
.wbic{width:46px;height:46px;border-radius:12px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:20px}
.wbt{font-size:13.5px;font-weight:900;color:#222;margin-bottom:3px}.wbd{font-size:11.5px;color:#666;line-height:1.55}
.ofc{border-radius:14px;overflow:hidden;cursor:pointer;box-shadow:0 2px 12px rgba(0,0,0,.09);transition:all .22s;background:#fff;display:flex;align-items:stretch}
.ofc:hover{transform:translateY(-4px);box-shadow:0 10px 30px rgba(0,0,0,.15)}
.ofcl{width:90px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:36px}
.ofcb{padding:14px 14px 14px 0;flex:1}
.ofcode{display:inline-block;background:#fff3e0;border:1px dashed var(--orange);color:var(--orange);font-size:10.5px;font-weight:900;padding:2px 8px;border-radius:6px;margin-bottom:5px}
.oftt{font-size:13.5px;font-weight:900;color:#222;margin-bottom:3px}
.ofds{font-size:11px;color:#666;line-height:1.5}
.abanner{background:linear-gradient(135deg,#003580 0%,#0062c4 100%);border-radius:18px;padding:28px 36px;display:flex;align-items:center;justify-content:space-between;margin-bottom:26px;overflow:hidden;position:relative}
.abanner::before{content:'';position:absolute;right:220px;top:-60px;width:300px;height:300px;border-radius:50%;background:rgba(255,255,255,.055);pointer-events:none}
.al h2{color:#fff;font-size:22px;font-weight:900;margin-bottom:6px}
.al p{color:rgba(255,255,255,.72);font-size:13px;margin-bottom:16px;line-height:1.6}
.app-btns{display:flex;gap:10px}
.abtn{background:rgba(255,255,255,.11);border:1.5px solid rgba(255,255,255,.28);color:#fff;border-radius:10px;padding:9px 15px;display:flex;align-items:center;gap:9px;transition:.2s;cursor:pointer}
.abtn:hover{background:rgba(255,255,255,.2)}
.abtn i{font-size:19px}
.abtxt span:first-child{font-size:9.5px;color:rgba(255,255,255,.62);display:block}
.abtxt span:last-child{font-size:13px;font-weight:900}
.aphones{display:flex;align-items:flex-end;gap:12px}
.aphone{width:88px;height:175px;border-radius:17px;overflow:hidden;border:2px solid rgba(255,255,255,.22)}
.aphone img{width:100%;height:100%;object-fit:cover;opacity:.65}
.aphone:first-child{transform:rotate(-6deg) translateY(8px)}
.aphone:last-child{transform:rotate(4deg) translateY(8px)}
.tchips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:24px}
.tchip{display:flex;align-items:center;gap:7px;background:#fff;border:1.5px solid #e0e0e0;border-radius:22px;padding:7px 14px;font-size:12.5px;font-weight:700;color:#555;cursor:pointer;transition:.18s}
.tchip:hover{border-color:var(--blue);color:var(--blue);background:#f0f7ff}
.tchip i{font-size:12px;color:var(--orange)}
footer{background:#1a1a2e;color:rgba(255,255,255,.72);padding:38px 0 16px}
.fi{max-width:1300px;margin:0 auto;padding:0 24px}
.fg{display:grid;grid-template-columns:2.2fr 1fr 1fr 1fr 1fr;gap:28px;margin-bottom:28px}
.fbl{font-size:20px;font-weight:900;color:#fff;margin-bottom:9px}
.fbl em{color:var(--yellow);font-style:normal}
.fdesc{font-size:12.5px;color:rgba(255,255,255,.48);line-height:1.78;margin-bottom:14px}
.fsoc{display:flex;gap:7px}
.fsi{width:32px;height:32px;border-radius:7px;background:rgba(255,255,255,.08);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.6);font-size:13px;cursor:pointer;transition:.18s}
.fsi:hover{background:var(--blue);color:#fff}
.fct{color:#fff;font-size:11.5px;font-weight:900;letter-spacing:.5px;text-transform:uppercase;margin-bottom:12px}
.fcol li{margin-bottom:8px}.fcol a{color:rgba(255,255,255,.48);font-size:12.5px;transition:color .15s}
.fcol a:hover{color:#fff}
.fpay{display:flex;align-items:center;gap:8px;margin-top:14px}
.fpi{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);border-radius:6px;padding:4px 10px;font-size:10px;font-weight:700;color:rgba(255,255,255,.55)}
.fbot{border-top:1px solid rgba(255,255,255,.09);padding-top:16px;display:flex;align-items:center;justify-content:space-between;font-size:11.5px;color:rgba(255,255,255,.35)}
.fbot a{color:rgba(255,255,255,.35);margin-left:14px;transition:color .15s}.fbot a:hover{color:#fff}
.movl{position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;display:none;align-items:center;justify-content:center;backdrop-filter:blur(3px)}
.movl.show{display:flex}
.mbox{background:#fff;border-radius:18px;width:420px;max-width:96vw;overflow:hidden;box-shadow:0 28px 90px rgba(0,0,0,.3);animation:popIn .24s ease}
.mhdr{background:linear-gradient(135deg,#003580,#0062c4);padding:22px 26px;position:relative}
.mhdr h3{color:#fff;font-size:19px;font-weight:900;margin-bottom:3px}
.mhdr p{color:rgba(255,255,255,.68);font-size:12.5px}
.mcls{position:absolute;top:13px;right:13px;background:rgba(255,255,255,.18);border:none;color:#fff;width:28px;height:28px;border-radius:50%;font-size:14px;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.15s}
.mcls:hover{background:rgba(255,255,255,.32)}
.mbody{padding:20px 26px}
.mtabs{display:flex;border-bottom:2px solid #eee;margin-bottom:18px}
.mtab{flex:1;text-align:center;padding:9px;font-size:13.5px;font-weight:700;color:#666;cursor:pointer;border-bottom:2.5px solid transparent;margin-bottom:-2px;transition:.15s}
.mtab.on{color:var(--blue);border-bottom-color:var(--blue)}
.fg-m{margin-bottom:14px}
.fg-m label{font-size:11px;font-weight:900;color:#666;display:block;margin-bottom:5px;text-transform:uppercase;letter-spacing:.6px}
.finp{width:100%;border:1.5px solid #e0e0e0;border-radius:9px;padding:11px 13px;font-size:13.5px;color:#333;transition:border-color .15s;font-family:'Lato',sans-serif}
.finp:focus{border-color:var(--blue);outline:none;box-shadow:0 0 0 3px rgba(0,140,255,.08)}
.ph-wrap{display:flex;border:1.5px solid #e0e0e0;border-radius:9px;overflow:hidden;transition:border-color .15s}
.ph-wrap:focus-within{border-color:var(--blue)}
.phcode{background:#f5f5f5;border:none;border-right:1.5px solid #e0e0e0;padding:0 11px;font-size:13.5px;font-weight:700;color:#333;font-family:'Lato',sans-serif}
.phnum{flex:1;border:none;padding:11px 13px;font-size:13.5px;color:#333;font-family:'Lato',sans-serif}
.frow-m{display:flex;gap:8px}
.bprim{width:100%;background:linear-gradient(90deg,#2979ff,#006be0);color:#fff;border-radius:9px;padding:13px;font-size:15px;font-weight:900;transition:.18s;margin-top:2px}
.bprim:hover{opacity:.9;transform:translateY(-1px)}
.mor{display:flex;align-items:center;gap:10px;margin:14px 0;color:#aaa;font-size:12px;font-weight:700}
.mor::before,.mor::after{content:'';flex:1;height:1px;background:#eee}
.soclg{display:flex;gap:9px}
.soclb{flex:1;border:1.5px solid #e0e0e0;border-radius:9px;padding:10px;display:flex;align-items:center;justify-content:center;gap:7px;font-size:12.5px;font-weight:700;color:#333;cursor:pointer;transition:.15s;background:#fff}
.soclb:hover{border-color:var(--blue);background:#f0f7ff}
.soclb .fa-google{color:#ea4335}.soclb .fa-facebook-f{color:#1877f2}
.toast{position:fixed;bottom:24px;right:24px;z-index:9999;background:#1a1a2e;color:#fff;border-radius:12px;padding:12px 18px;font-size:13.5px;font-weight:700;box-shadow:0 8px 32px rgba(0,0,0,.28);align-items:center;gap:9px;display:none;max-width:320px;animation:toastIn .28s ease}
.toast.show{display:flex}
.tsto{font-size:16px;color:var(--green)}
.a1{animation:fadeUp .6s .08s ease both;opacity:0;animation-fill-mode:both}
.a2{animation:fadeUp .6s .14s ease both;opacity:0;animation-fill-mode:both}
.a3{animation:fadeUp .6s .2s ease both;opacity:0;animation-fill-mode:both}
.a4{animation:fadeUp .6s .26s ease both;opacity:0;animation-fill-mode:both}
.a5{animation:fadeUp .6s .32s ease both;opacity:0;animation-fill-mode:both}
.a6{animation:fadeUp .6s .38s ease both;opacity:0;animation-fill-mode:both}
@media(max-width:1100px){.g4{grid-template-columns:repeat(2,1fr)}.g6{grid-template-columns:repeat(3,1fr)}.fg{grid-template-columns:1fr 1fr 1fr}.hni-text{display:none}}
@media(max-width:780px){.g4,.g3,.g6{grid-template-columns:repeat(2,1fr)}.trust{flex-wrap:wrap;gap:16px}.tss{display:none}.abanner{flex-direction:column;gap:20px}.fg{grid-template-columns:1fr 1fr}.hdr-nav-items{display:none}.special-fares{flex-wrap:wrap}}
@media(max-width:480px){.svc-tabs{overflow-x:auto}.g4,.g3,.g6{grid-template-columns:1fr}}
</style>
</head>
<body>

<!-- HEADER -->
<div id="hdr">
  <div class="hdr-top">
    <a href="index.php" class="mmt-logo">
      <span class="logo-make">Journey</span>
      <span class="logo-my-box">F</span>
      <span class="logo-trip">inder</span>
    </a>
    <div class="hdr-nav-items">
      <a href="partner_landing.php" class="hni">
        <div class="hni-icon" style="background:rgba(255,150,0,.15);border-radius:8px;padding:4px">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z" stroke="#ff9800" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><polyline points="9,22 9,12 15,12 15,22" stroke="#ff9800" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <div class="hni-text"><div class="hni-title">List Your Property</div><div class="hni-sub">Grow your business!</div></div>
      </a>
      <div class="hni" onclick="showT('myBiz — Business Travel Solution')">
        <div class="hni-icon"><div style="background:var(--orange);border-radius:6px;width:28px;height:28px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;color:#fff">my</div></div>
        <div class="hni-text"><div class="hni-title"><span style="color:#ff9800;font-size:15px;font-weight:900">Biz</span> &nbsp;Introducing myBiz</div><div class="hni-sub">Business Travel Solution</div></div>
      </div>
      <a href="<?= $isLoggedIn ? 'dashboard.php?tab=wishlist' : 'login.php' ?>" class="hni">
        <div class="hni-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="#e91e63" stroke="#e91e63" stroke-width="1.5"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg></div>
        <div class="hni-text"><div class="hni-title">Wishlist</div><div class="hni-sub">Save favourites</div></div>
      </a>
      <a href="<?= $isLoggedIn ? 'dashboard.php' : 'login.php' ?>" class="hni">
        <div class="hni-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none"><rect x="2" y="7" width="20" height="14" rx="2" stroke="#fff" stroke-width="1.8"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2" stroke="#fff" stroke-width="1.8"/><line x1="12" y1="12" x2="12" y2="16" stroke="#fff" stroke-width="1.8"/><line x1="10" y1="14" x2="14" y2="14" stroke="#fff" stroke-width="1.8"/></svg></div>
        <div class="hni-text"><div class="hni-title">My Trips</div><div class="hni-sub">Manage your bookings</div></div>
      </a>
    </div>
    <div class="hdr-right">
      <?php if($isLoggedIn): ?>
        <button class="btn-login-hdr" onclick="window.location.href='<?= $userRole==='admin'?'admin_dashboard.php':($userRole==='partner'?'partner_dashboard.php':'dashboard.php') ?>'">
          <div class="login-avatar"><i class="fas fa-user-check"></i></div>
          Hi, <?= htmlspecialchars(explode(' ',$userName)[0]) ?>
        </button>
        <button class="btn-login-hdr" onclick="window.location.href='logout.php'" style="background:#e74c3c;margin-left:-8px">Logout</button>
      <?php else: ?>
        <button class="btn-login-hdr" onclick="openM()">
          <div class="login-avatar"><i class="fas fa-user"></i></div>
          Login or Create Account
          <i class="fas fa-chevron-down" style="font-size:10px;opacity:.8"></i>
        </button>
      <?php endif; ?>
      <div class="hdr-lang">
        <span style="font-size:20px">🇮🇳</span><span>INR</span>
        <span style="color:rgba(255,255,255,.35);margin:0 2px">|</span><span>English</span>
        <i class="fas fa-chevron-down" style="font-size:10px;opacity:.6;margin-left:2px"></i>
      </div>
    </div>
  </div>
</div>

<!-- HERO -->
<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-bg-overlay"></div>
  <div class="hero-panel">
    <div>

      <!-- SERVICE TABS -->
      <div class="svc-tabs" id="svcTabs">
        <div class="svc-tab on" data-svc="flights" onclick="switchTab('flights')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><path d="M6 24l4-1 6 6 14-18-3-2-11 12-4-3-1-4-3 1 1 5 3 2-1 2z" fill="#008cff"/></svg></div>
          <div class="svc-tab-label">Flights</div>
        </div>
        <div class="svc-tab" data-svc="hotels" onclick="switchTab('hotels')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><rect x="6" y="14" width="28" height="20" rx="2" stroke="#666" stroke-width="2"/><path d="M12 14V9h16v5" stroke="#666" stroke-width="2"/><rect x="14" y="20" width="5" height="5" fill="#666" rx="1"/><rect x="21" y="20" width="5" height="5" fill="#666" rx="1"/><rect x="16" y="28" width="8" height="6" fill="#666" rx="1"/></svg></div>
          <div class="svc-tab-label">Hotels</div>
        </div>
        <div class="svc-tab" data-svc="villas" onclick="switchTab('villas')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><path d="M8 20L20 8l12 12" stroke="#666" stroke-width="2" stroke-linecap="round"/><rect x="10" y="20" width="20" height="14" stroke="#666" stroke-width="2" rx="1"/><rect x="16" y="26" width="8" height="8" fill="#666" rx="1"/></svg></div>
          <div class="svc-tab-label" style="text-align:center">Villas &amp;<br/>Homestays</div>
        </div>
        <div class="svc-tab" data-svc="holidays" onclick="switchTab('holidays')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="16" r="5" stroke="#666" stroke-width="2"/><path d="M8 34c0-6.627 5.373-12 12-12s12 5.373 12 12" stroke="#666" stroke-width="2" stroke-linecap="round"/></svg></div>
          <div class="svc-tab-label" style="text-align:center">Holiday<br/>Packages</div>
        </div>
        <div class="svc-tab" data-svc="trains" onclick="switchTab('trains')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><rect x="10" y="8" width="20" height="22" rx="4" stroke="#666" stroke-width="2"/><line x1="10" y1="18" x2="30" y2="18" stroke="#666" stroke-width="2"/><circle cx="14" cy="34" r="2" stroke="#666" stroke-width="2"/><circle cx="26" cy="34" r="2" stroke="#666" stroke-width="2"/></svg></div>
          <div class="svc-tab-label">Trains</div>
        </div>
        <div class="svc-tab" data-svc="buses" onclick="switchTab('buses')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><rect x="7" y="10" width="26" height="18" rx="3" stroke="#666" stroke-width="2"/><line x1="7" y1="20" x2="33" y2="20" stroke="#666" stroke-width="1.5"/><circle cx="12" cy="32" r="2.5" stroke="#666" stroke-width="2"/><circle cx="28" cy="32" r="2.5" stroke="#666" stroke-width="2"/></svg></div>
          <div class="svc-tab-label">Buses</div>
        </div>
        <div class="svc-tab" data-svc="cabs" onclick="switchTab('cabs')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><path d="M8 22L10 14Q11 12 13 12h14q2 0 3 2l2 8" stroke="#666" stroke-width="2" stroke-linecap="round"/><rect x="6" y="22" width="28" height="10" rx="3" stroke="#666" stroke-width="2"/><circle cx="13" cy="33" r="2.5" stroke="#666" stroke-width="2"/><circle cx="27" cy="33" r="2.5" stroke="#666" stroke-width="2"/></svg></div>
          <div class="svc-tab-label">Cabs</div>
        </div>
        <div class="svc-tab" data-svc="tours" onclick="switchTab('tours')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="10" stroke="#666" stroke-width="2"/><circle cx="20" cy="20" r="3" fill="#666"/><line x1="20" y1="8" x2="20" y2="12" stroke="#666" stroke-width="2"/><line x1="20" y1="28" x2="20" y2="32" stroke="#666" stroke-width="2"/><line x1="8" y1="20" x2="12" y2="20" stroke="#666" stroke-width="2"/><line x1="28" y1="20" x2="32" y2="20" stroke="#666" stroke-width="2"/></svg></div>
          <div class="svc-tab-label" style="text-align:center">Tours &amp;<br/>Attractions</div>
          <span class="svc-badge">new</span>
        </div>
        <div class="svc-tab" data-svc="visa" onclick="switchTab('visa')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><rect x="6" y="10" width="28" height="20" rx="3" stroke="#666" stroke-width="2"/><line x1="6" y1="17" x2="34" y2="17" stroke="#666" stroke-width="2"/><circle cx="12" cy="24" r="2" fill="#666"/><line x1="18" y1="23" x2="28" y2="23" stroke="#666" stroke-width="1.5" stroke-linecap="round"/></svg></div>
          <div class="svc-tab-label">Visa</div>
        </div>
        <div class="svc-tab" data-svc="cruise" onclick="switchTab('cruise')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><path d="M8 28Q20 20 32 28" stroke="#666" stroke-width="2" stroke-linecap="round"/><path d="M12 28L14 18h12l2 10" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><line x1="20" y1="18" x2="20" y2="10" stroke="#666" stroke-width="2"/></svg></div>
          <div class="svc-tab-label">Cruise</div>
          <span class="svc-badge blue">new</span>
        </div>
        <div class="svc-tab" data-svc="forex" onclick="switchTab('forex')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="12" stroke="#666" stroke-width="2"/><path d="M15 17Q15 13 20 13Q25 13 25 17Q25 21 20 21Q25 21 25 25Q25 29 20 29Q15 29 15 25" stroke="#666" stroke-width="2" stroke-linecap="round"/></svg></div>
          <div class="svc-tab-label" style="text-align:center">Forex Card<br/>&amp; Currency</div>
        </div>
        <div class="svc-tab" data-svc="insurance" onclick="switchTab('insurance')">
          <div class="svc-tab-icon"><svg width="34" height="34" viewBox="0 0 40 40" fill="none"><path d="M20 8L32 12L32 22Q32 30 20 34Q8 30 8 22L8 12Z" stroke="#666" stroke-width="2" stroke-linejoin="round"/><polyline points="14,20 18,24 26,16" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
          <div class="svc-tab-label" style="text-align:center">Travel<br/>Insurance</div>
        </div>
      </div><!-- /svc-tabs -->

      <!-- ══════════════════════════════════════
           SEARCH PANELS — one per tab
      ══════════════════════════════════════ -->
      <div class="search-body">

        <!-- ①  FLIGHTS -->
        <div class="search-panel active" id="panel-flights">
          <div class="trip-row">
            <div class="trip-opt on" onclick="selTrip(this,'one','flights')"><div class="t-radio on"></div><span class="t-label">One Way</span></div>
            <div class="trip-opt" onclick="selTrip(this,'round','flights')"><div class="t-radio"></div><span class="t-label">Round Trip</span></div>
            <div class="trip-opt" onclick="selTrip(this,'multi','flights')"><div class="t-radio"></div><span class="t-label">Multi City</span></div>
            <div class="trip-row-right">Book International and Domestic Flights</div>
          </div>
          <div class="fields-row">
            <!-- FROM -->
            <div class="fld" id="fldF" tabindex="0" onfocus="openFld('fldF')" onblur="closeFldD('fldF')">
              <div class="fld-label">From <i class="fas fa-chevron-down"></i></div>
              <div class="fld-val" id="fldFv">Delhi</div>
              <div class="fld-sub" id="fldFs">DEL, Delhi Airport India</div>
              <div class="city-drop">
                <div class="cd-search" style="position:relative"><i class="fas fa-search cd-si"></i><input class="cd-input" placeholder="Search city or airport…" onmousedown="event.stopPropagation()"/></div>
                <div class="cd-grp-lbl">Popular Cities</div>
                <div class="cd-item" onmousedown="pickC('from','Delhi','DEL, Delhi Airport India')"><div class="cd-ico"><i class="fas fa-plane-departure"></i></div><div><div class="cd-city">Delhi</div><div class="cd-airport">DEL, Indira Gandhi International</div></div><div class="cd-code">DEL</div></div>
                <div class="cd-item" onmousedown="pickC('from','Mumbai','BOM, Chhatrapati Shivaji')"><div class="cd-ico"><i class="fas fa-plane-departure"></i></div><div><div class="cd-city">Mumbai</div><div class="cd-airport">BOM, Chhatrapati Shivaji Maharaj</div></div><div class="cd-code">BOM</div></div>
                <div class="cd-item" onmousedown="pickC('from','Bengaluru','BLR, Kempegowda International')"><div class="cd-ico"><i class="fas fa-plane-departure"></i></div><div><div class="cd-city">Bengaluru</div><div class="cd-airport">BLR, Kempegowda International</div></div><div class="cd-code">BLR</div></div>
                <div class="cd-item" onmousedown="pickC('from','Kolkata','CCU, Netaji Subhas Chandra Bose')"><div class="cd-ico"><i class="fas fa-plane-departure"></i></div><div><div class="cd-city">Kolkata</div><div class="cd-airport">CCU, Netaji Subhas Chandra Bose</div></div><div class="cd-code">CCU</div></div>
                <div class="cd-item" onmousedown="pickC('from','Hyderabad','HYD, Rajiv Gandhi International')"><div class="cd-ico"><i class="fas fa-plane-departure"></i></div><div><div class="cd-city">Hyderabad</div><div class="cd-airport">HYD, Rajiv Gandhi International</div></div><div class="cd-code">HYD</div></div>
                <div class="cd-item" onmousedown="pickC('from','Chennai','MAA, Chennai International')"><div class="cd-ico"><i class="fas fa-plane-departure"></i></div><div><div class="cd-city">Chennai</div><div class="cd-airport">MAA, Chennai International</div></div><div class="cd-code">MAA</div></div>
              </div>
            </div>
            <div class="swap-wrap"><div class="swap-circle" onclick="doSwap()"><i class="fas fa-exchange-alt"></i></div></div>
            <!-- TO -->
            <div class="fld" id="fldT" tabindex="0" onfocus="openFld('fldT')" onblur="closeFldD('fldT')">
              <div class="fld-label">To <i class="fas fa-chevron-down"></i></div>
              <div class="fld-val" id="fldTv">Mumbai</div>
              <div class="fld-sub" id="fldTs">BOM, Chhatrapati Shivaji</div>
              <div class="city-drop">
                <div class="cd-search" style="position:relative"><i class="fas fa-search cd-si"></i><input class="cd-input" placeholder="Search city or airport…" onmousedown="event.stopPropagation()"/></div>
                <div class="cd-grp-lbl">Popular Destinations</div>
                <div class="cd-item" onmousedown="pickC('to','Goa','GOI, Dabolim Airport')"><div class="cd-ico"><i class="fas fa-umbrella-beach"></i></div><div><div class="cd-city">Goa</div><div class="cd-airport">GOI, Dabolim Airport</div></div><div class="cd-code">GOI</div></div>
                <div class="cd-item" onmousedown="pickC('to','Dubai','DXB, Dubai International')"><div class="cd-ico"><i class="fas fa-city"></i></div><div><div class="cd-city">Dubai</div><div class="cd-airport">DXB, Dubai International</div></div><div class="cd-code">DXB</div></div>
                <div class="cd-item" onmousedown="pickC('to','Bangkok','BKK, Suvarnabhumi International')"><div class="cd-ico"><i class="fas fa-torii-gate"></i></div><div><div class="cd-city">Bangkok</div><div class="cd-airport">BKK, Suvarnabhumi International</div></div><div class="cd-code">BKK</div></div>
                <div class="cd-item" onmousedown="pickC('to','Singapore','SIN, Changi Airport')"><div class="cd-ico"><i class="fas fa-star"></i></div><div><div class="cd-city">Singapore</div><div class="cd-airport">SIN, Changi Airport</div></div><div class="cd-code">SIN</div></div>
                <div class="cd-item" onmousedown="pickC('to','London','LHR, Heathrow Airport')"><div class="cd-ico"><i class="fas fa-landmark"></i></div><div><div class="cd-city">London</div><div class="cd-airport">LHR, Heathrow Airport</div></div><div class="cd-code">LHR</div></div>
              </div>
            </div>
            <!-- DEPARTURE -->
            <div class="fld" id="fldD" tabindex="0" onfocus="openFld('fldD')" onblur="closeFldD('fldD')">
              <div class="fld-label">Departure <i class="fas fa-chevron-down"></i></div>
              <div style="display:flex;align-items:baseline;gap:3px"><span class="fld-date-big" id="fldDv">14</span><span class="fld-date-month" id="fldDm">Mar'26</span></div>
              <div class="fld-sub" id="fldDd">Saturday</div>
              <div class="date-drop" id="depCal"></div>
            </div>
            <!-- RETURN -->
            <div class="fld" id="fldR" onclick="enableReturn()" style="cursor:pointer">
              <div class="fld-label">Return <i class="fas fa-chevron-down"></i></div>
              <div style="font-size:12px;color:#aaa;line-height:1.5;margin-top:4px">Tap to add a return date<br/>for bigger discounts</div>
            </div>
            <!-- TRAVELLERS -->
            <div class="fld" id="fldTv2" tabindex="0" onfocus="openFld('fldTv2')" onblur="closeFldD('fldTv2')">
              <div class="fld-label">Travellers &amp; Class <i class="fas fa-chevron-down"></i></div>
              <div style="display:flex;align-items:baseline;gap:4px"><span class="fld-big-num" id="travNumBig">1</span><span style="font-size:18px;font-weight:700;color:#333"> Traveller</span></div>
              <div class="fld-sub" id="fldCabin">Economy/Premium Economy</div>
              <div class="trav-drop">
                <div class="trav-r"><div><div class="trav-type">Adults</div><div class="trav-age">(12+ yrs)</div></div><div class="trav-ctr"><button class="trav-btn" id="adD" disabled onclick="chPax('a',-1,event)">−</button><span class="trav-num" id="adN">1</span><button class="trav-btn" onclick="chPax('a',1,event)">+</button></div></div>
                <div class="trav-r"><div><div class="trav-type">Children</div><div class="trav-age">(2–12 yrs)</div></div><div class="trav-ctr"><button class="trav-btn" id="chD" disabled onclick="chPax('c',-1,event)">−</button><span class="trav-num" id="chN">0</span><button class="trav-btn" onclick="chPax('c',1,event)">+</button></div></div>
                <div class="trav-r"><div><div class="trav-type">Infants</div><div class="trav-age">(below 2 yrs)</div></div><div class="trav-ctr"><button class="trav-btn" id="inD" disabled onclick="chPax('i',-1,event)">−</button><span class="trav-num" id="inN">0</span><button class="trav-btn" onclick="chPax('i',1,event)">+</button></div></div>
                <hr class="trav-div"/>
                <div style="font-size:11px;font-weight:900;color:#aaa;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px">Choose Travel Class</div>
                <div class="cabin-grid">
                  <div class="cabin-opt on" onclick="sCabin(this,'Economy/Premium Economy')"><div class="cabin-name">Economy</div><div class="cabin-desc">Most affordable</div></div>
                  <div class="cabin-opt" onclick="sCabin(this,'Premium Economy')"><div class="cabin-name">Premium Economy</div><div class="cabin-desc">Extra legroom</div></div>
                  <div class="cabin-opt" onclick="sCabin(this,'Business Class')"><div class="cabin-name">Business</div><div class="cabin-desc">Lie-flat beds</div></div>
                  <div class="cabin-opt" onclick="sCabin(this,'First Class')"><div class="cabin-name">First Class</div><div class="cabin-desc">Ultimate luxury</div></div>
                </div>
                <button class="trav-done" onclick="applyTrav(event)">Apply</button>
              </div>
            </div>
          </div>
          <!-- Special Fares -->
          <div class="special-fares">
            <span class="sf-label">Special<br/>Fares</span>
            <div class="sf-pill on" onclick="selFare(this)"><div class="sf-pill-name">Regular</div><div class="sf-pill-sub">Regular fares</div></div>
            <div class="sf-pill" onclick="selFare(this)"><div class="sf-pill-name">Travelling for Work? <span class="sf-pill-new">new</span></div><div class="sf-pill-discount">Upto 10% Extra Savings!</div></div>
            <div class="sf-pill" onclick="selFare(this)"><div class="sf-pill-name">Student</div><div class="sf-pill-discount">Extra discounts/baggage</div></div>
            <div class="sf-pill" onclick="selFare(this)"><div class="sf-pill-name">Armed Forces</div><div class="sf-pill-discount">Up to ₹600 off</div></div>
            <div class="sf-pill" onclick="selFare(this)"><div class="sf-pill-name">Senior Citizen</div><div class="sf-pill-discount">Up to ₹600 off</div></div>
            <div class="sf-pill" onclick="selFare(this)"><div class="sf-pill-name">Doctor and Nurses</div><div class="sf-pill-discount">Up to ₹600 off</div></div>
            <div class="sf-tracker" onclick="showT('Flight Tracker — track any flight in real time!')"><div class="sf-tracker-ico"><i class="fas fa-location-arrow"></i></div><div class="sf-tracker-label">Flight Tracker</div><span class="sf-pill-new" style="margin-left:4px">new</span></div>
          </div>
          <!-- ZC Bar -->
          <div class="zc-bar"><div class="zc-checkbox" id="zcCheck" onclick="toggleZC()"></div><div class="zc-text"><strong>Add Zero Cancellation</strong> &nbsp; Get 100% refund on cancellation &nbsp;<span class="zc-link" onclick="showT('Zero Cancellation: Full refund if you cancel for any reason.')">View Details</span></div><div class="zc-logo">Z</div></div>
        </div><!-- /panel-flights -->

        <!-- ②  HOTELS -->
        <div class="search-panel" id="panel-hotels">
          <div class="fields-row">
            <div class="fld" style="flex:2">
              <div class="fld-label"><i class="fas fa-map-marker-alt"></i> City / Destination / Property</div>
              <input class="fld-input" type="text" id="hotelCity" placeholder="Search city, area or hotel name…" style="font-size:18px"/>
            </div>
            <div class="fld" id="htlCI" tabindex="0" onfocus="openFld('htlCI')" onblur="closeFldD('htlCI')">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Check-in</div>
              <div style="display:flex;align-items:baseline;gap:3px"><span class="fld-date-big" id="htlCIv">15</span><span class="fld-date-month" id="htlCIm">Mar'26</span></div>
              <div class="fld-sub" id="htlCId">Sunday</div>
              <div class="date-drop" id="htlCICal"></div>
            </div>
            <div class="fld" id="htlCO" tabindex="0" onfocus="openFld('htlCO')" onblur="closeFldD('htlCO')">
              <div class="fld-label"><i class="fas fa-calendar-check"></i> Check-out</div>
              <div style="display:flex;align-items:baseline;gap:3px"><span class="fld-date-big" id="htlCOv">17</span><span class="fld-date-month" id="htlCOm">Mar'26</span></div>
              <div class="fld-sub" id="htlCOd">Tuesday · 2 Nights</div>
              <div class="date-drop" id="htlCOCal"></div>
            </div>
            <div class="fld" id="htlGuests" tabindex="0" onfocus="openFld('htlGuests')" onblur="closeFldD('htlGuests')">
              <div class="fld-label"><i class="fas fa-users"></i> Guests &amp; Rooms</div>
              <div style="display:flex;align-items:baseline;gap:4px"><span class="fld-big-num" id="htlGuestNum">2</span><span style="font-size:18px;font-weight:700;color:#333"> Guests</span></div>
              <div class="fld-sub" id="htlRoomSub">1 Room</div>
              <div class="guest-drop">
                <div class="trav-r"><div><div class="trav-type">Guests</div></div><div class="trav-ctr"><button class="trav-btn" onclick="chHotelGuests(-1,event)">−</button><span class="trav-num" id="hGuestN">2</span><button class="trav-btn" onclick="chHotelGuests(1,event)">+</button></div></div>
                <div class="trav-r"><div><div class="trav-type">Rooms</div></div><div class="trav-ctr"><button class="trav-btn" onclick="chHotelRooms(-1,event)">−</button><span class="trav-num" id="hRoomN">1</span><button class="trav-btn" onclick="chHotelRooms(1,event)">+</button></div></div>
                <button class="trav-done" onclick="applyHotelGuests(event)">Apply</button>
              </div>
            </div>
          </div>
          <!-- Star preference -->
          <div class="star-filter">
            <span class="star-filter-label">Star Rating:</span>
            <div class="star-pill on" onclick="toggleStar(this,'any')">Any</div>
            <div class="star-pill" onclick="toggleStar(this,'5')"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i> 5 Star</div>
            <div class="star-pill" onclick="toggleStar(this,'4')"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i> 4 Star</div>
            <div class="star-pill" onclick="toggleStar(this,'3')"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i> 3 Star</div>
            <div class="star-pill" onclick="toggleStar(this,'2')"><i class="fas fa-star"></i><i class="fas fa-star"></i> 2 Star</div>
          </div>
        </div><!-- /panel-hotels -->

        <!-- ③  VILLAS & HOMESTAYS -->
        <div class="search-panel" id="panel-villas">
          <div class="fields-row">
            <div class="fld" style="flex:2">
              <div class="fld-label"><i class="fas fa-map-marker-alt"></i> Location / Destination</div>
              <input class="fld-input" type="text" placeholder="Search city, beach, mountains…" style="font-size:18px"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Check-in</div>
              <input class="fld-input" type="date" style="font-size:15px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-check"></i> Check-out</div>
              <input class="fld-input" type="date" style="font-size:15px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+4 days')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-users"></i> Guests</div>
              <select class="fld-input" style="font-size:16px;font-weight:700;color:#333">
                <?php for($i=1;$i<=12;$i++) echo "<option value='$i'>$i Guest".($i>1?'s':'')."</option>"; ?>
              </select>
            </div>
          </div>
          <div class="car-type-row">
            <span class="sf-label">Property Type:</span>
            <div class="car-type-pill on" onclick="toggleType(this)"><i class="fas fa-home"></i> Villa</div>
            <div class="car-type-pill" onclick="toggleType(this)"><i class="fas fa-house-user"></i> Homestay</div>
            <div class="car-type-pill" onclick="toggleType(this)"><i class="fas fa-building"></i> Apartment</div>
            <div class="car-type-pill" onclick="toggleType(this)"><i class="fas fa-campground"></i> Cottage</div>
            <div class="car-type-pill" onclick="toggleType(this)"><i class="fas fa-tree"></i> Farm Stay</div>
          </div>
        </div><!-- /panel-villas -->

        <!-- ④  HOLIDAY PACKAGES -->
        <div class="search-panel" id="panel-holidays">
          <div class="fields-row">
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-map-marker-alt"></i> Going From</div>
              <input class="fld-input" type="text" placeholder="Your city…" style="font-size:20px"/>
            </div>
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-globe"></i> Going To</div>
              <input class="fld-input" type="text" placeholder="Destination / Theme…" style="font-size:20px"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Departure Month</div>
              <select class="fld-input" style="font-size:15px;font-weight:700;color:#333">
                <?php $ms=['Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec','Jan','Feb']; foreach($ms as $m) echo "<option>$m '26</option>"; ?>
              </select>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-users"></i> Travellers</div>
              <select class="fld-input" style="font-size:15px;font-weight:700;color:#333">
                <?php for($i=1;$i<=10;$i++) echo "<option value='$i'>$i Traveller".($i>1?'s':'')."</option>"; ?>
              </select>
            </div>
          </div>
          <div class="attr-cats">
            <span class="sf-label">Package Theme:</span>
            <div class="attr-cat on" onclick="toggleCat(this)">🏖 Beach</div>
            <div class="attr-cat" onclick="toggleCat(this)">🏔 Adventure</div>
            <div class="attr-cat" onclick="toggleCat(this)">💑 Honeymoon</div>
            <div class="attr-cat" onclick="toggleCat(this)">👨‍👩‍👧 Family</div>
            <div class="attr-cat" onclick="toggleCat(this)">🙏 Pilgrimage</div>
            <div class="attr-cat" onclick="toggleCat(this)">🌍 International</div>
            <div class="attr-cat" onclick="toggleCat(this)">✈ Weekend</div>
          </div>
        </div><!-- /panel-holidays -->

        <!-- ⑤  TRAINS -->
        <div class="search-panel" id="panel-trains">
          <div class="fields-row">
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-train"></i> From Station</div>
              <input class="fld-input" type="text" placeholder="City or station name…" style="font-size:20px"/>
              <div class="fld-sub">Enter city or station code</div>
            </div>
            <div class="swap-wrap"><div class="swap-circle"><i class="fas fa-exchange-alt"></i></div></div>
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-train"></i> To Station</div>
              <input class="fld-input" type="text" placeholder="City or station name…" style="font-size:20px"/>
              <div class="fld-sub">Enter city or station code</div>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Travel Date</div>
              <input class="fld-input" type="date" style="font-size:16px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-chair"></i> Travel Class</div>
              <select class="fld-input" style="font-size:14px;font-weight:700;color:#333">
                <option>All Classes</option><option>Sleeper (SL)</option><option>3rd AC (3A)</option>
                <option>2nd AC (2A)</option><option>1st AC (1A)</option><option>General (GN)</option>
              </select>
            </div>
          </div>
        </div><!-- /panel-trains -->

        <!-- ⑥  BUSES -->
        <div class="search-panel" id="panel-buses">
          <div class="fields-row">
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-bus"></i> From</div>
              <input class="fld-input" type="text" placeholder="Departure city…" style="font-size:22px"/>
            </div>
            <div class="swap-wrap"><div class="swap-circle"><i class="fas fa-exchange-alt"></i></div></div>
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-bus"></i> To</div>
              <input class="fld-input" type="text" placeholder="Destination city…" style="font-size:22px"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Date of Journey</div>
              <input class="fld-input" type="date" style="font-size:16px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"/>
            </div>
          </div>
        </div><!-- /panel-buses -->

        <!-- ⑦  CABS -->
        <div class="search-panel" id="panel-cabs">
          <div class="car-type-row" style="margin-bottom:14px">
            <div class="car-type-pill on" onclick="toggleCarTab(this,'outstation')"><i class="fas fa-road"></i> Outstation</div>
            <div class="car-type-pill" onclick="toggleCarTab(this,'local')"><i class="fas fa-city"></i> Local / Hourly</div>
            <div class="car-type-pill" onclick="toggleCarTab(this,'airport')"><i class="fas fa-plane-arrival"></i> Airport Transfer</div>
          </div>
          <div class="fields-row">
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-map-marker-alt"></i> Pickup Location</div>
              <input class="fld-input" type="text" placeholder="Enter pickup city or address…" style="font-size:18px"/>
            </div>
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-flag-checkered"></i> Drop Location</div>
              <input class="fld-input" type="text" placeholder="Enter drop city or address…" style="font-size:18px"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Pickup Date</div>
              <input class="fld-input" type="date" style="font-size:16px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-clock"></i> Pickup Time</div>
              <select class="fld-input" style="font-size:14px;font-weight:700;color:#333">
                <?php for($h=0;$h<24;$h++) { $t=sprintf('%02d:00',$h); echo "<option value='$t'>$t</option>"; } ?>
              </select>
            </div>
          </div>
        </div><!-- /panel-cabs -->

        <!-- ⑧  TOURS & ATTRACTIONS -->
        <div class="search-panel" id="panel-tours">
          <div class="fields-row">
            <div class="fld" style="flex:2">
              <div class="fld-label"><i class="fas fa-search"></i> Search Activities &amp; Attractions</div>
              <input class="fld-input" type="text" placeholder="City, attraction, or activity…" style="font-size:20px"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Date</div>
              <input class="fld-input" type="date" style="font-size:16px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-users"></i> People</div>
              <select class="fld-input" style="font-size:16px;font-weight:700;color:#333">
                <?php for($i=1;$i<=10;$i++) echo "<option>$i Person".($i>1?'s':'')."</option>"; ?>
              </select>
            </div>
          </div>
          <div class="attr-cats">
            <span class="sf-label">Category:</span>
            <div class="attr-cat on" onclick="toggleCat(this)">🎡 All</div>
            <div class="attr-cat" onclick="toggleCat(this)">🏛 Museums</div>
            <div class="attr-cat" onclick="toggleCat(this)">🏄 Adventure Sports</div>
            <div class="attr-cat" onclick="toggleCat(this)">🍽 Food Tours</div>
            <div class="attr-cat" onclick="toggleCat(this)">🎭 Entertainment</div>
            <div class="attr-cat" onclick="toggleCat(this)">🚤 Water Activities</div>
            <div class="attr-cat" onclick="toggleCat(this)">🙏 Spiritual</div>
            <div class="attr-cat" onclick="toggleCat(this)">🏕 Nature & Wildlife</div>
          </div>
        </div><!-- /panel-tours -->

        <!-- ⑨  VISA -->
        <div class="search-panel" id="panel-visa">
          <div class="fields-row">
            <div class="fld" style="flex:2">
              <div class="fld-label"><i class="fas fa-passport"></i> Destination Country</div>
              <input class="fld-input" type="text" placeholder="Country you want to visit…" style="font-size:20px"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-flag"></i> Your Nationality</div>
              <select class="fld-input" style="font-size:15px;font-weight:700;color:#333">
                <option selected>Indian</option><option>American</option><option>British</option><option>Other</option>
              </select>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Travel Date</div>
              <input class="fld-input" type="date" style="font-size:16px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-id-card"></i> Visa Type</div>
              <select class="fld-input" style="font-size:14px;font-weight:700;color:#333">
                <option>Tourist Visa</option><option>Business Visa</option><option>Student Visa</option><option>Work Visa</option>
              </select>
            </div>
          </div>
        </div><!-- /panel-visa -->

        <!-- ⑩  CRUISE -->
        <div class="search-panel" id="panel-cruise">
          <div class="fields-row">
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-anchor"></i> Departure Port</div>
              <input class="fld-input" type="text" placeholder="Mumbai, Goa, Chennai…" style="font-size:20px"/>
            </div>
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-ship"></i> Destination</div>
              <input class="fld-input" type="text" placeholder="Maldives, Lakshadweep…" style="font-size:20px"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Departure Date</div>
              <input class="fld-input" type="date" style="font-size:16px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-users"></i> Guests</div>
              <select class="fld-input" style="font-size:16px;font-weight:700;color:#333">
                <?php for($i=1;$i<=10;$i++) echo "<option>$i Guest".($i>1?'s':'')."</option>"; ?>
              </select>
            </div>
          </div>
        </div><!-- /panel-cruise -->

        <!-- ⑪  FOREX -->
        <div class="search-panel" id="panel-forex">
          <div class="fields-row">
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-rupee-sign"></i> You Pay (INR)</div>
              <input class="fld-input" type="number" placeholder="10000" style="font-size:28px;font-weight:900;color:#333"/>
            </div>
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-globe"></i> Currency Needed</div>
              <select class="fld-input" style="font-size:16px;font-weight:700;color:#333">
                <option>USD — US Dollar</option><option>EUR — Euro</option><option>GBP — British Pound</option>
                <option>AED — UAE Dirham</option><option>SGD — Singapore Dollar</option><option>THB — Thai Baht</option>
                <option>JPY — Japanese Yen</option><option>AUD — Australian Dollar</option>
              </select>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Required By</div>
              <input class="fld-input" type="date" style="font-size:16px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+3 days')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-credit-card"></i> Product Type</div>
              <select class="fld-input" style="font-size:14px;font-weight:700;color:#333">
                <option>Forex Card</option><option>Foreign Currency Notes</option><option>Wire Transfer</option>
              </select>
            </div>
          </div>
          <div style="padding:10px 0;font-size:13px;color:#666;display:flex;align-items:center;gap:8px">
            <i class="fas fa-info-circle" style="color:var(--blue)"></i>
            Live exchange rates updated every 30 minutes. Zero markup on select currencies.
          </div>
        </div><!-- /panel-forex -->

        <!-- ⑫  INSURANCE -->
        <div class="search-panel" id="panel-insurance">
          <div class="fields-row">
            <div class="fld" style="flex:1.5">
              <div class="fld-label"><i class="fas fa-globe"></i> Destination</div>
              <select class="fld-input" style="font-size:16px;font-weight:700;color:#333">
                <option>Domestic (India)</option><option>International</option><option>Schengen Countries</option><option>USA / Canada</option><option>Asia Pacific</option>
              </select>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-alt"></i> Start Date</div>
              <input class="fld-input" type="date" style="font-size:16px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+7 days')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-calendar-check"></i> End Date</div>
              <input class="fld-input" type="date" style="font-size:16px;font-weight:700;color:#333" value="<?= date('Y-m-d', strtotime('+14 days')) ?>"/>
            </div>
            <div class="fld">
              <div class="fld-label"><i class="fas fa-users"></i> Travellers</div>
              <select class="fld-input" style="font-size:16px;font-weight:700;color:#333">
                <option>1 Person</option><option>2 Persons</option><option>Family Floater</option><option>Group</option>
              </select>
            </div>
          </div>
          <div class="attr-cats">
            <span class="sf-label">Cover Type:</span>
            <div class="attr-cat on" onclick="toggleCat(this)">✈ Trip Cancellation</div>
            <div class="attr-cat" onclick="toggleCat(this)">🏥 Medical Emergency</div>
            <div class="attr-cat" onclick="toggleCat(this)">🧳 Baggage Loss</div>
            <div class="attr-cat" onclick="toggleCat(this)">⏱ Flight Delay</div>
            <div class="attr-cat" onclick="toggleCat(this)">🌍 Full Coverage</div>
          </div>
        </div><!-- /panel-insurance -->

      </div><!-- /search-body -->

      <!-- SEARCH BUTTON -->
      <div class="search-btn-wrap">
        <button class="btn-search-big" id="srchBtn" onclick="doSearch()">SEARCH</button>
      </div>
    </div>
  </div>
</section>

<!-- TICKER -->
<div class="ticker-bar">
  <div class="ticker-lbl"><i class="fas fa-tags"></i> HOT DEALS</div>
  <div class="ticker-track" id="tktr"></div>
</div>

<!-- PAGE BODY -->
<div class="page-body">
  <div class="trust a1">
    <div class="tsi"><div class="tsn">7.5 Cr+</div><div class="tsl">Happy Customers</div></div><div class="tss"></div>
    <div class="tsi"><div class="tsn">15 L+</div><div class="tsl">Hotels Worldwide</div></div><div class="tss"></div>
    <div class="tsi"><div class="tsn">700+</div><div class="tsl">Airlines</div></div><div class="tss"></div>
    <div class="tsi"><div class="tsn">24×7</div><div class="tsl">Support</div></div><div class="tss"></div>
    <div class="tsi"><div class="tsn">₹200 Cr+</div><div class="tsl">Savings/Year</div></div><div class="tss"></div>
    <div class="tsi"><div class="tsn">⭐ 4.8</div><div class="tsl">App Rating</div></div>
  </div>
  <div class="bcar a2">
    <div class="bctr" id="bctr">
      <div class="bcs"><img src="https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=1400&q=80" alt=""/><div class="bcov"><div class="bccp"><h2>Fly to Goa<br/>from ₹1,799</h2><p>Limited seats · 60% off on selected flights</p><a href="flight_results.php?from=Delhi&to=Goa&dep_date=<?=date('Y-m-d',strtotime('+2 days'))?>&adults=1" class="bcbtn"><i class="fas fa-bolt"></i> Book Now</a></div></div></div>
      <div class="bcs"><img src="https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=1400&q=80" alt=""/><div class="bcov"><div class="bccp"><h2>5-Star Hotels<br/>at 50% Off</h2><p>Exclusive weekend deals on luxury stays</p><a href="stay_results.php" class="bcbtn"><i class="fas fa-hotel"></i> Explore</a></div></div></div>
      <div class="bcs"><img src="https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=1400&q=80" alt=""/><div class="bcov"><div class="bccp"><h2>Dubai 4N/5D<br/>from ₹24,999</h2><p>Flights + Hotel + Visa included</p><a href="flight_results.php?from=Delhi&to=Dubai&adults=1" class="bcbtn"><i class="fas fa-plane"></i> View</a></div></div></div>
      <div class="bcs"><img src="https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1400&q=80" alt=""/><div class="bcov"><div class="bccp"><h2>Manali 4N/5D<br/>from ₹9,999</h2><p>Snow &amp; adventure awaits</p><a href="stay_results.php?city=manali" class="bcbtn"><i class="fas fa-mountain"></i> Book</a></div></div></div>
    </div>
    <div class="bcdots" id="bcdots"></div>
    <button class="bcarr bcprev" onclick="mvB(-1)"><i class="fas fa-chevron-left"></i></button>
    <button class="bcarr bcnext" onclick="mvB(1)"><i class="fas fa-chevron-right"></i></button>
  </div>
  <div class="sec-hdr a3"><h2 class="sec-title">🔥 Trending Searches</h2></div>
  <div class="tchips a3">
    <div class="tchip" onclick="qS('Delhi','DEL, Delhi Airport India','Goa','GOI, Dabolim Airport')"><i class="fas fa-plane"></i> Delhi → Goa</div>
    <div class="tchip" onclick="qS('Mumbai','BOM, Chhatrapati Shivaji','Dubai','DXB, Dubai International')"><i class="fas fa-plane"></i> Mumbai → Dubai</div>
    <div class="tchip" onclick="qS('Bengaluru','BLR, Kempegowda Intl','Bangkok','BKK, Suvarnabhumi Intl')"><i class="fas fa-plane"></i> Bengaluru → Bangkok</div>
    <div class="tchip" onclick="qS('Delhi','DEL, Delhi Airport India','Mumbai','BOM, Chhatrapati Shivaji')"><i class="fas fa-plane"></i> Delhi → Mumbai</div>
    <div class="tchip" onclick="window.location.href='stay_results.php?city=goa'"><i class="fas fa-hotel"></i> Hotels in Goa</div>
    <div class="tchip" onclick="window.location.href='stay_results.php?city=manali'"><i class="fas fa-hotel"></i> Hotels in Manali</div>
    <div class="tchip" onclick="window.location.href='stay_results.php?city=maldives'"><i class="fas fa-umbrella-beach"></i> Maldives Packages</div>
  </div>
  <div class="sec-hdr a3"><h2 class="sec-title">🎯 Exclusive Deals <span class="sec-tag">Limited Time</span></h2><a href="#" class="sec-cta">View all <i class="fas fa-arrow-right"></i></a></div>
  <div class="g4 a3">
    <div class="dc" onclick="window.location.href='flight_results.php?from=Delhi&to=Goa&adults=1'"><img src="https://images.unsplash.com/photo-1500835556837-99ac94a94552?w=600&q=80" alt=""/><div class="dcbadge" style="background:var(--blue)">✈ FLIGHTS</div><div class="dcbody"><div class="dct">Domestic Flights</div><div class="dcs">Use code: JFFIRST</div><div class="dcp">from ₹1,299 <s>₹2,400</s></div><div class="dcsa">Save ₹1,101 (46% off)</div></div></div>
    <div class="dc" onclick="window.location.href='stay_results.php'"><img src="https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?w=600&q=80" alt=""/><div class="dcbadge" style="background:var(--orange)">🏨 HOTELS</div><div class="dcbody"><div class="dct">Luxury Hotels</div><div class="dcs">Up to 50% off on stays</div><div class="dcp">from ₹2,999 <s>₹5,999</s></div><div class="dcsa">Save ₹3,000 (50% off)</div></div></div>
    <div class="dc" onclick="window.location.href='stay_results.php?city=goa'"><img src="https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&q=80" alt=""/><div class="dcbadge" style="background:var(--green)">🏖 HOLIDAY</div><div class="dcbody"><div class="dct">Goa Package 3N/4D</div><div class="dcs">Flights + Hotel + Transfers</div><div class="dcp">from ₹8,999 <s>₹13,500</s></div><div class="dcsa">Save ₹4,501 (33% off)</div></div></div>
    <div class="dc" onclick="window.location.href='flight_results.php?from=Delhi&to=Dubai&adults=1'"><img src="https://images.unsplash.com/photo-1539037116277-4db20889f2d4?w=600&q=80" alt=""/><div class="dcbadge" style="background:#7c3aed">🌍 INTL</div><div class="dcbody"><div class="dct">Dubai 4N/5D</div><div class="dcs">Return + Hotel + Visa</div><div class="dcp">from ₹24,999 <s>₹38,000</s></div><div class="dcsa">Save ₹13,001 (34% off)</div></div></div>
  </div>
  <div class="sec-hdr a4"><h2 class="sec-title">🗺️ Popular Destinations</h2><a href="stay_results.php" class="sec-cta">Explore all <i class="fas fa-arrow-right"></i></a></div>
  <div class="g6 a4">
    <div class="dst" onclick="window.location.href='stay_results.php?city=goa'"><img src="https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=350&q=80" alt="Goa"/><div class="dstov"><div class="dstn">Goa</div><div class="dstp">from ₹1,799</div></div><div class="dsttag">🔥 Hot</div></div>
    <div class="dst" onclick="window.location.href='stay_results.php?city=agra'"><img src="https://images.unsplash.com/photo-1564507592333-c60657eea523?w=350&q=80" alt="Agra"/><div class="dstov"><div class="dstn">Agra</div><div class="dstp">from ₹5,999</div></div></div>
    <div class="dst" onclick="window.location.href='stay_results.php?city=kerala'"><img src="https://images.unsplash.com/photo-1606298855672-3efb63017be8?w=350&q=80" alt="Kerala"/><div class="dstov"><div class="dstn">Kerala</div><div class="dstp">from ₹2,299</div></div><div class="dsttag">⭐ Pick</div></div>
    <div class="dst" onclick="window.location.href='flight_results.php?from=Delhi&to=Dubai&adults=1'"><img src="https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=350&q=80" alt="Dubai"/><div class="dstov"><div class="dstn">Dubai</div><div class="dstp">from ₹24,999</div></div></div>
    <div class="dst" onclick="window.location.href='flight_results.php?from=Mumbai&to=Bangkok&adults=1'"><img src="https://images.unsplash.com/photo-1549144511-f099e773c147?w=350&q=80" alt="Bali"/><div class="dstov"><div class="dstn">Bali</div><div class="dstp">from ₹29,999</div></div></div>
    <div class="dst" onclick="window.location.href='stay_results.php?city=manali'"><img src="https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?w=350&q=80" alt="Manali"/><div class="dstov"><div class="dstn">Manali</div><div class="dstp">from ₹7,999</div></div></div>
  </div>
  <div class="sec-hdr a5"><h2 class="sec-title">🎟️ Top Coupon Offers</h2><a href="#" class="sec-cta">All coupons <i class="fas fa-arrow-right"></i></a></div>
  <div class="g3 a5">
    <div class="ofc"><div class="ofcl" style="background:#fff3e0">💳</div><div class="ofcb"><div class="ofcode">JFFIRST</div><div class="oftt">Flat ₹1,500 Off on Flights</div><div class="ofds">First booking via JourneyFinder. Min. value ₹5,000.</div></div></div>
    <div class="ofc"><div class="ofcl" style="background:#e8f5e9">🏦</div><div class="ofcb"><div class="ofcode">HDFC10</div><div class="oftt">10% Off with HDFC Cards</div><div class="ofds">Instant discount on HDFC Credit &amp; Debit Cards. Max ₹2,000.</div></div></div>
    <div class="ofc"><div class="ofcl" style="background:#e8f4ff">🎓</div><div class="ofcb"><div class="ofcode">STUDENT12</div><div class="oftt">12% Student Discount</div><div class="ofds">Exclusive discount on domestic and international flights.</div></div></div>
  </div>
  <div class="sec-hdr a5"><h2 class="sec-title">⭐ Why Book With Us</h2></div>
  <div class="g4 a5">
    <div class="wbc"><div class="wbic" style="background:#e3f2fd;color:#1565c0"><i class="fas fa-rupee-sign"></i></div><div><div class="wbt">Best Price Guarantee</div><div class="wbd">Find it lower anywhere — we'll match it.</div></div></div>
    <div class="wbc"><div class="wbic" style="background:#fce4ec;color:#c62828"><i class="fas fa-headset"></i></div><div><div class="wbt">24×7 Customer Support</div><div class="wbd">Experts available round the clock for you.</div></div></div>
    <div class="wbc"><div class="wbic" style="background:#e8f5e9;color:#2e7d32"><i class="fas fa-shield-alt"></i></div><div><div class="wbt">100% Secure Payments</div><div class="wbd">PCI-DSS compliant, fully encrypted gateway.</div></div></div>
    <div class="wbc"><div class="wbic" style="background:#fff3e0;color:#e65100"><i class="fas fa-undo-alt"></i></div><div><div class="wbt">Easy Cancellations</div><div class="wbd">Instant refunds on eligible bookings.</div></div></div>
  </div>
  <div class="abanner a6">
    <div class="al">
      <h2>Download the JourneyFinder App</h2>
      <p>Exclusive app-only deals, real-time alerts &amp;<br/>manage all your trips on the go.</p>
      <div class="app-btns">
        <button class="abtn" onclick="showT('📲 Opening App Store…')"><i class="fab fa-apple"></i><div class="abtxt"><span>Download on the</span><span>App Store</span></div></button>
        <button class="abtn" onclick="showT('📲 Opening Google Play…')"><i class="fab fa-google-play"></i><div class="abtxt"><span>Get it on</span><span>Google Play</span></div></button>
      </div>
    </div>
    <div class="aphones">
      <div class="aphone"><img src="https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?w=200&q=80" alt=""/></div>
      <div class="aphone"><img src="https://images.unsplash.com/photo-1601784551446-20c9e07cdbdb?w=200&q=80" alt=""/></div>
    </div>
  </div>
</div>

<footer>
  <div class="fi">
    <div class="fg">
      <div>
        <div class="fbl">Journey<em>F</em>inder</div>
        <div class="fdesc">India's smart travel companion. Book flights, hotels, cars, and more at the best prices guaranteed.</div>
        <div class="fsoc">
          <div class="fsi"><i class="fab fa-facebook-f"></i></div><div class="fsi"><i class="fab fa-twitter"></i></div>
          <div class="fsi"><i class="fab fa-instagram"></i></div><div class="fsi"><i class="fab fa-youtube"></i></div><div class="fsi"><i class="fab fa-linkedin-in"></i></div>
        </div>
        <div class="fpay"><div class="fpi">Visa</div><div class="fpi">Mastercard</div><div class="fpi">RuPay</div><div class="fpi">UPI</div></div>
      </div>
      <div class="fcol"><div class="fct">Travel</div><ul><li><a href="flight_results.php">Cheap Flights</a></li><li><a href="stay_results.php">Hotel Booking</a></li><li><a href="cars.php">Car Rentals</a></li><li><a href="taxis.php">Airport Cabs</a></li><li><a href="attraction.php">Attractions</a></li><li><a href="vip_application.php">VIP Access</a></li></ul></div>
      <div class="fcol"><div class="fct">Company</div><ul><li><a href="#">About Us</a></li><li><a href="#">Careers</a></li><li><a href="partner_landing.php">Partner with Us</a></li><li><a href="#">Blog</a></li></ul></div>
      <div class="fcol"><div class="fct">Support</div><ul><li><a href="#">Help Center</a></li><li><a href="dashboard.php">My Bookings</a></li><li><a href="#">Cancel Booking</a></li><li><a href="#">Contact Us</a></li></ul></div>
      <div class="fcol"><div class="fct">Partners</div><ul><li><a href="partner_landing.php">List Your Hotel</a></li><li><a href="partner_register.php">Register as Partner</a></li><li><a href="admin_dashboard.php">Admin Login</a></li></ul></div>
    </div>
    <div class="fbot"><span>© <?=date('Y')?> JourneyFinder. All rights reserved.</span><div><a href="#">Privacy Policy</a><a href="#">Terms of Service</a><a href="#">Cookie Policy</a></div></div>
  </div>
</footer>

<!-- LOGIN MODAL -->
<div class="movl" id="movl" onclick="if(event.target===this)closeM()">
  <div class="mbox">
    <div class="mhdr"><h3>Welcome to JourneyFinder</h3><p>Login or create an account to continue</p><button class="mcls" onclick="closeM()"><i class="fas fa-times"></i></button></div>
    <div class="mbody">
      <div class="mtabs"><div class="mtab on" onclick="swTab('login',this)">Login</div><div class="mtab" onclick="swTab('reg',this)">Register</div></div>
      <div id="lgF">
        <div class="fg-m"><label>Email Address</label><input class="finp" type="email" id="loginEmail" placeholder="Enter your email"/></div>
        <div class="fg-m"><label>Password</label><input class="finp" type="password" id="loginPass" placeholder="Enter your password"/></div>
        <button class="bprim" onclick="doLogin()">Login Securely</button>
        <div class="mor">or continue with</div>
        <div class="soclg"><button class="soclb"><i class="fab fa-google"></i> Google</button><button class="soclb"><i class="fab fa-facebook-f"></i> Facebook</button></div>
      </div>
      <div id="rgF" style="display:none">
        <div class="fg-m"><label>Full Name</label><input class="finp" type="text" id="regName" placeholder="e.g. Raj Sheth"/></div>
        <div class="fg-m"><label>Email Address</label><input class="finp" type="email" id="regEmail" placeholder="you@email.com"/></div>
        <div class="fg-m"><label>Password</label><input class="finp" type="password" id="regPass" placeholder="Minimum 6 characters"/></div>
        <button class="bprim" onclick="doRegister()">Create Account</button>
      </div>
    </div>
  </div>
</div>

<div class="toast" id="toastEl"><span class="tsto">✔</span><span id="toastMsg">Done!</span></div>

<script>
// ══════════════════════════════════════════
//  TAB SWITCHING — the main fix
// ══════════════════════════════════════════
const TAB_CONFIG = {
  flights:   { btn: 'SEARCH FLIGHTS',    color: '#2979ff' },
  hotels:    { btn: 'SEARCH HOTELS',     color: '#f26522' },
  villas:    { btn: 'SEARCH VILLAS',     color: '#7c3aed' },
  holidays:  { btn: 'FIND PACKAGES',     color: '#2ca84c' },
  trains:    { btn: 'SEARCH TRAINS',     color: '#e65100' },
  buses:     { btn: 'SEARCH BUSES',      color: '#1565c0' },
  cabs:      { btn: 'BOOK A CAB',        color: '#c8a200' },
  tours:     { btn: 'FIND ACTIVITIES',   color: '#7c3aed' },
  visa:      { btn: 'APPLY FOR VISA',    color: '#003580' },
  cruise:    { btn: 'SEARCH CRUISES',    color: '#0077b6' },
  forex:     { btn: 'GET FOREX',         color: '#1b4332' },
  insurance: { btn: 'GET INSURANCE',     color: '#c0392b' },
};

let activeTab = 'flights';

function switchTab(tab) {
  // Update tab buttons
  document.querySelectorAll('.svc-tab').forEach(t => t.classList.remove('on'));
  document.querySelector(`.svc-tab[data-svc="${tab}"]`)?.classList.add('on');

  // Hide all panels, show the right one
  document.querySelectorAll('.search-panel').forEach(p => p.classList.remove('active'));
  const panel = document.getElementById('panel-' + tab);
  if (panel) panel.classList.add('active');

  // Update search button
  const cfg = TAB_CONFIG[tab] || { btn: 'SEARCH', color: '#2979ff' };
  const btn = document.getElementById('srchBtn');
  btn.textContent = cfg.btn;
  btn.style.background = `linear-gradient(90deg,${cfg.color},${cfg.color}dd)`;

  activeTab = tab;

  // Close any open dropdowns
  document.querySelectorAll('.fld').forEach(f => f.classList.remove('open'));
}

// ══════════════════════════════════════════
//  FLIGHT SEARCH FUNCTIONS
// ══════════════════════════════════════════
function selTrip(el, type) {
  el.closest('#panel-flights').querySelectorAll('.trip-opt').forEach(o => {
    o.classList.remove('on');
    o.querySelector('.t-radio').classList.remove('on');
  });
  el.classList.add('on');
  el.querySelector('.t-radio').classList.add('on');
  if (type === 'round') {
    const r = document.getElementById('fldR');
    r.innerHTML = '<div class="fld-label">Return <i class="fas fa-chevron-down"></i></div><div style="display:flex;align-items:baseline;gap:3px"><span class="fld-date-big">21</span><span class="fld-date-month">Mar\'26</span></div><div class="fld-sub">Friday</div>';
  }
}

const blt = {};
function openFld(id) {
  document.querySelectorAll('.fld').forEach(f => { if(f.id !== id) f.classList.remove('open'); });
  document.getElementById(id)?.classList.add('open');
}
function closeFldD(id) { blt[id] = setTimeout(() => document.getElementById(id)?.classList.remove('open'), 220); }

function pickC(dir, city, airport) {
  clearTimeout(blt[dir === 'from' ? 'fldF' : 'fldT']);
  if (dir === 'from') {
    document.getElementById('fldFv').textContent = city;
    document.getElementById('fldFs').textContent = airport;
    document.getElementById('fldF').classList.remove('open');
  } else {
    document.getElementById('fldTv').textContent = city;
    document.getElementById('fldTs').textContent = airport;
    document.getElementById('fldT').classList.remove('open');
  }
}

function doSwap() {
  const fv = document.getElementById('fldFv'), fs = document.getElementById('fldFs');
  const tv = document.getElementById('fldTv'), ts = document.getElementById('fldTs');
  [fv.textContent, tv.textContent] = [tv.textContent, fv.textContent];
  [fs.textContent, ts.textContent] = [ts.textContent, fs.textContent];
  const s = document.querySelector('.swap-circle');
  s.style.transition = 'transform .4s cubic-bezier(.34,1.56,.64,1)';
  s.style.transform = 'rotate(180deg)';
  setTimeout(() => s.style.transform = '', 440);
}

// ── Calendar
const WD  = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
const ML  = ['January','February','March','April','May','June','July','August','September','October','November','December'];
const MS  = ["Jan'","Feb'","Mar'","Apr'","May'","Jun'","Jul'","Aug'","Sep'","Oct'","Nov'","Dec'"];
const FARES = ['✓','1.2k','1.4k','1.1k','1.9k','1.3k','✓','1.5k','2.1k','1.0k','1.8k','1.2k','✓','1.6k','2.4k','1.1k','1.3k','1.7k','✓','1.4k','1.2k','1.8k','1.0k','2.0k','✓','1.3k','1.6k','1.1k','1.9k','1.2k','1.4k'];
let cy = 2026, cm = 2;

function buildCal(calId, valId, mId, dId, showFares) {
  const el = document.getElementById(calId);
  if (!el) return;
  const fd = new Date(cy, cm, 1).getDay(), dim = new Date(cy, cm+1, 0).getDate();
  let h = `<div class="dp-hdr"><button class="dp-nav" onclick="event.stopPropagation();shCal(-1,'${calId}','${valId}','${mId}','${dId}',${showFares})"><i class="fas fa-chevron-left"></i></button><span class="dp-month">${ML[cm]} ${cy}</span><button class="dp-nav" onclick="event.stopPropagation();shCal(1,'${calId}','${valId}','${mId}','${dId}',${showFares})"><i class="fas fa-chevron-right"></i></button></div><div class="dp-grid">`;
  WD.forEach(d => h += `<div class="dp-dn">${d}</div>`);
  for (let i = 0; i < fd; i++) h += `<div></div>`;
  for (let d = 1; d <= dim; d++) {
    const dt = new Date(cy, cm, d), past = dt < new Date(2026,2,14), today = d===14&&cm===2&&cy===2026;
    h += `<div class="dp-d${past?' past':''}${today?' today':''}" onclick="event.stopPropagation();${past?'':` pickDate(${d},'${valId}','${mId}','${dId}',document.getElementById('${calId}').closest('.fld').id)`}">${d}</div>`;
  }
  h += `</div>`;
  if (showFares) {
    h += `<div class="dp-fares">`;
    for (let i = 0; i < fd; i++) h += `<div></div>`;
    for (let d = 1; d <= dim; d++) { const f=FARES[(d-1)%FARES.length],c=f==='✓'?'hi':parseInt(f)>1500?'md':''; h+=`<div class="dp-fare ${c}">${f}</div>`; }
    h += `</div>`;
  }
  el.innerHTML = h;
}

function shCal(dir, calId, valId, mId, dId, showFares) {
  cm += dir;
  if (cm > 11) { cm = 0; cy++; }
  if (cm < 0)  { cm = 11; cy--; }
  buildCal(calId, valId, mId, dId, showFares);
}

function pickDate(d, valId, mId, dId, fldId) {
  document.getElementById(valId).textContent = d;
  document.getElementById(mId).textContent   = MS[cm] + String(cy).slice(2);
  if (dId) document.getElementById(dId).textContent = WD[new Date(cy,cm,d).getDay()];
  document.getElementById(fldId)?.classList.remove('open');
  showT(`📅 Date set: ${d} ${MS[cm]}${cy}`);
}

buildCal('depCal',    'fldDv', 'fldDm', 'fldDd', true);
buildCal('htlCICal',  'htlCIv','htlCIm','htlCId', false);
buildCal('htlCOCal',  'htlCOv','htlCOm','htlCOd', false);

// ── Travellers
let pax = {a:1,c:0,i:0}, cabin = 'Economy/Premium Economy';
function chPax(t, d, e) {
  e.stopPropagation();
  pax[t] = Math.max(t==='a'?1:0, Math.min(9, pax[t]+d));
  document.getElementById(t==='a'?'adN':t==='c'?'chN':'inN').textContent = pax[t];
  document.getElementById('adD').disabled = pax.a <= 1;
  document.getElementById('chD').disabled = pax.c <= 0;
  document.getElementById('inD').disabled = pax.i <= 0;
  document.getElementById('travNumBig').textContent = pax.a + pax.c + pax.i;
  document.getElementById('fldCabin').textContent = cabin;
}
function sCabin(el, n) {
  document.querySelectorAll('.cabin-opt').forEach(o => o.classList.remove('on'));
  el.classList.add('on'); cabin = n;
  document.getElementById('fldCabin').textContent = n;
}
function applyTrav(e) { e.stopPropagation(); document.getElementById('fldTv2').classList.remove('open'); showT('✔ Travellers & class updated'); }
function enableReturn() {
  const r = document.getElementById('fldR');
  r.innerHTML = '<div class="fld-label">Return <i class="fas fa-chevron-down"></i></div><div style="display:flex;align-items:baseline;gap:3px"><span class="fld-date-big">21</span><span class="fld-date-month">Mar\'26</span></div><div class="fld-sub">Friday</div>';
  selTrip(document.querySelectorAll('#panel-flights .trip-opt')[1], 'round');
  showT('📅 Round trip — return: 21 Mar \'26');
}

// ── Hotel guests/rooms
let hGuests = 2, hRooms = 1;
function chHotelGuests(d, e) { e.stopPropagation(); hGuests = Math.max(1, Math.min(10, hGuests+d)); document.getElementById('hGuestN').textContent = hGuests; }
function chHotelRooms(d, e)  { e.stopPropagation(); hRooms  = Math.max(1, Math.min(5, hRooms+d));  document.getElementById('hRoomN').textContent  = hRooms; }
function applyHotelGuests(e) { e.stopPropagation(); document.getElementById('htlGuests').classList.remove('open'); document.getElementById('htlGuestNum').textContent = hGuests; document.getElementById('htlRoomSub').textContent = hRooms + ' Room' + (hRooms>1?'s':''); showT('✔ Guests & rooms updated'); }

function toggleStar(el, val) { document.querySelectorAll('.star-pill').forEach(p => p.classList.remove('on')); el.classList.add('on'); }
function toggleType(el)  { el.classList.toggle('on'); }
function toggleCat(el)   { el.classList.toggle('on'); }
function toggleCarTab(el, type) { document.querySelectorAll('.car-type-pill').forEach(p => p.classList.remove('on')); el.classList.add('on'); }
function selFare(el) { document.querySelectorAll('#panel-flights .sf-pill').forEach(p => p.classList.remove('on')); el.classList.add('on'); }

// ZC
let zcOn = false;
function toggleZC() {
  zcOn = !zcOn;
  const el = document.getElementById('zcCheck');
  el.style.background = zcOn ? 'var(--blue)' : '';
  el.style.borderColor = zcOn ? 'var(--blue)' : '#ccc';
  el.innerHTML = zcOn ? '<i class="fas fa-check" style="color:#fff;font-size:11px"></i>' : '';
  showT(zcOn ? '✅ Zero Cancellation added' : '❌ Zero Cancellation removed');
}

// ── SEARCH REDIRECT
function doSearch() {
  switch (activeTab) {
    case 'flights': {
      const f = document.getElementById('fldFv').textContent;
      const t = document.getElementById('fldTv').textContent;
      const d = document.getElementById('fldDv').textContent + ' ' + document.getElementById('fldDm').textContent;
      const travelers = document.getElementById('travNumBig').textContent;
      const cab = encodeURIComponent(cabin);
      showT(`✈ Searching flights ${f} → ${t}…`);
      setTimeout(() => window.location.href = `flight_results.php?from=${encodeURIComponent(f)}&to=${encodeURIComponent(t)}&adults=${pax.a}&children=${pax.c}&cabin=${cab}&dep_date=2026-03-${document.getElementById('fldDv').textContent.padStart(2,'0')}`, 800);
      break;
    }
    case 'hotels': {
      const city = document.getElementById('hotelCity').value.trim() || 'goa';
      const ci   = `2026-03-${document.getElementById('htlCIv').textContent.padStart(2,'0')}`;
      const co   = `2026-03-${document.getElementById('htlCOv').textContent.padStart(2,'0')}`;
      showT(`🏨 Searching hotels in ${city}…`);
      setTimeout(() => window.location.href = `stay_results.php?city=${encodeURIComponent(city)}&check_in=${ci}&check_out=${co}&guests=${hGuests}&rooms=${hRooms}`, 800);
      break;
    }
    case 'cabs':
      showT('🚖 Searching available cabs…');
      setTimeout(() => window.location.href = 'taxis.php', 800);
      break;
    case 'tours':
      showT('🎡 Finding activities & attractions…');
      setTimeout(() => window.location.href = 'attraction.php', 800);
      break;
    case 'trains':
      showT('🚂 Searching train schedules…');
      setTimeout(() => window.location.href = 'flight_results.php', 800);
      break;
    case 'buses':
      showT('🚌 Searching bus routes…');
      setTimeout(() => window.location.href = 'flight_results.php', 800);
      break;
    case 'villas':
      showT('🏡 Searching villas & homestays…');
      setTimeout(() => window.location.href = 'stay_results.php', 800);
      break;
    default:
      showT(`🔍 Searching for ${activeTab}…`);
  }
}

function qS(fromCity, fromAp, toCity, toAp) {
  document.getElementById('fldFv').textContent = fromCity;
  document.getElementById('fldFs').textContent = fromAp;
  document.getElementById('fldTv').textContent = toCity;
  document.getElementById('fldTs').textContent = toAp;
  if (activeTab !== 'flights') switchTab('flights');
  window.scrollTo({top: 0, behavior: 'smooth'});
  showT(`✈ Route set: ${fromCity} → ${toCity}`);
}

// ── BANNER
let bi = 0;
const bsls = document.querySelectorAll('.bcs'), bdEl = document.getElementById('bcdots');
bsls.forEach((_,i) => { const d = document.createElement('div'); d.className='bcdot'+(i===0?' on':''); d.onclick=()=>goB(i); bdEl.appendChild(d); });
function goB(i) { bi=i; document.getElementById('bctr').style.transform=`translateX(-${i*100}%)`; document.querySelectorAll('.bcdot').forEach((d,j)=>d.classList.toggle('on',i===j)); }
function mvB(d) { goB((bi+d+bsls.length)%bsls.length); }
setInterval(() => mvB(1), 5200);

// ── TICKER
const tko = [{i:'fa-percent',c:'JFFIRST',d:'₹1,500 off first booking'},{i:'fa-credit-card',c:'HDFC10',d:'10% off with HDFC cards'},{i:'fa-plane',c:'FLASH999',d:'Flights at ₹999 — limited'},{i:'fa-hotel',c:'HOTEL50',d:'50% off hotel stays'},{i:'fa-graduation-cap',c:'STUDENT12',d:'12% student discount'},{i:'fa-star',c:'BIZCLASS',d:'Business class sale 25% off'},{i:'fa-globe',c:'INTL200',d:'₹2,000 off international flights'}];
const tkEl = document.getElementById('tktr');
[...tko,...tko].forEach(o => { const d=document.createElement('div'); d.className='ticker-item'; d.innerHTML=`<i class="fas ${o.i}"></i><span class="tkc">${o.c}</span><span class="tkd"> — ${o.d}</span>`; tkEl.appendChild(d); });

// ── MODAL
function openM()  { document.getElementById('movl').classList.add('show'); document.body.style.overflow='hidden'; }
function closeM() { document.getElementById('movl').classList.remove('show'); document.body.style.overflow=''; }
function swTab(t, el) {
  document.querySelectorAll('.mtab').forEach(x => x.classList.remove('on')); el.classList.add('on');
  document.getElementById('lgF').style.display = t==='login' ? 'block' : 'none';
  document.getElementById('rgF').style.display = t==='reg'   ? 'block' : 'none';
}

// ── AJAX Login
function doLogin() {
  const email = document.getElementById('loginEmail').value;
  const pass  = document.getElementById('loginPass').value;
  if (!email || !pass) return showT('❌ Please enter email and password');
  const fd = new FormData();
  fd.append('email', email); fd.append('password', pass);
  fetch('login.php', { method:'POST', body:fd })
    .then(r => r.json())
    .then(data => {
      if (data.success) { closeM(); showT('✅ ' + data.message); setTimeout(() => window.location.reload(), 1500); }
      else showT('❌ ' + data.message);
    })
    .catch(() => showT('❌ Error connecting to server.'));
}

// ── AJAX Register
function doRegister() {
  const name  = document.getElementById('regName').value;
  const email = document.getElementById('regEmail').value;
  const pass  = document.getElementById('regPass').value;
  if (!name || !email || !pass) return showT('❌ All fields are required');
  const fd = new FormData();
  fd.append('full_name', name); fd.append('email', email); fd.append('password', pass);
  fetch('register.php', { method:'POST', body:fd })
    .then(r => r.json())
    .then(data => {
      if (data.success) { closeM(); showT('🎉 ' + data.message); setTimeout(() => window.location.reload(), 1500); }
      else showT('❌ ' + data.message);
    })
    .catch(() => showT('❌ Error connecting to server.'));
}

// ── TOAST
let tt;
function showT(msg) {
  const el = document.getElementById('toastEl');
  document.getElementById('toastMsg').textContent = msg;
  el.classList.add('show');
  clearTimeout(tt);
  tt = setTimeout(() => el.classList.remove('show'), 3400);
}

// ── KEYBOARD / OUTSIDE CLICK
document.addEventListener('keydown', e => { if(e.key==='Escape') { closeM(); document.querySelectorAll('.fld').forEach(f=>f.classList.remove('open')); } });
document.addEventListener('mousedown', e => { if(!e.target.closest('.fld')) document.querySelectorAll('.fld').forEach(f=>f.classList.remove('open')); });
</script>
</body>
</html>