<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'db.php';

// Helper function used in the HTML below
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// ── Collect search params from GET (sent by index.php SEARCH form)
$from      = trim($_GET['from'] ?? '');
$to        = trim($_GET['to'] ?? '');
$dep_date  = trim($_GET['dep_date'] ?? date('Y-m-d'));
$ret_date  = trim($_GET['ret_date'] ?? '');
$trip_type = trim($_GET['trip_type'] ?? 'one_way');
$adults    = (int)($_GET['adults'] ?? 1);
$children  = (int)($_GET['children'] ?? 0);
$cabin     = trim($_GET['cabin'] ?? 'Economy/Premium Economy');
$fare_type = trim($_GET['fare_type'] ?? 'regular');

// Sort & filter from GET
$sort       = trim($_GET['sort'] ?? 'price_asc');
$max_price  = (int)($_GET['max_price'] ?? 200000);
$airlines_f = $_GET['airlines'] ?? [];

// ── Build query using secure PDO prepared statements
$where = "1=1";
$params = [];

if ($from) {
    $where .= " AND LOWER(origin) LIKE LOWER(?)";
    $params[] = "%$from%";
}
if ($to) {
    $where .= " AND LOWER(destination) LIKE LOWER(?)";
    $params[] = "%$to%";
}
if ($max_price) {
    $where .= " AND price <= ?";
    $params[] = $max_price;
}

// Airline filter logic for PDO
if (!empty($airlines_f) && is_array($airlines_f)) {
    // Creates ?,?,? based on how many airlines are selected
    $placeholders = implode(',', array_fill(0, count($airlines_f), '?'));
    $where .= " AND airline IN ($placeholders)";
    foreach ($airlines_f as $a) {
        $params[] = $a;
    }
}

// Sort
$order = match($sort) {
    'price_asc'    => 'price ASC',
    'price_desc'   => 'price DESC',
    'duration_asc' => 'duration ASC',
    'dep_asc'      => 'departure_time ASC',
    default        => 'price ASC'
};

// Execute main flights query
$sql = "SELECT * FROM flights WHERE $where ORDER BY $order";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$flights = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Get all airlines for filter sidebar
$all_airlines_res = $pdo->query("SELECT DISTINCT airline FROM flights ORDER BY airline");
$all_airlines     = $all_airlines_res ? $all_airlines_res->fetchAll(PDO::FETCH_ASSOC) : [];

// Price range for slider
$range_res  = $pdo->query("SELECT MIN(price) as mn, MAX(price) as mx FROM flights");
$range_row  = $range_res ? $range_res->fetch(PDO::FETCH_ASSOC) : ['mn'=>0,'mx'=>200000];

$total_travellers = $adults + $children;
$dep_display      = $dep_date ? date('D, d M Y', strtotime($dep_date)) : 'Any date';

// Class multiplier for display
$class_mult = match(true) {
    str_contains($cabin, 'Business') => 2.5,
    str_contains($cabin, 'First')    => 4.0,
    str_contains($cabin, 'Premium')  => 1.5,
    default                          => 1.0
};

// Airline logo helper
function airlineLogo(string $airline): string {
    $logos = [
        'indigo'          => 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/9e/IndiGo_Airlines_logo.svg/200px-IndiGo_Airlines_logo.svg.png',
        'air india'       => 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5c/Air_India_logo.svg/200px-Air_India_logo.svg.png',
        'spicejet'        => 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/56/SpiceJet_logo.svg/200px-SpiceJet_logo.svg.png',
        'emirates'        => 'https://logos-world.net/wp-content/uploads/2020/03/Emirates-Logo.png',
        'british airways' => 'https://logos-world.net/wp-content/uploads/2023/01/British-Airways-Logo.png',
        'vistara'         => 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c6/Vistara_Logo.svg/200px-Vistara_Logo.svg.png',
    ];
    return $logos[strtolower(trim($airline))] ?? '';
}

// Airline color
function airlineColor(string $airline): string {
    $colors = [
        'indigo' => '#005bff', 'air india' => '#e31837',
        'spicejet' => '#e03a3a', 'emirates' => '#c8102e',
        'british airways' => '#075aaa', 'vistara' => '#582c83',
    ];
    return $colors[strtolower(trim($airline))] ?? '#008cff';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Flight Results — <?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?> | JourneyFinder</title>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --blue:#008cff;--dark:#1c2b4b;--orange:#f26522;--yellow:#ffcc00;
  --red:#e74c3c;--green:#2ca84c;--purple:#7c3aed;
  --bg:#f0f2f5;--white:#fff;
  --t1:#1a1a2e;--t2:#555;--t3:#999;--border:#e0e0e8;
  --sh:0 2px 12px rgba(0,0,0,.08);--sh2:0 6px 24px rgba(0,0,0,.12);
}
html{font-size:14px}
body{font-family:'Lato',sans-serif;background:var(--bg);color:var(--t1);min-height:100vh}
a{text-decoration:none;color:inherit}
button{font-family:'Lato',sans-serif;cursor:pointer;border:none;outline:none}
input,select{font-family:'Lato',sans-serif}
::-webkit-scrollbar{width:5px}
::-webkit-scrollbar-thumb{background:#ccc;border-radius:3px}

/* ── TOP HEADER BAR ── */
.top-bar{background:var(--dark);padding:0;position:sticky;top:0;z-index:900;box-shadow:0 2px 12px rgba(0,0,0,.3)}
.top-bar-inner{max-width:1400px;margin:0 auto;display:flex;align-items:center;padding:0 20px;height:52px;gap:16px}
.logo-link{display:flex;align-items:center;gap:0;flex-shrink:0;text-decoration:none}
.logo-make{font-size:20px;font-weight:400;color:#fff}
.logo-my{background:var(--red);color:#fff;font-size:16px;font-weight:900;padding:1px 5px;border-radius:3px;margin:0 2px}
.logo-trip{font-size:20px;font-weight:400;color:#fff}
.logo-sub{font-size:10px;color:rgba(255,255,255,.5);margin-left:6px;font-weight:400;white-space:nowrap}

.top-bar-nav{display:flex;align-items:center;gap:2px;margin-left:20px}
.tbn{color:rgba(255,255,255,.7);font-size:12.5px;font-weight:700;padding:6px 12px;border-radius:16px;cursor:pointer;transition:.15s;white-space:nowrap}
.tbn:hover{background:rgba(255,255,255,.12);color:#fff}
.tbn.active{background:rgba(255,255,255,.15);color:#fff}
.tbn i{margin-right:5px;font-size:12px}

.top-bar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
.btn-login-top{display:flex;align-items:center;gap:7px;background:#2979ff;color:#fff;padding:7px 16px;border-radius:20px;font-size:12.5px;font-weight:700;transition:.2s;text-decoration:none}
.btn-login-top:hover{background:#1565c0}
.user-chip{display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.85);font-size:12.5px;font-weight:700;cursor:pointer;padding:5px 12px;border-radius:20px;border:1px solid rgba(255,255,255,.25);transition:.15s}
.user-chip:hover{background:rgba(255,255,255,.1)}
.user-avatar{width:26px;height:26px;border-radius:50%;background:var(--blue);display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;font-weight:900}

/* ── SEARCH STRIP (collapsed re-search bar) ── */
.search-strip{background:#fff;border-bottom:2px solid var(--border);box-shadow:var(--sh)}
.ss-inner{max-width:1400px;margin:0 auto;padding:10px 20px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ss-route{display:flex;align-items:center;gap:8px;font-size:15px;font-weight:900;color:var(--t1)}
.ss-route .ss-city{font-size:18px;font-weight:900}
.ss-route .ss-arrow{color:var(--blue);font-size:14px}
.ss-pill{
  display:flex;align-items:center;gap:6px;
  background:#f5f7fa;border:1.5px solid var(--border);border-radius:22px;
  padding:6px 14px;font-size:12.5px;font-weight:700;color:var(--t2);
  cursor:pointer;transition:.15s;white-space:nowrap;
}
.ss-pill:hover{border-color:var(--blue);color:var(--blue);background:#f0f7ff}
.ss-pill i{font-size:11px;color:var(--blue)}
.ss-modify{
  margin-left:auto;background:var(--orange);color:#fff;
  padding:8px 20px;border-radius:20px;font-size:12.5px;font-weight:900;
  transition:.2s;white-space:nowrap;
}
.ss-modify:hover{background:#d85b1c}

/* ── PAGE LAYOUT ── */
.page-wrap{max-width:1400px;margin:0 auto;padding:18px 20px 40px;display:flex;gap:20px;align-items:flex-start}

/* ── SIDEBAR ── */
.sidebar{width:280px;flex-shrink:0;display:flex;flex-direction:column;gap:14px;position:sticky;top:72px}
.sbox{background:#fff;border-radius:14px;box-shadow:var(--sh);overflow:hidden}
.sbox-head{padding:14px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.sbox-title{font-size:13px;font-weight:900;color:var(--t1);text-transform:uppercase;letter-spacing:.5px}
.sbox-clear{font-size:11.5px;color:var(--blue);font-weight:700;cursor:pointer;border:none;background:none}
.sbox-clear:hover{text-decoration:underline}
.sbox-body{padding:14px 16px}

/* Sort inside sidebar */
.sort-opts{display:flex;flex-direction:column;gap:6px}
.sort-opt{
  display:flex;align-items:center;gap:9px;
  padding:9px 12px;border-radius:9px;cursor:pointer;
  border:1.5px solid var(--border);transition:.15s;
}
.sort-opt:hover{border-color:var(--blue);background:#f8fbff}
.sort-opt.on{border-color:var(--blue);background:#f0f7ff}
.sort-radio{width:16px;height:16px;border-radius:50%;border:2px solid #ccc;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:.15s}
.sort-opt.on .sort-radio{border-color:var(--blue);background:var(--blue)}
.sort-opt.on .sort-radio::after{content:'';width:6px;height:6px;border-radius:50%;background:#fff;display:block}
.sort-label{font-size:12.5px;font-weight:700;color:var(--t2)}
.sort-opt.on .sort-label{color:var(--blue)}

/* Price slider */
.price-range-wrap{padding:4px 0}
.price-display{display:flex;justify-content:space-between;margin-bottom:10px}
.price-display span{font-size:12.5px;font-weight:700;color:var(--t1)}
input[type=range]{width:100%;accent-color:var(--blue);height:4px;cursor:pointer}
.price-labels{display:flex;justify-content:space-between;margin-top:6px;font-size:11px;color:var(--t3)}

/* Airline filter */
.airline-list{display:flex;flex-direction:column;gap:6px}
.airline-check{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;cursor:pointer;transition:.12s}
.airline-check:hover{background:#f5f7fa}
.a-check-box{width:18px;height:18px;border-radius:5px;border:2px solid #ccc;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:.15s}
.airline-check.checked .a-check-box{background:var(--blue);border-color:var(--blue)}
.airline-check.checked .a-check-box::after{content:'✓';font-size:11px;color:#fff;font-weight:900}
.a-name{font-size:12.5px;font-weight:700;color:var(--t2)}
.airline-check.checked .a-name{color:var(--blue)}
.a-price{margin-left:auto;font-size:11.5px;color:var(--t3);font-weight:700}

/* Stop filter */
.stop-pills{display:flex;gap:7px;flex-wrap:wrap}
.stop-pill{padding:7px 14px;border-radius:20px;border:1.5px solid var(--border);font-size:12px;font-weight:700;color:var(--t2);cursor:pointer;transition:.15s}
.stop-pill:hover{border-color:var(--blue)}
.stop-pill.on{border-color:var(--blue);background:#f0f7ff;color:var(--blue)}

/* Time filter */
.time-slots{display:grid;grid-template-columns:1fr 1fr;gap:7px}
.time-slot{border:1.5px solid var(--border);border-radius:9px;padding:9px 8px;text-align:center;cursor:pointer;transition:.15s}
.time-slot:hover{border-color:var(--blue)}
.time-slot.on{border-color:var(--blue);background:#f0f7ff}
.ts-icon{font-size:16px;margin-bottom:3px}
.ts-label{font-size:11px;font-weight:900;color:var(--t2);display:block}
.ts-time{font-size:10px;color:var(--t3);display:block}
.time-slot.on .ts-label{color:var(--blue)}

/* ── RESULTS AREA ── */
.results-area{flex:1;min-width:0;display:flex;flex-direction:column;gap:12px}

/* Results header */
.results-hdr{background:#fff;border-radius:14px;box-shadow:var(--sh);padding:14px 18px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
.results-count{font-size:14px;color:var(--t2)}
.results-count strong{color:var(--t1);font-size:16px;font-weight:900}
.results-count em{font-style:normal;color:var(--blue);font-weight:700}
.fare-notice{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--t2);background:#fff8f0;border:1px solid #ffd9b3;border-radius:8px;padding:5px 12px}
.fare-notice i{color:var(--orange)}

/* Fare Type Tabs */
.fare-tabs{display:flex;gap:0;background:#f5f5f5;border-radius:10px;padding:3px;overflow:hidden}
.fare-tab{padding:7px 16px;border-radius:8px;font-size:12.5px;font-weight:700;color:var(--t2);cursor:pointer;transition:.15s;white-space:nowrap}
.fare-tab.on{background:#fff;color:var(--blue);box-shadow:0 1px 4px rgba(0,0,0,.1)}

/* ── FLIGHT CARD ── */
.flight-card{
  background:#fff;border-radius:14px;box-shadow:var(--sh);
  border:1.5px solid transparent;transition:all .22s;
  overflow:hidden;position:relative;cursor:pointer;
}
.flight-card:hover{border-color:var(--blue);box-shadow:var(--sh2);transform:translateY(-1px)}
.flight-card.selected{border-color:var(--blue);box-shadow:0 0 0 3px rgba(0,140,255,.12)}

.fc-main{display:flex;align-items:center;padding:18px 20px;gap:16px}

/* Airline logo section */
.fc-airline{display:flex;flex-direction:column;align-items:center;gap:5px;width:80px;flex-shrink:0}
.fc-logo-wrap{width:52px;height:52px;border-radius:12px;border:1.5px solid var(--border);display:flex;align-items:center;justify-content:center;overflow:hidden;background:#f5f5f5}
.fc-logo-wrap img{width:44px;height:44px;object-fit:contain}
.fc-logo-placeholder{font-size:10px;font-weight:900;color:#fff;text-align:center;padding:2px;line-height:1.2}
.fc-airline-name{font-size:11px;font-weight:700;color:var(--t2);text-align:center;line-height:1.3}
.fc-code{font-size:10.5px;color:var(--t3);font-weight:700}

/* Flight route */
.fc-route{flex:1;display:flex;align-items:center;gap:0}
.fc-city-block{text-align:center}
.fc-time{font-size:24px;font-weight:900;color:var(--t1);line-height:1}
.fc-city{font-size:12px;font-weight:700;color:var(--t2);margin-top:3px}
.fc-date{font-size:11px;color:var(--t3);margin-top:1px}

.fc-middle{flex:1;display:flex;flex-direction:column;align-items:center;padding:0 16px}
.fc-duration{font-size:12px;font-weight:700;color:var(--t2);margin-bottom:6px}
.fc-line{width:100%;height:2px;background:var(--border);position:relative}
.fc-line::before{content:'';position:absolute;left:0;top:-4px;width:10px;height:10px;border-radius:50%;background:var(--blue);border:2px solid #fff;box-shadow:0 0 0 2px var(--blue)}
.fc-line::after{content:'✈';position:absolute;right:-2px;top:-10px;font-size:16px;color:var(--blue)}
.fc-stops{font-size:11px;color:var(--t3);margin-top:5px;font-weight:700}
.fc-stops.non-stop{color:var(--green)}

/* Price block */
.fc-price-block{display:flex;flex-direction:column;align-items:flex-end;gap:4px;min-width:140px}
.fc-price{font-size:26px;font-weight:900;color:var(--t1);line-height:1}
.fc-price-sub{font-size:11px;color:var(--t3)}
.fc-per-person{font-size:11px;color:var(--t3);text-align:right}
.btn-select{
  background:linear-gradient(135deg,var(--blue),#006be0);
  color:#fff;border-radius:20px;padding:9px 22px;
  font-size:13px;font-weight:900;transition:all .2s;
  margin-top:6px;text-decoration:none;display:inline-block;text-align:center;
}
.btn-select:hover{transform:translateY(-1px);box-shadow:0 4px 14px rgba(0,140,255,.35)}
.fc-badge{position:absolute;top:12px;left:12px;background:var(--green);color:#fff;font-size:9.5px;font-weight:900;padding:2px 8px;border-radius:10px}
.fc-badge.cheapest{background:var(--green)}
.fc-badge.fastest{background:var(--orange)}
.fc-badge.popular{background:var(--purple)}

/* Expand section */
.fc-expand-btn{
  display:flex;align-items:center;justify-content:center;gap:8px;
  padding:8px 20px;border-top:1px solid var(--border);
  font-size:12px;font-weight:700;color:var(--blue);
  background:#fafbff;cursor:pointer;transition:.15s;
}
.fc-expand-btn:hover{background:#f0f7ff}
.fc-expand-btn i{transition:transform .2s}
.fc-expand-btn.open i{transform:rotate(180deg)}

.fc-details{display:none;border-top:1px solid var(--border)}
.fc-details.show{display:block}
.fc-detail-inner{padding:16px 20px;display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.fcd-item{display:flex;flex-direction:column;gap:3px}
.fcd-label{font-size:10.5px;color:var(--t3);font-weight:700;text-transform:uppercase;letter-spacing:.5px}
.fcd-value{font-size:13px;font-weight:700;color:var(--t1)}

/* Amenity chips */
.fc-amenities{display:flex;gap:6px;flex-wrap:wrap;padding:0 20px 14px}
.fc-amenity{display:flex;align-items:center;gap:5px;background:#f5f7fa;border-radius:14px;padding:4px 10px;font-size:11px;font-weight:700;color:var(--t2)}
.fc-amenity i{color:var(--blue);font-size:10px}

/* ── EMPTY STATE ── */
.empty-state{background:#fff;border-radius:14px;box-shadow:var(--sh);padding:60px 20px;text-align:center}
.empty-icon{font-size:64px;margin-bottom:16px;opacity:.3}
.empty-title{font-size:20px;font-weight:900;color:var(--t1);margin-bottom:8px}
.empty-sub{font-size:14px;color:var(--t2);margin-bottom:24px}
.btn-back{background:var(--blue);color:#fff;padding:12px 28px;border-radius:22px;font-size:14px;font-weight:900;display:inline-block;transition:.2s}
.btn-back:hover{background:#006be0}

/* ── MODIFY SEARCH MODAL ── */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}
.modal-overlay.show{display:flex}
.modal-box{background:#fff;border-radius:18px;width:860px;max-width:96vw;max-height:90vh;overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.3);animation:popIn .24s ease}
@keyframes popIn{from{opacity:0;transform:scale(.9)}to{opacity:1;transform:scale(1)}}
.modal-hdr{background:linear-gradient(135deg,#003580,#0062c4);padding:18px 24px;display:flex;align-items:center;justify-content:space-between}
.modal-hdr h3{color:#fff;font-size:17px;font-weight:900}
.modal-close{background:rgba(255,255,255,.2);color:#fff;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:14px;border:none;transition:.15s}
.modal-close:hover{background:rgba(255,255,255,.35)}
.modal-body{padding:22px 24px}

/* Inline search form in modal */
.msf-row{display:flex;align-items:stretch;gap:8px;margin-bottom:14px;flex-wrap:wrap}
.msf-field{flex:1;min-width:140px;border:1.5px solid var(--border);border-radius:10px;padding:10px 14px;position:relative;background:#fff;transition:.15s}
.msf-field:focus-within{border-color:var(--blue)}
.msf-label{font-size:10px;color:var(--t3);font-weight:900;text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px}
.msf-input{width:100%;border:none;font-size:14px;font-weight:700;color:var(--t1);padding:0;background:transparent}
.msf-input:focus{outline:none}
.msf-select{width:100%;border:none;font-size:13px;font-weight:700;color:var(--t1);padding:0;background:transparent;cursor:pointer}
.btn-search-modal{background:linear-gradient(135deg,#f26522,#ff9500);color:#fff;border-radius:22px;padding:14px 36px;font-size:15px;font-weight:900;letter-spacing:.5px;border:none;cursor:pointer;transition:.2s;text-transform:uppercase}
.btn-search-modal:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(242,101,34,.4)}

/* ── STICKY BOOK BAR (mobile) ── */
.sticky-bar{display:none}

/* ── TOAST ── */
.toast{position:fixed;bottom:24px;right:24px;z-index:9999;background:var(--t1);color:#fff;border-radius:12px;padding:12px 18px;font-size:13.5px;font-weight:700;box-shadow:0 8px 28px rgba(0,0,0,.25);display:none;align-items:center;gap:9px;max-width:320px;animation:toastIn .3s ease}
.toast.show{display:flex}
.toast-ic{color:var(--green);font-size:16px}
@keyframes toastIn{from{opacity:0;transform:translateX(100px)}to{opacity:1;transform:translateX(0)}}

/* ── SORT BAR (above results) ── */
.sort-bar{background:#fff;border-radius:12px;box-shadow:var(--sh);padding:10px 16px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.sort-bar-label{font-size:12px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px;margin-right:4px}
.sort-chip{padding:6px 14px;border-radius:16px;border:1.5px solid var(--border);font-size:12px;font-weight:700;color:var(--t2);cursor:pointer;transition:.15s;white-space:nowrap}
.sort-chip:hover{border-color:var(--blue)}
.sort-chip.on{border-color:var(--blue);background:#f0f7ff;color:var(--blue)}

/* ── PRICE CALENDAR STRIP ── */
.price-cal{background:#fff;border-radius:14px;box-shadow:var(--sh);padding:14px 16px;overflow-x:auto}
.price-cal-inner{display:flex;gap:4px;min-width:max-content}
.pc-day{
  display:flex;flex-direction:column;align-items:center;gap:3px;
  padding:8px 12px;border-radius:10px;cursor:pointer;
  border:1.5px solid var(--border);transition:.15s;min-width:64px;
}
.pc-day:hover{border-color:var(--blue);background:#f8fbff}
.pc-day.active{border-color:var(--blue);background:#f0f7ff}
.pc-day.cheapest-day{border-color:var(--green)}
.pc-date{font-size:11.5px;font-weight:900;color:var(--t1)}
.pc-day-name{font-size:10px;color:var(--t3);font-weight:700}
.pc-price{font-size:12px;font-weight:900;color:var(--green)}
.pc-day.active .pc-date{color:var(--blue)}
.pc-day.no-data .pc-price{color:var(--t3)}

/* ── RESPONSIVE ── */
@media(max-width:900px){
  .page-wrap{flex-direction:column}
  .sidebar{width:100%;position:static}
  .fc-detail-inner{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:600px){
  .fc-main{flex-wrap:wrap}
  .fc-price-block{min-width:100%;flex-direction:row;justify-content:space-between;align-items:center}
  .fc-detail-inner{grid-template-columns:1fr}
  .top-bar-nav{display:none}
}
</style>
</head>
<body>

<div class="top-bar">
  <div class="top-bar-inner">
    <a href="index.php" class="logo-link">
      <span class="logo-make">Journey</span>
      <span class="logo-my">F</span>
      <span class="logo-trip">inder</span>
      <span class="logo-sub">✈ Your Smart Travel Companion</span>
    </a>
    <nav class="top-bar-nav">
      <a href="flights.php"     class="tbn active"><i class="fas fa-plane"></i> Flights</a>
      <a href="stay_results.php" class="tbn"><i class="fas fa-hotel"></i> Hotels</a>
      <a href="cars.php"        class="tbn"><i class="fas fa-car"></i> Cars</a>
      <a href="attraction.php"  class="tbn"><i class="fas fa-map-marker-alt"></i> Attractions</a>
      <a href="taxis.php"       class="tbn"><i class="fas fa-taxi"></i> Cabs</a>
    </nav>
    <div class="top-bar-right">
      <?php if (isLoggedIn()): ?>
        <div class="user-chip" onclick="window.location='dashboard.php'">
          <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)) ?></div>
          <?= htmlspecialchars($_SESSION['full_name'] ?? 'My Account') ?>
        </div>
        <a href="logout.php" style="color:rgba(255,255,255,.6);font-size:12px;font-weight:700;">Logout</a>
      <?php else: ?>
        <a href="login.php" class="btn-login-top"><i class="fas fa-user"></i> Login / Register</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="search-strip">
  <div class="ss-inner">
    <div class="ss-route">
      <span class="ss-city"><?= htmlspecialchars($from ?: 'Any') ?></span>
      <span class="ss-arrow"><i class="fas fa-arrow-right"></i></span>
      <span class="ss-city"><?= htmlspecialchars($to ?: 'Any') ?></span>
    </div>
    <div class="ss-pill"><i class="fas fa-calendar-alt"></i> <?= $dep_display ?></div>
    <?php if ($ret_date): ?>
    <div class="ss-pill"><i class="fas fa-calendar-check"></i> Return: <?= date('D, d M Y', strtotime($ret_date)) ?></div>
    <?php endif; ?>
    <div class="ss-pill"><i class="fas fa-users"></i> <?= $total_travellers ?> Traveller<?= $total_travellers>1?'s':'' ?></div>
    <div class="ss-pill"><i class="fas fa-tag"></i> <?= htmlspecialchars($cabin) ?></div>
    <?php if ($trip_type === 'round_trip'): ?>
    <div class="ss-pill" style="color:var(--orange);border-color:var(--orange)"><i class="fas fa-exchange-alt"></i> Round Trip</div>
    <?php endif; ?>
    <button class="ss-modify" onclick="openModifyModal()"><i class="fas fa-edit"></i> Modify Search</button>
  </div>
</div>

<div class="page-wrap">

  <aside class="sidebar">

    <div class="sbox">
      <div class="sbox-head">
        <span class="sbox-title">Sort By</span>
      </div>
      <div class="sbox-body">
        <div class="sort-opts">
          <?php
          $sorts = [
            'price_asc'    => ['Price — Low to High',   'fa-arrow-up'],
            'price_desc'   => ['Price — High to Low',   'fa-arrow-down'],
            'duration_asc' => ['Duration — Shortest',   'fa-clock'],
            'dep_asc'      => ['Departure — Earliest',  'fa-plane-departure'],
          ];
          foreach ($sorts as $val => [$label, $icon]): ?>
          <div class="sort-opt <?= $sort===$val?'on':'' ?>" onclick="applySort('<?= $val ?>')">
            <div class="sort-radio"></div>
            <i class="fas <?= $icon ?>" style="font-size:12px;color:var(--blue);width:14px"></i>
            <span class="sort-label"><?= $label ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="sbox">
      <div class="sbox-head">
        <span class="sbox-title">Max Price</span>
        <button class="sbox-clear" onclick="resetPrice()">Reset</button>
      </div>
      <div class="sbox-body">
        <div class="price-range-wrap">
          <div class="price-display">
            <span>₹0</span>
            <span id="priceVal">₹<?= number_format($max_price) ?></span>
          </div>
          <input type="range" id="priceSlider"
                 min="<?= (int)$range_row['mn'] ?>"
                 max="<?= (int)$range_row['mx'] ?>"
                 value="<?= $max_price ?>"
                 step="500"
                 oninput="updatePrice(this.value)"/>
          <div class="price-labels">
            <span>₹<?= number_format($range_row['mn']) ?></span>
            <span>₹<?= number_format($range_row['mx']) ?></span>
          </div>
        </div>
      </div>
    </div>

    <div class="sbox">
      <div class="sbox-head"><span class="sbox-title">Stops</span></div>
      <div class="sbox-body">
        <div class="stop-pills">
          <div class="stop-pill on" onclick="toggleStop(this,'any')">Any</div>
          <div class="stop-pill" onclick="toggleStop(this,'nonstop')">Non-stop</div>
          <div class="stop-pill" onclick="toggleStop(this,'1stop')">1 Stop</div>
        </div>
      </div>
    </div>

    <div class="sbox">
      <div class="sbox-head"><span class="sbox-title">Departure Time</span></div>
      <div class="sbox-body">
        <div class="time-slots">
          <div class="time-slot" onclick="toggleTime(this)"><div class="ts-icon">🌅</div><span class="ts-label">Early Morning</span><span class="ts-time">00:00–06:00</span></div>
          <div class="time-slot on" onclick="toggleTime(this)"><div class="ts-icon">☀️</div><span class="ts-label">Morning</span><span class="ts-time">06:00–12:00</span></div>
          <div class="time-slot" onclick="toggleTime(this)"><div class="ts-icon">🌤</div><span class="ts-label">Afternoon</span><span class="ts-time">12:00–18:00</span></div>
          <div class="time-slot" onclick="toggleTime(this)"><div class="ts-icon">🌙</div><span class="ts-label">Night</span><span class="ts-time">18:00–24:00</span></div>
        </div>
      </div>
    </div>

    <?php if (!empty($all_airlines)): ?>
    <div class="sbox">
      <div class="sbox-head">
        <span class="sbox-title">Airlines</span>
        <button class="sbox-clear" onclick="clearAirlines()">Clear</button>
      </div>
      <div class="sbox-body">
        <div class="airline-list">
          <?php foreach ($all_airlines as $al):
            $checked = in_array($al['airline'], $airlines_f) ? 'checked' : '';
            // Get min price for this airline using PDO
            $ap = $pdo->prepare("SELECT MIN(price) as mp FROM flights WHERE airline=?");
            $ap->execute([$al['airline']]);
            $aprow = $ap ? $ap->fetch(PDO::FETCH_ASSOC) : ['mp'=>0];
          ?>
          <div class="airline-check <?= $checked ?>" onclick="toggleAirline(this,'<?= htmlspecialchars($al['airline']) ?>')">
            <div class="a-check-box"></div>
            <span class="a-name"><?= htmlspecialchars($al['airline']) ?></span>
            <span class="a-price">from ₹<?= number_format($aprow['mp'] ?? 0) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>

  </aside>

  <div class="results-area">

    <div class="price-cal">
      <div style="font-size:11px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px;display:flex;align-items:center;gap:6px">
        <i class="fas fa-calendar-alt" style="color:var(--blue)"></i> Fare Calendar — Click a date to search
      </div>
      <div class="price-cal-inner" id="priceCal"></div>
    </div>

    <div class="results-hdr">
      <div class="results-count">
        Showing <strong><?= count($flights) ?></strong> flight<?= count($flights)!=1?'s':'' ?>
        <?php if ($from || $to): ?>
          for <em><?= htmlspecialchars($from ?: 'Any origin') ?> → <?= htmlspecialchars($to ?: 'Any destination') ?></em>
        <?php endif; ?>
        &nbsp;·&nbsp; <?= $dep_display ?>
      </div>
      <?php if ($fare_type !== 'regular'): ?>
      <div class="fare-notice">
        <i class="fas fa-star"></i>
        Special fare applied: <strong><?= ucfirst(str_replace('_',' ',$fare_type)) ?></strong>
      </div>
      <?php endif; ?>
      <div class="fare-tabs">
        <?php
        $fares = ['regular'=>'Regular','student'=>'Student','armed_forces'=>'Armed Forces','senior_citizen'=>'Senior Citizen'];
        foreach ($fares as $fv => $fl): ?>
        <div class="fare-tab <?= $fare_type===$fv?'on':'' ?>"
             onclick="applyFare('<?= $fv ?>')"><?= $fl ?></div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="sort-bar">
      <span class="sort-bar-label">Sort:</span>
      <div class="sort-chip <?= $sort==='price_asc'?'on':'' ?>"    onclick="applySort('price_asc')">Cheapest</div>
      <div class="sort-chip <?= $sort==='duration_asc'?'on':'' ?>" onclick="applySort('duration_asc')">Fastest</div>
      <div class="sort-chip <?= $sort==='dep_asc'?'on':'' ?>"      onclick="applySort('dep_asc')">Earliest</div>
      <div class="sort-chip <?= $sort==='price_desc'?'on':'' ?>"   onclick="applySort('price_desc')">Most Expensive</div>
    </div>

    <?php if (empty($flights)): ?>
    <div class="empty-state">
      <div class="empty-icon">✈️</div>
      <div class="empty-title">No flights found</div>
      <div class="empty-sub">
        We couldn't find flights from <strong><?= htmlspecialchars($from ?: 'your origin') ?></strong>
        to <strong><?= htmlspecialchars($to ?: 'your destination') ?></strong>
        on <?= $dep_display ?>.
        <br/>Try different dates or broaden your search.
      </div>
      <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Search</a>
    </div>

    <?php else: ?>
    <?php
    $cheapest_id = $flights[0]['flight_id'];
    $fastest_id  = $flights[0]['flight_id'];
    // Find cheapest & fastest
    $min_price = PHP_INT_MAX; $min_dur = PHP_INT_MAX;
    foreach ($flights as $f) {
      if ($f['price'] < $min_price) { $min_price = $f['price']; $cheapest_id = $f['flight_id']; }
      // parse duration to minutes
      preg_match('/(\d+)h\s*(\d+)m/', $f['duration'] ?? '0h 0m', $dm);
      $dur_min = (($dm[1] ?? 0) * 60) + ($dm[2] ?? 0);
      if ($dur_min < $min_dur) { $min_dur = $dur_min; $fastest_id = $f['flight_id']; }
    }

    foreach ($flights as $idx => $f):
      $dep = new DateTime($f['departure_time']);
      $arr = new DateTime($f['arrival_time']);
      $logo = airlineLogo($f['airline']);
      $color = airlineColor($f['airline']);
      $final_price = round($f['price'] * $class_mult * $total_travellers);

      // Badge
      $badge = '';
      if ($f['flight_id'] === $cheapest_id) $badge = 'cheapest';
      elseif ($f['flight_id'] === $fastest_id) $badge = 'fastest';
      elseif ($idx === 0 && count($flights) > 2) $badge = 'popular';

      // Build book URL
      $book_url = "flight_booking.php?flight_id={$f['flight_id']}&adults={$adults}&children={$children}&cabin=".urlencode($cabin)."&trip_type={$trip_type}&dep_date={$dep_date}&ret_date={$ret_date}&fare_type={$fare_type}";
    ?>

    <div class="flight-card" id="fc-<?= $f['flight_id'] ?>">
      <?php if ($badge): ?>
      <div class="fc-badge <?= $badge ?>">
        <?= $badge === 'cheapest' ? '💚 Cheapest' : ($badge === 'fastest' ? '⚡ Fastest' : '🔥 Popular') ?>
      </div>
      <?php endif; ?>

      <div class="fc-main">
        <div class="fc-airline">
          <div class="fc-logo-wrap">
            <?php if ($logo): ?>
              <img src="<?= $logo ?>" alt="<?= htmlspecialchars($f['airline']) ?>"/>
            <?php else: ?>
              <div class="fc-logo-placeholder" style="background:<?= $color ?>;width:100%;height:100%;display:flex;align-items:center;justify-content:center;border-radius:10px">
                <?= strtoupper(substr($f['airline'],0,2)) ?>
              </div>
            <?php endif; ?>
          </div>
          <div class="fc-airline-name"><?= htmlspecialchars($f['airline']) ?></div>
          <div class="fc-code"><?= htmlspecialchars($f['flight_code']) ?></div>
        </div>

        <div class="fc-route">
          <div class="fc-city-block">
            <div class="fc-time"><?= $dep->format('H:i') ?></div>
            <div class="fc-city"><?= htmlspecialchars($f['origin']) ?></div>
            <div class="fc-date"><?= $dep->format('d M') ?></div>
          </div>
          <div class="fc-middle">
            <div class="fc-duration"><i class="fas fa-clock" style="color:var(--t3);font-size:10px;margin-right:3px"></i><?= htmlspecialchars($f['duration']) ?></div>
            <div class="fc-line"></div>
            <div class="fc-stops non-stop">Non-stop</div>
          </div>
          <div class="fc-city-block">
            <div class="fc-time"><?= $arr->format('H:i') ?></div>
            <div class="fc-city"><?= htmlspecialchars($f['destination']) ?></div>
            <div class="fc-date"><?= $arr->format('d M') ?></div>
          </div>
        </div>

        <div class="fc-price-block">
          <div class="fc-price">₹<?= number_format($final_price) ?></div>
          <?php if ($total_travellers > 1): ?>
          <div class="fc-per-person">₹<?= number_format(round($f['price'] * $class_mult)) ?>/person</div>
          <?php endif; ?>
          <div class="fc-price-sub"><?= htmlspecialchars($cabin) ?></div>
          <a href="<?= $book_url ?>" class="btn-select">Select <i class="fas fa-arrow-right" style="font-size:11px"></i></a>
        </div>
      </div>

      <div class="fc-amenities">
        <div class="fc-amenity"><i class="fas fa-utensils"></i> Meal included</div>
        <div class="fc-amenity"><i class="fas fa-suitcase"></i> 15kg cabin</div>
        <div class="fc-amenity"><i class="fas fa-box"></i> 25kg check-in</div>
        <div class="fc-amenity"><i class="fas fa-wifi"></i> Wi-Fi</div>
        <?php if (str_contains($cabin,'Business') || str_contains($cabin,'First')): ?>
        <div class="fc-amenity" style="color:var(--orange)"><i class="fas fa-star"></i> Priority boarding</div>
        <?php endif; ?>
      </div>

      <div class="fc-expand-btn" onclick="toggleDetails(<?= $f['flight_id'] ?>)">
        <span>Flight Details</span>
        <i class="fas fa-chevron-down"></i>
      </div>

      <div class="fc-details" id="details-<?= $f['flight_id'] ?>">
        <div class="fc-detail-inner">
          <div class="fcd-item">
            <span class="fcd-label">Flight Number</span>
            <span class="fcd-value"><?= htmlspecialchars($f['flight_code']) ?></span>
          </div>
          <div class="fcd-item">
            <span class="fcd-label">Aircraft</span>
            <span class="fcd-value">Boeing 737 / A320</span>
          </div>
          <div class="fcd-item">
            <span class="fcd-label">Departure Terminal</span>
            <span class="fcd-value">Terminal <?= ($f['flight_id'] % 3) + 1 ?></span>
          </div>
          <div class="fcd-item">
            <span class="fcd-label">Arrival Terminal</span>
            <span class="fcd-value">Terminal <?= (($f['flight_id']+1) % 3) + 1 ?></span>
          </div>
          <div class="fcd-item">
            <span class="fcd-label">Check-in Baggage</span>
            <span class="fcd-value">25 kg included</span>
          </div>
          <div class="fcd-item">
            <span class="fcd-label">Cabin Baggage</span>
            <span class="fcd-value">7 kg included</span>
          </div>
          <div class="fcd-item">
            <span class="fcd-label">Cancellation</span>
            <span class="fcd-value" style="color:var(--green)">Free till 24h before</span>
          </div>
          <div class="fcd-item">
            <span class="fcd-label">Seat Type</span>
            <span class="fcd-value"><?= htmlspecialchars($cabin) ?></span>
          </div>
        </div>
      </div>
    </div>

    <?php endforeach; ?>
    <?php endif; ?>

  </div></div><div class="modal-overlay" id="modifyModal" onclick="if(event.target===this)closeModify()">
  <div class="modal-box">
    <div class="modal-hdr">
      <h3><i class="fas fa-search"></i>&nbsp; Modify Your Flight Search</h3>
      <button class="modal-close" onclick="closeModify()"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <form method="GET" action="flight_results.php">
        <div style="display:flex;gap:20px;margin-bottom:18px">
          <?php foreach(['one_way'=>'One Way','round_trip'=>'Round Trip','multi_city'=>'Multi City'] as $tv=>$tl): ?>
          <label style="display:flex;align-items:center;gap:7px;font-size:13.5px;font-weight:700;color:var(--t2);cursor:pointer">
            <input type="radio" name="trip_type" value="<?=$tv?>" <?=$trip_type===$tv?'checked':''?> style="accent-color:var(--blue);width:16px;height:16px"/>
            <?=$tl?>
          </label>
          <?php endforeach; ?>
        </div>
        <div class="msf-row">
          <div class="msf-field" style="flex:1.5">
            <div class="msf-label">From</div>
            <input class="msf-input" type="text" name="from" value="<?= htmlspecialchars($from) ?>" placeholder="Origin city"/>
          </div>
          <div style="display:flex;align-items:center;padding-top:16px;color:var(--blue)"><i class="fas fa-exchange-alt"></i></div>
          <div class="msf-field" style="flex:1.5">
            <div class="msf-label">To</div>
            <input class="msf-input" type="text" name="to" value="<?= htmlspecialchars($to) ?>" placeholder="Destination city"/>
          </div>
          <div class="msf-field">
            <div class="msf-label">Departure</div>
            <input class="msf-input" type="date" name="dep_date" value="<?= htmlspecialchars($dep_date) ?>"/>
          </div>
          <div class="msf-field" id="modReturnField" style="<?= $trip_type!=='round_trip'?'opacity:.5':'' ?>">
            <div class="msf-label">Return</div>
            <input class="msf-input" type="date" name="ret_date" value="<?= htmlspecialchars($ret_date) ?>"/>
          </div>
        </div>
        <div class="msf-row">
          <div class="msf-field">
            <div class="msf-label">Adults</div>
            <select class="msf-select" name="adults">
              <?php for($i=1;$i<=9;$i++): ?><option value="<?=$i?>" <?=$adults==$i?'selected':''?>><?=$i?> Adult<?=$i>1?'s':''?></option><?php endfor; ?>
            </select>
          </div>
          <div class="msf-field">
            <div class="msf-label">Children</div>
            <select class="msf-select" name="children">
              <?php for($i=0;$i<=6;$i++): ?><option value="<?=$i?>" <?=$children==$i?'selected':''?>><?=$i?> Child<?=$i>1?'ren':''?></option><?php endfor; ?>
            </select>
          </div>
          <div class="msf-field">
            <div class="msf-label">Cabin Class</div>
            <select class="msf-select" name="cabin">
              <?php foreach(['Economy/Premium Economy','Premium Economy','Business Class','First Class'] as $c): ?>
              <option value="<?=$c?>" <?=$cabin===$c?'selected':''?>><?=$c?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="msf-field">
            <div class="msf-label">Special Fare</div>
            <select class="msf-select" name="fare_type">
              <option value="regular" <?=$fare_type==='regular'?'selected':''?>>Regular</option>
              <option value="student" <?=$fare_type==='student'?'selected':''?>>Student</option>
              <option value="armed_forces" <?=$fare_type==='armed_forces'?'selected':''?>>Armed Forces</option>
              <option value="senior_citizen" <?=$fare_type==='senior_citizen'?'selected':''?>>Senior Citizen</option>
            </select>
          </div>
          <div style="display:flex;align-items:flex-end;padding-bottom:2px">
            <button type="submit" class="btn-search-modal">
              <i class="fas fa-search"></i> Search
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="toast" id="toastEl"><span class="toast-ic">✔</span><span id="toastMsg"></span></div>

<script>
/* ── PRICE CALENDAR GENERATION ── */
(function(){
  const cal = document.getElementById('priceCal');
  const base = new Date('<?= $dep_date ?: date('Y-m-d') ?>');
  const prices = [<?php
    // Generate price hints ±7 days around departure
    $base = strtotime($dep_date ?: date('Y-m-d'));
    $hints = [];
    for ($d = -3; $d <= 7; $d++) {
        $ts = $base + ($d * 86400);
        // simulate price variation
        $var = [0.85,0.92,1.0,1.1,0.88,0.95,1.05,0.9,1.15,0.82,0.97];
        $mult = $var[($d+3) % count($var)];
        $sample_price = !empty($flights) ? $flights[0]['price'] * $mult : 5500 * $mult;
        $hints[] = round($sample_price);
    }
    echo implode(',', $hints);
  ?>];
  const DAYS = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

  for (let i = -3; i <= 7; i++) {
    const d = new Date(base);
    d.setDate(d.getDate() + i);
    const price = prices[i + 3];
    const minP  = Math.min(...prices);
    const div = document.createElement('div');
    div.className = 'pc-day' + (i===0?' active':'') + (price===minP?' cheapest-day':'');
    div.innerHTML = `
      <span class="pc-date">${String(d.getDate()).padStart(2,'0')} ${MONTHS[d.getMonth()]}</span>
      <span class="pc-day-name">${DAYS[d.getDay()]}</span>
      <span class="pc-price" style="${price===minP?'color:var(--green)':''}">₹${price.toLocaleString('en-IN')}</span>`;
    div.onclick = () => {
      const ymd = d.toISOString().slice(0,10);
      const url = new URL(window.location.href);
      url.searchParams.set('dep_date', ymd);
      window.location.href = url.toString();
    };
    cal.appendChild(div);
  }
})();

/* ── SORT ── */
function applySort(val) {
  const url = new URL(window.location.href);
  url.searchParams.set('sort', val);
  window.location.href = url.toString();
}

/* ── FARE TYPE ── */
function applyFare(val) {
  const url = new URL(window.location.href);
  url.searchParams.set('fare_type', val);
  window.location.href = url.toString();
}

/* ── PRICE SLIDER ── */
function updatePrice(val) {
  document.getElementById('priceVal').textContent = '₹' + parseInt(val).toLocaleString('en-IN');
}
function resetPrice() {
  const url = new URL(window.location.href);
  url.searchParams.delete('max_price');
  window.location.href = url.toString();
}
document.getElementById('priceSlider').addEventListener('change', function() {
  const url = new URL(window.location.href);
  url.searchParams.set('max_price', this.value);
  window.location.href = url.toString();
});

/* ── AIRLINE FILTER ── */
function toggleAirline(el, name) {
  el.classList.toggle('checked');
  applyAirlineFilter();
}
function clearAirlines() {
  document.querySelectorAll('.airline-check').forEach(e => e.classList.remove('checked'));
  applyAirlineFilter();
}
function applyAirlineFilter() {
  const checked = [...document.querySelectorAll('.airline-check.checked')]
    .map(e => e.querySelector('.a-name').textContent.trim());
  const url = new URL(window.location.href);
  url.searchParams.delete('airlines[]');
  checked.forEach(a => url.searchParams.append('airlines[]', a));
  window.location.href = url.toString();
}

/* ── STOP FILTER ── */
function toggleStop(el, val) {
  document.querySelectorAll('.stop-pill').forEach(p => p.classList.remove('on'));
  el.classList.add('on');
  showToast('Showing ' + el.textContent + ' flights');
}

/* ── TIME FILTER ── */
function toggleTime(el) {
  el.classList.toggle('on');
}

/* ── FLIGHT DETAILS EXPAND ── */
function toggleDetails(id) {
  const det = document.getElementById('details-' + id);
  const btn = det.previousElementSibling;
  det.classList.toggle('show');
  btn.classList.toggle('open');
}

/* ── MODIFY MODAL ── */
function openModifyModal() {
  document.getElementById('modifyModal').classList.add('show');
  document.body.style.overflow = 'hidden';
}
function closeModify() {
  document.getElementById('modifyModal').classList.remove('show');
  document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closeModify(); });

/* ── TOAST ── */
let tt;
function showToast(msg) {
  const el = document.getElementById('toastEl');
  document.getElementById('toastMsg').textContent = msg;
  el.classList.add('show');
  clearTimeout(tt);
  tt = setTimeout(() => el.classList.remove('show'), 2800);
}
</script>
</body>
</html>