<?php
require_once 'db.php';   // MUST come first — defines isLoggedIn(), clean(), etc.
$page_title = 'Hotel Search Results';
$active_tab = 'hotels';
require_once 'header.php';

// ── Search params
$city       = isset($_GET['city'])       ? clean($conn, strtolower(trim($_GET['city'])))   : '';
$check_in   = isset($_GET['check_in'])   ? clean($conn, $_GET['check_in'])                 : date('Y-m-d', strtotime('+1 day'));
$check_out  = isset($_GET['check_out'])  ? clean($conn, $_GET['check_out'])                : date('Y-m-d', strtotime('+3 days'));
$guests     = isset($_GET['guests'])     ? (int)$_GET['guests']                            : 2;
$rooms      = isset($_GET['rooms'])      ? (int)$_GET['rooms']                             : 1;

// Filters
$sort       = isset($_GET['sort'])       ? clean($conn, $_GET['sort'])     : 'price_asc';
$max_price  = isset($_GET['max_price'])  ? (int)$_GET['max_price']         : 50000;
$min_stars  = isset($_GET['min_stars'])  ? (float)$_GET['min_stars']       : 0;
$amenities_f= isset($_GET['amenities'])  ? $_GET['amenities']              : [];
$prop_types = isset($_GET['prop_type'])  ? $_GET['prop_type']              : [];

// Nights
$nights = max(1, (int)((strtotime($check_out) - strtotime($check_in)) / 86400));

// ── Build query
$where = "1=1";
if ($city)      $where .= " AND LOWER(city) LIKE LOWER('%$city%')";
if ($max_price) $where .= " AND base_price <= $max_price";
if ($min_stars) $where .= " AND star_rating >= $min_stars";

// Amenity filter (text search)
foreach ($amenities_f as $am) {
    $am_esc = clean($conn, $am);
    $where .= " AND amenities LIKE '%$am_esc%'";
}

$order = match($sort) {
    'price_asc'    => 'base_price ASC',
    'price_desc'   => 'base_price DESC',
    'rating_desc'  => 'star_rating DESC',
    'rating_asc'   => 'star_rating ASC',
    default        => 'base_price ASC'
};

// Pagination
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 12;
$offset   = ($page - 1) * $per_page;

$count_res = $conn->query("SELECT COUNT(*) as cnt FROM hotels WHERE $where");
$total     = $count_res ? (int)$count_res->fetch_assoc()['cnt'] : 0;
$pages     = ceil($total / $per_page);

$res     = $conn->query("SELECT * FROM hotels WHERE $where ORDER BY $order LIMIT $per_page OFFSET $offset");
$hotels  = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

// Price range
$pr = $conn->query("SELECT MIN(base_price) mn, MAX(base_price) mx FROM hotels" . ($city ? " WHERE LOWER(city) LIKE LOWER('%$city%')" : ""));
$pr_row = $pr ? $pr->fetch_assoc() : ['mn'=>500,'mx'=>50000];

// All amenity options
$all_amenities = ['Free Wi-Fi','Pool','Breakfast','Spa','Gym','Parking','Restaurant','Bar','Beach access','Pet-friendly','Airport shuttle'];

// Star rating render helper
function stars(float $r): string {
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($r >= $i)        $out .= '<i class="fas fa-star" style="color:#fbbf24"></i>';
        elseif ($r >= $i-.5) $out .= '<i class="fas fa-star-half-alt" style="color:#fbbf24"></i>';
        else                  $out .= '<i class="far fa-star" style="color:#e0e0e0"></i>';
    }
    return $out;
}

// Hotel image pool (rotate through)
$img_pool = [
    'https://images.unsplash.com/photo-1542314831-c6a4d27ce006?w=600&q=80',
    'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?w=600&q=80',
    'https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=600&q=80',
    'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600&q=80',
    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&q=80',
    'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600&q=80',
];
?>
<style>
/* ── PAGE LAYOUT ── */
.sr-wrap{max-width:1400px;margin:0 auto;padding:18px 20px 40px;display:flex;gap:20px;align-items:flex-start}

/* ── SEARCH STRIP ── */
.search-strip{background:#fff;border-bottom:2px solid var(--border);box-shadow:var(--sh)}
.ss-form{max-width:1400px;margin:0 auto;padding:12px 20px;display:flex;align-items:stretch;gap:8px;flex-wrap:wrap}
.ss-field{flex:1;min-width:130px;border:1.5px solid var(--border);border-radius:9px;padding:9px 13px;position:relative;background:#fff;transition:.15s}
.ss-field:focus-within{border-color:var(--blue)}
.ss-label{font-size:9.5px;color:var(--t3);font-weight:900;text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:3px}
.ss-input{width:100%;border:none;font-size:14px;font-weight:700;color:var(--t1);padding:0;background:none}
.ss-btn{background:linear-gradient(135deg,var(--orange),#ff9500);color:#fff;border-radius:9px;padding:0 24px;font-size:14px;font-weight:900;transition:.2s;white-space:nowrap;min-height:58px}
.ss-btn:hover{opacity:.9;transform:translateY(-1px)}

/* ── SIDEBAR ── */
.sidebar{width:272px;flex-shrink:0;display:flex;flex-direction:column;gap:14px;position:sticky;top:72px;max-height:calc(100vh - 90px);overflow-y:auto}
.sidebar::-webkit-scrollbar{width:0}
.sbox{background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);overflow:hidden}
.sbox-head{padding:13px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.sbox-title{font-size:12.5px;font-weight:900;color:var(--t1);text-transform:uppercase;letter-spacing:.5px}
.sbox-clear{font-size:11.5px;color:var(--blue);font-weight:700;cursor:pointer;border:none;background:none}
.sbox-body{padding:13px 16px}

/* Sort */
.sort-opts{display:flex;flex-direction:column;gap:5px}
.sort-opt{display:flex;align-items:center;gap:9px;padding:9px 11px;border-radius:8px;cursor:pointer;border:1.5px solid var(--border);transition:.15s}
.sort-opt:hover{border-color:var(--blue);background:#fafcff}
.sort-opt.on{border-color:var(--blue);background:#f0f7ff}
.so-radio{width:16px;height:16px;border-radius:50%;border:2px solid #ccc;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.sort-opt.on .so-radio{border-color:var(--blue);background:var(--blue)}
.sort-opt.on .so-radio::after{content:'';width:5px;height:5px;border-radius:50%;background:#fff;display:block}
.so-label{font-size:12.5px;font-weight:700;color:var(--t2)}
.sort-opt.on .so-label{color:var(--blue)}

/* Price slider */
.price-disp{display:flex;justify-content:space-between;margin-bottom:8px}
.price-disp span{font-size:12.5px;font-weight:700;color:var(--t1)}
input[type=range]{width:100%;accent-color:var(--blue);cursor:pointer}
.price-labels{display:flex;justify-content:space-between;margin-top:5px;font-size:10.5px;color:var(--t3)}

/* Star filter */
.star-opts{display:flex;flex-direction:column;gap:5px}
.star-opt{display:flex;align-items:center;justify-content:space-between;padding:8px 10px;border-radius:8px;cursor:pointer;border:1.5px solid var(--border);transition:.15s}
.star-opt:hover{border-color:var(--blue);background:#fafcff}
.star-opt.on{border-color:var(--blue);background:#f0f7ff}
.star-opt-stars{display:flex;gap:2px;font-size:12px}
.star-opt-count{font-size:11px;color:var(--t3);font-weight:700}

/* Amenity checkboxes */
.amenity-list{display:flex;flex-direction:column;gap:5px}
.am-check{display:flex;align-items:center;gap:9px;padding:7px 10px;border-radius:8px;cursor:pointer;transition:.12s}
.am-check:hover{background:#f5f7fa}
.am-box{width:17px;height:17px;border-radius:4px;border:2px solid #ccc;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:.15s}
.am-check.on .am-box{background:var(--blue);border-color:var(--blue)}
.am-check.on .am-box::after{content:'✓';font-size:10px;color:#fff;font-weight:900}
.am-label{font-size:12.5px;font-weight:700;color:var(--t2)}
.am-check.on .am-label{color:var(--blue)}

/* ── RESULTS AREA ── */
.results-area{flex:1;min-width:0;display:flex;flex-direction:column;gap:14px}

/* Summary bar */
.results-hdr{background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);padding:13px 18px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
.results-count strong{font-size:16px;font-weight:900;color:var(--t1)}
.results-count{font-size:13px;color:var(--t2)}
.results-count em{font-style:normal;color:var(--blue);font-weight:700}

/* Sort chips */
.sort-chips{display:flex;gap:6px;flex-wrap:wrap}
.sort-chip{padding:6px 14px;border-radius:16px;border:1.5px solid var(--border);font-size:12px;font-weight:700;color:var(--t2);cursor:pointer;transition:.15s;white-space:nowrap}
.sort-chip:hover{border-color:var(--blue)}.sort-chip.on{border-color:var(--blue);background:#f0f7ff;color:var(--blue)}

/* ── HOTEL GRID ── */
.hotel-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}

/* ── HOTEL CARD ── */
.hotel-card{
  background:#fff;border-radius:var(--radius-lg);
  box-shadow:var(--sh);overflow:hidden;
  border:1.5px solid transparent;
  transition:all .22s;cursor:pointer;
  display:flex;flex-direction:column;
  text-decoration:none;color:inherit;
}
.hotel-card:hover{border-color:var(--blue);box-shadow:var(--sh2);transform:translateY(-3px)}
.hc-img-wrap{position:relative;height:165px;overflow:hidden;background:#f0f0f0}
.hc-img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s}
.hotel-card:hover .hc-img{transform:scale(1.05)}
.hc-badge{position:absolute;top:10px;left:10px;display:flex;gap:6px;flex-wrap:wrap}
.hc-badge-pill{
  font-size:10px;font-weight:900;padding:3px 9px;border-radius:10px;
  backdrop-filter:blur(6px);color:#fff;
}
.hc-fav{
  position:absolute;top:10px;right:10px;
  width:32px;height:32px;border-radius:50%;
  background:rgba(255,255,255,.9);
  display:flex;align-items:center;justify-content:center;
  font-size:14px;color:#ccc;transition:.2s;cursor:pointer;
  box-shadow:0 2px 8px rgba(0,0,0,.1);
}
.hc-fav:hover,.hc-fav.on{color:var(--red)}
.hc-price-tag{
  position:absolute;bottom:10px;right:10px;
  background:rgba(0,0,0,.72);color:#fff;
  border-radius:8px;padding:4px 10px;
  font-size:11px;font-weight:700;backdrop-filter:blur(4px);
}

.hc-body{padding:13px 14px;flex:1;display:flex;flex-direction:column;gap:4px}
.hc-stars{display:flex;gap:2px;font-size:11px;margin-bottom:2px}
.hc-name{font-size:13.5px;font-weight:900;color:var(--t1);line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.hc-city{font-size:11.5px;color:var(--t3);display:flex;align-items:center;gap:4px;margin-top:2px}
.hc-city i{font-size:10px;color:var(--blue)}
.hc-amenities{display:flex;gap:5px;flex-wrap:wrap;margin-top:6px}
.hc-am-chip{font-size:10px;background:#f0f2f5;color:var(--t2);padding:2px 7px;border-radius:8px;font-weight:700;white-space:nowrap}
.hc-footer{display:flex;align-items:flex-end;justify-content:space-between;margin-top:auto;padding-top:10px;border-top:1px solid var(--border)}
.hc-price-main{font-size:18px;font-weight:900;color:var(--blue);line-height:1}
.hc-per-night{font-size:10.5px;color:var(--t3)}
.hc-total{font-size:11px;color:var(--t3);margin-top:1px}
.btn-view{
  background:linear-gradient(135deg,var(--blue),#006be0);
  color:#fff;border-radius:8px;padding:8px 16px;
  font-size:12px;font-weight:900;transition:.18s;
  white-space:nowrap;
}
.btn-view:hover{opacity:.9}

/* Vip badge */
.vip-badge{background:linear-gradient(90deg,#d4af37,#ffd700);color:#1a1a2e;font-size:10px;font-weight:900;padding:3px 9px;border-radius:10px;display:inline-flex;align-items:center;gap:4px}
.vip-badge i{font-size:10px}

/* ── EMPTY STATE ── */
.empty-state{background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);padding:60px 20px;text-align:center;grid-column:span 3}
.empty-icon{font-size:60px;margin-bottom:14px;opacity:.3}
.empty-title{font-size:20px;font-weight:900;color:var(--t1);margin-bottom:8px}
.empty-sub{font-size:13.5px;color:var(--t2);margin-bottom:22px}
.btn-clear-filters{background:var(--blue);color:#fff;padding:11px 28px;border-radius:22px;font-size:14px;font-weight:900;display:inline-block;transition:.2s}
.btn-clear-filters:hover{background:#006be0}

/* ── PAGINATION ── */
.pagination{display:flex;align-items:center;justify-content:center;gap:6px;padding:10px 0}
.pg-btn{
  width:36px;height:36px;border-radius:8px;border:1.5px solid var(--border);
  display:flex;align-items:center;justify-content:center;
  font-size:13px;font-weight:700;color:var(--t2);cursor:pointer;transition:.15s;text-decoration:none;
}
.pg-btn:hover{border-color:var(--blue);color:var(--blue)}
.pg-btn.active{background:var(--blue);border-color:var(--blue);color:#fff}
.pg-btn.disabled{opacity:.35;cursor:not-allowed}

/* ── MAP TOGGLE ── */
.map-toggle{
  display:flex;align-items:center;gap:7px;
  background:#fff;border:1.5px solid var(--border);border-radius:9px;
  padding:8px 14px;font-size:12.5px;font-weight:700;color:var(--t2);
  cursor:pointer;transition:.15s;
}
.map-toggle:hover{border-color:var(--blue);color:var(--blue)}
.map-toggle i{color:var(--orange)}

@media(max-width:1100px){.hotel-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:860px){.sr-wrap{flex-direction:column}.sidebar{width:100%;position:static;max-height:none}}
@media(max-width:540px){.hotel-grid{grid-template-columns:1fr}}
</style>

<!-- SEARCH STRIP -->
<div class="search-strip">
  <form method="GET" action="stay_results.php" class="ss-form">
    <div class="ss-field">
      <span class="ss-label"><i class="fas fa-map-marker-alt"></i> City / Destination</span>
      <input class="ss-input" type="text" name="city" value="<?= htmlspecialchars($city) ?>" placeholder="Mumbai, Goa, Delhi…" required/>
    </div>
    <div class="ss-field">
      <span class="ss-label"><i class="fas fa-calendar-alt"></i> Check-in</span>
      <input class="ss-input" type="date" name="check_in" value="<?= $check_in ?>" min="<?= date('Y-m-d') ?>"/>
    </div>
    <div class="ss-field">
      <span class="ss-label"><i class="fas fa-calendar-check"></i> Check-out</span>
      <input class="ss-input" type="date" name="check_out" value="<?= $check_out ?>"/>
    </div>
    <div class="ss-field" style="max-width:110px">
      <span class="ss-label"><i class="fas fa-users"></i> Guests</span>
      <select class="ss-input" name="guests">
        <?php for($i=1;$i<=10;$i++): ?>
        <option value="<?=$i?>" <?=$guests==$i?'selected':''?>><?=$i?> Guest<?=$i>1?'s':''?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="ss-field" style="max-width:100px">
      <span class="ss-label"><i class="fas fa-door-open"></i> Rooms</span>
      <select class="ss-input" name="rooms">
        <?php for($i=1;$i<=5;$i++): ?>
        <option value="<?=$i?>" <?=$rooms==$i?'selected':''?>><?=$i?> Room<?=$i>1?'s':''?></option>
        <?php endfor; ?>
      </select>
    </div>
    <button type="submit" class="ss-btn"><i class="fas fa-search"></i> Search Hotels</button>
  </form>
</div>

<div class="sr-wrap">

  <!-- ── SIDEBAR ── -->
  <aside class="sidebar">

    <!-- Sort -->
    <div class="sbox">
      <div class="sbox-head"><span class="sbox-title">Sort By</span></div>
      <div class="sbox-body">
        <div class="sort-opts">
          <?php foreach([
            'price_asc'   => 'Price — Low to High',
            'price_desc'  => 'Price — High to Low',
            'rating_desc' => 'Rating — Highest First',
            'rating_asc'  => 'Rating — Lowest First',
          ] as $sv => $sl): ?>
          <div class="sort-opt <?= $sort===$sv?'on':'' ?>" onclick="applySort('<?=$sv?>')">
            <div class="so-radio"></div>
            <span class="so-label"><?=$sl?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Price Range -->
    <div class="sbox">
      <div class="sbox-head">
        <span class="sbox-title">Price Per Night</span>
        <button class="sbox-clear" onclick="resetPrice()">Reset</button>
      </div>
      <div class="sbox-body">
        <div class="price-disp">
          <span>₹<?= number_format($pr_row['mn']) ?></span>
          <span id="priceVal">₹<?= number_format($max_price) ?></span>
        </div>
        <input type="range" id="priceSlider"
               min="<?= (int)$pr_row['mn'] ?>"
               max="<?= max((int)$pr_row['mx'], 50000) ?>"
               value="<?= $max_price ?>"
               step="500"
               oninput="document.getElementById('priceVal').textContent='₹'+parseInt(this.value).toLocaleString('en-IN')"
               onchange="applyPriceFilter(this.value)"/>
        <div class="price-labels">
          <span>₹<?= number_format($pr_row['mn']) ?></span>
          <span>₹<?= number_format(max((int)$pr_row['mx'], 50000)) ?></span>
        </div>
      </div>
    </div>

    <!-- Star Rating -->
    <div class="sbox">
      <div class="sbox-head">
        <span class="sbox-title">Star Rating</span>
        <button class="sbox-clear" onclick="resetStars()">Any</button>
      </div>
      <div class="sbox-body">
        <div class="star-opts">
          <?php foreach ([5,4,3,2] as $s):
            $cnt_res = $conn->query("SELECT COUNT(*) c FROM hotels WHERE star_rating >= $s" . ($city ? " AND LOWER(city) LIKE LOWER('%$city%')" : ""));
            $cnt = $cnt_res ? $cnt_res->fetch_assoc()['c'] : 0;
          ?>
          <div class="star-opt <?= $min_stars == $s ? 'on':'' ?>" onclick="applyStars(<?=$s?>)">
            <div class="star-opt-stars">
              <?php for($i=1;$i<=5;$i++) echo $i<=$s?'<i class="fas fa-star" style="color:#fbbf24"></i>':'<i class="far fa-star" style="color:#e0e0e0"></i>'; ?>
            </div>
            <span class="star-opt-count"><?=$cnt?> hotels</span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Amenities -->
    <div class="sbox">
      <div class="sbox-head">
        <span class="sbox-title">Amenities</span>
        <button class="sbox-clear" onclick="clearAmenities()">Clear</button>
      </div>
      <div class="sbox-body">
        <div class="amenity-list">
          <?php foreach ($all_amenities as $am):
            $checked = in_array($am, $amenities_f);
          ?>
          <div class="am-check <?= $checked?'on':'' ?>" onclick="toggleAmenity(this,'<?= htmlspecialchars($am) ?>')">
            <div class="am-box"></div>
            <span class="am-label"><?= htmlspecialchars($am) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </aside>

  <!-- ── RESULTS AREA ── -->
  <div class="results-area">

    <!-- Summary bar -->
    <div class="results-hdr">
      <div class="results-count">
        Showing <strong><?= count($hotels) ?></strong> of <strong><?= $total ?></strong> hotels
        <?php if($city): ?> in <em><?= ucfirst(htmlspecialchars($city)) ?></em><?php endif; ?>
        &nbsp;·&nbsp; <?= $nights ?> night<?=$nights>1?'s':''?> &nbsp;·&nbsp; <?=$guests?> guest<?=$guests>1?'s':''?>
      </div>
      <div style="display:flex;align-items:center;gap:10px">
        <div class="map-toggle" onclick="jfToast('Map view coming soon! 🗺️','warn')">
          <i class="fas fa-map-marked-alt"></i> Map View
        </div>
        <!-- Sort chips -->
        <div class="sort-chips">
          <div class="sort-chip <?=$sort==='price_asc'?'on':''?>"   onclick="applySort('price_asc')">Cheapest</div>
          <div class="sort-chip <?=$sort==='rating_desc'?'on':''?>" onclick="applySort('rating_desc')">Top Rated</div>
          <div class="sort-chip <?=$sort==='price_desc'?'on':''?>"  onclick="applySort('price_desc')">Most Expensive</div>
        </div>
      </div>
    </div>

    <!-- Hotel Grid -->
    <div class="hotel-grid">
      <?php if (empty($hotels)): ?>
      <div class="empty-state">
        <div class="empty-icon">🏨</div>
        <div class="empty-title">No hotels found</div>
        <div class="empty-sub">
          <?php if ($city): ?>
          We couldn't find hotels in <strong><?= htmlspecialchars(ucfirst($city)) ?></strong> matching your filters.
          <?php else: ?>
          Please enter a destination city to search for hotels.
          <?php endif; ?>
        </div>
        <a href="stay_results.php" class="btn-clear-filters">Clear Filters</a>
      </div>

      <?php else: foreach ($hotels as $idx => $h):
        $img    = !empty($h['primary_image']) ? $h['primary_image'] : $img_pool[$idx % count($img_pool)];
        $ams    = array_map('trim', array_slice(explode(',', $h['amenities'] ?? ''), 0, 4));
        $total_price = $h['base_price'] * $nights;
        $detail_url  = "stay_details.php?id={$h['id']}&check_in={$check_in}&check_out={$check_out}&guests={$guests}&rooms={$rooms}";
      ?>
      <a href="<?= $detail_url ?>" class="hotel-card">
        <div class="hc-img-wrap">
          <img class="hc-img" src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($h['name']) ?>" loading="lazy"/>

          <!-- Badges -->
          <div class="hc-badge">
            <?php if ($h['vip_verified']): ?>
            <span class="hc-badge-pill" style="background:linear-gradient(90deg,#d4af37,#ffd700);color:#1a1a2e"><i class="fas fa-crown"></i> VIP</span>
            <?php endif; ?>
            <?php if ($h['star_rating'] >= 4.5): ?>
            <span class="hc-badge-pill" style="background:rgba(44,168,76,.85)">Top Rated</span>
            <?php elseif ($idx === 0 && $city): ?>
            <span class="hc-badge-pill" style="background:rgba(242,101,34,.85)">🔥 Popular</span>
            <?php endif; ?>
          </div>

          <div class="hc-fav" onclick="event.preventDefault();toggleFav(this,<?=$h['id']?>)">
            <i class="fas fa-heart"></i>
          </div>
          <div class="hc-price-tag">₹<?= number_format($h['base_price'],0) ?>/night</div>
        </div>

        <div class="hc-body">
          <div class="hc-stars"><?= stars($h['star_rating']) ?> <span style="font-size:11px;color:var(--t2);margin-left:4px;font-weight:700"><?= $h['star_rating'] ?></span></div>
          <div class="hc-name"><?= htmlspecialchars($h['name']) ?></div>
          <div class="hc-city"><i class="fas fa-map-marker-alt"></i><?= htmlspecialchars(ucfirst($h['city'])) ?></div>

          <?php if (!empty($ams)): ?>
          <div class="hc-amenities">
            <?php foreach ($ams as $am): if (trim($am)): ?>
            <span class="hc-am-chip"><?= htmlspecialchars(trim($am)) ?></span>
            <?php endif; endforeach; ?>
          </div>
          <?php endif; ?>

          <div class="hc-footer">
            <div>
              <div class="hc-price-main">₹<?= number_format($h['base_price'],0) ?></div>
              <div class="hc-per-night">per night</div>
              <div class="hc-total">₹<?= number_format($total_price,0) ?> total · <?=$nights?> night<?=$nights>1?'s':''?></div>
            </div>
            <span class="btn-view">View Deal</span>
          </div>
        </div>
      </a>
      <?php endforeach; endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="pagination">
      <?php
      $base_url = '?' . http_build_query(array_merge($_GET, ['page' => 1]));
      // Prev
      if ($page > 1): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page-1])) ?>" class="pg-btn"><i class="fas fa-chevron-left"></i></a>
      <?php endif;
      for ($p = max(1, $page-2); $p <= min($pages, $page+3); $p++): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>" class="pg-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
      <?php endfor;
      if ($page < $pages): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page+1])) ?>" class="pg-btn"><i class="fas fa-chevron-right"></i></a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

  </div>
</div>

<script>
function applySort(v) {
  const u = new URL(window.location.href);
  u.searchParams.set('sort', v); u.searchParams.set('page','1');
  window.location.href = u.toString();
}
function applyPriceFilter(v) {
  const u = new URL(window.location.href);
  u.searchParams.set('max_price', v); u.searchParams.set('page','1');
  window.location.href = u.toString();
}
function resetPrice() {
  const u = new URL(window.location.href);
  u.searchParams.delete('max_price'); window.location.href = u.toString();
}
function applyStars(v) {
  const u = new URL(window.location.href);
  u.searchParams.set('min_stars', v); u.searchParams.set('page','1');
  window.location.href = u.toString();
}
function resetStars() {
  const u = new URL(window.location.href);
  u.searchParams.delete('min_stars'); window.location.href = u.toString();
}
function toggleAmenity(el, name) {
  el.classList.toggle('on');
  const u = new URL(window.location.href);
  u.searchParams.delete('amenities[]');
  document.querySelectorAll('.am-check.on').forEach(a =>
    u.searchParams.append('amenities[]', a.querySelector('.am-label').textContent.trim())
  );
  u.searchParams.set('page','1');
  window.location.href = u.toString();
}
function clearAmenities() {
  const u = new URL(window.location.href);
  u.searchParams.delete('amenities[]');
  window.location.href = u.toString();
}
function toggleFav(btn, id) {
  btn.classList.toggle('on');
  jfToast(btn.classList.contains('on') ? '❤️ Added to wishlist' : 'Removed from wishlist');
}
</script>
<?php require_once 'footer.php'; ?>