<?php
require_once 'db.php';

// 1. Fix: Manual login check instead of undefined requireLogin()
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// 2. Fix: Helper function to replace the undefined clean() function
function cleanInput($data) {
    return htmlspecialchars(trim($data));
}

// ── Params from flight_results.php
$flight_id  = isset($_GET['flight_id'])  ? (int)$_GET['flight_id']             : 0;
$adults     = isset($_GET['adults'])     ? (int)$_GET['adults']                : 1;
$children   = isset($_GET['children'])   ? (int)$_GET['children']              : 0;
$cabin      = isset($_GET['cabin'])      ? cleanInput($_GET['cabin'])          : 'Economy/Premium Economy';
$trip_type  = isset($_GET['trip_type'])  ? cleanInput($_GET['trip_type'])      : 'one_way';
$dep_date   = isset($_GET['dep_date'])   ? cleanInput($_GET['dep_date'])       : date('Y-m-d');
$ret_date   = isset($_GET['ret_date'])   ? cleanInput($_GET['ret_date'])       : '';
$fare_type  = isset($_GET['fare_type'])  ? cleanInput($_GET['fare_type'])      : 'regular';

if (!$flight_id) { header("Location: index.php"); exit(); }

// 3. Fix: Fetch flight using PDO instead of mysqli $conn->query
$stmt = $pdo->prepare("SELECT * FROM flights WHERE flight_id = ?");
$stmt->execute([$flight_id]);
$f = $stmt->fetch();

if (!$f) { header("Location: index.php"); exit(); }

// ── Price calc
$class_mult = match(true) {
    str_contains($cabin,'Business') => 2.5,
    str_contains($cabin,'First')    => 4.0,
    str_contains($cabin,'Premium')  => 1.5,
    default                         => 1.0
};
$fare_discount = match($fare_type) {
    'student'       => 0.12,
    'armed_forces'  => 0.15,
    'senior_citizen'=> 0.10,
    default         => 0.0
};
$base_price     = $f['price'] * $class_mult;
$discount_amt   = $base_price * $fare_discount;
$adult_price    = ($base_price - $discount_amt);
$child_price    = $adult_price * 0.75;
$taxes_fees     = ($adult_price * $adults + $child_price * $children) * 0.18;
$total_price    = ($adult_price * $adults) + ($child_price * $children) + $taxes_fees;

$dep  = new DateTime($f['departure_time']);
$arr  = new DateTime($f['arrival_time']);
$total_pax = $adults + $children;

// ── POST: save booking to session then go to checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passengers = [];
    for ($i = 1; $i <= $total_pax; $i++) {
        $passengers[] = [
            'title'      => cleanInput($_POST["title_$i"]   ?? 'Mr'),
            'first_name' => cleanInput($_POST["fname_$i"]   ?? ''),
            'last_name'  => cleanInput($_POST["lname_$i"]   ?? ''),
            'dob'        => cleanInput($_POST["dob_$i"]     ?? ''),
            'passport'   => cleanInput($_POST["passport_$i"]?? ''),
            'nationality'=> cleanInput($_POST["nat_$i"]     ?? ''),
            'type'       => $i <= $adults ? 'adult' : 'child',
        ];
    }
    $contact_email = cleanInput($_POST['contact_email'] ?? '');
    $contact_phone = cleanInput($_POST['contact_phone'] ?? '');
    $add_insurance = isset($_POST['add_insurance']) ? 1 : 0;
    $add_meal      = isset($_POST['add_meal'])      ? 1 : 0;
    $seat_pref     = cleanInput($_POST['seat_pref'] ?? 'no_preference');

    $ins_price  = $add_insurance ? (499 * $total_pax) : 0;
    $meal_price = $add_meal      ? (350 * $total_pax) : 0;
    $grand_total = $total_price + $ins_price + $meal_price;

    $_SESSION['flight_booking'] = [
        'flight_id'     => $flight_id,
        'flight'        => $f,
        'trip_type'     => $trip_type,
        'cabin'         => $cabin,
        'adults'        => $adults,
        'children'      => $children,
        'dep_date'      => $dep_date,
        'ret_date'      => $ret_date,
        'fare_type'     => $fare_type,
        'passengers'    => $passengers,
        'contact_email' => $contact_email,
        'contact_phone' => $contact_phone,
        'add_insurance' => $add_insurance,
        'add_meal'      => $add_meal,
        'seat_pref'     => $seat_pref,
        'base_price'    => $total_price,
        'ins_price'     => $ins_price,
        'meal_price'    => $meal_price,
        'grand_total'   => $grand_total,
        'discount_amt'  => $discount_amt * $total_pax,
    ];
    header("Location: checkout.php?type=flight");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Passenger Details — <?= htmlspecialchars($f['origin']) ?> to <?= htmlspecialchars($f['destination']) ?> | JourneyFinder</title>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --blue:#008cff;--dark:#1c2b4b;--orange:#f26522;--yellow:#ffcc00;
  --red:#e74c3c;--green:#2ca84c;
  --bg:#f0f2f5;--white:#fff;
  --t1:#1a1a2e;--t2:#555;--t3:#999;--border:#e0e0e8;
  --sh:0 2px 12px rgba(0,0,0,.08);--sh2:0 6px 24px rgba(0,0,0,.12);
}
html{font-size:14px}
body{font-family:'Lato',sans-serif;background:var(--bg);color:var(--t1)}
a{text-decoration:none;color:inherit}
button{font-family:'Lato',sans-serif;cursor:pointer;border:none;outline:none}
input,select{font-family:'Lato',sans-serif}

/* NAV */
.top-bar{background:var(--dark);position:sticky;top:0;z-index:900;box-shadow:0 2px 12px rgba(0,0,0,.3)}
.top-bar-inner{max-width:1300px;margin:0 auto;display:flex;align-items:center;padding:0 20px;height:52px;gap:16px}
.logo-link{display:flex;align-items:center;gap:0;text-decoration:none}
.logo-make{font-size:20px;font-weight:400;color:#fff}
.logo-my{background:var(--red);color:#fff;font-size:16px;font-weight:900;padding:1px 5px;border-radius:3px;margin:0 2px}
.logo-trip{font-size:20px;font-weight:400;color:#fff}
.top-bar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
.user-chip{display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.85);font-size:12.5px;font-weight:700;cursor:pointer;padding:5px 12px;border-radius:20px;border:1px solid rgba(255,255,255,.25);transition:.15s}
.user-chip:hover{background:rgba(255,255,255,.1)}
.user-avatar{width:26px;height:26px;border-radius:50%;background:var(--blue);display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;font-weight:900}

/* PROGRESS BAR */
.progress-bar{background:#fff;border-bottom:1px solid var(--border);padding:14px 0}
.pb-inner{max-width:1300px;margin:0 auto;padding:0 20px;display:flex;align-items:center;justify-content:center;gap:0}
.pb-step{display:flex;align-items:center;gap:8px}
.pb-circle{width:32px;height:32px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:900;color:var(--t3);background:#fff;transition:.2s}
.pb-circle.done{background:var(--green);border-color:var(--green);color:#fff}
.pb-circle.active{background:var(--blue);border-color:var(--blue);color:#fff}
.pb-label{font-size:12px;font-weight:700;color:var(--t3)}
.pb-label.active{color:var(--blue)}
.pb-label.done{color:var(--green)}
.pb-line{width:80px;height:2px;background:var(--border);margin:0 8px}
.pb-line.done{background:var(--green)}

/* LAYOUT */
.page-wrap{max-width:1300px;margin:0 auto;padding:22px 20px 50px;display:flex;gap:22px;align-items:flex-start}
.main-col{flex:1;min-width:0;display:flex;flex-direction:column;gap:18px}
.side-col{width:320px;flex-shrink:0;display:flex;flex-direction:column;gap:14px;position:sticky;top:68px}

/* CARDS */
.card{background:#fff;border-radius:14px;box-shadow:var(--sh);overflow:hidden}
.card-hdr{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.card-hdr-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.card-hdr h3{font-size:15px;font-weight:900;color:var(--t1)}
.card-hdr p{font-size:11.5px;color:var(--t3);margin-top:1px}
.card-body{padding:20px}

/* FLIGHT SUMMARY CARD */
.fsumm{background:linear-gradient(135deg,#003580,#005ecb);border-radius:14px;padding:20px;color:#fff;box-shadow:var(--sh2)}
.fsumm-route{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.fsumm-city{font-size:28px;font-weight:900;line-height:1}
.fsumm-airport{font-size:11px;opacity:.7;margin-top:3px}
.fsumm-mid{text-align:center;flex:1;padding:0 12px}
.fsumm-dur{font-size:12px;opacity:.8;margin-bottom:6px}
.fsumm-line{height:2px;background:rgba(255,255,255,.3);position:relative;margin:0 8px}
.fsumm-line::after{content:'✈';position:absolute;right:-4px;top:-10px;font-size:16px;opacity:.9}
.fsumm-stops{font-size:11px;opacity:.7;margin-top:5px}
.fsumm-time{font-size:22px;font-weight:900}
.fsumm-date{font-size:11px;opacity:.7;margin-top:2px}
.fsumm-meta{display:flex;gap:8px;flex-wrap:wrap}
.fsumm-chip{background:rgba(255,255,255,.15);border-radius:12px;padding:5px 12px;font-size:11.5px;font-weight:700}

/* PASSENGER FORM */
.pax-section{margin-bottom:22px}
.pax-label{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:900;color:var(--t1);padding:10px 14px;background:#f5f7fa;border-radius:9px;margin-bottom:14px}
.pax-label i{color:var(--blue)}
.pax-badge{background:var(--blue);color:#fff;font-size:10px;font-weight:900;padding:2px 8px;border-radius:10px}
.pax-badge.child{background:var(--orange)}

.form-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.form-group{display:flex;flex-direction:column;gap:5px}
.form-group label{font-size:11px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px}
.form-control{
  border:1.5px solid var(--border);border-radius:9px;
  padding:10px 13px;font-size:13.5px;color:var(--t1);
  transition:border-color .15s;width:100%;
  font-family:'Lato',sans-serif;background:#fff;
}
.form-control:focus{border-color:var(--blue);outline:none;box-shadow:0 0 0 3px rgba(0,140,255,.08)}
.form-control.error{border-color:var(--red)}
.form-hint{font-size:10.5px;color:var(--t3);margin-top:2px}
.form-title-row{display:flex;gap:8px}
.title-btn{
  flex:1;padding:10px 8px;border:1.5px solid var(--border);
  border-radius:9px;font-size:13px;font-weight:700;color:var(--t2);
  cursor:pointer;transition:.15s;text-align:center;background:#fff;
}
.title-btn:hover{border-color:var(--blue)}
.title-btn.on{border-color:var(--blue);background:#f0f7ff;color:var(--blue)}

/* ADD-ONS */
.addon-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.addon-card{
  border:1.5px solid var(--border);border-radius:12px;
  padding:14px;cursor:pointer;transition:all .18s;
  display:flex;align-items:flex-start;gap:12px;
}
.addon-card:hover{border-color:var(--blue);background:#fafcff}
.addon-card.on{border-color:var(--blue);background:#f0f7ff}
.addon-card input[type=checkbox]{display:none}
.addon-ico{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.addon-title{font-size:13px;font-weight:900;color:var(--t1);margin-bottom:3px}
.addon-desc{font-size:11px;color:var(--t3);line-height:1.5}
.addon-price{font-size:13px;font-weight:900;color:var(--blue);margin-top:4px}
.check-ring{width:20px;height:20px;border-radius:50%;border:2px solid var(--border);margin-left:auto;flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:.15s}
.addon-card.on .check-ring{background:var(--blue);border-color:var(--blue)}
.addon-card.on .check-ring::after{content:'✓';font-size:11px;color:#fff;font-weight:900}

/* SEAT SELECTOR */
.seat-options{display:flex;gap:8px;flex-wrap:wrap}
.seat-opt{
  flex:1;min-width:80px;border:1.5px solid var(--border);border-radius:9px;
  padding:10px 8px;text-align:center;cursor:pointer;transition:.15s;
}
.seat-opt:hover{border-color:var(--blue)}
.seat-opt.on{border-color:var(--blue);background:#f0f7ff}
.seat-opt-icon{font-size:18px;margin-bottom:4px}
.seat-opt-label{font-size:11px;font-weight:700;color:var(--t2);display:block}
.seat-opt.on .seat-opt-label{color:var(--blue)}

/* PRICE SUMMARY */
.price-card{background:#fff;border-radius:14px;box-shadow:var(--sh);overflow:hidden}
.price-card-hdr{background:linear-gradient(135deg,#003580,#005ecb);padding:14px 18px}
.price-card-hdr h3{color:#fff;font-size:14px;font-weight:900}
.price-card-hdr p{color:rgba(255,255,255,.7);font-size:11.5px;margin-top:2px}
.price-rows{padding:16px 18px;display:flex;flex-direction:column;gap:10px}
.price-row{display:flex;align-items:center;justify-content:space-between}
.price-row-label{font-size:12.5px;color:var(--t2);display:flex;align-items:center;gap:6px}
.price-row-label i{color:var(--t3);font-size:11px}
.price-row-val{font-size:13px;font-weight:700;color:var(--t1)}
.price-row-val.discount{color:var(--green)}
.price-divider{border:none;border-top:1px dashed var(--border);margin:4px 0}
.price-total-row{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;background:#f0f7ff;border-top:2px solid var(--blue)}
.price-total-label{font-size:14px;font-weight:900;color:var(--t1)}
.price-total-val{font-size:22px;font-weight:900;color:var(--blue)}
.price-total-sub{font-size:11px;color:var(--t3);text-align:right;margin-top:1px}

/* POLICY */
.policy-box{background:#fffbf0;border:1px solid #ffe0a0;border-radius:10px;padding:12px 14px}
.policy-box ul{padding-left:18px;display:flex;flex-direction:column;gap:5px}
.policy-box li{font-size:11.5px;color:var(--t2);line-height:1.5}

/* SUBMIT */
.btn-continue{
  width:100%;background:linear-gradient(135deg,#f26522,#ff9500);
  color:#fff;border-radius:12px;padding:16px;
  font-size:16px;font-weight:900;letter-spacing:.5px;
  transition:all .22s;text-transform:uppercase;
  box-shadow:0 6px 20px rgba(242,101,34,.35);
  display:flex;align-items:center;justify-content:center;gap:10px;
}
.btn-continue:hover{transform:translateY(-2px);box-shadow:0 10px 30px rgba(242,101,34,.45)}
.btn-continue:active{transform:translateY(0)}
.btn-back-link{display:flex;align-items:center;justify-content:center;gap:6px;color:var(--blue);font-size:13px;font-weight:700;margin-top:10px;cursor:pointer}
.btn-back-link:hover{text-decoration:underline}

/* TRUST */
.trust-strip{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.trust-item{display:flex;flex-direction:column;align-items:center;gap:4px;padding:10px 8px;background:#f8f9fa;border-radius:9px;text-align:center}
.trust-item i{font-size:18px;color:var(--blue)}
.trust-item span{font-size:10.5px;font-weight:700;color:var(--t2)}

@media(max-width:900px){
  .page-wrap{flex-direction:column}
  .side-col{width:100%;position:static}
  .form-grid{grid-template-columns:1fr 1fr}
}
@media(max-width:600px){
  .form-grid{grid-template-columns:1fr}
  .addon-grid{grid-template-columns:1fr}
  .fsumm-city{font-size:22px}
  .fsumm-time{font-size:18px}
}
</style>
</head>
<body>

<div class="top-bar">
  <div class="top-bar-inner">
    <a href="index.php" class="logo-link">
      <span class="logo-make">make</span><span class="logo-my">my</span><span class="logo-trip">trip</span>
    </a>
    <div class="top-bar-right">
      <div class="user-chip">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name']??'U',0,1)) ?></div>
        <?= htmlspecialchars($_SESSION['full_name']??'My Account') ?>
      </div>
    </div>
  </div>
</div>

<div class="progress-bar">
  <div class="pb-inner">
    <div class="pb-step">
      <div class="pb-circle done"><i class="fas fa-check"></i></div>
      <span class="pb-label done">Search</span>
    </div>
    <div class="pb-line done"></div>
    <div class="pb-step">
      <div class="pb-circle active">2</div>
      <span class="pb-label active">Passenger Details</span>
    </div>
    <div class="pb-line"></div>
    <div class="pb-step">
      <div class="pb-circle">3</div>
      <span class="pb-label">Payment</span>
    </div>
    <div class="pb-line"></div>
    <div class="pb-step">
      <div class="pb-circle">4</div>
      <span class="pb-label">Confirmation</span>
    </div>
  </div>
</div>

<div class="page-wrap">
<form method="POST" id="bookingForm" onsubmit="return validateForm()">
  <div class="main-col">

    <div class="fsumm">
      <div class="fsumm-route">
        <div>
          <div class="fsumm-time"><?= $dep->format('H:i') ?></div>
          <div class="fsumm-city"><?= htmlspecialchars($f['origin']) ?></div>
          <div class="fsumm-airport"><?= $dep->format('D, d M Y') ?></div>
        </div>
        <div class="fsumm-mid">
          <div class="fsumm-dur"><?= htmlspecialchars($f['duration']) ?></div>
          <div class="fsumm-line"></div>
          <div class="fsumm-stops">Non-stop</div>
        </div>
        <div style="text-align:right">
          <div class="fsumm-time"><?= $arr->format('H:i') ?></div>
          <div class="fsumm-city"><?= htmlspecialchars($f['destination']) ?></div>
          <div class="fsumm-airport"><?= $arr->format('D, d M Y') ?></div>
        </div>
      </div>
      <div class="fsumm-meta">
        <div class="fsumm-chip"><i class="fas fa-plane"></i> <?= htmlspecialchars($f['airline']) ?> · <?= htmlspecialchars($f['flight_code'] ?? 'FL-123') ?></div>
        <div class="fsumm-chip"><i class="fas fa-users"></i> <?= $total_pax ?> Traveller<?= $total_pax>1?'s':'' ?></div>
        <div class="fsumm-chip"><i class="fas fa-tag"></i> <?= htmlspecialchars($cabin) ?></div>
        <?php if ($fare_type !== 'regular'): ?>
        <div class="fsumm-chip" style="background:rgba(255,204,0,.25)"><i class="fas fa-star"></i> <?= ucfirst(str_replace('_',' ',$fare_type)) ?> fare</div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-hdr">
        <div class="card-hdr-icon" style="background:#e3f2fd;color:#1565c0"><i class="fas fa-envelope"></i></div>
        <div><h3>Contact Information</h3><p>Booking confirmation will be sent here</p></div>
      </div>
      <div class="card-body">
        <div class="form-grid-2">
          <div class="form-group">
            <label>Email Address *</label>
            <input class="form-control" type="email" name="contact_email"
                   value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>" required placeholder="your@email.com"/>
          </div>
          <div class="form-group">
            <label>Phone Number *</label>
            <input class="form-control" type="tel" name="contact_phone" required placeholder="+91 98765 43210"/>
          </div>
        </div>
      </div>
    </div>

    <?php for ($i = 1; $i <= $total_pax; $i++):
      $is_child = $i > $adults;
      $pax_type = $is_child ? 'child' : 'adult';
      $pax_num  = $is_child ? ($i - $adults) : $i;
    ?>
    <div class="card">
      <div class="card-hdr">
        <div class="card-hdr-icon" style="background:<?= $is_child?'#fff3e0':'#e8f5e9' ?>;color:<?= $is_child?'#e65100':'#2e7d32' ?>">
          <i class="fas fa-<?= $is_child?'child':'user' ?>"></i>
        </div>
        <div>
          <h3>
            <?= $is_child ? "Child $pax_num" : ($adults > 1 ? "Adult $i" : "Adult Passenger") ?>
            <span class="pax-badge <?= $is_child?'child':'' ?>"><?= strtoupper($pax_type) ?></span>
          </h3>
          <p><?= $is_child ? 'Age 2–12 years' : '12+ years' ?></p>
        </div>
      </div>
      <div class="card-body">
        <div class="form-group" style="margin-bottom:14px">
          <label>Title *</label>
          <div class="form-title-row">
            <?php foreach (['Mr','Mrs','Ms','Dr'] as $t): ?>
            <button type="button" class="title-btn <?= $t==='Mr'?'on':'' ?>"
                    onclick="selectTitle(this,'title_<?=$i?>')"
                    data-val="<?=$t?>"><?=$t?></button>
            <?php endforeach; ?>
          </div>
          <input type="hidden" name="title_<?=$i?>" id="title_<?=$i?>" value="Mr"/>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label>First Name *</label>
            <input class="form-control" type="text" name="fname_<?=$i?>" required placeholder="As on passport"/>
          </div>
          <div class="form-group">
            <label>Last Name *</label>
            <input class="form-control" type="text" name="lname_<?=$i?>" required placeholder="As on passport"/>
          </div>
          <div class="form-group">
            <label>Date of Birth<?= $is_child?' *':'' ?></label>
            <input class="form-control" type="date" name="dob_<?=$i?>" <?=$is_child?'required':''?>
                   max="<?= date('Y-m-d') ?>"/>
          </div>
          <div class="form-group">
            <label>Nationality</label>
            <select class="form-control" name="nat_<?=$i?>">
              <option value="Indian" selected>Indian</option>
              <option value="American">American</option>
              <option value="British">British</option>
              <option value="Australian">Australian</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div class="form-group">
            <label>Passport / ID Number</label>
            <input class="form-control" type="text" name="passport_<?=$i?>" placeholder="Optional for domestic"/>
          </div>
        </div>
      </div>
    </div>
    <?php endfor; ?>

    <div class="card">
      <div class="card-hdr">
        <div class="card-hdr-icon" style="background:#f3e5f5;color:#7c3aed"><i class="fas fa-couch"></i></div>
        <div><h3>Seat Preference</h3><p>We'll try our best to assign your preferred seat</p></div>
      </div>
      <div class="card-body">
        <div class="seat-options" id="seatOptions">
          <?php foreach ([
            ['no_preference','Any Seat','🎲','No Preference'],
            ['window','Window','🪟','Window Seat'],
            ['aisle','Aisle','🚶','Aisle Seat'],
            ['middle','Middle','🧍','Middle Seat'],
            ['front','Front','⬆️','Front of Plane'],
            ['exit_row','Exit Row','🚪','Exit Row (+legroom)'],
          ] as [$val,$label,$icon,$full]): ?>
          <div class="seat-opt <?= $val==='no_preference'?'on':'' ?>"
               onclick="selectSeat(this,'<?=$val?>')" data-val="<?=$val?>">
            <div class="seat-opt-icon"><?=$icon?></div>
            <span class="seat-opt-label"><?=$label?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="seat_pref" id="seat_pref_input" value="no_preference"/>
      </div>
    </div>

    <div class="card">
      <div class="card-hdr">
        <div class="card-hdr-icon" style="background:#fff8e1;color:#f57f17"><i class="fas fa-plus-circle"></i></div>
        <div><h3>Add-ons & Extras</h3><p>Enhance your travel experience</p></div>
      </div>
      <div class="card-body">
        <div class="addon-grid">
          <div class="addon-card" onclick="toggleAddon(this,'add_insurance')">
            <div class="addon-ico" style="background:#fce4ec">🛡️</div>
            <div style="flex:1">
              <div class="addon-title">Travel Insurance</div>
              <div class="addon-desc">Covers cancellation, medical emergencies, lost baggage & delays</div>
              <div class="addon-price">₹499 / person</div>
            </div>
            <div class="check-ring"></div>
            <input type="checkbox" name="add_insurance" id="add_insurance"/>
          </div>
          <div class="addon-card" onclick="toggleAddon(this,'add_meal')">
            <div class="addon-ico" style="background:#e8f5e9">🍱</div>
            <div style="flex:1">
              <div class="addon-title">Pre-selected Meal</div>
              <div class="addon-desc">Choose your meal type — Veg, Non-veg, Jain, or Kids meal</div>
              <div class="addon-price">₹350 / person</div>
            </div>
            <div class="check-ring"></div>
            <input type="checkbox" name="add_meal" id="add_meal"/>
          </div>
          <div class="addon-card" onclick="toggleAddon(this,'add_priority')">
            <div class="addon-ico" style="background:#e3f2fd">⚡</div>
            <div style="flex:1">
              <div class="addon-title">Priority Boarding</div>
              <div class="addon-desc">Board first, get overhead bin space, no rushing to gate</div>
              <div class="addon-price">₹299 / person</div>
            </div>
            <div class="check-ring"></div>
            <input type="checkbox" name="add_priority" id="add_priority"/>
          </div>
          <div class="addon-card" onclick="toggleAddon(this,'add_lounge')">
            <div class="addon-ico" style="background:#f3e5f5">🛋️</div>
            <div style="flex:1">
              <div class="addon-title">Airport Lounge Access</div>
              <div class="addon-desc">Relax before your flight with complimentary food & drinks</div>
              <div class="addon-price">₹999 / person</div>
            </div>
            <div class="check-ring"></div>
            <input type="checkbox" name="add_lounge" id="add_lounge"/>
          </div>
        </div>
      </div>
    </div>

  </div><div class="side-col">

    <div class="price-card">
      <div class="price-card-hdr">
        <h3><i class="fas fa-receipt"></i> Fare Summary</h3>
        <p><?= $adults ?> Adult<?=$adults>1?'s':''?><?= $children ? " + $children Child" : '' ?> · <?= htmlspecialchars($cabin) ?></p>
      </div>
      <div class="price-rows">
        <?php if ($adults > 0): ?>
        <div class="price-row">
          <span class="price-row-label"><i class="fas fa-user"></i> Adult × <?= $adults ?></span>
          <span class="price-row-val">₹<?= number_format($adult_price * $adults, 0) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($children > 0): ?>
        <div class="price-row">
          <span class="price-row-label"><i class="fas fa-child"></i> Child × <?= $children ?> (25% off)</span>
          <span class="price-row-val">₹<?= number_format($child_price * $children, 0) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($discount_amt > 0): ?>
        <div class="price-row">
          <span class="price-row-label"><i class="fas fa-tag"></i> <?= ucfirst(str_replace('_',' ',$fare_type)) ?> discount</span>
          <span class="price-row-val discount">−₹<?= number_format($discount_amt * $total_pax, 0) ?></span>
        </div>
        <?php endif; ?>
        <div class="price-row">
          <span class="price-row-label"><i class="fas fa-file-invoice"></i> Taxes & Fees (18%)</span>
          <span class="price-row-val">₹<?= number_format($taxes_fees, 0) ?></span>
        </div>
        <hr class="price-divider"/>
        <div class="price-row" id="addon-ins-row" style="display:none;color:var(--blue)">
          <span class="price-row-label"><i class="fas fa-shield-alt"></i> Travel Insurance</span>
          <span class="price-row-val" id="addon-ins-val">₹<?= number_format(499*$total_pax,0) ?></span>
        </div>
        <div class="price-row" id="addon-meal-row" style="display:none;color:var(--blue)">
          <span class="price-row-label"><i class="fas fa-utensils"></i> Meal Add-on</span>
          <span class="price-row-val" id="addon-meal-val">₹<?= number_format(350*$total_pax,0) ?></span>
        </div>
      </div>
      <div class="price-total-row">
        <div>
          <div class="price-total-label">Total Amount</div>
          <div class="price-total-sub">incl. all taxes</div>
        </div>
        <div style="text-align:right">
          <div class="price-total-val" id="grandTotal">₹<?= number_format($total_price, 0) ?></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-hdr" style="padding:12px 16px">
        <div class="card-hdr-icon" style="background:#e8f5e9;color:#2e7d32;width:30px;height:30px;font-size:14px"><i class="fas fa-info-circle"></i></div>
        <div><h3 style="font-size:13px">Cancellation Policy</h3></div>
      </div>
      <div class="card-body" style="padding:14px 16px">
        <div class="policy-box">
          <ul>
            <li>Free cancellation up to 24 hours before departure</li>
            <li>₹500 fee for cancellation within 24 hours</li>
            <li>No refund for no-shows</li>
            <li>Date change: ₹300 fee + fare difference</li>
          </ul>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body" style="padding:14px">
        <div class="trust-strip">
          <div class="trust-item"><i class="fas fa-lock"></i><span>Secure Payment</span></div>
          <div class="trust-item"><i class="fas fa-headset"></i><span>24/7 Support</span></div>
          <div class="trust-item"><i class="fas fa-shield-alt"></i><span>100% Safe</span></div>
        </div>
      </div>
    </div>

    <button type="submit" class="btn-continue">
      <i class="fas fa-lock"></i> Proceed to Payment
    </button>
    <a href="javascript:history.back()" class="btn-back-link">
      <i class="fas fa-arrow-left"></i> Back to Flight Results
    </a>
  </div></form>
</div><script>
const baseTotal = <?= $total_price ?>;
const totalPax  = <?= $total_pax ?>;
let addons = { insurance: false, meal: false };

function selectTitle(btn, fieldId) {
  btn.closest('.form-title-row').querySelectorAll('.title-btn').forEach(b => b.classList.remove('on'));
  btn.classList.add('on');
  document.getElementById(fieldId).value = btn.dataset.val;
}

function selectSeat(el, val) {
  document.querySelectorAll('.seat-opt').forEach(s => s.classList.remove('on'));
  el.classList.add('on');
  document.getElementById('seat_pref_input').value = val;
}

function toggleAddon(card, name) {
  card.classList.toggle('on');
  const cb = document.getElementById(name);
  cb.checked = card.classList.contains('on');
  if (name === 'add_insurance') {
    addons.insurance = cb.checked;
    document.getElementById('addon-ins-row').style.display = cb.checked ? 'flex' : 'none';
  }
  if (name === 'add_meal') {
    addons.meal = cb.checked;
    document.getElementById('addon-meal-row').style.display = cb.checked ? 'flex' : 'none';
  }
  updateTotal();
}

function updateTotal() {
  let extra = 0;
  if (addons.insurance) extra += 499 * totalPax;
  if (addons.meal)      extra += 350 * totalPax;
  const total = baseTotal + extra;
  document.getElementById('grandTotal').textContent = '₹' + total.toLocaleString('en-IN');
}

function validateForm() {
  let valid = true;
  document.querySelectorAll('.form-control[required]').forEach(inp => {
    inp.classList.remove('error');
    if (!inp.value.trim()) {
      inp.classList.add('error');
      valid = false;
    }
  });
  if (!valid) {
    alert('Please fill in all required fields marked with *');
    document.querySelector('.form-control.error')?.scrollIntoView({behavior:'smooth', block:'center'});
  }
  return valid;
}
</script>
</body>
</html>