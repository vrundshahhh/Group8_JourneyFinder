<?php
require_once 'db.php';
requireLogin();

$type = isset($_GET['type']) ? clean($conn, $_GET['type']) : 'flight';

// ── Pull booking data from session
$booking = null;
$grand_total = 0;
$booking_title = '';

switch ($type) {
    case 'flight':
        $booking = $_SESSION['flight_booking'] ?? null;
        if (!$booking) { header("Location: flights.php"); exit(); }
        $grand_total   = $booking['grand_total'];
        $booking_title = "Flight: {$booking['flight']['origin']} → {$booking['flight']['destination']}";
        break;
    case 'hotel':
        $booking = $_SESSION['hotel_booking'] ?? null;
        if (!$booking) { header("Location: stay_results.php"); exit(); }
        $grand_total   = $booking['grand_total'];
        $booking_title = "Hotel: " . ($booking['hotel']['name'] ?? '');
        break;
    case 'car':
        $booking = $_SESSION['car_booking'] ?? null;
        if (!$booking) { header("Location: cars.php"); exit(); }
        $grand_total   = $booking['grand_total'];
        $booking_title = "Car: " . ($booking['car']['model'] ?? '');
        break;
    case 'attraction':
        $booking = $_SESSION['attraction_booking'] ?? null;
        if (!$booking) { header("Location: attraction.php"); exit(); }
        $grand_total   = $booking['grand_total'];
        $booking_title = "Attraction: " . ($booking['attraction']['name'] ?? '');
        break;
}

// ── POST: Process payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = clean($conn, $_POST['payment_method'] ?? 'card');
    $card_last4     = substr(clean($conn, $_POST['card_number'] ?? ''), -4);

    // Simulate payment (always succeeds for demo)
    $txn_id         = 'JF' . strtoupper(substr(md5(uniqid(rand(),true)), 0, 12));
    $payment_status = 'successful';

    // Insert into DB based on type
    $booking_ref_id = 0;

    if ($type === 'flight' && $booking) {
        $uid       = (int)$_SESSION['user_id'];
        $fid       = (int)$booking['flight_id'];
        $ttype     = clean($conn, $booking['trip_type']);
        $class_esc = clean($conn, $booking['cabin']);
        // Normalize class enum
        $class_map = ['Economy/Premium Economy'=>'Economy','Premium Economy'=>'Premium Economy','Business Class'=>'Business','First Class'=>'First Class'];
        $class_db  = $class_map[$class_esc] ?? 'Economy';
        $adults_n  = (int)$booking['adults'];
        $children_n= (int)$booking['children'];
        $price     = (float)$booking['grand_total'];
        $stmt = $conn->prepare("INSERT INTO flight_bookings (user_id,trip_type,flight_ids,class,adults,children,total_price,status) VALUES (?,?,?,?,?,?,?,'Confirmed')");
        $stmt->bind_param("isssiid", $uid, $ttype, $fid, $class_db, $adults_n, $children_n, $price);
        $stmt->execute();
        $booking_ref_id = $stmt->insert_id;
    }
    elseif ($type === 'hotel' && $booking) {
        $uid      = (int)$_SESSION['user_id'];
        $hid      = (int)$booking['hotel_id'];
        $rtype    = clean($conn, $booking['room_type'] ?? '');
        $ci       = clean($conn, $booking['check_in']);
        $co       = clean($conn, $booking['check_out']);
        $guests   = (int)($booking['guests'] ?? 1);
        $price    = (float)$booking['grand_total'];
        $ref      = generateRef('HB');
        $stmt = $conn->prepare("INSERT INTO bookings (original_booking_ref,user_id,hotel_id,room_type,check_in,check_out,guests_count,total_price,status,source) VALUES (?,?,?,?,?,?,?,?,'Confirmed','direct')");
        $stmt->bind_param("siisssid", $ref, $uid, $hid, $rtype, $ci, $co, $guests, $price);
        $stmt->execute();
        $booking_ref_id = $stmt->insert_id;
    }
    elseif ($type === 'car' && $booking) {
        $uid      = (int)$_SESSION['user_id'];
        $cid      = (int)$booking['car_id'];
        $pu       = clean($conn, $booking['pickup_location'] ?? '');
        $do       = clean($conn, $booking['dropoff_location'] ?? '');
        $pudt     = clean($conn, $booking['pickup_datetime'] ?? '');
        $retdt    = clean($conn, $booking['return_datetime'] ?? '');
        $price    = (float)$booking['grand_total'];
        $stmt = $conn->prepare("INSERT INTO transport_bookings (user_id,car_id,type,pickup_location,dropoff_location,pickup_datetime,return_datetime,total_price,status) VALUES (?,?,'rental',?,?,?,?,?,'Confirmed')");
        $stmt->bind_param("iissssd", $uid, $cid, $pu, $do, $pudt, $retdt, $price);
        $stmt->execute();
        $booking_ref_id = $stmt->insert_id;
    }

    // Record payment
    if ($booking_ref_id > 0) {
        $uid   = (int)$_SESSION['user_id'];
        $btype = clean($conn, $type);
        $amt   = (float)$grand_total;
        $stmt2 = $conn->prepare("INSERT INTO payments (user_id,booking_reference_id,booking_type,amount,transaction_id,payment_status) VALUES (?,?,?,?,?,'successful')");
        $stmt2->bind_param("iiids", $uid, $booking_ref_id, $btype, $amt, $txn_id);
        $stmt2->execute();
    }

    // Store confirmation in session, clear booking data
    $_SESSION['payment_success'] = [
        'type'          => $type,
        'txn_id'        => $txn_id,
        'amount'        => $grand_total,
        'booking_ref_id'=> $booking_ref_id,
        'booking_title' => $booking_title,
        'booking'       => $booking,
        'payment_method'=> $payment_method,
        'paid_at'       => date('Y-m-d H:i:s'),
    ];
    unset($_SESSION["{$type}_booking"]);

    header("Location: payment_status.php?status=success");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Checkout — JourneyFinder</title>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --blue:#008cff;--dark:#1c2b4b;--orange:#f26522;
  --red:#e74c3c;--green:#2ca84c;--purple:#7c3aed;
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
.logo-link{display:flex;align-items:center;text-decoration:none}
.logo-make{font-size:20px;font-weight:400;color:#fff}
.logo-my{background:var(--red);color:#fff;font-size:16px;font-weight:900;padding:1px 5px;border-radius:3px;margin:0 2px}
.logo-trip{font-size:20px;font-weight:400;color:#fff}
.top-bar-right{margin-left:auto;display:flex;align-items:center;gap:10px}
.user-chip{display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.85);font-size:12.5px;font-weight:700;padding:5px 12px;border-radius:20px;border:1px solid rgba(255,255,255,.25)}
.user-avatar{width:26px;height:26px;border-radius:50%;background:var(--blue);display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;font-weight:900}
.secure-badge{display:flex;align-items:center;gap:6px;color:var(--green);font-size:12px;font-weight:700;background:rgba(44,168,76,.12);padding:5px 12px;border-radius:16px;border:1px solid rgba(44,168,76,.3)}

/* PROGRESS */
.progress-bar{background:#fff;border-bottom:1px solid var(--border);padding:14px 0}
.pb-inner{max-width:1300px;margin:0 auto;padding:0 20px;display:flex;align-items:center;justify-content:center;gap:0}
.pb-step{display:flex;align-items:center;gap:8px}
.pb-circle{width:32px;height:32px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:900;color:var(--t3);background:#fff}
.pb-circle.done{background:var(--green);border-color:var(--green);color:#fff}
.pb-circle.active{background:var(--blue);border-color:var(--blue);color:#fff}
.pb-label{font-size:12px;font-weight:700;color:var(--t3)}
.pb-label.active{color:var(--blue)}.pb-label.done{color:var(--green)}
.pb-line{width:80px;height:2px;background:var(--border);margin:0 8px}
.pb-line.done{background:var(--green)}

/* LAYOUT */
.page-wrap{max-width:1100px;margin:0 auto;padding:22px 20px 50px;display:flex;gap:22px;align-items:flex-start}
.main-col{flex:1;min-width:0;display:flex;flex-direction:column;gap:16px}
.side-col{width:320px;flex-shrink:0;display:flex;flex-direction:column;gap:14px;position:sticky;top:68px}

/* CARD */
.card{background:#fff;border-radius:14px;box-shadow:var(--sh);overflow:hidden}
.card-hdr{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.card-hdr-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.card-hdr h3{font-size:15px;font-weight:900;color:var(--t1)}
.card-hdr p{font-size:11.5px;color:var(--t3);margin-top:1px}
.card-body{padding:20px}

/* PAYMENT METHOD TABS */
.pay-methods{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:20px}
.pay-method{
  border:1.5px solid var(--border);border-radius:12px;
  padding:14px 16px;cursor:pointer;transition:all .18s;
  display:flex;align-items:center;gap:12px;
}
.pay-method:hover{border-color:var(--blue);background:#fafcff}
.pay-method.on{border-color:var(--blue);background:#f0f7ff}
.pm-radio{width:18px;height:18px;border-radius:50%;border:2px solid #ccc;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:.15s}
.pay-method.on .pm-radio{border-color:var(--blue);background:var(--blue)}
.pay-method.on .pm-radio::after{content:'';width:6px;height:6px;border-radius:50%;background:#fff;display:block}
.pm-icon{font-size:22px;width:32px;text-align:center}
.pm-label{font-size:13.5px;font-weight:700;color:var(--t1)}
.pm-sub{font-size:11px;color:var(--t3)}

/* PAYMENT FORMS */
.pay-form-section{display:none}
.pay-form-section.show{display:block}

.form-group{display:flex;flex-direction:column;gap:5px;margin-bottom:14px}
.form-group label{font-size:11px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px}
.form-control{
  border:1.5px solid var(--border);border-radius:9px;
  padding:11px 14px;font-size:14px;color:var(--t1);
  transition:border-color .15s;width:100%;
  font-family:'Lato',sans-serif;background:#fff;
}
.form-control:focus{border-color:var(--blue);outline:none;box-shadow:0 0 0 3px rgba(0,140,255,.08)}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.card-number-wrap{position:relative}
.card-number-wrap .card-type-icon{position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:22px}

/* CARD PREVIEW */
.card-preview{
  background:linear-gradient(135deg,#1a237e,#3949ab);
  border-radius:16px;padding:20px 24px;color:#fff;
  position:relative;overflow:hidden;margin-bottom:20px;
  box-shadow:0 8px 24px rgba(26,35,126,.35);
}
.card-preview::before{content:'';position:absolute;top:-30px;right:-30px;width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.06)}
.card-preview::after{content:'';position:absolute;bottom:-40px;left:-20px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.04)}
.cp-chip{width:40px;height:30px;background:linear-gradient(135deg,#ffd700,#b8860b);border-radius:5px;margin-bottom:16px;position:relative;z-index:1}
.cp-number{font-size:18px;font-weight:700;letter-spacing:3px;margin-bottom:14px;position:relative;z-index:1}
.cp-bottom{display:flex;align-items:flex-end;justify-content:space-between;position:relative;z-index:1}
.cp-label{font-size:9px;opacity:.6;text-transform:uppercase;letter-spacing:.5px;margin-bottom:2px}
.cp-value{font-size:13px;font-weight:700}
.cp-brand{font-size:28px;opacity:.8}

/* UPI / Netbanking sections */
.upi-logos{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.upi-logo{
  width:70px;height:50px;border:1.5px solid var(--border);border-radius:10px;
  display:flex;align-items:center;justify-content:center;cursor:pointer;
  font-size:11px;font-weight:900;color:var(--t2);transition:.15s;
}
.upi-logo:hover{border-color:var(--blue);background:#f8fbff}
.upi-logo.on{border-color:var(--blue);background:#f0f7ff;color:var(--blue)}

.banks-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:14px}
.bank-opt{
  border:1.5px solid var(--border);border-radius:9px;
  padding:10px 8px;text-align:center;cursor:pointer;transition:.15s;
}
.bank-opt:hover{border-color:var(--blue)}.bank-opt.on{border-color:var(--blue);background:#f0f7ff}
.bank-opt-name{font-size:11.5px;font-weight:700;color:var(--t2)}

/* ORDER SUMMARY SIDE */
.order-summary{background:#fff;border-radius:14px;box-shadow:var(--sh);overflow:hidden}
.os-hdr{background:linear-gradient(135deg,#003580,#005ecb);padding:16px 18px}
.os-hdr h3{color:#fff;font-size:14px;font-weight:900}
.os-body{padding:16px 18px}
.os-row{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:10px;gap:8px}
.os-label{font-size:12.5px;color:var(--t2);flex:1}
.os-val{font-size:12.5px;font-weight:700;color:var(--t1);text-align:right}
.os-divider{border:none;border-top:1px dashed var(--border);margin:10px 0}
.os-total{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;background:#f0f7ff;border-top:2px solid var(--blue)}
.os-total-lbl{font-size:14px;font-weight:900;color:var(--t1)}
.os-total-val{font-size:22px;font-weight:900;color:var(--blue)}

/* CTA */
.btn-pay{
  width:100%;background:linear-gradient(135deg,var(--green),#1e8e3e);
  color:#fff;border-radius:12px;padding:17px;
  font-size:16px;font-weight:900;letter-spacing:.5px;
  text-transform:uppercase;transition:all .22s;
  box-shadow:0 6px 20px rgba(44,168,76,.35);
  display:flex;align-items:center;justify-content:center;gap:10px;
}
.btn-pay:hover{transform:translateY(-2px);box-shadow:0 10px 30px rgba(44,168,76,.45)}
.btn-pay i{font-size:18px}
.pay-note{display:flex;align-items:center;gap:6px;justify-content:center;font-size:11.5px;color:var(--t3);margin-top:8px}
.pay-note i{color:var(--green)}

/* SECURITY BADGES */
.security-row{display:flex;align-items:center;justify-content:center;gap:16px;padding:12px;background:#f8f9fa;border-radius:10px;flex-wrap:wrap}
.sec-item{display:flex;align-items:center;gap:5px;font-size:11px;font-weight:700;color:var(--t3)}
.sec-item i{color:var(--green)}

@media(max-width:800px){
  .page-wrap{flex-direction:column}
  .side-col{width:100%;position:static}
  .pay-methods{grid-template-columns:1fr 1fr}
}
@media(max-width:480px){
  .pay-methods{grid-template-columns:1fr}
  .form-row{grid-template-columns:1fr}
}
</style>
</head>
<body>

<!-- NAV -->
<div class="top-bar">
  <div class="top-bar-inner">
    <a href="index.php" class="logo-link">
      <span class="logo-make">Journey</span><span class="logo-my">F</span><span class="logo-trip">inder</span>
    </a>
    <div class="top-bar-right">
      <div class="secure-badge"><i class="fas fa-lock"></i> Secure Checkout</div>
      <div class="user-chip">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name']??'U',0,1)) ?></div>
        <?= htmlspecialchars($_SESSION['full_name']??'') ?>
      </div>
    </div>
  </div>
</div>

<!-- PROGRESS -->
<div class="progress-bar">
  <div class="pb-inner">
    <div class="pb-step"><div class="pb-circle done"><i class="fas fa-check"></i></div><span class="pb-label done">Search</span></div>
    <div class="pb-line done"></div>
    <div class="pb-step"><div class="pb-circle done"><i class="fas fa-check"></i></div><span class="pb-label done">Details</span></div>
    <div class="pb-line done"></div>
    <div class="pb-step"><div class="pb-circle active">3</div><span class="pb-label active">Payment</span></div>
    <div class="pb-line"></div>
    <div class="pb-step"><div class="pb-circle">4</div><span class="pb-label">Confirmation</span></div>
  </div>
</div>

<div class="page-wrap">
<form method="POST" id="payForm" onsubmit="return submitPay()">
  <input type="hidden" name="payment_method" id="pm_input" value="card"/>

  <!-- MAIN -->
  <div class="main-col">

    <!-- Payment Methods -->
    <div class="card">
      <div class="card-hdr">
        <div class="card-hdr-icon" style="background:#e3f2fd;color:#1565c0"><i class="fas fa-credit-card"></i></div>
        <div><h3>Choose Payment Method</h3><p>All transactions are 256-bit SSL encrypted</p></div>
      </div>
      <div class="card-body">
        <div class="pay-methods">
          <div class="pay-method on" onclick="selectPM(this,'card')">
            <div class="pm-radio"></div>
            <div class="pm-icon">💳</div>
            <div><div class="pm-label">Credit / Debit Card</div><div class="pm-sub">Visa, Mastercard, RuPay</div></div>
          </div>
          <div class="pay-method" onclick="selectPM(this,'upi')">
            <div class="pm-radio"></div>
            <div class="pm-icon">📱</div>
            <div><div class="pm-label">UPI</div><div class="pm-sub">GPay, PhonePe, Paytm</div></div>
          </div>
          <div class="pay-method" onclick="selectPM(this,'netbanking')">
            <div class="pm-radio"></div>
            <div class="pm-icon">🏦</div>
            <div><div class="pm-label">Net Banking</div><div class="pm-sub">All major banks</div></div>
          </div>
          <div class="pay-method" onclick="selectPM(this,'wallet')">
            <div class="pm-radio"></div>
            <div class="pm-icon">👜</div>
            <div><div class="pm-label">Wallets</div><div class="pm-sub">Paytm, Amazon Pay</div></div>
          </div>
        </div>

        <!-- CARD FORM -->
        <div class="pay-form-section show" id="form-card">
          <div class="card-preview">
            <div class="cp-chip"></div>
            <div class="cp-number" id="cp-num">•••• •••• •••• ••••</div>
            <div class="cp-bottom">
              <div>
                <div class="cp-label">Card Holder</div>
                <div class="cp-value" id="cp-name">YOUR NAME</div>
              </div>
              <div>
                <div class="cp-label">Expires</div>
                <div class="cp-value" id="cp-exp">MM/YY</div>
              </div>
              <div class="cp-brand" id="cp-brand">💳</div>
            </div>
          </div>
          <div class="form-group">
            <label>Card Number *</label>
            <div class="card-number-wrap">
              <input class="form-control" type="text" name="card_number" id="card_number" placeholder="1234 5678 9012 3456" maxlength="19" oninput="formatCard(this)" required/>
              <span class="card-type-icon" id="cardBrandIcon">💳</span>
            </div>
          </div>
          <div class="form-group">
            <label>Card Holder Name *</label>
            <input class="form-control" type="text" name="card_name" id="card_name" placeholder="As printed on card" oninput="document.getElementById('cp-name').textContent=this.value.toUpperCase()||'YOUR NAME'" required/>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Expiry Date *</label>
              <input class="form-control" type="text" name="card_expiry" placeholder="MM/YY" maxlength="5" oninput="formatExpiry(this)" required/>
            </div>
            <div class="form-group">
              <label>CVV *</label>
              <input class="form-control" type="password" name="card_cvv" placeholder="•••" maxlength="4" required/>
            </div>
          </div>
          <div style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:#f0fff4;border:1px solid #b2dfdb;border-radius:9px;font-size:12px;color:#2e7d32">
            <i class="fas fa-shield-alt"></i>
            Your card info is encrypted and never stored on our servers
          </div>
        </div>

        <!-- UPI FORM -->
        <div class="pay-form-section" id="form-upi">
          <div class="upi-logos">
            <div class="upi-logo on" onclick="selectUPI(this)">GPay</div>
            <div class="upi-logo" onclick="selectUPI(this)">PhonePe</div>
            <div class="upi-logo" onclick="selectUPI(this)">Paytm</div>
            <div class="upi-logo" onclick="selectUPI(this)">BHIM</div>
            <div class="upi-logo" onclick="selectUPI(this)">Other</div>
          </div>
          <div class="form-group">
            <label>UPI ID *</label>
            <input class="form-control" type="text" name="upi_id" placeholder="yourname@upi" id="upi_id"/>
          </div>
          <div style="font-size:12px;color:var(--t3);margin-top:-8px">
            <i class="fas fa-info-circle" style="color:var(--blue)"></i> A payment request will be sent to your UPI app
          </div>
        </div>

        <!-- NETBANKING FORM -->
        <div class="pay-form-section" id="form-netbanking">
          <div style="font-size:12.5px;font-weight:700;color:var(--t2);margin-bottom:10px">Select your bank</div>
          <div class="banks-grid">
            <?php foreach (['SBI','HDFC','ICICI','Axis Bank','Kotak','Punjab NB','Bank of Baroda','Canara','Yes Bank'] as $b): ?>
            <div class="bank-opt" onclick="selectBank(this)"><?= $b ?><input type="radio" name="bank" value="<?=$b?>" style="display:none"/></div>
            <?php endforeach; ?>
          </div>
          <div style="font-size:12px;color:var(--t3)">
            <i class="fas fa-info-circle" style="color:var(--blue)"></i> You will be redirected to your bank's secure portal
          </div>
        </div>

        <!-- WALLET FORM -->
        <div class="pay-form-section" id="form-wallet">
          <div class="banks-grid">
            <?php foreach (['Paytm Wallet','Amazon Pay','MobiKwik','FreeCharge','Airtel Money','Jio Money'] as $w): ?>
            <div class="bank-opt" onclick="selectBank(this)"><?=$w?></div>
            <?php endforeach; ?>
          </div>
        </div>

      </div>
    </div>

    <!-- Promo Code -->
    <div class="card">
      <div class="card-hdr">
        <div class="card-hdr-icon" style="background:#fff3e0;color:#e65100"><i class="fas fa-tag"></i></div>
        <div><h3>Apply Promo Code</h3><p>Save extra on your booking</p></div>
      </div>
      <div class="card-body" style="display:flex;gap:10px">
        <input class="form-control" type="text" id="promoInput" placeholder="Enter promo code (e.g. JFIRST)" style="flex:1"/>
        <button type="button" onclick="applyPromo()" style="background:var(--blue);color:#fff;border-radius:9px;padding:11px 22px;font-size:13.5px;font-weight:900;white-space:nowrap">Apply</button>
      </div>
      <div id="promoMsg" style="padding:0 20px 14px;font-size:12.5px;display:none"></div>
    </div>

    <!-- Security Badges -->
    <div class="security-row">
      <div class="sec-item"><i class="fas fa-lock"></i> SSL Secured</div>
      <div class="sec-item"><i class="fas fa-shield-alt"></i> PCI-DSS Compliant</div>
      <div class="sec-item"><i class="fas fa-user-shield"></i> Data Protected</div>
      <div class="sec-item"><i class="fas fa-undo"></i> Easy Refunds</div>
    </div>

  </div><!-- /main-col -->

  <!-- SIDE -->
  <div class="side-col">

    <!-- Order Summary -->
    <div class="order-summary">
      <div class="os-hdr">
        <h3><i class="fas fa-receipt"></i> &nbsp;Booking Summary</h3>
      </div>
      <div class="os-body">
        <?php if ($type === 'flight' && $booking): ?>
          <div class="os-row">
            <span class="os-label">✈ <?= htmlspecialchars($booking['flight']['airline']) ?></span>
            <span class="os-val"><?= htmlspecialchars($booking['flight']['flight_code']) ?></span>
          </div>
          <div class="os-row">
            <span class="os-label">Route</span>
            <span class="os-val"><?= htmlspecialchars($booking['flight']['origin']) ?> → <?= htmlspecialchars($booking['flight']['destination']) ?></span>
          </div>
          <div class="os-row">
            <span class="os-label">Departure</span>
            <span class="os-val"><?= date('D, d M', strtotime($booking['dep_date'])) ?></span>
          </div>
          <div class="os-row">
            <span class="os-label">Passengers</span>
            <span class="os-val"><?= $booking['adults'] ?> Adult<?= $booking['adults']>1?'s':'' ?><?= $booking['children']?" + {$booking['children']} Child":'' ?></span>
          </div>
          <div class="os-row">
            <span class="os-label">Cabin</span>
            <span class="os-val"><?= htmlspecialchars($booking['cabin']) ?></span>
          </div>
          <?php if ($booking['add_insurance']): ?>
          <div class="os-row"><span class="os-label">🛡️ Travel Insurance</span><span class="os-val" style="color:var(--blue)">₹<?= number_format($booking['ins_price'],0) ?></span></div>
          <?php endif; ?>
          <?php if ($booking['add_meal']): ?>
          <div class="os-row"><span class="os-label">🍱 Meal Add-on</span><span class="os-val" style="color:var(--blue)">₹<?= number_format($booking['meal_price'],0) ?></span></div>
          <?php endif; ?>
        <?php elseif ($type === 'hotel' && $booking): ?>
          <div class="os-row"><span class="os-label">🏨 Hotel</span><span class="os-val"><?= htmlspecialchars($booking['hotel']['name'] ?? '') ?></span></div>
          <div class="os-row"><span class="os-label">Check-in</span><span class="os-val"><?= date('D, d M', strtotime($booking['check_in'])) ?></span></div>
          <div class="os-row"><span class="os-label">Check-out</span><span class="os-val"><?= date('D, d M', strtotime($booking['check_out'])) ?></span></div>
        <?php elseif ($type === 'car' && $booking): ?>
          <div class="os-row"><span class="os-label">🚗 Car</span><span class="os-val"><?= htmlspecialchars($booking['car']['model'] ?? '') ?></span></div>
          <div class="os-row"><span class="os-label">Pickup</span><span class="os-val"><?= htmlspecialchars($booking['pickup_location'] ?? '') ?></span></div>
        <?php endif; ?>
        <hr class="os-divider"/>
        <div class="os-row">
          <span class="os-label">Base Fare</span>
          <span class="os-val">₹<?= number_format($booking['base_price'] ?? $grand_total, 0) ?></span>
        </div>
        <?php if (!empty($booking['discount_amt']) && $booking['discount_amt'] > 0): ?>
        <div class="os-row">
          <span class="os-label" style="color:var(--green)">Fare Discount</span>
          <span class="os-val" style="color:var(--green)">−₹<?= number_format($booking['discount_amt'],0) ?></span>
        </div>
        <?php endif; ?>
      </div>
      <div class="os-total">
        <div>
          <div class="os-total-lbl">Total Payable</div>
          <div style="font-size:11px;color:var(--t3)">Inclusive of all taxes</div>
        </div>
        <div class="os-total-val" id="totalDisplay">₹<?= number_format($grand_total, 0) ?></div>
      </div>
    </div>

    <!-- Pay Button -->
    <button type="submit" class="btn-pay" id="payBtn">
      <i class="fas fa-lock"></i>
      Pay ₹<?= number_format($grand_total, 0) ?> Securely
    </button>
    <div class="pay-note"><i class="fas fa-shield-alt"></i> Your payment is 100% secure & encrypted</div>

    <!-- T&C note -->
    <div style="font-size:11px;color:var(--t3);text-align:center;line-height:1.6;background:#fff;border-radius:10px;padding:12px 14px;box-shadow:var(--sh)">
      By completing this booking, you agree to JourneyFinder's
      <a href="#" style="color:var(--blue)">Terms of Service</a> and
      <a href="#" style="color:var(--blue)">Privacy Policy</a>.
      Prices include all applicable taxes.
    </div>

  </div>
</form>
</div>

<script>
let promoApplied = false;
const baseAmount = <?= $grand_total ?>;
const PROMOS = { 'JFIRST': 0.10, 'SAVE15': 0.15, 'JF200': 200 };

/* Payment method selection */
function selectPM(el, method) {
  document.querySelectorAll('.pay-method').forEach(m => m.classList.remove('on'));
  document.querySelectorAll('.pay-form-section').forEach(f => f.classList.remove('show'));
  el.classList.add('on');
  document.getElementById('form-' + method).classList.add('show');
  document.getElementById('pm_input').value = method;
}

/* UPI app select */
function selectUPI(el) {
  document.querySelectorAll('.upi-logo').forEach(u => u.classList.remove('on'));
  el.classList.add('on');
}

/* Bank select */
function selectBank(el) {
  el.closest('.banks-grid').querySelectorAll('.bank-opt').forEach(b => b.classList.remove('on'));
  el.classList.add('on');
  const radio = el.querySelector('input[type=radio]');
  if (radio) radio.checked = true;
}

/* Card number formatting */
function formatCard(inp) {
  let v = inp.value.replace(/\D/g,'').slice(0,16);
  inp.value = v.replace(/(.{4})/g,'$1 ').trim();
  const disp = v.padEnd(16,'•');
  document.getElementById('cp-num').textContent =
    disp.slice(0,4)+' '+disp.slice(4,8)+' '+disp.slice(8,12)+' '+disp.slice(12,16);
  // Brand detection
  const brand = v[0]==='4' ? '💳 Visa' : v.slice(0,2) >= '51' && v.slice(0,2) <= '55' ? '💳 MC' : '💳';
  document.getElementById('cardBrandIcon').textContent = v[0]==='4' ? '💙' : v[0]==='5' ? '🔴' : '💳';
}

function formatExpiry(inp) {
  let v = inp.value.replace(/\D/g,'');
  if (v.length >= 2) v = v.slice(0,2)+'/'+v.slice(2,4);
  inp.value = v;
  document.getElementById('cp-exp').textContent = v || 'MM/YY';
}

/* Promo code */
function applyPromo() {
  if (promoApplied) { showPromoMsg('Only one promo allowed per booking.', false); return; }
  const code = document.getElementById('promoInput').value.trim().toUpperCase();
  if (!PROMOS[code]) { showPromoMsg('❌ Invalid promo code. Try JFIRST, SAVE15, or JF200', false); return; }
  let discount = PROMOS[code];
  let savings = typeof discount === 'number' && discount < 1 ? baseAmount * discount : discount;
  let newTotal = Math.max(0, baseAmount - savings);
  promoApplied = true;
  document.getElementById('totalDisplay').textContent = '₹' + newTotal.toLocaleString('en-IN');
  document.getElementById('payBtn').innerHTML = `<i class="fas fa-lock"></i> Pay ₹${newTotal.toLocaleString('en-IN')} Securely`;
  showPromoMsg(`✅ Promo applied! You saved ₹${savings.toLocaleString('en-IN')}`, true);
}

function showPromoMsg(msg, success) {
  const el = document.getElementById('promoMsg');
  el.style.display = 'block';
  el.style.color = success ? 'var(--green)' : 'var(--red)';
  el.textContent = msg;
}

/* Submit */
function submitPay() {
  const pm = document.getElementById('pm_input').value;
  const btn = document.getElementById('payBtn');

  if (pm === 'card') {
    const num = document.getElementById('card_number').value.replace(/\s/g,'');
    if (num.length < 16) { alert('Please enter a valid 16-digit card number'); return false; }
  }

  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing Payment...';
  btn.disabled = true;
  return true;
}
</script>
</body>
</html>