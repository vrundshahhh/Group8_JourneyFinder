<?php
require_once 'db.php';
requireLogin();

$ref  = isset($_GET['ref'])  ? clean($conn, $_GET['ref'])  : '';
$type = isset($_GET['type']) ? clean($conn, $_GET['type']) : 'flight';

// ── Try to load booking from session first (just paid), then fall back to DB
$booking    = null;
$payment    = null;
$hotel      = null;
$flight     = null;
$passengers = [];
$ref_number = $ref ?: ('JF' . strtoupper(substr(md5(uniqid()), 0, 8)));

// ── From session (right after payment)
$sess = $_SESSION['payment_success'] ?? null;
if ($sess && (!$ref || str_contains($ref_number, substr($ref,0,6)))) {
    $booking    = $sess['booking']      ?? [];
    $type       = $sess['type']         ?? $type;
    $txn_id     = $sess['txn_id']       ?? generateRef('TXN');
    $amount     = $sess['amount']       ?? 0;
    $pay_method = $sess['payment_method']?? 'Card';
    $paid_at    = $sess['paid_at']      ?? date('Y-m-d H:i:s');
    $passengers = $booking['passengers']?? [];
} else {
    // ── From DB by booking ref
    $txn_id     = $ref ?: generateRef('TXN');
    $amount     = 0;
    $pay_method = 'Card';
    $paid_at    = date('Y-m-d H:i:s');

    if ($type === 'flight') {
        $uid = (int)$_SESSION['user_id'];
        $r = $conn->query("SELECT fb.*, f.airline, f.flight_code, f.origin, f.destination,
                            f.departure_time, f.arrival_time, f.duration
                           FROM flight_bookings fb
                           JOIN flights f ON FIND_IN_SET(f.flight_id, fb.flight_ids)
                           WHERE fb.user_id = $uid
                           ORDER BY fb.flight_booking_id DESC LIMIT 1");
        if ($r && $r->num_rows > 0) {
            $row     = $r->fetch_assoc();
            $booking = $row;
            $amount  = $row['total_price'];
        }
    } elseif ($type === 'hotel') {
        $uid = (int)$_SESSION['user_id'];
        $r = $conn->query("SELECT b.*, h.name hotel_name, h.city hotel_city,
                            h.star_rating, h.primary_image
                           FROM bookings b
                           JOIN hotels h ON b.hotel_id = h.id
                           WHERE b.user_id = $uid
                           ORDER BY b.booking_id DESC LIMIT 1");
        if ($r && $r->num_rows > 0) {
            $row     = $r->fetch_assoc();
            $booking = $row;
            $amount  = $row['total_price'];
        }
    }

    // Fetch payment record
    $uid2 = (int)$_SESSION['user_id'];
    $pr = $conn->query("SELECT * FROM payments WHERE user_id=$uid2 ORDER BY payment_id DESC LIMIT 1");
    if ($pr && $pr->num_rows > 0) {
        $prow       = $pr->fetch_assoc();
        $txn_id     = $prow['transaction_id'] ?? $txn_id;
        $amount     = $amount ?: $prow['amount'];
        $paid_at    = $prow['created_at'] ?? $paid_at;
    }
}

if (!$booking) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center">
        <h2>Booking not found</h2>
        <p>Please <a href="dashboard.php">go to your dashboard</a> to view bookings.</p>
    </div>');
}

// ── Helper: stars HTML
function starsHtml(float $r): string {
    $o = '';
    for ($i=1;$i<=5;$i++)
        $o .= $i<=$r ? '★' : '☆';
    return $o;
}

// ── Seat assignment helper
function assignSeat(int $idx): string {
    $rows  = [12,14,15,16,22,7,9,10,18,20];
    $seats = ['A','B','C','D','E','F'];
    return $rows[$idx % count($rows)] . $seats[$idx % count($seats)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title><?= $type==='flight' ? 'Flight E-Ticket' : 'Hotel Booking Confirmation' ?> — JourneyFinder</title>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --blue:#008cff;--dark:#1c2b4b;--orange:#f26522;
  --green:#2ca84c;--red:#e74c3c;--yellow:#ffcc00;
  --t1:#1a1a2e;--t2:#555;--t3:#888;--border:#dde;
}
html{font-size:14px}
body{font-family:'Lato',sans-serif;background:#f0f2f5;color:var(--t1);margin:0}
a{text-decoration:none;color:inherit}
button{font-family:'Lato',sans-serif;cursor:pointer;border:none;outline:none}

/* ── ACTION BAR (hidden on print) ── */
.action-bar{
  background:var(--dark);padding:12px 20px;
  display:flex;align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:100;box-shadow:0 2px 8px rgba(0,0,0,.3);
}
@media print{.action-bar{display:none!important}}
.ab-logo{display:flex;align-items:center;gap:0;text-decoration:none}
.ab-make{font-size:18px;font-weight:300;color:#fff}
.ab-box{background:var(--red);color:#fff;font-size:14px;font-weight:900;padding:1px 5px;border-radius:3px;margin:0 2px}
.ab-find{font-size:18px;font-weight:900;color:var(--yellow)}
.ab-btns{display:flex;gap:10px}
.btn-download{
  display:flex;align-items:center;gap:8px;
  background:var(--green);color:#fff;
  padding:9px 20px;border-radius:20px;font-size:13px;font-weight:900;
  transition:.2s;cursor:pointer;border:none;font-family:'Lato',sans-serif;
}
.btn-download:hover{background:#1e8e3e}
.btn-print{
  display:flex;align-items:center;gap:8px;
  background:rgba(255,255,255,.12);border:1.5px solid rgba(255,255,255,.3);
  color:#fff;padding:9px 20px;border-radius:20px;font-size:13px;font-weight:900;
  transition:.2s;cursor:pointer;font-family:'Lato',sans-serif;
}
.btn-print:hover{background:rgba(255,255,255,.2)}
.btn-back{
  display:flex;align-items:center;gap:8px;
  color:rgba(255,255,255,.7);font-size:12.5px;font-weight:700;
  padding:9px 16px;border-radius:20px;transition:.2s;
  background:transparent;font-family:'Lato',sans-serif;
}
.btn-back:hover{background:rgba(255,255,255,.1);color:#fff}

/* ── PAGE WRAP ── */
.page{max-width:820px;margin:28px auto;padding:0 16px 60px}

/* ── SUCCESS BANNER ── */
.success-banner{
  background:linear-gradient(135deg,var(--green),#1e8e3e);
  border-radius:16px;padding:24px 28px;
  display:flex;align-items:center;gap:16px;
  margin-bottom:24px;box-shadow:0 6px 24px rgba(44,168,76,.3);
}
.success-icon{
  width:56px;height:56px;border-radius:50%;
  background:rgba(255,255,255,.2);
  display:flex;align-items:center;justify-content:center;
  font-size:26px;flex-shrink:0;
}
.success-text h2{color:#fff;font-size:20px;font-weight:900;margin-bottom:4px}
.success-text p{color:rgba(255,255,255,.82);font-size:13px}
.success-ref{
  margin-left:auto;text-align:right;flex-shrink:0;
}
.ref-label{font-size:10px;color:rgba(255,255,255,.65);text-transform:uppercase;letter-spacing:.8px;margin-bottom:3px}
.ref-val{
  font-size:18px;font-weight:900;color:#fff;
  background:rgba(255,255,255,.18);padding:6px 14px;border-radius:9px;
  cursor:pointer;letter-spacing:1px;
}
.ref-copy-hint{font-size:10px;color:rgba(255,255,255,.55);margin-top:3px}

/* ── DOCUMENT CARD ── */
.doc-card{
  background:#fff;border-radius:16px;
  box-shadow:0 4px 20px rgba(0,0,0,.1);
  overflow:hidden;margin-bottom:20px;
}

/* ── TICKET HEADER ── */
.ticket-hdr{
  background:linear-gradient(135deg,#003580,#0055b3);
  padding:20px 28px;display:flex;align-items:center;justify-content:space-between;
}
.th-left{}
.th-title{color:#fff;font-size:16px;font-weight:900;margin-bottom:3px}
.th-subtitle{color:rgba(255,255,255,.7);font-size:12px}
.th-logo{
  display:flex;align-items:center;gap:6px;
}
.th-logo-box{background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;font-weight:900;color:var(--dark)}
.th-logo-box span{color:var(--red)}

/* ── FLIGHT ROUTE BLOCK ── */
.flight-route{
  padding:28px 28px 20px;
  display:flex;align-items:center;justify-content:space-between;
}
.fr-city-block{text-align:center;min-width:120px}
.fr-time{font-size:38px;font-weight:900;color:var(--t1);line-height:1}
.fr-code{font-size:16px;font-weight:900;color:var(--blue);margin-top:4px}
.fr-city-name{font-size:12px;color:var(--t2);margin-top:2px}
.fr-date{font-size:11.5px;color:var(--t3);margin-top:3px}
.fr-middle{flex:1;text-align:center;padding:0 20px}
.fr-airline-logo{
  font-size:13px;font-weight:900;color:var(--t2);margin-bottom:8px;
  display:flex;align-items:center;justify-content:center;gap:8px;
}
.fr-airline-chip{
  background:#f0f2f5;border-radius:14px;padding:4px 12px;
  font-size:11.5px;font-weight:700;color:var(--t2);
}
.fr-line-wrap{position:relative;display:flex;align-items:center;margin:6px 0}
.fr-line{flex:1;height:2px;background:var(--border)}
.fr-plane-icon{
  width:32px;height:32px;border-radius:50%;
  background:var(--blue);color:#fff;
  display:flex;align-items:center;justify-content:center;
  font-size:14px;flex-shrink:0;margin:0 8px;
}
.fr-duration{font-size:12px;color:var(--t3);font-weight:700;margin-top:6px}
.fr-stops{font-size:11.5px;color:var(--green);font-weight:700;margin-top:3px}

/* ── TICKET DETAILS GRID ── */
.ticket-details{
  display:grid;grid-template-columns:repeat(4,1fr);
  gap:0;border-top:1.5px dashed var(--border);
  background:#fafbff;
}
.td-cell{
  padding:14px 18px;
  border-right:1px solid var(--border);
}
.td-cell:last-child{border-right:none}
.td-label{font-size:9.5px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.8px;margin-bottom:5px}
.td-value{font-size:13.5px;font-weight:700;color:var(--t1)}
.td-value.blue{color:var(--blue)}
.td-value.green{color:var(--green)}

/* ── TEAR LINE ── */
.tear-line{
  display:flex;align-items:center;
  margin:0 16px;position:relative;
}
.tear-circle{
  width:26px;height:26px;border-radius:50%;
  background:#f0f2f5;flex-shrink:0;
}
.tear-dashes{
  flex:1;border-top:2px dashed var(--border);margin:0 4px;
}
.tear-text{
  position:absolute;left:50%;transform:translateX(-50%);
  font-size:9px;font-weight:900;color:var(--t3);
  text-transform:uppercase;letter-spacing:1px;
  background:#fff;padding:0 8px;
  white-space:nowrap;
}

/* ── PASSENGER TABLE ── */
.pax-section{padding:18px 28px 22px}
.pax-section-title{font-size:12px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.6px;margin-bottom:12px}
.pax-table{width:100%;border-collapse:collapse}
.pax-table th{font-size:10.5px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px;padding:8px 12px;background:#f5f7fb;border-bottom:2px solid var(--border);text-align:left}
.pax-table td{font-size:13px;font-weight:700;color:var(--t1);padding:10px 12px;border-bottom:1px solid #f0f0f5}
.pax-table tr:last-child td{border-bottom:none}
.pax-type-badge{
  font-size:10px;font-weight:900;padding:2px 8px;border-radius:8px;
  background:#e8f4ff;color:var(--blue);
}
.pax-type-badge.child{background:#fff3e0;color:var(--orange)}
.seat-badge{
  background:var(--dark);color:#fff;
  font-size:11px;font-weight:900;padding:3px 9px;border-radius:7px;
  letter-spacing:.5px;
}

/* ── HOTEL CONFIRMATION SPECIFIC ── */
.hotel-conf-header{
  background:linear-gradient(135deg,#1a237e,#283593);
  padding:22px 28px;display:flex;align-items:flex-start;justify-content:space-between;
}
.hch-left h2{color:#fff;font-size:20px;font-weight:900;margin-bottom:4px}
.hch-left p{color:rgba(255,255,255,.7);font-size:12px}
.hch-stars{color:var(--yellow);font-size:18px;letter-spacing:2px;margin-top:6px}
.hch-right{text-align:right}
.conf-badge{
  background:var(--green);color:#fff;font-size:11px;font-weight:900;
  padding:5px 14px;border-radius:12px;display:inline-flex;align-items:center;gap:5px;
  margin-bottom:6px;
}
.hotel-img-strip{
  width:100%;height:160px;object-fit:cover;display:block;
}
.hotel-stay-grid{
  display:grid;grid-template-columns:1fr 1fr 1fr 1fr;
  border-top:1.5px dashed var(--border);background:#fafbff;
}
.hsg-cell{
  padding:16px 18px;border-right:1px solid var(--border);
}
.hsg-cell:last-child{border-right:none}
.hsg-icon{font-size:18px;margin-bottom:6px}
.hsg-label{font-size:9.5px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.8px;margin-bottom:4px}
.hsg-val{font-size:14px;font-weight:900;color:var(--t1)}
.hsg-sub{font-size:11px;color:var(--t3);margin-top:2px}
.hotel-amenities{padding:16px 28px;border-top:1px solid var(--border)}
.ha-title{font-size:11px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px}
.ha-chips{display:flex;flex-wrap:wrap;gap:6px}
.ha-chip{
  background:#f0f7ff;border:1px solid #c8e0ff;color:var(--blue);
  font-size:11px;font-weight:700;padding:4px 10px;border-radius:10px;
}

/* ── GUEST DETAILS ── */
.guest-details{
  padding:16px 28px;border-top:1px solid var(--border);
  display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;
}
.gd-item{}
.gd-label{font-size:9.5px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px}
.gd-val{font-size:13px;font-weight:700;color:var(--t1)}

/* ── PAYMENT SECTION ── */
.payment-section{
  padding:18px 28px;background:#f8f9ff;
  border-top:1.5px dashed var(--border);
  display:grid;grid-template-columns:repeat(4,1fr);gap:14px;
}

/* ── IMPORTANT NOTICES ── */
.notices{padding:16px 28px;border-top:1px solid var(--border);background:#fffbf0}
.notices-title{font-size:11px;font-weight:900;color:var(--orange);text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px;display:flex;align-items:center;gap:6px}
.notices ul{padding-left:18px;display:flex;flex-direction:column;gap:5px}
.notices li{font-size:12px;color:var(--t2);line-height:1.5}

/* ── BARCODE STRIP ── */
.barcode-strip{
  padding:16px 28px 20px;
  display:flex;align-items:center;justify-content:space-between;gap:20px;
  border-top:1px solid var(--border);background:#fff;
}
.barcode-area{display:flex;flex-direction:column;align-items:center;gap:6px}
.barcode-bars{
  display:flex;gap:1.5px;align-items:flex-end;height:48px;
}
.barcode-bars span{
  width:2px;background:var(--t1);display:block;
}
.barcode-num{font-size:10px;font-weight:700;color:var(--t3);letter-spacing:2px;font-family:monospace}
.qr-placeholder{
  width:72px;height:72px;border:2px solid var(--border);border-radius:8px;
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  font-size:9px;color:var(--t3);font-weight:700;text-align:center;gap:4px;
}
.qr-placeholder i{font-size:28px;color:var(--t3)}
.footer-stamp{
  flex:1;
}
.fs-note{font-size:11.5px;color:var(--t2);line-height:1.7}
.fs-hotline{
  display:flex;align-items:center;gap:6px;
  margin-top:8px;font-size:12px;font-weight:700;color:var(--blue);
}

/* ── DOC FOOTER ── */
.doc-footer{
  background:var(--dark);padding:14px 28px;
  display:flex;align-items:center;justify-content:space-between;
}
.df-left{font-size:11px;color:rgba(255,255,255,.55)}
.df-right{font-size:11px;color:rgba(255,255,255,.4);text-align:right}

/* ── SECOND CARD: Payment Receipt ── */
.receipt-card{
  background:#fff;border-radius:16px;
  box-shadow:0 4px 20px rgba(0,0,0,.1);
  overflow:hidden;margin-bottom:20px;
}
.rc-hdr{
  background:#f5f7fb;border-bottom:1px solid var(--border);
  padding:14px 22px;display:flex;align-items:center;gap:8px;
}
.rc-hdr h3{font-size:14px;font-weight:900;color:var(--t1)}
.rc-hdr i{color:var(--blue);font-size:15px}
.rc-body{padding:16px 22px;display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.rc-item{}
.rc-label{font-size:10px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px}
.rc-val{font-size:13px;font-weight:700;color:var(--t1)}
.rc-val.green{color:var(--green)}
.rc-val.blue{color:var(--blue)}
.rc-total-row{
  padding:14px 22px;background:#f0f7ff;
  border-top:2px solid var(--blue);
  display:flex;align-items:center;justify-content:space-between;
}
.rc-total-label{font-size:14px;font-weight:900;color:var(--t1)}
.rc-total-val{font-size:24px;font-weight:900;color:var(--blue)}

/* ── ACTIONS BAR BOTTOM ── */
.bottom-actions{
  display:flex;gap:12px;flex-wrap:wrap;
  background:#fff;border-radius:14px;padding:18px 20px;
  box-shadow:0 2px 12px rgba(0,0,0,.08);
}
.ba-btn{
  flex:1;min-width:140px;display:flex;align-items:center;justify-content:center;gap:9px;
  padding:13px 20px;border-radius:10px;font-size:14px;font-weight:900;
  transition:.2s;cursor:pointer;text-decoration:none;font-family:'Lato',sans-serif;border:none;
}
.ba-primary{background:linear-gradient(135deg,var(--blue),#006be0);color:#fff;box-shadow:0 4px 14px rgba(0,140,255,.3)}
.ba-primary:hover{transform:translateY(-2px)}
.ba-success{background:linear-gradient(135deg,var(--green),#1e8e3e);color:#fff;box-shadow:0 4px 14px rgba(44,168,76,.3)}
.ba-success:hover{transform:translateY(-2px)}
.ba-outline{background:#fff;color:var(--blue);border:2px solid var(--blue)}
.ba-outline:hover{background:#f0f7ff}
.ba-grey{background:#fff;color:var(--t2);border:2px solid var(--border)}
.ba-grey:hover{border-color:var(--blue);color:var(--blue)}

/* ── PRINT STYLES ── */
@media print{
  body{background:#fff!important}
  .action-bar,.bottom-actions{display:none!important}
  .page{margin:0;padding:0;max-width:100%}
  .success-banner{box-shadow:none!important}
  .doc-card,.receipt-card{box-shadow:none!important;border:1px solid #dde}
  .barcode-bars span{background:#000!important}
}

@media(max-width:640px){
  .ticket-details,.hotel-stay-grid,.payment-section,.guest-details{grid-template-columns:1fr 1fr}
  .flight-route{flex-direction:column;gap:12px}
  .fr-middle{width:100%}
  .rc-body{grid-template-columns:1fr 1fr}
}
</style>
</head>
<body>

<!-- ── ACTION BAR ── -->
<div class="action-bar">
  <a href="index.php" class="ab-logo">
    <span class="ab-make">Journey</span>
    <span class="ab-box">F<span style="display:none">ind</span></span>
    <span class="ab-find">inder</span>
  </a>
  <div class="ab-btns">
    <button class="btn-back" onclick="history.back()">
      <i class="fas fa-arrow-left"></i> Back
    </button>
    <button class="btn-print" onclick="window.print()">
      <i class="fas fa-print"></i> Print
    </button>
    <button class="btn-download" onclick="downloadPDF()">
      <i class="fas fa-download"></i>
      Download <?= $type === 'flight' ? 'E-Ticket' : 'Confirmation' ?> PDF
    </button>
  </div>
</div>

<div class="page">

  <!-- ── SUCCESS BANNER ── -->
  <div class="success-banner">
    <div class="success-icon">
      <?= $type === 'flight' ? '✈️' : '🏨' ?>
    </div>
    <div class="success-text">
      <h2><?= $type === 'flight' ? 'Flight Booking Confirmed!' : 'Hotel Stay Confirmed!' ?></h2>
      <p>
        Your booking is confirmed and this <?= $type==='flight'?'e-ticket':'confirmation letter' ?>
        is your official document. Please carry this at the
        <?= $type==='flight' ? 'airport check-in counter.' : 'hotel front desk.' ?>
      </p>
    </div>
    <div class="success-ref">
      <div class="ref-label">Booking Reference</div>
      <div class="ref-val" onclick="copyRef('<?= $ref_number ?>')" title="Click to copy">
        <?= $ref_number ?>
      </div>
      <div class="ref-copy-hint">Click to copy</div>
    </div>
  </div>

  <!-- ══════════════════════════════════════════
       FLIGHT E-TICKET
  ══════════════════════════════════════════ -->
  <?php if ($type === 'flight'): ?>
  <?php
    $f          = $booking['flight']       ?? $booking;
    $airline    = $f['airline']            ?? 'JourneyFinder Air';
    $fcode      = $f['flight_code']        ?? 'JF-001';
    $origin     = $f['origin']             ?? ($booking['origin']      ?? 'Origin');
    $dest       = $f['destination']        ?? ($booking['destination'] ?? 'Destination');
    $dep_dt     = $f['departure_time']     ?? date('Y-m-d 10:00:00', strtotime('+2 days'));
    $arr_dt     = $f['arrival_time']       ?? date('Y-m-d 12:30:00', strtotime('+2 days'));
    $duration   = $f['duration']           ?? '2h 30m';
    $cabin      = $booking['cabin']        ?? 'Economy/Premium Economy';
    $adults     = (int)($booking['adults']   ?? 1);
    $children   = (int)($booking['children'] ?? 0);
    $dep        = new DateTime($dep_dt);
    $arr        = new DateTime($arr_dt);
  ?>

  <div class="doc-card" id="flightTicket">
    <!-- Header -->
    <div class="ticket-hdr">
      <div class="th-left">
        <div class="th-title">✈ Electronic Boarding Pass / E-Ticket</div>
        <div class="th-subtitle"><?= htmlspecialchars($airline) ?> · <?= htmlspecialchars($fcode) ?> · <?= htmlspecialchars($cabin) ?></div>
      </div>
      <div class="th-logo">
        <div class="th-logo-box">Journey<span>F</span>inder</div>
      </div>
    </div>

    <!-- Flight Route -->
    <div class="flight-route">
      <div class="fr-city-block">
        <div class="fr-time"><?= $dep->format('H:i') ?></div>
        <div class="fr-code"><?= strtoupper(substr($origin,0,3)) ?></div>
        <div class="fr-city-name"><?= htmlspecialchars($origin) ?></div>
        <div class="fr-date"><?= $dep->format('D, d M Y') ?></div>
      </div>

      <div class="fr-middle">
        <div class="fr-airline-logo">
          <span class="fr-airline-chip"><?= htmlspecialchars($airline) ?></span>
          <span class="fr-airline-chip"><?= htmlspecialchars($fcode) ?></span>
        </div>
        <div class="fr-line-wrap">
          <div class="fr-line"></div>
          <div class="fr-plane-icon"><i class="fas fa-plane"></i></div>
          <div class="fr-line"></div>
        </div>
        <div class="fr-duration"><?= htmlspecialchars($duration) ?></div>
        <div class="fr-stops">✓ Non-stop</div>
      </div>

      <div class="fr-city-block" style="text-align:right">
        <div class="fr-time"><?= $arr->format('H:i') ?></div>
        <div class="fr-code"><?= strtoupper(substr($dest,0,3)) ?></div>
        <div class="fr-city-name"><?= htmlspecialchars($dest) ?></div>
        <div class="fr-date"><?= $arr->format('D, d M Y') ?></div>
      </div>
    </div>

    <!-- Details Grid -->
    <div class="ticket-details">
      <div class="td-cell">
        <div class="td-label">Booking Ref</div>
        <div class="td-value blue"><?= $ref_number ?></div>
      </div>
      <div class="td-cell">
        <div class="td-label">Class</div>
        <div class="td-value"><?= htmlspecialchars($cabin) ?></div>
      </div>
      <div class="td-cell">
        <div class="td-label">Check-in Opens</div>
        <div class="td-value">48 hrs before</div>
      </div>
      <div class="td-cell">
        <div class="td-label">Status</div>
        <div class="td-value green">✓ Confirmed</div>
      </div>
      <div class="td-cell">
        <div class="td-label">Terminal</div>
        <div class="td-value">T<?= ($booking['flight_id'] ?? 1) % 3 + 1 ?></div>
      </div>
      <div class="td-cell">
        <div class="td-label">Baggage</div>
        <div class="td-value">25 kg + 7 kg</div>
      </div>
      <div class="td-cell">
        <div class="td-label">Meal</div>
        <div class="td-value"><?= !empty($booking['add_meal']) ? 'Pre-selected' : 'Standard' ?></div>
      </div>
      <div class="td-cell">
        <div class="td-label">Aircraft</div>
        <div class="td-value">Boeing 737 / A320</div>
      </div>
    </div>

    <!-- Tear Line -->
    <div class="tear-line">
      <div class="tear-circle"></div>
      <div class="tear-dashes"><div class="tear-text">Passenger Coupon</div></div>
      <div class="tear-circle"></div>
    </div>

    <!-- Passenger Table -->
    <div class="pax-section">
      <div class="pax-section-title"><i class="fas fa-users" style="color:var(--blue)"></i> Passengers</div>
      <table class="pax-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Passenger Name</th>
            <th>Type</th>
            <th>Seat</th>
            <th>Meal</th>
            <th>Baggage</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if (!empty($passengers)) {
              foreach ($passengers as $idx => $pax):
          ?>
          <tr>
            <td><?= $idx+1 ?></td>
            <td><strong><?= htmlspecialchars($pax['title'].' '.$pax['first_name'].' '.$pax['last_name']) ?></strong></td>
            <td><span class="pax-type-badge <?= $pax['type']==='child'?'child':'' ?>"><?= ucfirst($pax['type']) ?></span></td>
            <td><span class="seat-badge"><?= assignSeat($idx) ?></span></td>
            <td>Standard</td>
            <td>25 kg</td>
          </tr>
          <?php endforeach; } else {
              // No passenger details — show generic
              $total_pax = $adults + $children;
              for ($i = 0; $i < $total_pax; $i++):
                  $ptype = $i < $adults ? 'Adult' : 'Child';
          ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= $ptype ?> Passenger <?= $i+1 ?></strong></td>
            <td><span class="pax-type-badge <?= $ptype==='Child'?'child':'' ?>"><?= $ptype ?></span></td>
            <td><span class="seat-badge"><?= assignSeat($i) ?></span></td>
            <td>Standard</td>
            <td>25 kg</td>
          </tr>
          <?php endfor; } ?>
        </tbody>
      </table>
    </div>

    <!-- Barcode + Footer -->
    <div class="barcode-strip">
      <div class="barcode-area">
        <div class="barcode-bars">
          <?php
          // Generate pseudo-barcode from ref number
          srand(crc32($ref_number));
          for ($i=0;$i<52;$i++) {
              $h = rand(20,48);
              echo "<span style='height:{$h}px'></span>";
          }
          ?>
        </div>
        <div class="barcode-num"><?= $ref_number ?></div>
      </div>

      <div class="qr-placeholder">
        <i class="fas fa-qrcode"></i>
        <span>Scan at<br/>check-in</span>
      </div>

      <div class="footer-stamp">
        <div class="fs-note">
          ✓ This is a valid e-ticket issued by JourneyFinder.<br/>
          ✓ Please carry a valid photo ID at the airport.<br/>
          ✓ Arrive at least <strong>2 hours</strong> (domestic) or <strong>3 hours</strong> (international) before departure.<br/>
          ✓ Check-in closes <strong>45 minutes</strong> before departure.
        </div>
        <div class="fs-hotline"><i class="fas fa-headset"></i> 24/7 Support: 1800-123-4567</div>
      </div>
    </div>

    <!-- Notices -->
    <div class="notices">
      <div class="notices-title"><i class="fas fa-exclamation-circle"></i> Important Information</div>
      <ul>
        <li>Web check-in available from 48 hours up to 1 hour before departure on the airline's website.</li>
        <li>For name corrections or flight changes, contact our support team at least 24 hours before departure.</li>
        <li>Cancellation charges: Free up to 24h before departure. ₹500 within 24h. No refund for no-show.</li>
        <li>Prohibited items: Liquids over 100ml, sharp objects, and flammable materials are not allowed in carry-on.</li>
      </ul>
    </div>

    <div class="doc-footer">
      <div class="df-left">
        Issued by JourneyFinder &nbsp;·&nbsp; <?= date('d M Y, H:i', strtotime($paid_at)) ?>
        &nbsp;·&nbsp; Ref: <?= $ref_number ?>
      </div>
      <div class="df-right">
        This document is generated electronically and is valid without a physical signature.<br/>
        journeyfinder.com &nbsp;·&nbsp; support@journeyfinder.com
      </div>
    </div>
  </div><!-- /flightTicket -->

  <!-- ══════════════════════════════════════════
       HOTEL CONFIRMATION
  ══════════════════════════════════════════ -->
  <?php elseif ($type === 'hotel'): ?>
  <?php
    $h_name     = $booking['hotel']['name']   ?? ($booking['hotel_name'] ?? 'Hotel');
    $h_city     = $booking['hotel']['city']   ?? ($booking['hotel_city'] ?? '');
    $h_stars    = (float)($booking['hotel']['star_rating'] ?? $booking['star_rating'] ?? 4);
    $h_img      = $booking['hotel']['primary_image'] ?? ($booking['primary_image'] ?? '');
    $check_in   = $booking['check_in']  ?? date('Y-m-d');
    $check_out  = $booking['check_out'] ?? date('Y-m-d', strtotime('+2 days'));
    $nights     = max(1,(int)((strtotime($check_out)-strtotime($check_in))/86400));
    $guests     = (int)($booking['guests']  ?? $booking['guests_count'] ?? 2);
    $rooms      = (int)($booking['rooms']   ?? 1);
    $room_type  = $booking['room_type']  ?? 'Standard Room';
    $g_name     = $booking['guest_name'] ?? ($_SESSION['full_name'] ?? 'Guest');
    $g_email    = $booking['guest_email']?? ($_SESSION['email']     ?? '');
    $g_phone    = $booking['guest_phone']?? '';
    $arrival    = $booking['arrival_time']   ?? '2:00 PM';
    $special    = $booking['special_requests']?? '';
    $amenities  = !empty($booking['hotel']['amenities'])
                    ? array_filter(array_map('trim', explode(',', $booking['hotel']['amenities'])))
                    : ['Free Wi-Fi','Breakfast','Air Conditioning','24/7 Room Service'];
    $gallery_fallback = 'https://images.unsplash.com/photo-1542314831-c6a4d27ce006?w=800&q=80';
  ?>

  <div class="doc-card" id="hotelTicket">
    <!-- Header -->
    <div class="hotel-conf-header">
      <div class="hch-left">
        <h2><?= htmlspecialchars($h_name) ?></h2>
        <div style="color:rgba(255,255,255,.7);font-size:12.5px;margin-top:3px">
          <i class="fas fa-map-marker-alt" style="font-size:11px;margin-right:4px"></i>
          <?= htmlspecialchars(ucfirst($h_city)) ?>, India
        </div>
        <div class="hch-stars"><?= starsHtml($h_stars) ?></div>
        <div style="color:rgba(255,255,255,.6);font-size:11px;margin-top:5px">
          <?= htmlspecialchars($room_type) ?>
        </div>
      </div>
      <div class="hch-right">
        <div class="conf-badge"><i class="fas fa-check-circle"></i> Booking Confirmed</div>
        <div class="th-logo-box" style="display:inline-block">Journey<span style="color:var(--red)">F</span>inder</div>
      </div>
    </div>

    <!-- Hotel Image -->
    <?php if ($h_img): ?>
    <img class="hotel-img-strip" src="<?= htmlspecialchars($h_img) ?>" alt="<?= htmlspecialchars($h_name) ?>"/>
    <?php else: ?>
    <img class="hotel-img-strip" src="<?= $gallery_fallback ?>" alt="Hotel"/>
    <?php endif; ?>

    <!-- Stay Details Grid -->
    <div class="hotel-stay-grid">
      <div class="hsg-cell">
        <div class="hsg-icon">📅</div>
        <div class="hsg-label">Check-in</div>
        <div class="hsg-val"><?= date('d M Y', strtotime($check_in)) ?></div>
        <div class="hsg-sub"><?= date('D', strtotime($check_in)) ?> · From 2:00 PM</div>
      </div>
      <div class="hsg-cell">
        <div class="hsg-icon">📅</div>
        <div class="hsg-label">Check-out</div>
        <div class="hsg-val"><?= date('d M Y', strtotime($check_out)) ?></div>
        <div class="hsg-sub"><?= date('D', strtotime($check_out)) ?> · By 11:00 AM</div>
      </div>
      <div class="hsg-cell">
        <div class="hsg-icon">🌙</div>
        <div class="hsg-label">Duration</div>
        <div class="hsg-val"><?= $nights ?> Night<?= $nights>1?'s':'' ?></div>
        <div class="hsg-sub"><?= $rooms ?> Room<?= $rooms>1?'s':'' ?> · <?= $guests ?> Guest<?= $guests>1?'s':'' ?></div>
      </div>
      <div class="hsg-cell">
        <div class="hsg-icon">🛏️</div>
        <div class="hsg-label">Room Type</div>
        <div class="hsg-val" style="font-size:12px"><?= htmlspecialchars($room_type) ?></div>
        <div class="hsg-sub">✓ Confirmed</div>
      </div>
    </div>

    <!-- Tear Line -->
    <div class="tear-line">
      <div class="tear-circle"></div>
      <div class="tear-dashes"><div class="tear-text">Guest Copy</div></div>
      <div class="tear-circle"></div>
    </div>

    <!-- Guest Details -->
    <div class="guest-details">
      <div class="gd-item">
        <div class="gd-label">Primary Guest</div>
        <div class="gd-val"><?= htmlspecialchars($g_name) ?></div>
      </div>
      <div class="gd-item">
        <div class="gd-label">Email</div>
        <div class="gd-val"><?= htmlspecialchars($g_email) ?></div>
      </div>
      <div class="gd-item">
        <div class="gd-label">Phone</div>
        <div class="gd-val"><?= htmlspecialchars($g_phone) ?: 'Not provided' ?></div>
      </div>
      <div class="gd-item">
        <div class="gd-label">Expected Arrival</div>
        <div class="gd-val"><?= htmlspecialchars($arrival) ?: 'After 2:00 PM' ?></div>
      </div>
      <div class="gd-item">
        <div class="gd-label">Booking Ref</div>
        <div class="gd-val" style="color:var(--blue);font-size:15px;font-weight:900"><?= $ref_number ?></div>
      </div>
      <?php if ($special): ?>
      <div class="gd-item">
        <div class="gd-label">Special Requests</div>
        <div class="gd-val"><?= htmlspecialchars($special) ?></div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Amenities -->
    <?php if (!empty($amenities)): ?>
    <div class="hotel-amenities">
      <div class="ha-title"><i class="fas fa-concierge-bell" style="color:var(--blue)"></i> Included Amenities</div>
      <div class="ha-chips">
        <?php foreach (array_slice($amenities, 0, 8) as $am): if(trim($am)): ?>
        <span class="ha-chip"><?= htmlspecialchars(trim($am)) ?></span>
        <?php endif; endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Barcode + Footer -->
    <div class="barcode-strip">
      <div class="barcode-area">
        <div class="barcode-bars">
          <?php
          srand(crc32($ref_number . 'hotel'));
          for ($i=0;$i<52;$i++) {
              $h = rand(20,48);
              echo "<span style='height:{$h}px'></span>";
          }
          ?>
        </div>
        <div class="barcode-num"><?= $ref_number ?></div>
      </div>
      <div class="qr-placeholder">
        <i class="fas fa-qrcode"></i>
        <span>Show at<br/>front desk</span>
      </div>
      <div class="footer-stamp">
        <div class="fs-note">
          ✓ Present this confirmation (print or digital) at the hotel front desk.<br/>
          ✓ Carry a valid government-issued photo ID for check-in.<br/>
          ✓ Free cancellation until <strong><?= date('d M Y', strtotime($check_in . ' -1 day')) ?></strong>.<br/>
          ✓ Early check-in / late check-out subject to availability.
        </div>
        <div class="fs-hotline"><i class="fas fa-headset"></i> 24/7 Support: 1800-123-4567</div>
      </div>
    </div>

    <!-- Notices -->
    <div class="notices">
      <div class="notices-title"><i class="fas fa-exclamation-circle"></i> Cancellation & Hotel Policy</div>
      <ul>
        <li>Free cancellation until 1 day before check-in date (<?= date('d M Y', strtotime($check_in . ' -1 day')) ?>).</li>
        <li>50% refund for cancellations 24–48 hours before check-in. No refund within 24 hours.</li>
        <li>Smoking may not be permitted in rooms. Please confirm with the hotel directly.</li>
        <li>Hotel may require a security deposit / credit card hold at check-in.</li>
        <li>Pets may not be allowed. Contact the hotel before bringing pets.</li>
      </ul>
    </div>

    <div class="doc-footer">
      <div class="df-left">
        Issued by JourneyFinder &nbsp;·&nbsp; <?= date('d M Y, H:i', strtotime($paid_at)) ?>
        &nbsp;·&nbsp; Ref: <?= $ref_number ?>
      </div>
      <div class="df-right">
        This document is generated electronically and is valid without a physical signature.<br/>
        journeyfinder.com &nbsp;·&nbsp; support@journeyfinder.com
      </div>
    </div>
  </div><!-- /hotelTicket -->

  <?php endif; ?>

  <!-- ── PAYMENT RECEIPT ── -->
  <div class="receipt-card">
    <div class="rc-hdr">
      <i class="fas fa-receipt"></i>
      <h3>Payment Receipt</h3>
    </div>
    <div class="rc-body">
      <div class="rc-item">
        <div class="rc-label">Transaction ID</div>
        <div class="rc-val blue"><?= htmlspecialchars($txn_id) ?></div>
      </div>
      <div class="rc-item">
        <div class="rc-label">Payment Method</div>
        <div class="rc-val"><?= ucfirst(str_replace('_',' ', $pay_method)) ?></div>
      </div>
      <div class="rc-item">
        <div class="rc-label">Payment Status</div>
        <div class="rc-val green">✓ Successful</div>
      </div>
      <div class="rc-item">
        <div class="rc-label">Date & Time</div>
        <div class="rc-val"><?= date('d M Y, H:i', strtotime($paid_at)) ?></div>
      </div>
      <div class="rc-item">
        <div class="rc-label">Booking Type</div>
        <div class="rc-val"><?= ucfirst($type) ?> Booking</div>
      </div>
      <div class="rc-item">
        <div class="rc-label">Booking Reference</div>
        <div class="rc-val blue" style="font-size:15px;font-weight:900"><?= $ref_number ?></div>
      </div>
    </div>
    <div class="rc-total-row">
      <div>
        <div class="rc-total-label">Amount Paid</div>
        <div style="font-size:11px;color:var(--t3)">Inclusive of all taxes &amp; fees</div>
      </div>
      <div class="rc-total-val">₹<?= number_format($amount, 0) ?></div>
    </div>
  </div>

  <!-- ── BOTTOM ACTIONS ── -->
  <div class="bottom-actions">
    <button class="ba-btn ba-success" onclick="downloadPDF()">
      <i class="fas fa-download"></i>
      Download PDF
    </button>
    <button class="ba-btn ba-outline" onclick="window.print()">
      <i class="fas fa-print"></i>
      Print / Save as PDF
    </button>
    <a href="dashboard.php" class="ba-btn ba-grey">
      <i class="fas fa-th-large"></i>
      My Bookings
    </a>
    <a href="index.php" class="ba-btn ba-grey">
      <i class="fas fa-search"></i>
      Book Another
    </a>
  </div>

</div><!-- /page -->

<!-- html2pdf library for client-side PDF generation -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
// Copy ref to clipboard
function copyRef(ref) {
  navigator.clipboard.writeText(ref).then(() => {
    const el = document.querySelector('.ref-val');
    const orig = el.textContent;
    el.textContent = '✓ Copied!';
    el.style.background = 'rgba(255,255,255,.4)';
    setTimeout(() => { el.textContent = orig; el.style.background = ''; }, 2000);
  });
}

// Download as PDF using html2pdf.js
function downloadPDF() {
  const type     = '<?= $type ?>';
  const ref      = '<?= $ref_number ?>';
  const docEl    = document.getElementById(type === 'flight' ? 'flightTicket' : 'hotelTicket');
  const filename = type === 'flight'
    ? `JourneyFinder_ETicket_${ref}.pdf`
    : `JourneyFinder_HotelConfirmation_${ref}.pdf`;

  const btn = document.querySelector('.btn-download');
  const origText = btn.innerHTML;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF…';
  btn.disabled  = true;

  const opt = {
    margin:       [8, 8, 8, 8],
    filename:     filename,
    image:        { type: 'jpeg', quality: 0.98 },
    html2canvas:  { scale: 2, useCORS: true, logging: false },
    jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' },
    pagebreak:    { mode: ['avoid-all', 'css', 'legacy'] }
  };

  html2pdf()
    .set(opt)
    .from(docEl)
    .save()
    .then(() => {
      btn.innerHTML = origText;
      btn.disabled  = false;
    })
    .catch(err => {
      console.error(err);
      btn.innerHTML = origText;
      btn.disabled  = false;
      alert('PDF generation failed. Use Print → Save as PDF instead.');
    });
}
</script>
</body>
</html>