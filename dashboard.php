<?php
// ── 1. DB first — always
require_once 'db.php';
requireLogin();

$uid  = (int)$_SESSION['user_id'];
$tab  = isset($_GET['tab']) ? clean($conn, $_GET['tab']) : 'overview';

// ── 2. Fetch user profile
$user_res = $conn->query("SELECT * FROM users WHERE user_id = $uid");
$user     = $user_res ? $user_res->fetch_assoc() : [];

// ── 3. Fetch flight bookings
$fb_res = $conn->query("
    SELECT fb.*, 
           f.airline, f.flight_code, f.origin, f.destination,
           f.departure_time, f.arrival_time, f.duration
    FROM flight_bookings fb
    LEFT JOIN flights f ON FIND_IN_SET(f.flight_id, fb.flight_ids)
    WHERE fb.user_id = $uid
    ORDER BY fb.created_at DESC
    LIMIT 20
");
$flight_bookings = $fb_res ? $fb_res->fetch_all(MYSQLI_ASSOC) : [];

// ── 4. Fetch hotel bookings
$hb_res = $conn->query("
    SELECT b.*, h.name AS hotel_name, h.city AS hotel_city,
           h.star_rating, h.primary_image
    FROM bookings b
    LEFT JOIN hotels h ON b.hotel_id = h.id
    WHERE b.user_id = $uid
    ORDER BY b.created_at DESC
    LIMIT 20
");
$hotel_bookings = $hb_res ? $hb_res->fetch_all(MYSQLI_ASSOC) : [];

// ── 5. Fetch transport bookings
$tb_res = $conn->query("
    SELECT tb.*, c.model AS car_model, c.type AS car_type, c.image_url AS car_img
    FROM transport_bookings tb
    LEFT JOIN cars c ON tb.car_id = c.car_id
    WHERE tb.user_id = $uid
    ORDER BY tb.transport_booking_id DESC
    LIMIT 20
");
$transport_bookings = $tb_res ? $tb_res->fetch_all(MYSQLI_ASSOC) : [];

// ── 6. Fetch payments
$pay_res = $conn->query("
    SELECT * FROM payments WHERE user_id = $uid
    ORDER BY created_at DESC LIMIT 10
");
$payments = $pay_res ? $pay_res->fetch_all(MYSQLI_ASSOC) : [];

// ── 7. Stats
$total_flight_spend = array_sum(array_column($flight_bookings, 'total_price'));
$total_hotel_spend  = array_sum(array_column($hotel_bookings,  'total_price'));
$total_car_spend    = array_sum(array_column($transport_bookings, 'total_price'));
$total_spend        = $total_flight_spend + $total_hotel_spend + $total_car_spend;
$total_bookings     = count($flight_bookings) + count($hotel_bookings) + count($transport_bookings);

// ── 8. Upcoming trips (future dates)
$upcoming = [];
foreach ($flight_bookings as $b) {
    if (!empty($b['departure_time']) && strtotime($b['departure_time']) > time()) {
        $upcoming[] = ['type'=>'flight', 'data'=>$b, 'date'=>$b['departure_time']];
    }
}
foreach ($hotel_bookings as $b) {
    if (!empty($b['check_in']) && strtotime($b['check_in']) > time()) {
        $upcoming[] = ['type'=>'hotel', 'data'=>$b, 'date'=>$b['check_in']];
    }
}
usort($upcoming, fn($a,$b) => strtotime($a['date']) - strtotime($b['date']));

// ── 9. Handle profile update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name    = clean($conn, $_POST['full_name'] ?? '');
    $country = clean($conn, $_POST['country']   ?? '');
    $conn->query("UPDATE users SET full_name='$name', country='$country' WHERE user_id=$uid");
    $_SESSION['full_name'] = $name;
    header("Location: dashboard.php?tab=profile&saved=1");
    exit();
}

// ── Set header vars
$page_title = 'My Dashboard';
$active_tab_header = '';
require_once 'header.php';
?>
<style>
/* ── DASHBOARD LAYOUT ── */
.dash-wrap{max-width:1300px;margin:0 auto;padding:22px 20px 50px;display:flex;gap:22px;align-items:flex-start}
.dash-sidebar{width:240px;flex-shrink:0;position:sticky;top:72px;display:flex;flex-direction:column;gap:10px}
.dash-main{flex:1;min-width:0}

/* ── SIDEBAR ── */
.user-card{background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);padding:20px;text-align:center;margin-bottom:4px}
.uc-avatar{
  width:72px;height:72px;border-radius:50%;
  background:linear-gradient(135deg,var(--blue),#0055d4);
  color:#fff;font-size:28px;font-weight:900;
  display:flex;align-items:center;justify-content:center;
  margin:0 auto 12px;box-shadow:0 4px 14px rgba(0,140,255,.35);
}
.uc-name{font-size:15px;font-weight:900;color:var(--t1);margin-bottom:3px}
.uc-email{font-size:11.5px;color:var(--t3)}
.uc-role{
  display:inline-flex;align-items:center;gap:5px;
  background:#f0f7ff;color:var(--blue);
  font-size:10.5px;font-weight:900;padding:3px 10px;border-radius:10px;
  margin-top:8px;text-transform:uppercase;letter-spacing:.5px;
}
.uc-vip{background:linear-gradient(90deg,#d4af37,#ffd700);color:#1a1a2e}

.dash-nav{background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);overflow:hidden}
.dn-item{
  display:flex;align-items:center;gap:11px;
  padding:13px 16px;font-size:13.5px;font-weight:700;color:var(--t2);
  cursor:pointer;transition:.15s;text-decoration:none;
  border-left:3px solid transparent;
}
.dn-item:hover{background:#f5f7fa;color:var(--blue)}
.dn-item.active{background:#f0f7ff;color:var(--blue);border-left-color:var(--blue)}
.dn-item i{width:18px;text-align:center;font-size:14px;color:var(--t3)}
.dn-item.active i{color:var(--blue)}
.dn-badge{
  margin-left:auto;background:var(--blue);color:#fff;
  font-size:10px;font-weight:900;padding:2px 7px;border-radius:10px;min-width:20px;text-align:center;
}
.dn-badge.orange{background:var(--orange)}
.dn-divider{border:none;border-top:1px solid var(--border);margin:4px 0}
.dn-item.danger{color:var(--red)}
.dn-item.danger:hover{background:#fff5f5}
.dn-item.danger i{color:var(--red)}

/* ── MAIN CONTENT ── */
.dash-section{display:none}
.dash-section.active{display:block}

/* STATS GRID */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px}
.stat-card{
  background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);
  padding:18px 20px;display:flex;align-items:center;gap:14px;
  border-left:4px solid transparent;transition:.2s;
}
.stat-card:hover{transform:translateY(-2px);box-shadow:var(--sh2)}
.stat-icon{
  width:46px;height:46px;border-radius:12px;
  display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;
}
.stat-val{font-size:22px;font-weight:900;color:var(--t1);line-height:1}
.stat-label{font-size:11.5px;color:var(--t3);font-weight:700;margin-top:3px}

/* SECTION HEADERS */
.sec-hdr{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.sec-title{font-size:16px;font-weight:900;color:var(--t1);display:flex;align-items:center;gap:8px}
.sec-title i{color:var(--blue)}
.sec-link{font-size:12.5px;color:var(--blue);font-weight:700;cursor:pointer;border:none;background:none;text-decoration:none}
.sec-link:hover{text-decoration:underline}

/* BOOKING CARDS */
.booking-list{display:flex;flex-direction:column;gap:12px}
.bk-card{
  background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);
  overflow:hidden;border:1.5px solid transparent;transition:all .2s;
}
.bk-card:hover{border-color:var(--blue);box-shadow:var(--sh2)}
.bk-header{
  padding:14px 18px;display:flex;align-items:center;gap:14px;
  border-bottom:1px solid var(--border);
}
.bk-icon{
  width:42px;height:42px;border-radius:10px;
  display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;
}
.bk-title{font-size:14px;font-weight:900;color:var(--t1)}
.bk-subtitle{font-size:11.5px;color:var(--t3);margin-top:2px}
.bk-status{
  margin-left:auto;padding:4px 12px;border-radius:10px;
  font-size:11px;font-weight:900;white-space:nowrap;
}
.status-confirmed{background:#e8f5e9;color:var(--green)}
.status-pending{background:#fff8e1;color:#f57f17}
.status-cancelled{background:#ffebee;color:var(--red)}
.bk-body{
  padding:14px 18px;display:grid;
  grid-template-columns:repeat(4,1fr);gap:12px;
}
.bk-detail{}
.bk-detail-label{font-size:10px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px}
.bk-detail-val{font-size:13px;font-weight:700;color:var(--t1)}
.bk-footer{
  padding:12px 18px;background:#fafbff;
  border-top:1px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;
}
.bk-price{font-size:16px;font-weight:900;color:var(--blue)}
.bk-price-sub{font-size:11px;color:var(--t3)}
.bk-actions{display:flex;gap:8px;flex-wrap:wrap}
.bk-btn{
  display:flex;align-items:center;gap:6px;
  padding:7px 14px;border-radius:8px;font-size:12px;font-weight:700;
  cursor:pointer;transition:.15s;text-decoration:none;border:none;font-family:'Lato',sans-serif;
}
.bk-btn-primary{background:var(--blue);color:#fff}
.bk-btn-primary:hover{background:#006be0}
.bk-btn-outline{background:#fff;color:var(--blue);border:1.5px solid var(--blue)}
.bk-btn-outline:hover{background:#f0f7ff}
.bk-btn-danger{background:#fff;color:var(--red);border:1.5px solid var(--red)}
.bk-btn-danger:hover{background:#fff5f5}

/* UPCOMING TRIPS */
.upcoming-list{display:flex;flex-direction:column;gap:10px;margin-bottom:22px}
.up-card{
  background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);
  padding:16px 18px;display:flex;align-items:center;gap:16px;
  border-left:4px solid var(--blue);
}
.up-icon{font-size:28px;flex-shrink:0}
.up-info{flex:1}
.up-title{font-size:14px;font-weight:900;color:var(--t1)}
.up-sub{font-size:12px;color:var(--t3);margin-top:2px}
.up-date{
  text-align:right;flex-shrink:0;
}
.up-days{
  font-size:22px;font-weight:900;color:var(--blue);line-height:1;
}
.up-days-label{font-size:10.5px;color:var(--t3);font-weight:700}
.up-badge{
  background:linear-gradient(90deg,var(--blue),#0055d4);color:#fff;
  font-size:10px;font-weight:900;padding:3px 9px;border-radius:8px;
  display:inline-block;margin-top:4px;
}

/* EMPTY STATE */
.empty-state{
  background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);
  padding:50px 20px;text-align:center;
}
.empty-icon{font-size:52px;margin-bottom:12px;opacity:.3}
.empty-title{font-size:17px;font-weight:900;color:var(--t2);margin-bottom:6px}
.empty-sub{font-size:13px;color:var(--t3);margin-bottom:20px}
.empty-btn{
  display:inline-flex;align-items:center;gap:8px;
  background:var(--blue);color:#fff;padding:11px 26px;
  border-radius:22px;font-size:14px;font-weight:900;
  text-decoration:none;transition:.2s;
}
.empty-btn:hover{background:#006be0}

/* PROFILE FORM */
.profile-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px}
.pf-group{display:flex;flex-direction:column;gap:5px}
.pf-group label{font-size:11px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px}
.pf-control{
  border:1.5px solid var(--border);border-radius:9px;
  padding:11px 14px;font-size:14px;color:var(--t1);
  transition:.15s;font-family:'Lato',sans-serif;background:#fff;
}
.pf-control:focus{border-color:var(--blue);outline:none;box-shadow:0 0 0 3px rgba(0,140,255,.08)}
.pf-control:disabled{background:#f5f7fa;color:var(--t3)}
.btn-save{
  background:linear-gradient(135deg,var(--blue),#006be0);color:#fff;
  border-radius:10px;padding:12px 30px;font-size:14px;font-weight:900;
  border:none;cursor:pointer;transition:.2s;font-family:'Lato',sans-serif;
}
.btn-save:hover{transform:translateY(-1px);box-shadow:0 6px 18px rgba(0,140,255,.3)}

/* PAYMENTS TABLE */
.pay-table{width:100%;border-collapse:collapse;background:#fff;border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--sh)}
.pay-table th{padding:12px 16px;background:#f5f7fb;font-size:11px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px;text-align:left;border-bottom:2px solid var(--border)}
.pay-table td{padding:13px 16px;font-size:13px;color:var(--t1);border-bottom:1px solid var(--border)}
.pay-table tr:last-child td{border-bottom:none}
.pay-table tr:hover td{background:#fafbff}
.pay-status-pill{display:inline-block;padding:3px 9px;border-radius:8px;font-size:10.5px;font-weight:900}
.pay-success{background:#e8f5e9;color:var(--green)}
.pay-pending{background:#fff8e1;color:#f57f17}
.pay-failed{background:#ffebee;color:var(--red)}

/* VIP SECTION */
.vip-banner{
  background:linear-gradient(135deg,#1a1a2e,#2d2d5e);
  border-radius:var(--radius-lg);padding:28px;margin-bottom:22px;
  display:flex;align-items:center;gap:20px;
  position:relative;overflow:hidden;
}
.vip-banner::before{
  content:'';position:absolute;right:-40px;top:-40px;
  width:160px;height:160px;border-radius:50%;
  background:rgba(212,175,55,.1);
}
.vip-crown{font-size:48px;flex-shrink:0}
.vb-title{font-size:22px;font-weight:900;color:var(--yellow);margin-bottom:6px}
.vb-desc{font-size:13px;color:rgba(255,255,255,.7);line-height:1.7;margin-bottom:14px}
.vb-btn{
  display:inline-flex;align-items:center;gap:8px;
  background:linear-gradient(90deg,#d4af37,#ffd700);color:#1a1a2e;
  padding:11px 24px;border-radius:20px;font-size:13px;font-weight:900;
  text-decoration:none;transition:.2s;
}
.vb-btn:hover{transform:translateY(-2px)}
.vip-perks{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.vp-item{display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.8);font-size:12.5px}
.vp-item i{color:var(--yellow);font-size:14px}

/* SAVED TOAST */
.saved-alert{
  background:var(--green);color:#fff;border-radius:10px;
  padding:12px 18px;display:flex;align-items:center;gap:8px;
  font-size:13.5px;font-weight:700;margin-bottom:16px;
}

@media(max-width:1000px){.stats-grid{grid-template-columns:repeat(2,1fr)}.bk-body{grid-template-columns:1fr 1fr}}
@media(max-width:800px){.dash-wrap{flex-direction:column}.dash-sidebar{width:100%;position:static}.profile-grid{grid-template-columns:1fr}}
@media(max-width:480px){.stats-grid{grid-template-columns:1fr 1fr}.bk-body{grid-template-columns:1fr}}
</style>

<div class="dash-wrap">

  <!-- ── SIDEBAR ── -->
  <aside class="dash-sidebar">
    <!-- User Card -->
    <div class="user-card">
      <div class="uc-avatar"><?= strtoupper(substr($user['full_name']??'U',0,1)) ?></div>
      <div class="uc-name"><?= htmlspecialchars($user['full_name']??'User') ?></div>
      <div class="uc-email"><?= htmlspecialchars($user['email']??'') ?></div>
      <div class="uc-role <?= $user['is_vip']?'uc-vip':'' ?>">
        <?php if($user['is_vip']): ?>
        <i class="fas fa-crown"></i> VIP Member
        <?php else: ?>
        <i class="fas fa-user"></i> <?= ucfirst($user['role']??'user') ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Nav -->
    <nav class="dash-nav">
      <a href="?tab=overview"  class="dn-item <?= $tab==='overview'  ?'active':'' ?>"><i class="fas fa-th-large"></i> Overview</a>
      <a href="?tab=flights"   class="dn-item <?= $tab==='flights'   ?'active':'' ?>">
        <i class="fas fa-plane"></i> My Flights
        <?php if(count($flight_bookings)): ?><span class="dn-badge"><?= count($flight_bookings) ?></span><?php endif; ?>
      </a>
      <a href="?tab=hotels"    class="dn-item <?= $tab==='hotels'    ?'active':'' ?>">
        <i class="fas fa-hotel"></i> My Hotels
        <?php if(count($hotel_bookings)): ?><span class="dn-badge"><?= count($hotel_bookings) ?></span><?php endif; ?>
      </a>
      <a href="?tab=transport" class="dn-item <?= $tab==='transport' ?'active':'' ?>">
        <i class="fas fa-car"></i> Cars & Cabs
        <?php if(count($transport_bookings)): ?><span class="dn-badge"><?= count($transport_bookings) ?></span><?php endif; ?>
      </a>
      <a href="?tab=payments"  class="dn-item <?= $tab==='payments'  ?'active':'' ?>">
        <i class="fas fa-receipt"></i> Payments
      </a>
      <hr class="dn-divider"/>
      <a href="?tab=profile"   class="dn-item <?= $tab==='profile'   ?'active':'' ?>"><i class="fas fa-user-edit"></i> Edit Profile</a>
      <a href="vip_application.php" class="dn-item"><i class="fas fa-crown" style="color:var(--yellow)"></i> VIP Access</a>
      <?php if(in_array($user['role']??'user',['admin','partner'])): ?>
      <hr class="dn-divider"/>
      <?php if($user['role']==='admin'): ?>
      <a href="admin_dashboard.php" class="dn-item"><i class="fas fa-shield-alt"></i> Admin Panel</a>
      <?php endif; ?>
      <a href="partner_dashboard.php" class="dn-item"><i class="fas fa-store"></i> Partner Panel</a>
      <?php endif; ?>
      <hr class="dn-divider"/>
      <a href="logout.php" class="dn-item danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
  </aside>

  <!-- ── MAIN CONTENT ── -->
  <div class="dash-main">

    <!-- ══════ OVERVIEW ══════ -->
    <div class="dash-section <?= $tab==='overview'?'active':'' ?>" id="sec-overview">

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card" style="border-left-color:var(--blue)">
          <div class="stat-icon" style="background:#e3f2fd;color:var(--blue)"><i class="fas fa-ticket-alt"></i></div>
          <div><div class="stat-val"><?= $total_bookings ?></div><div class="stat-label">Total Bookings</div></div>
        </div>
        <div class="stat-card" style="border-left-color:var(--orange)">
          <div class="stat-icon" style="background:#fff3e0;color:var(--orange)"><i class="fas fa-plane"></i></div>
          <div><div class="stat-val"><?= count($flight_bookings) ?></div><div class="stat-label">Flights Booked</div></div>
        </div>
        <div class="stat-card" style="border-left-color:var(--green)">
          <div class="stat-icon" style="background:#e8f5e9;color:var(--green)"><i class="fas fa-hotel"></i></div>
          <div><div class="stat-val"><?= count($hotel_bookings) ?></div><div class="stat-label">Hotel Stays</div></div>
        </div>
        <div class="stat-card" style="border-left-color:var(--purple)">
          <div class="stat-icon" style="background:#f3e5f5;color:var(--purple)"><i class="fas fa-rupee-sign"></i></div>
          <div><div class="stat-val">₹<?= number_format($total_spend,0) ?></div><div class="stat-label">Total Spent</div></div>
        </div>
      </div>

      <!-- Upcoming Trips -->
      <?php if(!empty($upcoming)): ?>
      <div class="sec-hdr"><h2 class="sec-title"><i class="fas fa-calendar-alt"></i> Upcoming Trips</h2></div>
      <div class="upcoming-list">
        <?php foreach(array_slice($upcoming,0,3) as $trip):
          $days_left = max(0,(int)ceil((strtotime($trip['date'])-time())/86400));
        ?>
        <div class="up-card" style="border-left-color:<?= $trip['type']==='flight'?'var(--blue)':'var(--orange)' ?>">
          <div class="up-icon"><?= $trip['type']==='flight'?'✈️':'🏨' ?></div>
          <div class="up-info">
            <?php if($trip['type']==='flight'): $d=$trip['data']; ?>
            <div class="up-title"><?= htmlspecialchars($d['origin']??'') ?> → <?= htmlspecialchars($d['destination']??'') ?></div>
            <div class="up-sub"><?= htmlspecialchars($d['airline']??'') ?> · <?= htmlspecialchars($d['flight_code']??'') ?> · <?= htmlspecialchars($d['class']??'') ?></div>
            <?php else: $d=$trip['data']; ?>
            <div class="up-title"><?= htmlspecialchars($d['hotel_name']??'Hotel') ?></div>
            <div class="up-sub"><?= htmlspecialchars(ucfirst($d['hotel_city']??'')) ?> · Check-in <?= date('d M', strtotime($d['check_in'])) ?></div>
            <?php endif; ?>
            <span class="up-badge"><?= $trip['type']==='flight'?'Flight':'Hotel' ?></span>
          </div>
          <div class="up-date">
            <div class="up-days"><?= $days_left ?></div>
            <div class="up-days-label">day<?= $days_left!=1?'s':'' ?> to go</div>
            <div style="font-size:11px;color:var(--t3);margin-top:3px"><?= date('d M Y',strtotime($trip['date'])) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Recent Activity: show last 3 of each -->
      <?php if(!empty($flight_bookings)): ?>
      <div class="sec-hdr">
        <h2 class="sec-title"><i class="fas fa-plane"></i> Recent Flights</h2>
        <a href="?tab=flights" class="sec-link">View all →</a>
      </div>
      <div class="booking-list" style="margin-bottom:22px">
        <?php foreach(array_slice($flight_bookings,0,2) as $b): ?>
        <div class="bk-card">
          <div class="bk-header">
            <div class="bk-icon" style="background:#e3f2fd;color:var(--blue)"><i class="fas fa-plane"></i></div>
            <div>
              <div class="bk-title"><?= htmlspecialchars($b['origin']??'') ?> → <?= htmlspecialchars($b['destination']??'') ?></div>
              <div class="bk-subtitle"><?= htmlspecialchars($b['airline']??'') ?> · <?= htmlspecialchars($b['flight_code']??'') ?> · <?= date('d M Y',strtotime($b['created_at'])) ?></div>
            </div>
            <span class="bk-status status-<?= strtolower($b['status']??'confirmed') ?>"><?= htmlspecialchars($b['status']??'Confirmed') ?></span>
          </div>
          <div class="bk-body">
            <div class="bk-detail"><div class="bk-detail-label">Class</div><div class="bk-detail-val"><?= htmlspecialchars($b['class']??'Economy') ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Passengers</div><div class="bk-detail-val"><?= (int)$b['adults'] ?> Adult<?= $b['adults']>1?'s':'' ?><?= $b['children']>0?" + {$b['children']} Child":'' ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Departure</div><div class="bk-detail-val"><?= !empty($b['departure_time'])?date('d M Y, H:i',strtotime($b['departure_time'])):'—' ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Trip Type</div><div class="bk-detail-val"><?= ucfirst(str_replace('_',' ',$b['trip_type']??'one_way')) ?></div></div>
          </div>
          <div class="bk-footer">
            <div><div class="bk-price">₹<?= number_format($b['total_price'],0) ?></div><div class="bk-price-sub">Total paid</div></div>
            <div class="bk-actions">
              <a href="generate_invoice.php?type=flight&ref=JF<?= strtoupper(substr(md5($b['flight_booking_id'].$uid),0,8)) ?>" target="_blank" class="bk-btn bk-btn-primary"><i class="fas fa-download"></i> E-Ticket</a>
              <span class="bk-btn bk-btn-outline" onclick="jfToast('Cancellation request sent!')"><i class="fas fa-times"></i> Cancel</span>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if(!empty($hotel_bookings)): ?>
      <div class="sec-hdr">
        <h2 class="sec-title"><i class="fas fa-hotel"></i> Recent Hotel Stays</h2>
        <a href="?tab=hotels" class="sec-link">View all →</a>
      </div>
      <div class="booking-list" style="margin-bottom:22px">
        <?php foreach(array_slice($hotel_bookings,0,2) as $b): ?>
        <div class="bk-card">
          <div class="bk-header">
            <div class="bk-icon" style="background:#e8f5e9;color:var(--green)"><i class="fas fa-hotel"></i></div>
            <div>
              <div class="bk-title"><?= htmlspecialchars($b['hotel_name']??'Hotel') ?></div>
              <div class="bk-subtitle"><?= htmlspecialchars(ucfirst($b['hotel_city']??'')) ?> · Booked <?= date('d M Y',strtotime($b['created_at'])) ?></div>
            </div>
            <span class="bk-status status-<?= strtolower($b['status']??'confirmed') ?>"><?= htmlspecialchars($b['status']??'Confirmed') ?></span>
          </div>
          <div class="bk-body">
            <div class="bk-detail"><div class="bk-detail-label">Check-in</div><div class="bk-detail-val"><?= date('d M Y',strtotime($b['check_in'])) ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Check-out</div><div class="bk-detail-val"><?= date('d M Y',strtotime($b['check_out'])) ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Guests</div><div class="bk-detail-val"><?= $b['guests_count']??'—' ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Room</div><div class="bk-detail-val"><?= htmlspecialchars($b['room_type']??'Standard') ?></div></div>
          </div>
          <div class="bk-footer">
            <div><div class="bk-price">₹<?= number_format($b['total_price'],0) ?></div><div class="bk-price-sub">Total paid</div></div>
            <div class="bk-actions">
              <a href="generate_invoice.php?type=hotel&ref=JF<?= strtoupper(substr(md5($b['booking_id'].$uid),0,8)) ?>" target="_blank" class="bk-btn bk-btn-primary"><i class="fas fa-download"></i> Confirmation</a>
              <a href="stay_details.php?id=<?= $b['hotel_id'] ?>" class="bk-btn bk-btn-outline"><i class="fas fa-eye"></i> View Hotel</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if(empty($flight_bookings) && empty($hotel_bookings)): ?>
      <div class="empty-state">
        <div class="empty-icon">🧳</div>
        <div class="empty-title">No bookings yet</div>
        <div class="empty-sub">Your confirmed flights, hotels and cars will appear here.</div>
        <a href="index.php" class="empty-btn"><i class="fas fa-search"></i> Start Exploring</a>
      </div>
      <?php endif; ?>
    </div><!-- /overview -->


    <!-- ══════ FLIGHTS ══════ -->
    <div class="dash-section <?= $tab==='flights'?'active':'' ?>" id="sec-flights">
      <div class="sec-hdr"><h2 class="sec-title"><i class="fas fa-plane"></i> My Flight Bookings</h2></div>
      <?php if(empty($flight_bookings)): ?>
      <div class="empty-state">
        <div class="empty-icon">✈️</div>
        <div class="empty-title">No flights booked</div>
        <div class="empty-sub">Book your first flight and it'll show up here.</div>
        <a href="flights.php" class="empty-btn"><i class="fas fa-search"></i> Search Flights</a>
      </div>
      <?php else: ?>
      <div class="booking-list">
        <?php foreach($flight_bookings as $b):
          $ref = 'JF' . strtoupper(substr(md5($b['flight_booking_id'].$uid),0,8));
        ?>
        <div class="bk-card">
          <div class="bk-header">
            <div class="bk-icon" style="background:#e3f2fd;color:var(--blue)"><i class="fas fa-plane"></i></div>
            <div>
              <div class="bk-title"><?= htmlspecialchars($b['origin']??'') ?> → <?= htmlspecialchars($b['destination']??'') ?></div>
              <div class="bk-subtitle"><?= htmlspecialchars($b['airline']??'') ?> · <?= htmlspecialchars($b['flight_code']??'') ?> · Ref: <strong><?= $ref ?></strong></div>
            </div>
            <span class="bk-status status-<?= strtolower($b['status']??'confirmed') ?>"><?= $b['status']??'Confirmed' ?></span>
          </div>
          <div class="bk-body">
            <div class="bk-detail"><div class="bk-detail-label">Class</div><div class="bk-detail-val"><?= $b['class']??'Economy' ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Adults / Children</div><div class="bk-detail-val"><?= (int)$b['adults'] ?> / <?= (int)$b['children'] ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Departure</div><div class="bk-detail-val"><?= !empty($b['departure_time'])?date('d M Y, H:i',strtotime($b['departure_time'])):'—' ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Arrival</div><div class="bk-detail-val"><?= !empty($b['arrival_time'])?date('d M Y, H:i',strtotime($b['arrival_time'])):'—' ?></div></div>
          </div>
          <div class="bk-footer">
            <div><div class="bk-price">₹<?= number_format($b['total_price'],0) ?></div><div class="bk-price-sub">Booked <?= date('d M Y',strtotime($b['created_at'])) ?></div></div>
            <div class="bk-actions">
              <a href="generate_invoice.php?type=flight&ref=<?= $ref ?>" target="_blank" class="bk-btn bk-btn-primary"><i class="fas fa-download"></i> Download E-Ticket</a>
              <a href="generate_invoice.php?type=flight&ref=<?= $ref ?>" target="_blank" class="bk-btn bk-btn-outline"><i class="fas fa-eye"></i> View Ticket</a>
              <span class="bk-btn bk-btn-danger" onclick="confirmCancel('flight','<?= $b['flight_booking_id'] ?>')"><i class="fas fa-times"></i> Cancel</span>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div><!-- /flights -->


    <!-- ══════ HOTELS ══════ -->
    <div class="dash-section <?= $tab==='hotels'?'active':'' ?>" id="sec-hotels">
      <div class="sec-hdr"><h2 class="sec-title"><i class="fas fa-hotel"></i> My Hotel Bookings</h2></div>
      <?php if(empty($hotel_bookings)): ?>
      <div class="empty-state">
        <div class="empty-icon">🏨</div>
        <div class="empty-title">No hotel bookings</div>
        <div class="empty-sub">Search and book a hotel to see it here.</div>
        <a href="stay_results.php" class="empty-btn"><i class="fas fa-search"></i> Search Hotels</a>
      </div>
      <?php else: ?>
      <div class="booking-list">
        <?php foreach($hotel_bookings as $b):
          $nights = max(1,(int)((strtotime($b['check_out'])-strtotime($b['check_in']))/86400));
          $ref    = 'JF' . strtoupper(substr(md5($b['booking_id'].$uid),0,8));
        ?>
        <div class="bk-card">
          <div class="bk-header">
            <?php if(!empty($b['primary_image'])): ?>
            <img src="<?= htmlspecialchars($b['primary_image']) ?>" style="width:52px;height:42px;border-radius:8px;object-fit:cover;flex-shrink:0"/>
            <?php else: ?>
            <div class="bk-icon" style="background:#e8f5e9;color:var(--green)"><i class="fas fa-hotel"></i></div>
            <?php endif; ?>
            <div>
              <div class="bk-title"><?= htmlspecialchars($b['hotel_name']??'Hotel') ?></div>
              <div class="bk-subtitle"><?= htmlspecialchars(ucfirst($b['hotel_city']??'')) ?> · Ref: <strong><?= $ref ?></strong></div>
            </div>
            <span class="bk-status status-<?= strtolower($b['status']??'confirmed') ?>"><?= $b['status']??'Confirmed' ?></span>
          </div>
          <div class="bk-body">
            <div class="bk-detail"><div class="bk-detail-label">Check-in</div><div class="bk-detail-val"><?= date('d M Y',strtotime($b['check_in'])) ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Check-out</div><div class="bk-detail-val"><?= date('d M Y',strtotime($b['check_out'])) ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label"><?= $nights ?> Night<?= $nights>1?'s':'' ?> · Guests</div><div class="bk-detail-val"><?= $b['guests_count']??'—' ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Room Type</div><div class="bk-detail-val"><?= htmlspecialchars($b['room_type']??'Standard') ?></div></div>
          </div>
          <div class="bk-footer">
            <div><div class="bk-price">₹<?= number_format($b['total_price'],0) ?></div><div class="bk-price-sub"><?= $nights ?> night<?= $nights>1?'s':'' ?> · Booked <?= date('d M Y',strtotime($b['created_at'])) ?></div></div>
            <div class="bk-actions">
              <a href="generate_invoice.php?type=hotel&ref=<?= $ref ?>" target="_blank" class="bk-btn bk-btn-primary"><i class="fas fa-download"></i> Download Confirmation</a>
              <a href="stay_details.php?id=<?= $b['hotel_id'] ?>" class="bk-btn bk-btn-outline"><i class="fas fa-eye"></i> View Hotel</a>
              <span class="bk-btn bk-btn-danger" onclick="confirmCancel('hotel','<?= $b['booking_id'] ?>')"><i class="fas fa-times"></i> Cancel</span>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div><!-- /hotels -->


    <!-- ══════ TRANSPORT ══════ -->
    <div class="dash-section <?= $tab==='transport'?'active':'' ?>" id="sec-transport">
      <div class="sec-hdr"><h2 class="sec-title"><i class="fas fa-car"></i> Cars & Cab Bookings</h2></div>
      <?php if(empty($transport_bookings)): ?>
      <div class="empty-state">
        <div class="empty-icon">🚗</div>
        <div class="empty-title">No transport bookings</div>
        <div class="empty-sub">Book a car rental or airport cab.</div>
        <a href="cars.php" class="empty-btn"><i class="fas fa-search"></i> Browse Cars</a>
      </div>
      <?php else: ?>
      <div class="booking-list">
        <?php foreach($transport_bookings as $b): ?>
        <div class="bk-card">
          <div class="bk-header">
            <div class="bk-icon" style="background:#fff3e0;color:var(--orange)"><i class="fas fa-car"></i></div>
            <div>
              <div class="bk-title"><?= htmlspecialchars($b['car_model']??'Vehicle') ?> <span style="font-size:11px;color:var(--t3)">(<?= htmlspecialchars($b['car_type']??'') ?>)</span></div>
              <div class="bk-subtitle"><?= ucfirst($b['type']) ?> · <?= $b['pickup_location'] ?> → <?= $b['dropoff_location'] ?></div>
            </div>
            <span class="bk-status status-<?= strtolower($b['status']??'confirmed') ?>"><?= $b['status']??'Confirmed' ?></span>
          </div>
          <div class="bk-body">
            <div class="bk-detail"><div class="bk-detail-label">Pickup</div><div class="bk-detail-val"><?= date('d M Y, H:i',strtotime($b['pickup_datetime'])) ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Return</div><div class="bk-detail-val"><?= $b['return_datetime']?date('d M Y',strtotime($b['return_datetime'])):'One Way' ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Type</div><div class="bk-detail-val"><?= ucfirst($b['type']) ?></div></div>
            <div class="bk-detail"><div class="bk-detail-label">Passengers</div><div class="bk-detail-val"><?= $b['passengers']??1 ?></div></div>
          </div>
          <div class="bk-footer">
            <div><div class="bk-price">₹<?= number_format($b['total_price'],0) ?></div></div>
            <div class="bk-actions">
              <span class="bk-btn bk-btn-danger" onclick="confirmCancel('transport','<?= $b['transport_booking_id'] ?>')"><i class="fas fa-times"></i> Cancel</span>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div><!-- /transport -->


    <!-- ══════ PAYMENTS ══════ -->
    <div class="dash-section <?= $tab==='payments'?'active':'' ?>" id="sec-payments">
      <div class="sec-hdr"><h2 class="sec-title"><i class="fas fa-receipt"></i> Payment History</h2></div>
      <?php if(empty($payments)): ?>
      <div class="empty-state">
        <div class="empty-icon">💳</div>
        <div class="empty-title">No payment records</div>
        <div class="empty-sub">Your payment history will appear here after your first booking.</div>
      </div>
      <?php else: ?>
      <table class="pay-table">
        <thead>
          <tr>
            <th>Transaction ID</th>
            <th>Type</th>
            <th>Amount</th>
            <th>Method</th>
            <th>Status</th>
            <th>Date</th>
            <th>Invoice</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($payments as $p):
            $ref = 'JF' . strtoupper(substr(md5($p['payment_id'].$uid),0,8));
          ?>
          <tr>
            <td style="font-family:monospace;font-size:12px;color:var(--blue)"><?= htmlspecialchars($p['transaction_id']??'—') ?></td>
            <td><?= ucfirst($p['booking_type']??'') ?></td>
            <td style="font-weight:700">₹<?= number_format($p['amount'],0) ?></td>
            <td><?= ucfirst(str_replace('_',' ',$p['payment_method']??'card')) ?></td>
            <td>
              <span class="pay-status-pill pay-<?= strtolower($p['payment_status']??'pending') ?>">
                <?= ucfirst($p['payment_status']??'pending') ?>
              </span>
            </td>
            <td><?= date('d M Y', strtotime($p['created_at'])) ?></td>
            <td>
              <a href="generate_invoice.php?type=<?= $p['booking_type'] ?>&ref=<?= $ref ?>"
                 target="_blank" class="bk-btn bk-btn-outline" style="padding:5px 10px;font-size:11px">
                <i class="fas fa-download"></i> PDF
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div><!-- /payments -->


    <!-- ══════ PROFILE ══════ -->
    <div class="dash-section <?= $tab==='profile'?'active':'' ?>" id="sec-profile">
      <div class="sec-hdr"><h2 class="sec-title"><i class="fas fa-user-edit"></i> Edit Profile</h2></div>

      <?php if(isset($_GET['saved'])): ?>
      <div class="saved-alert"><i class="fas fa-check-circle"></i> Profile updated successfully!</div>
      <?php endif; ?>

      <div class="bk-card" style="margin-bottom:20px">
        <div class="bk-header">
          <div class="bk-icon" style="background:#e3f2fd;color:var(--blue)"><i class="fas fa-user"></i></div>
          <div><div class="bk-title">Personal Information</div><div class="bk-subtitle">Update your name and location</div></div>
        </div>
        <form method="POST" style="padding:20px">
          <div class="profile-grid">
            <div class="pf-group">
              <label>Full Name</label>
              <input class="pf-control" type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']??'') ?>" required/>
            </div>
            <div class="pf-group">
              <label>Email Address</label>
              <input class="pf-control" type="email" value="<?= htmlspecialchars($user['email']??'') ?>" disabled/>
            </div>
            <div class="pf-group">
              <label>Country</label>
              <input class="pf-control" type="text" name="country" value="<?= htmlspecialchars($user['country']??'') ?>" placeholder="India"/>
            </div>
            <div class="pf-group">
              <label>Account Role</label>
              <input class="pf-control" type="text" value="<?= ucfirst($user['role']??'user') ?>" disabled/>
            </div>
          </div>
          <button type="submit" name="update_profile" class="btn-save"><i class="fas fa-save"></i> &nbsp;Save Changes</button>
        </form>
      </div>

      <!-- VIP Banner -->
      <?php if(!$user['is_vip']): ?>
      <div class="vip-banner">
        <div class="vip-crown">👑</div>
        <div style="flex:1">
          <div class="vb-title">Unlock VIP Access</div>
          <div class="vb-desc">
            Get exclusive access to luxury properties, priority support,<br/>
            special discounts and premium travel perks.
          </div>
          <a href="vip_application.php" class="vb-btn"><i class="fas fa-crown"></i> Apply for VIP</a>
        </div>
        <div class="vip-perks">
          <div class="vp-item"><i class="fas fa-check"></i> Exclusive hotel deals</div>
          <div class="vp-item"><i class="fas fa-check"></i> Priority check-in</div>
          <div class="vp-item"><i class="fas fa-check"></i> Dedicated support</div>
          <div class="vp-item"><i class="fas fa-check"></i> Lounge access</div>
        </div>
      </div>
      <?php else: ?>
      <div class="vip-banner">
        <div class="vip-crown">👑</div>
        <div>
          <div class="vb-title">You're a VIP Member!</div>
          <div class="vb-desc">You have full access to all exclusive JourneyFinder VIP benefits.</div>
        </div>
      </div>
      <?php endif; ?>
    </div><!-- /profile -->

  </div><!-- /dash-main -->
</div><!-- /dash-wrap -->

<script>
function confirmCancel(type, id) {
  if (confirm('Cancel this ' + type + ' booking? This action cannot be undone.')) {
    jfToast('Cancellation request sent. Refund will be processed in 5–7 business days.');
  }
}
</script>

<?php require_once 'footer.php'; ?>