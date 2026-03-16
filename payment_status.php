<?php
require_once 'db.php';
requireLogin();

$status = isset($_GET['status']) ? $_GET['status'] : 'success';
$data   = $_SESSION['payment_success'] ?? null;

// If no session data and success, redirect
if ($status === 'success' && !$data) {
    header("Location: dashboard.php");
    exit();
}

$type          = $data['type']           ?? 'flight';
$txn_id        = $data['txn_id']         ?? generateRef('TXN');
$amount        = $data['amount']         ?? 0;
$booking_ref   = $data['booking_ref_id'] ?? 0;
$booking       = $data['booking']        ?? [];
$pay_method    = $data['payment_method'] ?? 'card';
$paid_at       = $data['paid_at']        ?? date('Y-m-d H:i:s');
$booking_title = $data['booking_title']  ?? 'Your Booking';

// Generate booking reference number
$ref_number = 'JF' . strtoupper(substr(md5($txn_id), 0, 8));

// Clear session after displaying once (keep for invoice)
// Don't clear yet — let user download invoice first
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title><?= $status==='success'?'Booking Confirmed':'Payment Failed' ?> — JourneyFinder</title>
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
body{font-family:'Lato',sans-serif;background:var(--bg);color:var(--t1);min-height:100vh}
a{text-decoration:none;color:inherit}
button{font-family:'Lato',sans-serif;cursor:pointer;border:none;outline:none}

/* NAV */
.top-bar{background:var(--dark);box-shadow:0 2px 12px rgba(0,0,0,.3)}
.top-bar-inner{max-width:1300px;margin:0 auto;display:flex;align-items:center;padding:0 20px;height:52px}
.logo-link{display:flex;align-items:center;text-decoration:none}
.logo-make{font-size:20px;font-weight:400;color:#fff}
.logo-my{background:var(--red);color:#fff;font-size:16px;font-weight:900;padding:1px 5px;border-radius:3px;margin:0 2px}
.logo-trip{font-size:20px;font-weight:400;color:#fff}
.top-bar-right{margin-left:auto}
.user-chip{display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.85);font-size:12.5px;font-weight:700;padding:5px 12px;border-radius:20px;border:1px solid rgba(255,255,255,.25)}
.user-avatar{width:26px;height:26px;border-radius:50%;background:var(--blue);display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;font-weight:900}

/* PROGRESS */
.progress-bar{background:#fff;border-bottom:1px solid var(--border);padding:14px 0}
.pb-inner{max-width:1300px;margin:0 auto;padding:0 20px;display:flex;align-items:center;justify-content:center;gap:0}
.pb-step{display:flex;align-items:center;gap:8px}
.pb-circle{width:32px;height:32px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:900;color:var(--t3);background:#fff}
.pb-circle.done{background:var(--green);border-color:var(--green);color:#fff}
.pb-label{font-size:12px;font-weight:700;color:var(--t3)}
.pb-label.done{color:var(--green)}
.pb-line{width:80px;height:2px;background:var(--border);margin:0 8px}
.pb-line.done{background:var(--green)}

/* MAIN */
.page-wrap{max-width:800px;margin:0 auto;padding:30px 20px 60px;display:flex;flex-direction:column;gap:20px}

/* SUCCESS / FAIL HERO */
.status-hero{
  background:#fff;border-radius:18px;box-shadow:var(--sh2);
  padding:48px 32px;text-align:center;
  position:relative;overflow:hidden;
}
.status-hero::before{
  content:'';position:absolute;top:-60px;left:50%;transform:translateX(-50%);
  width:200px;height:200px;border-radius:50%;
  background:<?= $status==='success'?'rgba(44,168,76,.06)':'rgba(231,76,60,.06)' ?>;
}
.status-icon-wrap{
  width:90px;height:90px;border-radius:50%;margin:0 auto 20px;
  display:flex;align-items:center;justify-content:center;
  background:<?= $status==='success'?'linear-gradient(135deg,#2ca84c,#1e8e3e)':'linear-gradient(135deg,#e74c3c,#c0392b)' ?>;
  box-shadow:0 8px 28px <?= $status==='success'?'rgba(44,168,76,.35)':'rgba(231,76,60,.35)' ?>;
  position:relative;z-index:1;
  animation:popIn .4s cubic-bezier(.34,1.56,.64,1) both;
}
@keyframes popIn{from{transform:scale(0);opacity:0}to{transform:scale(1);opacity:1}}
.status-icon{font-size:40px;color:#fff}
.status-title{font-size:26px;font-weight:900;color:var(--t1);margin-bottom:8px;position:relative;z-index:1}
.status-sub{font-size:14px;color:var(--t2);line-height:1.6;margin-bottom:24px;max-width:500px;margin-left:auto;margin-right:auto;position:relative;z-index:1}
.ref-badge{
  display:inline-flex;align-items:center;gap:8px;
  background:#f0f7ff;border:2px solid var(--blue);border-radius:12px;
  padding:10px 20px;font-size:16px;font-weight:900;color:var(--blue);
  cursor:pointer;transition:all .18s;position:relative;z-index:1;
}
.ref-badge:hover{background:#e0f0ff}
.ref-badge i{font-size:14px}

/* FLIGHT TICKET CARD */
.ticket-card{
  background:#fff;border-radius:18px;box-shadow:var(--sh2);
  overflow:hidden;
}
.ticket-header{
  background:linear-gradient(135deg,#003580,#005ecb);
  padding:20px 28px;
  display:flex;align-items:center;justify-content:space-between;
}
.ticket-header-left h2{color:#fff;font-size:16px;font-weight:900}
.ticket-header-left p{color:rgba(255,255,255,.7);font-size:12px;margin-top:2px}
.ticket-logo{
  background:rgba(255,255,255,.15);border-radius:10px;
  padding:8px 16px;color:#fff;font-size:13px;font-weight:900;
}

/* Ticket body */
.ticket-body{padding:24px 28px}
.ticket-route{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px}
.tr-city{font-size:36px;font-weight:900;color:var(--t1);line-height:1}
.tr-airport{font-size:12px;color:var(--t3);margin-top:3px}
.tr-time{font-size:18px;font-weight:700;color:var(--t2);margin-top:4px}
.tr-mid{text-align:center;flex:1;padding:0 20px}
.tr-dur{font-size:12px;color:var(--t3);margin-bottom:6px}
.tr-line{height:2px;background:var(--border);position:relative}
.tr-line::before{content:'';position:absolute;left:0;top:-4px;width:10px;height:10px;border-radius:50%;background:var(--blue)}
.tr-line::after{content:'✈';position:absolute;right:-4px;top:-10px;font-size:18px;color:var(--blue)}
.tr-stops{font-size:11px;color:var(--green);font-weight:700;margin-top:5px}

/* Ticket details grid */
.ticket-details{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;padding:16px 28px;background:#f8f9fa;border-top:1px dashed var(--border)}
.td-item{}
.td-label{font-size:10px;color:var(--t3);font-weight:900;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px}
.td-value{font-size:13px;font-weight:700;color:var(--t1)}
.td-value.green{color:var(--green)}

/* Tear line */
.tear-line{display:flex;align-items:center;padding:0 20px;position:relative;margin:0}
.tear-circle{width:24px;height:24px;border-radius:50%;background:var(--bg);flex-shrink:0}
.tear-dashes{flex:1;border-top:2px dashed var(--border)}

/* Passengers list */
.ticket-pax{padding:20px 28px}
.pax-list{display:flex;flex-direction:column;gap:8px}
.pax-item{display:flex;align-items:center;gap:12px;padding:10px 14px;background:#f8f9fa;border-radius:9px}
.pax-num{width:28px;height:28px;border-radius:50%;background:var(--blue);color:#fff;font-size:12px;font-weight:900;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.pax-name{font-size:13.5px;font-weight:700;color:var(--t1);flex:1}
.pax-type{font-size:11px;color:var(--t3);background:#e0e0e8;padding:2px 8px;border-radius:8px;font-weight:700}
.pax-seat{font-size:12px;font-weight:700;color:var(--blue)}

/* PAYMENT DETAILS */
.payment-details-card{background:#fff;border-radius:14px;box-shadow:var(--sh);overflow:hidden}
.pdc-hdr{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px}
.pdc-hdr h3{font-size:14px;font-weight:900;color:var(--t1)}
.pdc-body{padding:16px 20px;display:flex;flex-direction:column;gap:10px}
.pdc-row{display:flex;align-items:center;justify-content:space-between}
.pdc-label{font-size:12.5px;color:var(--t2);display:flex;align-items:center;gap:6px}
.pdc-label i{color:var(--t3);font-size:11px}
.pdc-val{font-size:13px;font-weight:700;color:var(--t1)}
.pdc-val.green{color:var(--green)}
.pdc-val.blue{color:var(--blue)}

/* ACTIONS */
.actions-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.action-btn{
  display:flex;align-items:center;justify-content:center;gap:9px;
  padding:14px 20px;border-radius:12px;
  font-size:14px;font-weight:900;transition:all .2s;cursor:pointer;
  text-decoration:none;border:none;
}
.action-btn.primary{background:linear-gradient(135deg,var(--blue),#006be0);color:#fff;box-shadow:0 4px 14px rgba(0,140,255,.3)}
.action-btn.primary:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(0,140,255,.4)}
.action-btn.secondary{background:#fff;color:var(--blue);border:2px solid var(--blue)}
.action-btn.secondary:hover{background:#f0f7ff}
.action-btn.outline{background:#fff;color:var(--t2);border:2px solid var(--border)}
.action-btn.outline:hover{border-color:var(--blue);color:var(--blue)}

/* WHAT'S NEXT */
.whats-next{background:#fff;border-radius:14px;box-shadow:var(--sh);padding:20px 24px}
.wn-title{font-size:14px;font-weight:900;color:var(--t1);margin-bottom:14px}
.wn-steps{display:flex;flex-direction:column;gap:12px}
.wn-step{display:flex;align-items:flex-start;gap:14px}
.wn-num{width:32px;height:32px;border-radius:50%;background:var(--blue);color:#fff;font-size:13px;font-weight:900;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.wn-text h4{font-size:13px;font-weight:900;color:var(--t1)}
.wn-text p{font-size:12px;color:var(--t3);margin-top:2px;line-height:1.5}

/* FAILED STATE */
.failed-actions{display:flex;flex-direction:column;gap:12px;max-width:400px;margin:0 auto}

@keyframes confetti-fall{
  0%{transform:translateY(-100px) rotate(0deg);opacity:1}
  100%{transform:translateY(100vh) rotate(720deg);opacity:0}
}
.confetti-piece{
  position:fixed;width:10px;height:10px;border-radius:2px;
  animation:confetti-fall linear forwards;
  pointer-events:none;z-index:9999;
}

@media print{
  .top-bar,.progress-bar,.actions-grid,.whats-next,.payment-details-card{display:none!important}
  .ticket-card{box-shadow:none;border:2px solid var(--border)}
}

@media(max-width:600px){
  .ticket-route{flex-wrap:wrap;gap:12px}
  .tr-mid{width:100%;order:3}
  .ticket-details{grid-template-columns:1fr 1fr}
  .actions-grid{grid-template-columns:1fr}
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
    <div class="pb-step"><div class="pb-circle done"><i class="fas fa-check"></i></div><span class="pb-label done">Payment</span></div>
    <div class="pb-line done"></div>
    <div class="pb-step"><div class="pb-circle done"><i class="fas fa-check"></i></div><span class="pb-label done">Confirmed ✓</span></div>
  </div>
</div>

<div class="page-wrap">

  <?php if ($status === 'success'): ?>

  <!-- SUCCESS HERO -->
  <div class="status-hero">
    <div class="status-icon-wrap"><div class="status-icon"><i class="fas fa-check"></i></div></div>
    <div class="status-title">Booking Confirmed! 🎉</div>
    <div class="status-sub">
      Your booking has been confirmed and a confirmation email has been sent to
      <strong><?= htmlspecialchars($booking['contact_email'] ?? $_SESSION['email'] ?? 'your email') ?></strong>
    </div>
    <div class="ref-badge" onclick="copyRef('<?= $ref_number ?>')">
      <i class="fas fa-ticket-alt"></i>
      Booking Ref: <strong><?= $ref_number ?></strong>
      <i class="fas fa-copy" style="font-size:12px;opacity:.6"></i>
    </div>
  </div>

  <?php if ($type === 'flight' && !empty($booking)): ?>
  <!-- FLIGHT TICKET -->
  <?php
    $f       = $booking['flight'];
    $dep     = new DateTime($f['departure_time']);
    $arr     = new DateTime($f['arrival_time']);
    $passengers = $booking['passengers'] ?? [];
    $random_seats = ['12A','12B','14C','15D','16A','16F','22B','22C','7A','7F','9D'];
  ?>
  <div class="ticket-card" id="ticketCard">
    <div class="ticket-header">
      <div class="ticket-header-left">
        <h2>✈ Flight Ticket — <?= $dep->format('D, d M Y') ?></h2>
        <p><?= htmlspecialchars($f['airline']) ?> · <?= htmlspecialchars($f['flight_code']) ?> · <?= htmlspecialchars($booking['cabin']) ?></p>
      </div>
      <div class="ticket-logo">JourneyFinder</div>
    </div>

    <div class="ticket-body">
      <div class="ticket-route">
        <div>
          <div class="tr-time"><?= $dep->format('H:i') ?></div>
          <div class="tr-city"><?= strtoupper(substr($f['origin'],0,3)) ?></div>
          <div class="tr-airport"><?= htmlspecialchars($f['origin']) ?></div>
          <div style="font-size:12px;color:var(--t3);margin-top:3px"><?= $dep->format('d M Y') ?></div>
        </div>
        <div class="tr-mid">
          <div class="tr-dur"><?= htmlspecialchars($f['duration']) ?></div>
          <div class="tr-line"></div>
          <div class="tr-stops">Non-stop</div>
        </div>
        <div style="text-align:right">
          <div class="tr-time"><?= $arr->format('H:i') ?></div>
          <div class="tr-city"><?= strtoupper(substr($f['destination'],0,3)) ?></div>
          <div class="tr-airport"><?= htmlspecialchars($f['destination']) ?></div>
          <div style="font-size:12px;color:var(--t3);margin-top:3px"><?= $arr->format('d M Y') ?></div>
        </div>
      </div>
    </div>

    <div class="ticket-details">
      <div class="td-item"><div class="td-label">Booking Ref</div><div class="td-value blue"><?= $ref_number ?></div></div>
      <div class="td-item"><div class="td-label">Class</div><div class="td-value"><?= htmlspecialchars($booking['cabin']) ?></div></div>
      <div class="td-item"><div class="td-label">Baggage</div><div class="td-value">25 kg</div></div>
      <div class="td-item"><div class="td-label">Status</div><div class="td-value green">✓ Confirmed</div></div>
    </div>

    <!-- Tear line -->
    <div class="tear-line">
      <div class="tear-circle"></div>
      <div class="tear-dashes"></div>
      <div class="tear-circle"></div>
    </div>

    <!-- Passengers -->
    <div class="ticket-pax">
      <div style="font-size:12px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px">Passengers</div>
      <?php if (!empty($passengers)): ?>
      <div class="pax-list">
        <?php foreach ($passengers as $idx => $pax): ?>
        <div class="pax-item">
          <div class="pax-num"><?= $idx+1 ?></div>
          <div class="pax-name"><?= htmlspecialchars($pax['title'].' '.$pax['first_name'].' '.$pax['last_name']) ?></div>
          <div class="pax-type"><?= ucfirst($pax['type']) ?></div>
          <div class="pax-seat"><i class="fas fa-chair" style="font-size:10px"></i> <?= $random_seats[$idx % count($random_seats)] ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="pax-item">
        <div class="pax-num">1</div>
        <div class="pax-name"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Passenger') ?></div>
        <div class="pax-type">Adult</div>
        <div class="pax-seat"><i class="fas fa-chair" style="font-size:10px"></i> 12A</div>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- PAYMENT DETAILS -->
  <div class="payment-details-card">
    <div class="pdc-hdr">
      <i class="fas fa-receipt" style="color:var(--blue)"></i>
      <h3>Payment Details</h3>
    </div>
    <div class="pdc-body">
      <div class="pdc-row">
        <span class="pdc-label"><i class="fas fa-hashtag"></i> Transaction ID</span>
        <span class="pdc-val blue"><?= $txn_id ?></span>
      </div>
      <div class="pdc-row">
        <span class="pdc-label"><i class="fas fa-credit-card"></i> Payment Method</span>
        <span class="pdc-val"><?= ucfirst(str_replace('_',' ',$pay_method)) ?></span>
      </div>
      <div class="pdc-row">
        <span class="pdc-label"><i class="fas fa-calendar"></i> Date & Time</span>
        <span class="pdc-val"><?= date('D, d M Y · H:i', strtotime($paid_at)) ?></span>
      </div>
      <div class="pdc-row">
        <span class="pdc-label"><i class="fas fa-check-circle"></i> Payment Status</span>
        <span class="pdc-val green">✓ Successful</span>
      </div>
      <hr style="border:none;border-top:1px dashed var(--border);margin:6px 0"/>
      <div class="pdc-row">
        <span class="pdc-label" style="font-weight:900;color:var(--t1)"><i class="fas fa-money-bill-wave"></i> Total Paid</span>
        <span class="pdc-val" style="font-size:18px;color:var(--blue)">₹<?= number_format($amount, 0) ?></span>
      </div>
    </div>
  </div>

  <!-- ACTIONS -->
  <div class="actions-grid">
    <a href="generate_invoice.php?ref=<?= $ref_number ?>&type=<?= $type ?>" class="action-btn primary" target="_blank">
      <i class="fas fa-download"></i> Download Invoice
    </a>
    <button onclick="window.print()" class="action-btn secondary">
      <i class="fas fa-print"></i> Print Ticket
    </button>
    <a href="dashboard.php" class="action-btn outline">
      <i class="fas fa-th-large"></i> My Bookings
    </a>
    <a href="index.php" class="action-btn outline">
      <i class="fas fa-search"></i> Book Another
    </a>
  </div>

  <!-- WHAT'S NEXT -->
  <div class="whats-next">
    <div class="wn-title">📋 What happens next?</div>
    <div class="wn-steps">
      <div class="wn-step">
        <div class="wn-num">1</div>
        <div class="wn-text">
          <h4>Confirmation Email</h4>
          <p>A booking confirmation with your e-ticket has been sent to your registered email address.</p>
        </div>
      </div>
      <div class="wn-step">
        <div class="wn-num">2</div>
        <div class="wn-text">
          <h4>Web Check-in</h4>
          <p>Web check-in opens 48 hours before departure. We'll send you a reminder email.</p>
        </div>
      </div>
      <div class="wn-step">
        <div class="wn-num">3</div>
        <div class="wn-text">
          <h4>At the Airport</h4>
          <p>Arrive at least 2 hours before departure for domestic, 3 hours for international flights.</p>
        </div>
      </div>
      <div class="wn-step">
        <div class="wn-num">4</div>
        <div class="wn-text">
          <h4>Need Help?</h4>
          <p>Contact our 24/7 support or manage your booking from the <a href="dashboard.php" style="color:var(--blue);font-weight:700">My Bookings</a> section.</p>
        </div>
      </div>
    </div>
  </div>

  <?php else: ?>
  <!-- FAILED STATE -->
  <div class="status-hero">
    <div class="status-icon-wrap"><div class="status-icon"><i class="fas fa-times"></i></div></div>
    <div class="status-title">Payment Failed</div>
    <div class="status-sub">
      Your payment could not be processed. No amount has been deducted from your account.
      Please try again or use a different payment method.
    </div>
  </div>
  <div class="failed-actions">
    <a href="javascript:history.back()" class="action-btn primary" style="text-align:center">
      <i class="fas fa-redo"></i> Try Again
    </a>
    <a href="index.php" class="action-btn outline" style="text-align:center">
      <i class="fas fa-home"></i> Back to Home
    </a>
  </div>
  <?php endif; ?>

</div><!-- /page-wrap -->

<script>
/* Copy ref number */
function copyRef(ref) {
  navigator.clipboard.writeText(ref).then(() => {
    const badge = document.querySelector('.ref-badge');
    const orig  = badge.innerHTML;
    badge.innerHTML = '<i class="fas fa-check"></i> Copied!';
    badge.style.background = '#e8f5e9';
    badge.style.borderColor = 'var(--green)';
    badge.style.color = 'var(--green)';
    setTimeout(() => {
      badge.innerHTML = orig;
      badge.style.background = '';
      badge.style.borderColor = '';
      badge.style.color = '';
    }, 2000);
  });
}

<?php if ($status === 'success'): ?>
/* Confetti on success */
(function() {
  const colors = ['#008cff','#f26522','#2ca84c','#ffcc00','#e74c3c','#7c3aed'];
  for (let i = 0; i < 60; i++) {
    setTimeout(() => {
      const el = document.createElement('div');
      el.className = 'confetti-piece';
      el.style.cssText = `
        left:${Math.random()*100}vw;
        top:-20px;
        background:${colors[Math.floor(Math.random()*colors.length)]};
        width:${6+Math.random()*8}px;
        height:${6+Math.random()*8}px;
        border-radius:${Math.random()>0.5?'50%':'2px'};
        animation-duration:${2+Math.random()*2}s;
        animation-delay:${Math.random()*0.5}s;
      `;
      document.body.appendChild(el);
      setTimeout(() => el.remove(), 4000);
    }, i * 30);
  }
})();
<?php endif; ?>
</script>
</body>
</html>
<?php
// Clear success session after render
unset($_SESSION['payment_success']);
?>