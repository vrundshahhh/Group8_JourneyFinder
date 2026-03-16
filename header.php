<?php
// header.php — shared header included by every page
// ALWAYS include db.php before this file in your page, OR let this do it safely
require_once __DIR__ . '/db.php';

$page_title         = $page_title         ?? 'JourneyFinder';
$active_tab         = $active_tab         ?? '';
$header_transparent = $header_transparent ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title><?= htmlspecialchars($page_title) ?> — JourneyFinder</title>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<link rel="stylesheet" href="style.css"/>
<style>
/* ── GLOBAL RESET ── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --blue:#008cff;--dark:#1c2b4b;--orange:#f26522;--yellow:#ffcc00;
  --red:#e74c3c;--green:#2ca84c;--purple:#7c3aed;
  --bg:#f0f2f5;--white:#fff;
  --t1:#1a1a2e;--t2:#555;--t3:#999;--border:#e0e0e8;
  --sh:0 2px 12px rgba(0,0,0,.08);--sh2:0 6px 24px rgba(0,0,0,.12);--sh3:0 12px 40px rgba(0,0,0,.16);
  --radius:10px;--radius-lg:14px;--radius-xl:18px;
}
html{font-size:14px;scroll-behavior:smooth}
body{font-family:'Lato',sans-serif;background:var(--bg);color:var(--t1);min-height:100vh;-webkit-font-smoothing:antialiased}
a{text-decoration:none;color:inherit}
button{font-family:'Lato',sans-serif;cursor:pointer;border:none;outline:none;background:none}
input,select,textarea{font-family:'Lato',sans-serif;outline:none}
img{display:block;max-width:100%;object-fit:cover}
ul{list-style:none}
::-webkit-scrollbar{width:5px;height:5px}
::-webkit-scrollbar-thumb{background:#ccc;border-radius:3px}

/* ── TOP HEADER ── */
#site-header{
  background:var(--dark);
  position:sticky;top:0;z-index:900;
  box-shadow:0 2px 16px rgba(0,0,0,.3);
}
.hdr-row1{
  max-width:1400px;margin:0 auto;
  display:flex;align-items:center;
  padding:0 20px;height:56px;gap:0;
}

/* Logo */
.jf-logo{display:flex;align-items:center;gap:0;flex-shrink:0;margin-right:20px;text-decoration:none}
.jf-logo-make{font-size:21px;font-weight:300;color:#fff;letter-spacing:-.3px}
.jf-logo-box{background:var(--red);color:#fff;font-size:17px;font-weight:900;padding:2px 7px;border-radius:4px;margin:0 2px;letter-spacing:-.5px}
.jf-logo-find{font-size:21px;font-weight:300;color:#fff;letter-spacing:-.3px}
.jf-logo-er{font-size:21px;font-weight:900;color:var(--yellow);letter-spacing:-.3px}

/* Middle nav items */
.hdr-nav-items{display:flex;align-items:center;flex:1;gap:0;overflow-x:auto}
.hdr-nav-items::-webkit-scrollbar{height:0}
.hni{
  display:flex;align-items:center;gap:9px;
  padding:0 18px;height:56px;cursor:pointer;
  border-right:1px solid rgba(255,255,255,.08);
  transition:background .15s;text-decoration:none;flex-shrink:0;
}
.hni:hover{background:rgba(255,255,255,.06)}
.hni-icon-wrap{
  width:30px;height:30px;border-radius:8px;
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
}
.hni-icon-wrap i{font-size:16px}
.hni-text{line-height:1.25;display:none}
.hni-title{font-size:13px;font-weight:700;color:#fff;white-space:nowrap}
.hni-sub{font-size:10px;color:rgba(255,255,255,.5);white-space:nowrap}
.hni-badge{
  background:var(--orange);color:#fff;font-size:8px;
  font-weight:900;padding:1px 5px;border-radius:8px;
  margin-left:4px;vertical-align:middle;
}

/* Right side */
.hdr-right{display:flex;align-items:center;gap:8px;flex-shrink:0;margin-left:auto}
.btn-login-hdr{
  display:flex;align-items:center;gap:8px;
  background:var(--blue);color:#fff;
  padding:8px 18px;border-radius:22px;
  font-size:12.5px;font-weight:700;
  transition:.2s;text-decoration:none;white-space:nowrap;
}
.btn-login-hdr:hover{background:#006be0}
.btn-login-hdr .avatar-sm{
  width:24px;height:24px;border-radius:50%;
  background:rgba(255,255,255,.2);
  display:flex;align-items:center;justify-content:center;font-size:11px;
}
.hdr-lang-btn{
  display:flex;align-items:center;gap:6px;
  color:rgba(255,255,255,.75);font-size:12px;font-weight:700;
  padding:0 12px;height:56px;cursor:pointer;
  border-left:1px solid rgba(255,255,255,.1);
  transition:.15s;white-space:nowrap;
}
.hdr-lang-btn:hover{color:#fff;background:rgba(255,255,255,.06)}

/* User chip when logged in */
.user-menu-wrap{position:relative}
.user-chip-hdr{
  display:flex;align-items:center;gap:8px;
  color:rgba(255,255,255,.88);font-size:12.5px;font-weight:700;
  cursor:pointer;padding:5px 14px;border-radius:22px;
  border:1px solid rgba(255,255,255,.22);transition:.15s;
}
.user-chip-hdr:hover{background:rgba(255,255,255,.1)}
.u-avatar{
  width:28px;height:28px;border-radius:50%;
  background:var(--blue);display:flex;align-items:center;
  justify-content:center;font-size:12px;color:#fff;font-weight:900;
}
.u-vip-crown{color:var(--yellow);font-size:11px;margin-left:2px}

/* User dropdown */
.user-dropdown{
  position:absolute;top:calc(100% + 8px);right:0;
  background:#fff;border-radius:14px;
  box-shadow:0 12px 40px rgba(0,0,0,.18);
  width:220px;overflow:hidden;display:none;
  animation:dropDown .18s ease;z-index:999;
}
@keyframes dropDown{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
.user-dropdown.show{display:block}
.ud-header{
  padding:14px 16px;
  background:linear-gradient(135deg,#003580,#005ecb);
}
.ud-name{font-size:14px;font-weight:900;color:#fff}
.ud-email{font-size:11px;color:rgba(255,255,255,.65);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ud-item{
  display:flex;align-items:center;gap:10px;
  padding:11px 16px;font-size:13px;font-weight:700;color:var(--t1);
  cursor:pointer;transition:.12s;text-decoration:none;
}
.ud-item:hover{background:#f5f7fa;color:var(--blue)}
.ud-item i{width:18px;color:var(--t3);font-size:13px;text-align:center}
.ud-item:hover i{color:var(--blue)}
.ud-divider{border:none;border-top:1px solid var(--border)}
.ud-item.danger{color:var(--red)}
.ud-item.danger:hover{background:#fff5f5}
.ud-item.danger i{color:var(--red)}

/* SERVICE TABS */
.svc-tab-bar{
  background:rgba(0,0,0,.2);
  border-top:1px solid rgba(255,255,255,.08);
  overflow-x:auto;white-space:nowrap;
}
.svc-tab-bar::-webkit-scrollbar{height:0}
.svc-tab-bar-inner{
  max-width:1400px;margin:0 auto;
  padding:0 20px;display:flex;align-items:stretch;
}
.svc-tab{
  display:inline-flex;flex-direction:column;align-items:center;
  justify-content:center;padding:10px 20px;
  color:rgba(255,255,255,.65);cursor:pointer;
  font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;
  border-bottom:3px solid transparent;transition:.18s;
  gap:5px;white-space:nowrap;position:relative;
  flex-shrink:0;text-decoration:none;
}
.svc-tab i{font-size:16px}
.svc-tab:hover{color:#fff;background:rgba(255,255,255,.07)}
.svc-tab.active{color:#fff;border-bottom-color:var(--yellow)}
.svc-tab .tab-new{
  position:absolute;top:6px;right:2px;
  background:var(--red);color:#fff;font-size:8px;
  font-weight:900;padding:1px 5px;border-radius:7px;
}

/* TOAST */
#jf-toast{
  position:fixed;bottom:24px;right:24px;z-index:9999;
  background:var(--dark);color:#fff;border-radius:12px;
  padding:12px 18px;font-size:13.5px;font-weight:700;
  box-shadow:0 8px 28px rgba(0,0,0,.25);
  display:none;align-items:center;gap:9px;max-width:320px;
}
#jf-toast.show{display:flex}
#jf-toast .ti{color:var(--green);font-size:16px}

/* LOADER */
#jf-loader{
  position:fixed;top:0;left:0;right:0;height:3px;
  background:linear-gradient(90deg,var(--blue),var(--orange));
  z-index:9999;display:none;
  animation:loadBar 1.2s ease-in-out infinite;
}
@keyframes loadBar{0%{left:0;right:100%}50%{left:0;right:0}100%{left:100%;right:0}}
#jf-loader.show{display:block}

@media(min-width:960px){
  .hni-text{display:block}
  .hni{padding:0 20px}
}
</style>
</head>
<body>
<div id="jf-loader" id="jf-loader"></div>

<header id="site-header">
  <!-- Row 1: Logo + Nav Icons + User -->
  <div class="hdr-row1">
    <!-- Logo -->
    <a href="index.php" class="jf-logo">
      <span class="jf-logo-make">Journey</span>
      <span class="jf-logo-box">F</span>
      <span class="jf-logo-find">ind</span>
      <span class="jf-logo-er">er</span>
    </a>

    <!-- Nav items -->
    <div class="hdr-nav-items">
      <a href="index.php?tab=flights" class="hni">
        <div class="hni-icon-wrap" style="background:rgba(0,140,255,.15)"><i class="fas fa-plane" style="color:var(--blue)"></i></div>
        <div class="hni-text"><div class="hni-title">Flights</div><div class="hni-sub">Book cheap flights</div></div>
      </a>
      <a href="stay_results.php" class="hni">
        <div class="hni-icon-wrap" style="background:rgba(242,101,34,.15)"><i class="fas fa-hotel" style="color:var(--orange)"></i></div>
        <div class="hni-text"><div class="hni-title">Hotels</div><div class="hni-sub">Find best stays</div></div>
      </a>
      <a href="cars.php" class="hni">
        <div class="hni-icon-wrap" style="background:rgba(44,168,76,.15)"><i class="fas fa-car" style="color:var(--green)"></i></div>
        <div class="hni-text"><div class="hni-title">Cars</div><div class="hni-sub">Rent a car</div></div>
      </a>
      <a href="attraction.php" class="hni">
        <div class="hni-icon-wrap" style="background:rgba(124,58,237,.15)"><i class="fas fa-map-marker-alt" style="color:var(--purple)"></i></div>
        <div class="hni-text">
          <div class="hni-title">Attractions <span class="hni-badge">NEW</span></div>
          <div class="hni-sub">Tours & activities</div>
        </div>
      </a>
      <a href="taxis.php" class="hni">
        <div class="hni-icon-wrap" style="background:rgba(255,204,0,.15)"><i class="fas fa-taxi" style="color:var(--yellow)"></i></div>
        <div class="hni-text"><div class="hni-title">Cabs</div><div class="hni-sub">Airport transfers</div></div>
      </a>
    </div>

    <!-- Right: login or user menu -->
    <div class="hdr-right">
      <?php if (isLoggedIn()): ?>
        <!-- Logged in user -->
        <div class="user-menu-wrap" id="userMenuWrap">
          <div class="user-chip-hdr" onclick="toggleUserMenu()">
            <div class="u-avatar"><?= strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)) ?></div>
            <span><?= htmlspecialchars(explode(' ', $_SESSION['full_name'] ?? 'User')[0]) ?></span>
            <?php if (!empty($_SESSION['is_vip'])): ?>
            <i class="fas fa-crown u-vip-crown"></i>
            <?php endif; ?>
            <i class="fas fa-chevron-down" style="font-size:10px;opacity:.6;margin-left:2px"></i>
          </div>
          <div class="user-dropdown" id="userDropdown">
            <div class="ud-header">
              <div class="ud-name"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?></div>
              <div class="ud-email"><?= htmlspecialchars($_SESSION['email'] ?? '') ?></div>
            </div>
            <a href="dashboard.php" class="ud-item"><i class="fas fa-th-large"></i> My Dashboard</a>
            <a href="dashboard.php?tab=bookings" class="ud-item"><i class="fas fa-ticket-alt"></i> My Bookings</a>
            <a href="vip_application.php" class="ud-item"><i class="fas fa-crown" style="color:var(--yellow)"></i> VIP Access</a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <hr class="ud-divider"/>
            <a href="admin_dashboard.php" class="ud-item"><i class="fas fa-shield-alt"></i> Admin Panel</a>
            <?php endif; ?>
            <?php if (in_array($_SESSION['role'], ['partner','admin'])): ?>
            <a href="partner_dashboard.php" class="ud-item"><i class="fas fa-store"></i> Partner Dashboard</a>
            <?php endif; ?>
            <hr class="ud-divider"/>
            <a href="logout.php" class="ud-item danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
          </div>
        </div>
      <?php else: ?>
        <!-- Not logged in -->
        <a href="login.php" class="btn-login-hdr">
          <div class="avatar-sm"><i class="fas fa-user"></i></div>
          Login / Register
        </a>
      <?php endif; ?>

      <div class="hdr-lang-btn" onclick="jfToast('Language & currency settings coming soon!')">
        <span style="font-size:18px">🇮🇳</span>
        <span>INR</span>
        <span style="opacity:.4;margin:0 2px">|</span>
        <span>EN</span>
        <i class="fas fa-chevron-down" style="font-size:9px;opacity:.5;margin-left:2px"></i>
      </div>
    </div>
  </div>

  <!-- Row 2: Service tabs -->
  <div class="svc-tab-bar">
    <div class="svc-tab-bar-inner">
      <a href="flights.php"      class="svc-tab <?= $active_tab==='flights'     ?'active':'' ?>"><i class="fas fa-plane"></i>Flights</a>
      <a href="stay_results.php" class="svc-tab <?= $active_tab==='hotels'      ?'active':'' ?>"><i class="fas fa-hotel"></i>Hotels</a>
      <a href="cars.php"         class="svc-tab <?= $active_tab==='cars'        ?'active':'' ?>"><i class="fas fa-car"></i>Cars</a>
      <a href="taxis.php"        class="svc-tab <?= $active_tab==='cabs'        ?'active':'' ?>"><i class="fas fa-taxi"></i>Cabs</a>
      <a href="attraction.php"   class="svc-tab <?= $active_tab==='attractions' ?'active':'' ?>"><i class="fas fa-binoculars"></i>Attractions<span class="tab-new">NEW</span></a>
      <a href="vip_application.php" class="svc-tab <?= $active_tab==='vip'     ?'active':'' ?>"><i class="fas fa-crown"></i>VIP</a>
      <a href="partner_landing.php" class="svc-tab <?= $active_tab==='partner' ?'active':'' ?>"><i class="fas fa-handshake"></i>Partners</a>
    </div>
  </div>
</header>

<div id="jf-toast"><span class="ti">✔</span><span id="jf-toast-msg"></span></div>

<script>
let _tt;
function jfToast(msg, type) {
  const el  = document.getElementById('jf-toast');
  const ico = el.querySelector('.ti');
  document.getElementById('jf-toast-msg').textContent = msg;
  ico.style.color = type === 'error' ? 'var(--red)' : type === 'warn' ? 'var(--orange)' : 'var(--green)';
  el.classList.add('show');
  clearTimeout(_tt);
  _tt = setTimeout(() => el.classList.remove('show'), 3200);
}

function toggleUserMenu() {
  document.getElementById('userDropdown')?.classList.toggle('show');
}
document.addEventListener('click', e => {
  if (!e.target.closest('#userMenuWrap')) {
    document.getElementById('userDropdown')?.classList.remove('show');
  }
});

function jfLoader(show) {
  document.getElementById('jf-loader').classList.toggle('show', show);
}

// Add loader on link clicks
document.addEventListener('click', e => {
  const link = e.target.closest('a[href]');
  if (link && !link.href.startsWith('#') && !link.target && link.hostname === location.hostname) {
    jfLoader(true);
  }
});
</script>