<?php
// ── ALWAYS load db.php FIRST — gives us $conn, isLoggedIn(), clean(), etc.
require_once 'db.php';
requireLogin();

// ── GET params
$hotel_id  = isset($_GET['hotel_id'])  ? (int)$_GET['hotel_id']           : 0;
$room_id   = isset($_GET['room_id'])   ? (int)$_GET['room_id']            : 0;
$check_in  = isset($_GET['check_in'])  ? clean($conn, $_GET['check_in'])  : date('Y-m-d', strtotime('+1 day'));
$check_out = isset($_GET['check_out']) ? clean($conn, $_GET['check_out']) : date('Y-m-d', strtotime('+3 days'));
$guests    = isset($_GET['guests'])    ? (int)$_GET['guests']              : 2;
$rooms_n   = isset($_GET['rooms'])     ? (int)$_GET['rooms']              : 1;

if (!$hotel_id) { header("Location: stay_results.php"); exit(); }

// ── Fetch hotel using $conn (MySQLi — no PDO used anywhere)
$h_res = $conn->query("SELECT * FROM hotels WHERE id = $hotel_id");
$hotel = ($h_res && $h_res->num_rows > 0) ? $h_res->fetch_assoc() : null;
if (!$hotel) { header("Location: stay_results.php"); exit(); }

// ── Fetch room if specified
$room = null;
if ($room_id) {
    $r_res = $conn->query("SELECT * FROM rooms WHERE id = $room_id AND hotel_id = $hotel_id");
    $room  = ($r_res && $r_res->num_rows > 0) ? $r_res->fetch_assoc() : null;
}

// ── Set page vars BEFORE header.php outputs HTML
$page_title = "Book — " . $hotel['name'];
$active_tab = 'hotels';
$nights     = max(1, (int)((strtotime($check_out) - strtotime($check_in)) / 86400));

// ── Price calculations (pure PHP, no DB needed)
$price_per_night = $room ? (float)$room['price_per_night'] : (float)$hotel['base_price'];
$base_price      = $price_per_night * $nights * $rooms_n;
$taxes           = $base_price * 0.12;
$add_breakfast   = 0;
$add_extra_bed   = 0;

// ── Handle POST (form submission → save to session → redirect to checkout)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $meal_plan     = clean($conn, $_POST['meal_plan'] ?? 'EP');
    $meal_prices   = ['EP'=>0, 'CP'=>350, 'MAP'=>850, 'AP'=>1400];
    $meal_names    = ['EP'=>'Room Only', 'CP'=>'Continental Plan (Breakfast)', 'MAP'=>'Modified American Plan (B+D)', 'AP'=>'American Plan (All Meals)'];
    $meal_cost     = ($meal_prices[$meal_plan] ?? 0) * $guests * $nights;
    $add_extra_bed = isset($_POST['add_extra_bed']) ? (800 * $rooms_n * $nights) : 0;
    $add_welcome   = isset($_POST['add_welcome'])   ? 999 : 0;
    $add_transfer  = isset($_POST['add_airport_transfer']) ? 1499 : 0;
    $grand_total   = $base_price + $taxes + $meal_cost + $add_extra_bed + $add_welcome + $add_transfer;

    $_SESSION['hotel_booking'] = [
        'hotel_id'         => $hotel_id,
        'hotel'            => $hotel,
        'room_id'          => $room_id,
        'room_type'        => $room ? $room['room_type'] : 'Standard Room',
        'check_in'         => $check_in,
        'check_out'        => $check_out,
        'guests'           => $guests,
        'rooms'            => $rooms_n,
        'nights'           => $nights,
        'price_per_night'  => $price_per_night,
        'base_price'       => $base_price,
        'taxes'            => $taxes,
        'meal_plan'        => $meal_plan,
        'meal_plan_name'   => $meal_names[$meal_plan] ?? 'Room Only',
        'meal_cost'        => $meal_cost,
        'add_extra_bed'    => $add_extra_bed,
        'add_welcome'      => $add_welcome,
        'add_transfer'     => $add_transfer,
        'grand_total'      => $grand_total,
        'guest_name'       => clean($conn, $_POST['guest_name']   ?? ''),
        'guest_email'      => clean($conn, $_POST['guest_email']  ?? ''),
        'guest_phone'      => clean($conn, $_POST['guest_phone']  ?? ''),
        'special_requests' => clean($conn, $_POST['special_req']  ?? ''),
        'arrival_time'     => clean($conn, $_POST['arrival_time'] ?? ''),
    ];
    header("Location: checkout.php?type=hotel");
    exit();
}

// ── Amenities list
$amenities = array_filter(array_map('trim', explode(',', $hotel['amenities'] ?? '')));

// ── Gallery images
$gallery = [
    'https://images.unsplash.com/photo-1542314831-c6a4d27ce006?w=800&q=80',
    'https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=800&q=80',
    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&q=80',
];
$hotel_img = !empty($hotel['primary_image']) ? $hotel['primary_image'] : $gallery[0];

function starsSmall(float $r): string {
    $o = '';
    for ($i = 1; $i <= 5; $i++)
        $o .= ($i <= $r)
            ? '<i class="fas fa-star" style="color:#fbbf24"></i>'
            : '<i class="far fa-star" style="color:#e0e0e0"></i>';
    return $o;
}

// ── NOW include header (outputs HTML — must come after all PHP logic above)
require_once 'header.php';
?>
<style>
/* ── PAGE ── */
.co-wrap{max-width:1200px;margin:0 auto;padding:20px 20px 50px}
.breadcrumb{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--t3);margin-bottom:16px;flex-wrap:wrap}
.breadcrumb a{color:var(--blue);font-weight:700}.breadcrumb a:hover{text-decoration:underline}
.breadcrumb i{font-size:10px}

/* PROGRESS */
.progress-bar-pg{background:#fff;border-bottom:1px solid var(--border);padding:14px 0;margin-bottom:0}
.pb-inner{max-width:1200px;margin:0 auto;padding:0 20px;display:flex;align-items:center;justify-content:center}
.pb-step{display:flex;align-items:center;gap:8px}
.pb-circle{width:30px;height:30px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:900;color:var(--t3);background:#fff}
.pb-circle.done{background:var(--green);border-color:var(--green);color:#fff}
.pb-circle.active{background:var(--blue);border-color:var(--blue);color:#fff}
.pb-label{font-size:11.5px;font-weight:700;color:var(--t3)}
.pb-label.active{color:var(--blue)}.pb-label.done{color:var(--green)}
.pb-line{width:70px;height:2px;background:var(--border);margin:0 8px}
.pb-line.done{background:var(--green)}

/* GRID */
.co-grid{display:grid;grid-template-columns:1fr 340px;gap:22px;align-items:flex-start;margin-top:22px}
.co-main{display:flex;flex-direction:column;gap:18px}
.co-side{display:flex;flex-direction:column;gap:14px;position:sticky;top:72px}

/* CARD */
.c-card{background:#fff;border-radius:var(--radius-lg,14px);box-shadow:var(--sh,0 2px 12px rgba(0,0,0,.08));overflow:hidden}
.c-card-hdr{padding:15px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.c-card-ico{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.c-card-hdr h3{font-size:14.5px;font-weight:900;color:var(--t1,#333)}
.c-card-hdr p{font-size:11.5px;color:var(--t3,#999);margin-top:1px}
.c-card-body{padding:20px}

/* HOTEL SUMMARY */
.hotel-summ{display:flex;gap:16px;align-items:flex-start}
.hs-img{width:100px;height:80px;border-radius:10px;object-fit:cover;flex-shrink:0}
.hs-stars{font-size:11px;color:#fbbf24;display:flex;gap:2px;margin-bottom:4px}
.hs-name{font-size:15px;font-weight:900;color:var(--t1,#333);margin-bottom:4px}
.hs-city{font-size:12px;color:var(--t3,#999);display:flex;align-items:center;gap:4px}
.hs-city i{color:var(--blue);font-size:11px}
.hs-badges{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.hs-badge{font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:8px;background:#f0f2f5;color:#555}

/* STAY INFO ROW */
.stay-info-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;padding:14px 20px;background:#f8f9fa;border-top:1px solid var(--border)}
.si-item{text-align:center}
.si-label{font-size:10px;color:var(--t3,#999);font-weight:900;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px}
.si-val{font-size:14px;font-weight:900;color:var(--t1,#333)}
.si-sub{font-size:11px;color:var(--t3,#999)}

/* FORM */
.form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.f-group{display:flex;flex-direction:column;gap:5px}
.f-group label{font-size:11px;font-weight:900;color:var(--t3,#999);text-transform:uppercase;letter-spacing:.5px}
.f-control{border:1.5px solid var(--border,#e0e0e8);border-radius:9px;padding:11px 13px;font-size:14px;color:var(--t1,#333);transition:.15s;width:100%;font-family:'Lato',sans-serif;background:#fff}
.f-control:focus{border-color:var(--blue);outline:none;box-shadow:0 0 0 3px rgba(0,140,255,.08)}
.f-control.error{border-color:var(--red,#e74c3c)}
.f-hint{font-size:10.5px;color:var(--t3,#999)}

/* MEAL PLAN GRID */
.meal-plan-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:14px}
.mp-card{border:2px solid var(--border);border-radius:13px;padding:16px 14px;cursor:pointer;transition:all .2s;position:relative;background:#fff;display:flex;flex-direction:column;gap:6px}
.mp-card:hover{border-color:var(--blue);box-shadow:0 4px 16px rgba(0,140,255,.1);transform:translateY(-2px)}
.mp-card.on{border-color:var(--blue);background:linear-gradient(135deg,#f0f7ff,#e8f2ff);box-shadow:0 4px 18px rgba(0,140,255,.15)}
.mp-badge{display:inline-block;background:var(--blue);color:#fff;font-size:11px;font-weight:900;padding:3px 10px;border-radius:8px;letter-spacing:.5px;margin-bottom:4px}
.mp-icon{font-size:26px;margin-bottom:2px}
.mp-name{font-size:13px;font-weight:900;color:var(--t1,#333)}
.mp-short{font-size:11px;font-weight:700;color:var(--blue)}
.mp-desc{font-size:11px;color:var(--t3,#999);line-height:1.5;flex:1}
.mp-meals{display:flex;gap:4px;flex-wrap:wrap;margin:4px 0}
.mp-meal-chip{font-size:10px;font-weight:700;padding:2px 7px;border-radius:7px}
.mp-meal-chip.yes{background:#e8f5e9;color:#2e7d32}
.mp-meal-chip.no{background:#f5f5f5;color:#bbb}
.mp-price{font-size:14px;font-weight:900;color:var(--blue)}
.mp-per{font-size:10px;color:var(--t3,#999)}
.mp-sel-ring{position:absolute;top:10px;right:10px;width:20px;height:20px;border-radius:50%;border:2px solid var(--border);transition:.2s;display:flex;align-items:center;justify-content:center}
.mp-card.on .mp-sel-ring{background:var(--blue);border-color:var(--blue)}
.mp-card.on .mp-sel-ring::after{content:'✓';font-size:11px;color:#fff;font-weight:900}
.mp-explainer{background:#f0f7ff;border-radius:9px;padding:11px 14px;font-size:12.5px;color:var(--t2,#555);line-height:1.6;display:flex;align-items:flex-start;gap:8px}
.mp-explainer i{margin-top:2px;flex-shrink:0}

/* ADD-ONS */
.addon-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
.ao-card{border:1.5px solid var(--border);border-radius:12px;padding:14px;cursor:pointer;transition:.18s;display:flex;flex-direction:column;gap:8px}
.ao-card:hover{border-color:var(--blue);background:#fafcff}
.ao-card.on{border-color:var(--blue);background:#f0f7ff}
.ao-icon{font-size:24px}
.ao-name{font-size:13px;font-weight:900;color:var(--t1,#333)}
.ao-desc{font-size:11px;color:var(--t3,#999);line-height:1.5}
.ao-price{font-size:13px;font-weight:900;color:var(--blue)}
.ao-chk{width:20px;height:20px;border-radius:50%;border:2px solid var(--border);margin-left:auto;display:flex;align-items:center;justify-content:center;transition:.15s;align-self:flex-start}
.ao-card.on .ao-chk{background:var(--blue);border-color:var(--blue)}
.ao-card.on .ao-chk::after{content:'✓';font-size:11px;color:#fff;font-weight:900}

/* POLICY BOX */
.policy-box{background:#fff8e1;border:1px solid #ffe082;border-radius:10px;padding:14px 16px}
.policy-box h4{font-size:13px;font-weight:900;color:var(--t1,#333);margin-bottom:8px;display:flex;align-items:center;gap:6px}
.policy-box ul{padding-left:18px;display:flex;flex-direction:column;gap:5px}
.policy-box li{font-size:12.5px;color:#555;line-height:1.5}

/* PRICE SUMMARY CARD */
.ps-card{background:#fff;border-radius:14px;box-shadow:var(--sh);overflow:hidden}
.ps-hdr{background:linear-gradient(135deg,#003580,#005ecb);padding:16px 18px}
.ps-hdr h3{color:#fff;font-size:14px;font-weight:900}
.ps-hdr p{color:rgba(255,255,255,.7);font-size:11.5px;margin-top:2px}
.ps-body{padding:16px 18px;display:flex;flex-direction:column;gap:9px}
.ps-row{display:flex;justify-content:space-between;font-size:12.5px}
.ps-label{color:#555;display:flex;align-items:center;gap:5px}
.ps-label i{color:#999;font-size:10px}
.ps-val{font-weight:700;color:var(--t1,#333)}
.ps-val.green{color:var(--green,#2ca84c)}
.ps-divider{border:none;border-top:1px dashed var(--border);margin:3px 0}
.ps-total{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;background:#f0f7ff;border-top:2px solid var(--blue)}
.ps-total-lbl{font-size:14px;font-weight:900;color:var(--t1,#333)}
.ps-total-val{font-size:22px;font-weight:900;color:var(--blue)}

/* CTA */
.btn-proceed{width:100%;background:linear-gradient(135deg,#f26522,#ff9500);color:#fff;border-radius:12px;padding:16px;font-size:16px;font-weight:900;text-transform:uppercase;letter-spacing:.5px;box-shadow:0 6px 20px rgba(242,101,34,.35);transition:.22s;display:flex;align-items:center;justify-content:center;gap:9px;border:none;cursor:pointer;font-family:'Lato',sans-serif}
.btn-proceed:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(242,101,34,.45)}

/* TRUST */
.trust-pills{display:flex;flex-direction:column;gap:7px;padding:16px 18px;background:#fff;border-radius:14px;box-shadow:var(--sh)}
.trust-pill{display:flex;align-items:center;gap:8px;font-size:12px;color:#555}
.trust-pill i{color:var(--green,#2ca84c);font-size:13px;width:16px}

@media(max-width:960px){.co-grid{grid-template-columns:1fr}.co-side{position:static}}
@media(max-width:600px){.form-grid-2{grid-template-columns:1fr}.stay-info-row{grid-template-columns:1fr 1fr}.addon-row{grid-template-columns:1fr}.meal-plan-grid{grid-template-columns:1fr 1fr}}
</style>

<!-- PROGRESS BAR -->
<div class="progress-bar-pg">
  <div class="pb-inner">
    <div class="pb-step"><div class="pb-circle done"><i class="fas fa-check"></i></div><span class="pb-label done">Search</span></div>
    <div class="pb-line done"></div>
    <div class="pb-step"><div class="pb-circle done"><i class="fas fa-check"></i></div><span class="pb-label done">Hotel Details</span></div>
    <div class="pb-line done"></div>
    <div class="pb-step"><div class="pb-circle active">3</div><span class="pb-label active">Guest Info</span></div>
    <div class="pb-line"></div>
    <div class="pb-step"><div class="pb-circle">4</div><span class="pb-label">Payment</span></div>
    <div class="pb-line"></div>
    <div class="pb-step"><div class="pb-circle">5</div><span class="pb-label">Confirmed</span></div>
  </div>
</div>

<div class="co-wrap">
  <!-- Breadcrumb -->
  <div class="breadcrumb">
    <a href="index.php">Home</a><i class="fas fa-chevron-right"></i>
    <a href="stay_results.php?city=<?= urlencode($hotel['city']) ?>">Hotels</a><i class="fas fa-chevron-right"></i>
    <a href="stay_details.php?id=<?= $hotel_id ?>&check_in=<?= $check_in ?>&check_out=<?= $check_out ?>&guests=<?= $guests ?>"><?= htmlspecialchars($hotel['name']) ?></a>
    <i class="fas fa-chevron-right"></i><span>Guest Details</span>
  </div>

  <form method="POST" id="coForm" onsubmit="return validateCO()">
  <div class="co-grid">

    <!-- MAIN COLUMN -->
    <div class="co-main">

      <!-- Hotel Summary Card -->
      <div class="c-card">
        <div class="c-card-hdr">
          <div class="c-card-ico" style="background:#e3f2fd;color:#1565c0"><i class="fas fa-hotel"></i></div>
          <div><h3>Your Stay</h3><p>Review your booking details before proceeding</p></div>
        </div>
        <div class="c-card-body">
          <div class="hotel-summ">
            <img class="hs-img" src="<?= htmlspecialchars($hotel_img) ?>" alt="<?= htmlspecialchars($hotel['name']) ?>"/>
            <div>
              <div class="hs-stars"><?= starsSmall((float)$hotel['star_rating']) ?>
                <span style="font-size:11.5px;color:#555;margin-left:5px;font-weight:700"><?= $hotel['star_rating'] ?>/5</span>
              </div>
              <div class="hs-name"><?= htmlspecialchars($hotel['name']) ?></div>
              <div class="hs-city"><i class="fas fa-map-marker-alt"></i><?= htmlspecialchars(ucfirst($hotel['city'])) ?>, India</div>
              <?php if ($room): ?>
              <div class="hs-badges"><span class="hs-badge"><i class="fas fa-door-open"></i> <?= htmlspecialchars($room['room_type']) ?></span></div>
              <?php endif; ?>
              <?php if (!empty($amenities)): ?>
              <div class="hs-badges">
                <?php foreach (array_slice($amenities, 0, 4) as $am): if (trim($am)): ?>
                <span class="hs-badge"><?= htmlspecialchars(trim($am)) ?></span>
                <?php endif; endforeach; ?>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="stay-info-row">
          <div class="si-item">
            <div class="si-label">Check-in</div>
            <div class="si-val"><?= date('d M', strtotime($check_in)) ?></div>
            <div class="si-sub"><?= date('D', strtotime($check_in)) ?> · 2:00 PM</div>
          </div>
          <div class="si-item">
            <div class="si-label">Check-out</div>
            <div class="si-val"><?= date('d M', strtotime($check_out)) ?></div>
            <div class="si-sub"><?= date('D', strtotime($check_out)) ?> · 11:00 AM</div>
          </div>
          <div class="si-item">
            <div class="si-label">Duration</div>
            <div class="si-val"><?= $nights ?></div>
            <div class="si-sub">Night<?= $nights > 1 ? 's' : '' ?></div>
          </div>
          <div class="si-item">
            <div class="si-label">Guests · Rooms</div>
            <div class="si-val"><?= $guests ?> · <?= $rooms_n ?></div>
            <div class="si-sub">Guests · Rooms</div>
          </div>
        </div>
      </div>

      <!-- Guest Details Form -->
      <div class="c-card">
        <div class="c-card-hdr">
          <div class="c-card-ico" style="background:#e8f5e9;color:#2e7d32"><i class="fas fa-user"></i></div>
          <div><h3>Primary Guest Details</h3><p>Details of the main guest checking in</p></div>
        </div>
        <div class="c-card-body">
          <div class="form-grid-2" style="margin-bottom:14px">
            <div class="f-group">
              <label>Full Name *</label>
              <input class="f-control" type="text" name="guest_name"
                     value="<?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>"
                     required placeholder="As on ID proof"/>
            </div>
            <div class="f-group">
              <label>Email Address *</label>
              <input class="f-control" type="email" name="guest_email"
                     value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>"
                     required placeholder="Confirmation sent here"/>
            </div>
          </div>
          <div class="form-grid-2" style="margin-bottom:14px">
            <div class="f-group">
              <label>Phone Number *</label>
              <input class="f-control" type="tel" name="guest_phone" required placeholder="+91 98765 43210"/>
            </div>
            <div class="f-group">
              <label>Expected Arrival Time</label>
              <select class="f-control" name="arrival_time">
                <option value="">-- Select --</option>
                <?php foreach (['12:00 PM','1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM','6:00 PM','7:00 PM','8:00 PM','9:00 PM','10:00 PM','After midnight'] as $t): ?>
                <option value="<?= $t ?>"><?= $t ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="f-group">
            <label>Special Requests <span style="text-transform:none;letter-spacing:0;font-size:10px;color:var(--t3,#999)">(optional)</span></label>
            <textarea class="f-control" name="special_req" rows="3"
                      placeholder="High floor, extra pillows, anniversary decoration, late check-in…"
                      style="resize:vertical"></textarea>
            <span class="f-hint">Requests are subject to availability. We'll pass these to the hotel.</span>
          </div>
        </div>
      </div>

      <!-- ── MEAL PLAN SELECTOR (EP / CP / MAP / AP) ── -->
      <div class="c-card">
        <div class="c-card-hdr">
          <div class="c-card-ico" style="background:#e8f5e9;color:#2e7d32"><i class="fas fa-utensils"></i></div>
          <div><h3>Choose Meal Plan</h3><p>Select the dining package that suits your stay</p></div>
        </div>
        <div class="c-card-body">
          <input type="hidden" name="meal_plan" id="mealPlanInput" value="EP"/>
          <div class="meal-plan-grid">

            <div class="mp-card on" onclick="selectMealPlan(this,'EP',0)" data-price="0">
              <div class="mp-badge">EP</div>
              <div class="mp-icon">🏨</div>
              <div class="mp-name">European Plan</div>
              <div class="mp-short">Room Only</div>
              <div class="mp-desc">Just the room — no meals included. Dine at your own choice.</div>
              <div class="mp-meals">
                <span class="mp-meal-chip no">✕ Breakfast</span>
                <span class="mp-meal-chip no">✕ Lunch</span>
                <span class="mp-meal-chip no">✕ Dinner</span>
              </div>
              <div class="mp-price">Included</div>
              <div class="mp-sel-ring"></div>
            </div>

            <div class="mp-card" onclick="selectMealPlan(this,'CP',<?= 350*$guests*$nights ?>)" data-price="<?= 350*$guests*$nights ?>">
              <div class="mp-badge" style="background:#1565c0">CP</div>
              <div class="mp-icon">☕</div>
              <div class="mp-name">Continental Plan</div>
              <div class="mp-short">Breakfast Included</div>
              <div class="mp-desc">Start your morning right with a continental or buffet breakfast daily.</div>
              <div class="mp-meals">
                <span class="mp-meal-chip yes">✓ Breakfast</span>
                <span class="mp-meal-chip no">✕ Lunch</span>
                <span class="mp-meal-chip no">✕ Dinner</span>
              </div>
              <div class="mp-price">+₹<?= number_format(350*$guests*$nights,0) ?></div>
              <div class="mp-per">(₹350/guest/night)</div>
              <div class="mp-sel-ring"></div>
            </div>

            <div class="mp-card" onclick="selectMealPlan(this,'MAP',<?= 850*$guests*$nights ?>)" data-price="<?= 850*$guests*$nights ?>">
              <div class="mp-badge" style="background:#e65100">MAP</div>
              <div class="mp-icon">🍽️</div>
              <div class="mp-name">Modified American Plan</div>
              <div class="mp-short">Breakfast + Dinner</div>
              <div class="mp-desc">A hearty breakfast and a 3-course dinner included every day.</div>
              <div class="mp-meals">
                <span class="mp-meal-chip yes">✓ Breakfast</span>
                <span class="mp-meal-chip no">✕ Lunch</span>
                <span class="mp-meal-chip yes">✓ Dinner</span>
              </div>
              <div class="mp-price">+₹<?= number_format(850*$guests*$nights,0) ?></div>
              <div class="mp-per">(₹850/guest/night)</div>
              <div class="mp-sel-ring"></div>
            </div>

            <div class="mp-card" onclick="selectMealPlan(this,'AP',<?= 1400*$guests*$nights ?>)" data-price="<?= 1400*$guests*$nights ?>">
              <div class="mp-badge" style="background:#6a1b9a">AP</div>
              <div class="mp-icon">🍱</div>
              <div class="mp-name">American Plan</div>
              <div class="mp-short">All 3 Meals Daily</div>
              <div class="mp-desc">Full board — breakfast, lunch and dinner all included every day.</div>
              <div class="mp-meals">
                <span class="mp-meal-chip yes">✓ Breakfast</span>
                <span class="mp-meal-chip yes">✓ Lunch</span>
                <span class="mp-meal-chip yes">✓ Dinner</span>
              </div>
              <div class="mp-price">+₹<?= number_format(1400*$guests*$nights,0) ?></div>
              <div class="mp-per">(₹1,400/guest/night)</div>
              <div class="mp-sel-ring"></div>
            </div>

          </div><!-- /meal-plan-grid -->

          <!-- What's included explainer -->
          <div class="mp-explainer" id="mpExplainer">
            <i class="fas fa-info-circle" style="color:var(--blue)"></i>
            <span id="mpExplainerText"><strong>EP (Room Only)</strong> — You're free to explore local restaurants. No meals included in the booking price.</span>
          </div>
        </div>
      </div>

      <!-- ── EXTRA ADD-ONS ── -->
      <div class="c-card">
        <div class="c-card-hdr">
          <div class="c-card-ico" style="background:#fff8e1;color:#f57f17"><i class="fas fa-plus-circle"></i></div>
          <div><h3>Extra Add-ons</h3><p>Make your stay extra special</p></div>
        </div>
        <div class="c-card-body">
          <div class="addon-row">
            <div class="ao-card" onclick="toggleAddon(this,'add_extra_bed')">
              <input type="checkbox" name="add_extra_bed" id="add_extra_bed" style="display:none"/>
              <div class="ao-icon">🛏️</div>
              <div class="ao-name">Extra Bed</div>
              <div class="ao-desc">Additional bed with fresh linen for each room booked</div>
              <div class="ao-price">+₹<?= number_format(800 * $rooms_n * $nights, 0) ?></div>
              <div class="ao-chk"></div>
            </div>
            <div class="ao-card" onclick="toggleAddon(this,'add_welcome')">
              <input type="checkbox" name="add_welcome" id="add_welcome" style="display:none"/>
              <div class="ao-icon">🍾</div>
              <div class="ao-name">Welcome Package</div>
              <div class="ao-desc">Champagne, fresh flowers &amp; Belgian chocolates on arrival</div>
              <div class="ao-price">+₹999</div>
              <div class="ao-chk"></div>
            </div>
            <div class="ao-card" onclick="toggleAddon(this,'add_airport_transfer')">
              <input type="checkbox" name="add_airport_transfer" id="add_airport_transfer" style="display:none"/>
              <div class="ao-icon">🚗</div>
              <div class="ao-name">Airport Transfer</div>
              <div class="ao-desc">One-way AC cab pickup/drop from nearest airport</div>
              <div class="ao-price">+₹1,499</div>
              <div class="ao-chk"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Cancellation Policy -->
      <div class="policy-box">
        <h4><i class="fas fa-info-circle" style="color:#f57f17"></i> Cancellation Policy</h4>
        <ul>
          <li>Free cancellation until <strong><?= date('d M Y', strtotime($check_in . ' -1 day')) ?></strong> (1 day before check-in)</li>
          <li>50% refund for cancellations 24–48 hours before check-in</li>
          <li>No refund for cancellations within 24 hours of check-in</li>
          <li>No-show will be charged the full booking amount</li>
        </ul>
      </div>

    </div><!-- /co-main -->

    <!-- SIDE COLUMN -->
    <div class="co-side">

      <!-- Price Summary -->
      <div class="ps-card">
        <div class="ps-hdr">
          <h3><i class="fas fa-receipt"></i> &nbsp;Price Summary</h3>
          <p><?= $nights ?> night<?= $nights > 1 ? 's' : '' ?> · <?= $guests ?> guest<?= $guests > 1 ? 's' : '' ?> · <?= $rooms_n ?> room<?= $rooms_n > 1 ? 's' : '' ?></p>
        </div>
        <div class="ps-body">
          <div class="ps-row">
            <span class="ps-label"><i class="fas fa-moon"></i> ₹<?= number_format($price_per_night, 0) ?>/night × <?= $nights ?> night<?= $nights > 1 ? 's' : '' ?></span>
            <span class="ps-val">₹<?= number_format($price_per_night * $nights, 0) ?></span>
          </div>
          <?php if ($rooms_n > 1): ?>
          <div class="ps-row">
            <span class="ps-label"><i class="fas fa-door-open"></i> × <?= $rooms_n ?> rooms</span>
            <span class="ps-val">₹<?= number_format($base_price, 0) ?></span>
          </div>
          <?php endif; ?>
          <div class="ps-row">
            <span class="ps-label"><i class="fas fa-file-invoice"></i> Taxes &amp; Fees (12%)</span>
            <span class="ps-val">₹<?= number_format($taxes, 0) ?></span>
          </div>
          <hr class="ps-divider"/>
          <div class="ps-row" id="ps-meal-row" style="display:none">
            <span class="ps-label" style="color:var(--blue)"><i class="fas fa-utensils"></i> <span id="ps-meal-label">Meal Plan</span></span>
            <span class="ps-val" style="color:var(--blue)" id="ps-meal-val">₹0</span>
          </div>
          <div class="ps-row" id="ps-bed-row" style="display:none">
            <span class="ps-label" style="color:var(--blue)"><i class="fas fa-bed"></i> Extra bed</span>
            <span class="ps-val" style="color:var(--blue)">₹<?= number_format(800 * $rooms_n * $nights, 0) ?></span>
          </div>
        </div>
        <div class="ps-total">
          <div>
            <div class="ps-total-lbl">Total Amount</div>
            <div style="font-size:11px;color:var(--t3,#999)">Inclusive of all taxes</div>
          </div>
          <div class="ps-total-val" id="grandTotalDisplay">₹<?= number_format($base_price + $taxes, 0) ?></div>
        </div>
      </div>

      <!-- Proceed Button -->
      <button type="submit" class="btn-proceed">
        <i class="fas fa-lock"></i> Proceed to Payment
      </button>

      <!-- Trust Points -->
      <div class="trust-pills">
        <div class="trust-pill"><i class="fas fa-check-circle"></i> Instant booking confirmation</div>
        <div class="trust-pill"><i class="fas fa-shield-alt"></i> Secure &amp; encrypted payment</div>
        <div class="trust-pill"><i class="fas fa-headset"></i> 24/7 customer support</div>
        <div class="trust-pill"><i class="fas fa-undo"></i> Free cancellation (check policy)</div>
        <div class="trust-pill"><i class="fas fa-tag"></i> Best price guarantee</div>
      </div>
    </div><!-- /co-side -->

  </div><!-- /co-grid -->
  </form>
</div><!-- /co-wrap -->

<script>
const baseAmt  = <?= $base_price + $taxes ?>;
const bedAmt   = <?= 800 * $rooms_n * $nights ?>;
const perGuestNight = <?= $guests * $nights ?>;
let mealCost = 0, extras = { bed: false };

const MP_INFO = {
  EP:  { name:'EP — Room Only',                price:0,    text:'<strong>EP (Room Only)</strong> — No meals included. Explore local restaurants at your own leisure.' },
  CP:  { name:'CP — Breakfast Included',       price:350,  text:'<strong>CP (Continental Plan)</strong> — Daily breakfast included for all guests. A great way to start your mornings.' },
  MAP: { name:'MAP — Breakfast + Dinner',      price:850,  text:'<strong>MAP (Modified American Plan)</strong> — Breakfast and a 3-course dinner included every day for all guests.' },
  AP:  { name:'AP — All 3 Meals Daily',        price:1400, text:'<strong>AP (American Plan)</strong> — Full board: breakfast, lunch and dinner included daily for all guests. Best value for resort stays.' },
};

function selectMealPlan(card, plan, cost) {
  document.querySelectorAll('.mp-card').forEach(c => c.classList.remove('on'));
  card.classList.add('on');
  document.getElementById('mealPlanInput').value = plan;
  mealCost = cost;
  // Update sidebar
  const row = document.getElementById('ps-meal-row');
  if (cost > 0) {
    row.style.display = 'flex';
    document.getElementById('ps-meal-label').textContent = MP_INFO[plan].name;
    document.getElementById('ps-meal-val').textContent   = '₹' + cost.toLocaleString('en-IN');
  } else {
    row.style.display = 'none';
  }
  // Update explainer
  document.getElementById('mpExplainerText').innerHTML = MP_INFO[plan].text;
  updateTotal();
}

function toggleAddon(card, name) {
  card.classList.toggle('on');
  const cb = document.getElementById(name);
  if (cb) cb.checked = card.classList.contains('on');
  if (name === 'add_extra_bed') {
    extras.bed = card.classList.contains('on');
    document.getElementById('ps-bed-row').style.display = extras.bed ? 'flex' : 'none';
  }
  updateTotal();
}

function updateTotal() {
  let total = baseAmt + mealCost;
  if (extras.bed) total += bedAmt;
  document.getElementById('grandTotalDisplay').textContent =
    '₹' + Math.round(total).toLocaleString('en-IN');
}

function validateCO() {
  let ok = true;
  document.querySelectorAll('.f-control[required]').forEach(inp => {
    inp.classList.remove('error');
    if (!inp.value.trim()) { inp.classList.add('error'); ok = false; }
  });
  if (!ok) {
    jfToast('Please fill all required fields', 'error');
    document.querySelector('.f-control.error')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  return ok;
}
</script>

<?php require_once 'footer.php'; ?>