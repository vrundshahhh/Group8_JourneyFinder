<?php
require_once 'db.php';
$active_tab = 'hotels';
require_once 'header.php';

$id        = isset($_GET['id'])        ? (int)$_GET['id']                    : 0;
$check_in  = isset($_GET['check_in'])  ? clean($conn, $_GET['check_in'])      : date('Y-m-d', strtotime('+1 day'));
$check_out = isset($_GET['check_out']) ? clean($conn, $_GET['check_out'])     : date('Y-m-d', strtotime('+3 days'));
$guests    = isset($_GET['guests'])    ? (int)$_GET['guests']                 : 2;
$rooms     = isset($_GET['rooms'])     ? (int)$_GET['rooms']                  : 1;

if (!$id) { header("Location: stay_results.php"); exit(); }

// Fetch hotel
$hotel = $conn->query("SELECT * FROM hotels WHERE id=$id")->fetch_assoc();
if (!$hotel) { header("Location: stay_results.php"); exit(); }

$page_title = $hotel['name'];
$nights     = max(1,(int)((strtotime($check_out)-strtotime($check_in))/86400));

// Fetch rooms
$rooms_res  = $conn->query("SELECT * FROM rooms WHERE hotel_id=$id ORDER BY price_per_night ASC");
$room_list  = $rooms_res ? $rooms_res->fetch_all(MYSQLI_ASSOC) : [];

// Fetch reviews
$rev_res    = $conn->query("SELECT r.*, u.full_name FROM reviews r LEFT JOIN users u ON r.user_id=u.user_id WHERE r.hotel_id=$id ORDER BY r.created_at DESC LIMIT 8");
$reviews    = $rev_res ? $rev_res->fetch_all(MYSQLI_ASSOC) : [];

// Avg rating
$avg_res    = $conn->query("SELECT AVG(rating) ar, COUNT(*) cnt FROM reviews WHERE hotel_id=$id");
$avg_row    = $avg_res ? $avg_res->fetch_assoc() : ['ar'=>0,'cnt'=>0];
$avg_rating = round($avg_row['ar'] ?? $hotel['star_rating'], 1);
$rev_count  = (int)$avg_row['cnt'];

// Parse amenities
$amenities  = array_filter(array_map('trim', explode(',', $hotel['amenities'] ?? '')));

// Similar hotels
$city_esc   = clean($conn, $hotel['city']);
$similar_res= $conn->query("SELECT * FROM hotels WHERE LOWER(city)=LOWER('$city_esc') AND id!=$id ORDER BY star_rating DESC LIMIT 4");
$similar    = $similar_res ? $similar_res->fetch_all(MYSQLI_ASSOC) : [];

// Image gallery pool
$gallery_imgs = [
    'https://images.unsplash.com/photo-1542314831-c6a4d27ce006?w=900&q=80',
    'https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=900&q=80',
    'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=900&q=80',
    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=900&q=80',
    'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=900&q=80',
    'https://images.unsplash.com/photo-1445019980597-93fa8acb246c?w=900&q=80',
];
$main_img   = !empty($hotel['primary_image']) ? $hotel['primary_image'] : $gallery_imgs[0];

function stars(float $r): string {
    $out = '';
    for ($i=1;$i<=5;$i++) {
        if($r>=$i) $out.='<i class="fas fa-star" style="color:#fbbf24"></i>';
        elseif($r>=$i-.5) $out.='<i class="fas fa-star-half-alt" style="color:#fbbf24"></i>';
        else $out.='<i class="far fa-star" style="color:#e0e0e0"></i>';
    }
    return $out;
}

// Amenity icon map
$am_icons = [
    'wi-fi'=>'fa-wifi','wifi'=>'fa-wifi','pool'=>'fa-swimming-pool',
    'breakfast'=>'fa-coffee','spa'=>'fa-spa','gym'=>'fa-dumbbell',
    'fitness'=>'fa-dumbbell','parking'=>'fa-parking','restaurant'=>'fa-utensils',
    'bar'=>'fa-glass-martini-alt','beach'=>'fa-umbrella-beach',
    'pet'=>'fa-paw','shuttle'=>'fa-shuttle-van','kitchen'=>'fa-blender',
    'laundry'=>'fa-tshirt','air'=>'fa-wind','hot tub'=>'fa-hot-tub',
    'accessible'=>'fa-wheelchair','kid'=>'fa-baby','fireplace'=>'fa-fire',
];
function amIcon(string $am): string {
    global $am_icons;
    $al = strtolower($am);
    foreach ($am_icons as $key => $icon) {
        if (str_contains($al, $key)) return $icon;
    }
    return 'fa-check-circle';
}
?>
<style>
/* ── DETAIL PAGE ── */
.detail-wrap{max-width:1300px;margin:0 auto;padding:20px 20px 50px}

/* BREADCRUMB */
.breadcrumb{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--t3);margin-bottom:16px;flex-wrap:wrap}
.breadcrumb a{color:var(--blue);font-weight:700}
.breadcrumb a:hover{text-decoration:underline}
.breadcrumb i{font-size:10px}

/* GALLERY */
.gallery{display:grid;grid-template-columns:2fr 1fr;grid-template-rows:220px 220px;gap:6px;border-radius:var(--radius-xl);overflow:hidden;margin-bottom:22px;cursor:pointer}
.gallery-main{grid-row:span 2;position:relative;overflow:hidden}
.gallery-main img{width:100%;height:100%;object-fit:cover;transition:transform .4s}
.gallery:hover .gallery-main img{transform:scale(1.03)}
.gallery-thumb{position:relative;overflow:hidden}
.gallery-thumb img{width:100%;height:100%;object-fit:cover;transition:transform .3s}
.gallery-thumb:hover img{transform:scale(1.05)}
.gallery-thumb:last-child{position:relative}
.gallery-thumb:last-child::after{
  content:'View All Photos';position:absolute;inset:0;
  background:rgba(0,0,0,.5);color:#fff;font-size:14px;font-weight:900;
  display:flex;align-items:center;justify-content:center;backdrop-filter:blur(2px);
}
.gallery-badge{position:absolute;top:14px;left:14px;display:flex;gap:8px;flex-wrap:wrap;z-index:2}
.g-badge-pill{backdrop-filter:blur(8px);background:rgba(0,0,0,.45);color:#fff;font-size:11px;font-weight:900;padding:4px 12px;border-radius:12px}

/* CONTENT GRID */
.content-grid{display:grid;grid-template-columns:1fr 340px;gap:22px;align-items:flex-start}

/* LEFT COL */
.left-col{display:flex;flex-direction:column;gap:20px}

/* Hotel title block */
.hotel-title-block{background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);padding:22px 24px}
.htb-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:10px}
.htb-stars{display:flex;gap:3px;margin-bottom:6px}
.htb-name{font-size:24px;font-weight:900;color:var(--t1);line-height:1.3;margin-bottom:6px}
.htb-location{display:flex;align-items:center;gap:6px;font-size:13px;color:var(--t2)}
.htb-location i{color:var(--blue)}
.htb-rating{text-align:right;flex-shrink:0}
.htb-score{font-size:36px;font-weight:900;color:var(--blue);line-height:1}
.htb-score-label{font-size:11px;color:var(--t3);font-weight:700}
.htb-badge-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.htb-badge{display:flex;align-items:center;gap:6px;background:#f0f7ff;border:1px solid #c8e0ff;border-radius:20px;padding:5px 12px;font-size:12px;font-weight:700;color:var(--blue)}
.htb-badge i{font-size:11px}
.vip-verified-badge{background:linear-gradient(90deg,#d4af37,#ffd700);color:#1a1a2e;border:none}

/* Section card */
.section-card{background:#fff;border-radius:var(--radius-lg);box-shadow:var(--sh);overflow:hidden}
.sc-head{padding:16px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.sc-head-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.sc-head h3{font-size:15px;font-weight:900;color:var(--t1)}
.sc-body{padding:20px 22px}

/* Description */
.desc-text{font-size:13.5px;color:var(--t2);line-height:1.8}
.desc-toggle{display:inline-flex;align-items:center;gap:5px;color:var(--blue);font-size:12.5px;font-weight:700;cursor:pointer;margin-top:8px;border:none;background:none}

/* Amenities grid */
.amenities-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
.am-item{display:flex;align-items:center;gap:9px;padding:10px 12px;background:#f8f9fa;border-radius:10px}
.am-icon{width:32px;height:32px;border-radius:8px;background:#e3f2fd;color:var(--blue);display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0}
.am-name{font-size:12px;font-weight:700;color:var(--t2);line-height:1.3}

/* Rooms */
.room-list{display:flex;flex-direction:column;gap:14px}
.room-card{border:1.5px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;transition:.2s}
.room-card:hover{border-color:var(--blue);box-shadow:0 4px 18px rgba(0,140,255,.1)}
.rc-header{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;background:#fafbff}
.rc-name{font-size:14.5px;font-weight:900;color:var(--t1)}
.rc-guests{font-size:12px;color:var(--t3);margin-top:2px;display:flex;align-items:center;gap:5px}
.rc-guests i{color:var(--blue);font-size:11px}
.rc-body{padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;border-top:1px solid var(--border)}
.rc-features{display:flex;gap:8px;flex-wrap:wrap}
.rc-feat{font-size:11.5px;color:var(--t2);background:#f0f2f5;padding:3px 9px;border-radius:8px;font-weight:700;display:flex;align-items:center;gap:4px}
.rc-feat i{font-size:10px;color:var(--blue)}
.rc-price-block{text-align:right;flex-shrink:0}
.rc-price{font-size:20px;font-weight:900;color:var(--blue)}
.rc-per-night{font-size:11px;color:var(--t3)}
.rc-total{font-size:11.5px;color:var(--t2);font-weight:700;margin-top:2px}
.btn-book-room{
  background:linear-gradient(135deg,var(--orange),#ff9500);
  color:#fff;border-radius:9px;padding:10px 22px;
  font-size:13px;font-weight:900;transition:.2s;
  margin-top:8px;display:inline-block;cursor:pointer;border:none;
}
.btn-book-room:hover{opacity:.9;transform:translateY(-1px)}

/* No rooms */
.no-rooms{padding:24px;text-align:center;color:var(--t3);font-size:13.5px}
.no-rooms i{font-size:32px;margin-bottom:8px;display:block;opacity:.3}

/* Reviews */
.reviews-grid{display:flex;flex-direction:column;gap:14px}
.rev-card{background:#f8f9fa;border-radius:12px;padding:16px}
.rev-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
.rev-user{display:flex;align-items:center;gap:9px}
.rev-avatar{width:36px;height:36px;border-radius:50%;background:var(--blue);color:#fff;font-size:14px;font-weight:900;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.rev-name{font-size:13px;font-weight:700;color:var(--t1)}
.rev-date{font-size:11px;color:var(--t3);margin-top:1px}
.rev-score{background:var(--blue);color:#fff;font-size:12px;font-weight:900;padding:3px 10px;border-radius:8px}
.rev-text{font-size:13px;color:var(--t2);line-height:1.65}

/* Review form */
.rev-form{background:#f0f7ff;border:1.5px solid #c8e0ff;border-radius:12px;padding:18px}
.rev-form h4{font-size:14px;font-weight:900;color:var(--t1);margin-bottom:14px}
.star-select{display:flex;gap:6px;margin-bottom:12px}
.star-select i{font-size:24px;color:#e0e0e0;cursor:pointer;transition:.15s}
.star-select i:hover,.star-select i.on{color:#fbbf24}
.rev-textarea{width:100%;border:1.5px solid var(--border);border-radius:9px;padding:11px 13px;font-size:13.5px;color:var(--t1);resize:vertical;min-height:90px;font-family:'Lato',sans-serif;transition:.15s}
.rev-textarea:focus{border-color:var(--blue);outline:none}
.btn-submit-rev{background:var(--blue);color:#fff;border-radius:9px;padding:10px 24px;font-size:13.5px;font-weight:900;margin-top:10px;transition:.2s}
.btn-submit-rev:hover{background:#006be0}

/* Similar hotels */
.similar-scroll{display:flex;gap:14px;overflow-x:auto;padding-bottom:4px}
.similar-scroll::-webkit-scrollbar{height:0}
.sim-card{
  width:200px;flex-shrink:0;border-radius:12px;overflow:hidden;
  background:#fff;box-shadow:var(--sh);border:1.5px solid transparent;
  transition:.2s;text-decoration:none;color:inherit;
}
.sim-card:hover{border-color:var(--blue);transform:translateY(-2px)}
.sim-img{width:100%;height:120px;object-fit:cover}
.sim-body{padding:10px 12px}
.sim-name{font-size:12.5px;font-weight:900;color:var(--t1);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:4px}
.sim-price{font-size:13px;font-weight:900;color:var(--blue)}
.sim-per{font-size:10.5px;color:var(--t3)}

/* ── MAP ── */
.map-wrap{position:relative;height:380px;overflow:hidden}
.hotel-map{width:100%;height:100%;border:none;display:block}
.map-overlay{
  position:absolute;bottom:0;left:0;right:0;
  background:linear-gradient(0deg,rgba(0,0,0,.65) 0%,transparent 100%);
  padding:14px 18px;display:flex;align-items:center;justify-content:space-between;
}
.map-hotel-pin{
  display:flex;align-items:center;gap:10px;color:#fff;
}
.map-hotel-pin i{font-size:22px;color:#ef5350;text-shadow:0 2px 6px rgba(0,0,0,.4)}
.map-open-btn{
  display:flex;align-items:center;gap:7px;
  background:#fff;color:var(--blue);
  font-size:12px;font-weight:900;padding:8px 16px;
  border-radius:20px;text-decoration:none;transition:.2s;
  box-shadow:0 2px 10px rgba(0,0,0,.2);white-space:nowrap;
}
.map-open-btn:hover{background:var(--blue);color:#fff}
.nearby-strip{padding:16px 20px;border-top:1px solid var(--border);background:#fafbff}
.nearby-title{font-size:12px;font-weight:900;color:var(--t2);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px;display:flex;align-items:center;gap:7px}
.nearby-items{display:grid;grid-template-columns:repeat(2,1fr);gap:8px}
.nearby-item{
  font-size:12.5px;color:var(--t2);font-weight:700;
  background:#fff;border:1px solid var(--border);
  border-radius:9px;padding:9px 13px;
  display:flex;align-items:center;gap:0;
}

/* RIGHT: Booking Widget */
.booking-widget{position:sticky;top:72px;background:#fff;border-radius:var(--radius-xl);box-shadow:var(--sh3);overflow:hidden}
.bw-header{background:linear-gradient(135deg,#003580,#005ecb);padding:18px 20px}
.bw-header h3{color:#fff;font-size:15px;font-weight:900}
.bw-header p{color:rgba(255,255,255,.7);font-size:11.5px;margin-top:3px}
.bw-body{padding:18px 20px;display:flex;flex-direction:column;gap:12px}
.bw-field{border:1.5px solid var(--border);border-radius:10px;padding:11px 14px;transition:.15s}
.bw-field:focus-within{border-color:var(--blue)}
.bw-field-label{font-size:10px;color:var(--t3);font-weight:900;text-transform:uppercase;letter-spacing:.6px;margin-bottom:3px}
.bw-input{width:100%;border:none;font-size:14px;font-weight:700;color:var(--t1);background:transparent;font-family:'Lato',sans-serif}
.bw-input:focus{outline:none}
.bw-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.bw-price-summary{background:#f0f7ff;border-radius:10px;padding:14px}
.bwps-row{display:flex;justify-content:space-between;margin-bottom:7px;font-size:12.5px}
.bwps-label{color:var(--t2)}
.bwps-val{font-weight:700;color:var(--t1)}
.bwps-divider{border:none;border-top:1px dashed var(--border);margin:8px 0}
.bwps-total{display:flex;justify-content:space-between;font-size:15px;font-weight:900}
.bwps-total-val{color:var(--blue)}
.btn-book-now{
  width:100%;background:linear-gradient(135deg,var(--orange),#ff9500);
  color:#fff;border-radius:12px;padding:16px;
  font-size:16px;font-weight:900;text-transform:uppercase;letter-spacing:.5px;
  box-shadow:0 6px 20px rgba(242,101,34,.35);transition:.22s;
  display:flex;align-items:center;justify-content:center;gap:9px;border:none;cursor:pointer;
}
.btn-book-now:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(242,101,34,.45)}
.bw-note{font-size:11.5px;color:var(--t3);text-align:center;line-height:1.6;margin-top:4px}
.bw-perks{display:flex;flex-direction:column;gap:7px;padding:0 20px 18px}
.bw-perk{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--t2)}
.bw-perk i{color:var(--green);font-size:13px;width:16px}

@media(max-width:1024px){.content-grid{grid-template-columns:1fr}.booking-widget{position:static}.amenities-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:720px){.gallery{grid-template-columns:1fr;grid-template-rows:250px 0 0}.gallery-thumb{display:none}.amenities-grid{grid-template-columns:repeat(2,1fr)}.map-wrap{height:260px}.nearby-items{grid-template-columns:1fr}}
@media(max-width:480px){.amenities-grid{grid-template-columns:repeat(2,1fr)}.htb-name{font-size:20px}}
</style>

<div class="detail-wrap">

  <!-- Breadcrumb -->
  <div class="breadcrumb">
    <a href="index.php">Home</a>
    <i class="fas fa-chevron-right"></i>
    <a href="stay_results.php">Hotels</a>
    <i class="fas fa-chevron-right"></i>
    <a href="stay_results.php?city=<?= urlencode($hotel['city']) ?>&check_in=<?=$check_in?>&check_out=<?=$check_out?>&guests=<?=$guests?>">
      <?= htmlspecialchars(ucfirst($hotel['city'])) ?>
    </a>
    <i class="fas fa-chevron-right"></i>
    <span><?= htmlspecialchars($hotel['name']) ?></span>
  </div>

  <!-- Gallery -->
  <div class="gallery" onclick="openLightbox()">
    <div class="gallery-main">
      <img src="<?= htmlspecialchars($main_img) ?>" alt="<?= htmlspecialchars($hotel['name']) ?>"/>
      <div class="gallery-badge">
        <?php if($hotel['vip_verified']): ?><span class="g-badge-pill"><i class="fas fa-crown" style="color:var(--yellow)"></i> VIP Verified</span><?php endif; ?>
        <span class="g-badge-pill"><?= $hotel['star_rating'] ?>★ Rated</span>
      </div>
    </div>
    <?php foreach(array_slice($gallery_imgs, 1, 4) as $gi): ?>
    <div class="gallery-thumb"><img src="<?= $gi ?>" alt="Room"/></div>
    <?php endforeach; ?>
  </div>

  <div class="content-grid">

    <!-- LEFT COLUMN -->
    <div class="left-col">

      <!-- Title block -->
      <div class="hotel-title-block">
        <div class="htb-top">
          <div>
            <div class="htb-stars"><?= stars($hotel['star_rating']) ?> <span style="font-size:12px;color:var(--t2);font-weight:700;margin-left:6px"><?=$hotel['star_rating']?>/5</span></div>
            <h1 class="htb-name"><?= htmlspecialchars($hotel['name']) ?></h1>
            <div class="htb-location"><i class="fas fa-map-marker-alt"></i><?= htmlspecialchars(ucfirst($hotel['city'])) ?>, India</div>
          </div>
          <div class="htb-rating">
            <div class="htb-score"><?= $avg_rating ?: $hotel['star_rating'] ?></div>
            <div class="htb-score-label"><?= $rev_count ?> review<?=$rev_count!=1?'s':''?></div>
          </div>
        </div>
        <div class="htb-badge-row">
          <?php if ($hotel['vip_verified']): ?>
          <span class="htb-badge vip-verified-badge"><i class="fas fa-crown"></i> VIP Verified</span>
          <?php endif; ?>
          <span class="htb-badge"><i class="fas fa-check-circle"></i> Instant Confirmation</span>
          <span class="htb-badge"><i class="fas fa-undo"></i> Free Cancellation</span>
          <span class="htb-badge"><i class="fas fa-headset"></i> 24/7 Support</span>
        </div>
      </div>

      <!-- Description -->
      <div class="section-card">
        <div class="sc-head">
          <div class="sc-head-icon" style="background:#e3f2fd;color:#1565c0"><i class="fas fa-info-circle"></i></div>
          <h3>About this Property</h3>
        </div>
        <div class="sc-body">
          <p class="desc-text" id="descText">
            <?= nl2br(htmlspecialchars($hotel['description'] ?? '')) ?>
          </p>
        </div>
      </div>

      <!-- Amenities -->
      <?php if (!empty($amenities)): ?>
      <div class="section-card">
        <div class="sc-head">
          <div class="sc-head-icon" style="background:#e8f5e9;color:#2e7d32"><i class="fas fa-concierge-bell"></i></div>
          <h3>Amenities & Facilities</h3>
        </div>
        <div class="sc-body">
          <div class="amenities-grid">
            <?php foreach ($amenities as $am): if (!trim($am)) continue; ?>
            <div class="am-item">
              <div class="am-icon"><i class="fas <?= amIcon($am) ?>"></i></div>
              <span class="am-name"><?= htmlspecialchars(trim($am)) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- ── LOCATION MAP ── -->
      <div class="section-card">
        <div class="sc-head">
          <div class="sc-head-icon" style="background:#fce4ec;color:#c62828"><i class="fas fa-map-marker-alt"></i></div>
          <h3>Location &amp; Map</h3>
        </div>
        <div class="sc-body" style="padding:0">
          <!-- Google Maps embed using hotel name + city as query -->
          <?php
            $map_query = urlencode($hotel['name'] . ', ' . $hotel['city'] . ', India');
          ?>
          <div class="map-wrap">
            <iframe
              id="hotelMapFrame"
              class="hotel-map"
              loading="lazy"
              allowfullscreen
              referrerpolicy="no-referrer-when-downgrade"
              src="https://maps.google.com/maps?q=<?= $map_query ?>&output=embed&z=15">
            </iframe>
            <div class="map-overlay">
              <div class="map-hotel-pin">
                <i class="fas fa-map-marker-alt"></i>
                <div>
                  <div style="font-weight:900;font-size:13px"><?= htmlspecialchars($hotel['name']) ?></div>
                  <div style="font-size:11px;opacity:.8"><?= htmlspecialchars(ucfirst($hotel['city'])) ?>, India</div>
                </div>
              </div>
              <a href="https://maps.google.com/?q=<?= $map_query ?>" target="_blank" class="map-open-btn">
                <i class="fas fa-external-link-alt"></i> Open in Google Maps
              </a>
            </div>
          </div>
          <!-- Nearby landmarks -->
          <div class="nearby-strip">
            <div class="nearby-title"><i class="fas fa-compass" style="color:var(--blue)"></i> Nearby Landmarks</div>
            <div class="nearby-items">
              <?php
              // Generate contextual nearby places based on city
              $city_lower = strtolower($hotel['city']);
              $landmarks = match(true) {
                str_contains($city_lower,'goa')      => ['🏖 Calangute Beach — 3.2 km','✈ Goa Airport — 18 km','🛕 Shri Mangeshi Temple — 12 km','🍽 Café Brittos — 4.1 km'],
                str_contains($city_lower,'mumbai')   => ['🛕 Siddhivinayak Temple — 2.1 km','✈ BOM Airport — 26 km','🏖 Juhu Beach — 4.5 km','🛍 Linking Road — 1.8 km'],
                str_contains($city_lower,'delhi')    => ['🕌 India Gate — 5.4 km','✈ IGI Airport — 14 km','🛍 Connaught Place — 3.2 km','🏛 Qutub Minar — 8.7 km'],
                str_contains($city_lower,'jaipur')   => ['🏯 Amber Fort — 11 km','✈ Jaipur Airport — 12 km','🛍 Johari Bazaar — 2.3 km','🏰 City Palace — 4.1 km'],
                str_contains($city_lower,'kerala')   => ['⛵ Alleppey Backwaters — 8 km','✈ Cochin Airport — 28 km','🌴 Cherai Beach — 15 km','🌿 Athirappilly Falls — 55 km'],
                str_contains($city_lower,'manali')   => ['🏔 Rohtang Pass — 51 km','⛷ Solang Valley — 14 km','🛕 Hadimba Temple — 2.5 km','🌊 Beas River — 1.2 km'],
                str_contains($city_lower,'chennai')  => ['🏖 Marina Beach — 4.2 km','✈ Chennai Airport — 18 km','🛕 Kapaleeshwarar Temple — 3.1 km','🛍 T-Nagar — 6.5 km'],
                str_contains($city_lower,'kolkata')  => ['🏛 Victoria Memorial — 3.2 km','✈ Kolkata Airport — 17 km','🌉 Howrah Bridge — 4.8 km','🛍 New Market — 2.1 km'],
                str_contains($city_lower,'hyderabad')=> ['🏰 Golconda Fort — 11 km','✈ HYD Airport — 22 km','🕌 Charminar — 8.5 km','🛍 Laad Bazaar — 8.7 km'],
                str_contains($city_lower,'pune')     => ['🏯 Shaniwar Wada — 4.5 km','✈ Pune Airport — 9 km','⛪ Aga Khan Palace — 5 km','🛍 FC Road — 3.2 km'],
                str_contains($city_lower,'agra')     => ['🕌 Taj Mahal — 2.1 km','✈ Agra Airport — 7 km','🏯 Agra Fort — 3.4 km','🛍 Kinari Bazaar — 1.8 km'],
                str_contains($city_lower,'kochi')    => ['⛵ Kochi Harbour — 3.5 km','✈ Cochin Airport — 28 km','🏛 Fort Kochi — 6.2 km','🎣 Chinese Fishing Nets — 7.1 km'],
                default                              => ['✈ Nearest Airport — 15 km','🛍 City Centre — 3.5 km','🏥 City Hospital — 2.2 km','🚂 Railway Station — 4.8 km'],
              };
              ?>
              <?php foreach ($landmarks as $lm): ?>
              <div class="nearby-item"><?= $lm ?></div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Available Rooms -->
      <div class="section-card">
        <div class="sc-head">
          <div class="sc-head-icon" style="background:#fff3e0;color:#e65100"><i class="fas fa-door-open"></i></div>
          <h3>Available Room Types</h3>
        </div>
        <div class="sc-body">
          <?php if (empty($room_list)): ?>
          <div class="no-rooms">
            <i class="fas fa-door-closed"></i>
            No specific room types listed. Please use the booking form →
          </div>
          <?php else: ?>
          <div class="room-list">
            <?php foreach ($room_list as $rm):
              $room_total = $rm['price_per_night'] * $nights;
              $book_url   = "stay_checkout_details.php?hotel_id={$hotel['id']}&room_id={$rm['id']}&check_in={$check_in}&check_out={$check_out}&guests={$guests}&rooms={$rooms}";
            ?>
            <div class="room-card">
              <div class="rc-header">
                <div>
                  <div class="rc-name"><?= htmlspecialchars($rm['room_type']) ?></div>
                  <div class="rc-guests"><i class="fas fa-users"></i> Up to <?= $rm['max_guests'] ?> guests</div>
                </div>
                <?php if (($rm['quantity'] ?? 5) <= 3): ?>
                <span style="background:#fff3e0;color:var(--orange);font-size:11px;font-weight:900;padding:3px 10px;border-radius:8px"><i class="fas fa-fire"></i> Only <?=$rm['quantity']?> left!</span>
                <?php endif; ?>
              </div>
              <div class="rc-body">
                <div class="rc-features">
                  <span class="rc-feat"><i class="fas fa-wifi"></i> Free Wi-Fi</span>
                  <span class="rc-feat"><i class="fas fa-coffee"></i> Breakfast</span>
                  <span class="rc-feat"><i class="fas fa-tv"></i> Smart TV</span>
                  <span class="rc-feat"><i class="fas fa-snowflake"></i> AC</span>
                  <span class="rc-feat"><i class="fas fa-undo"></i> Free Cancellation</span>
                </div>
                <div class="rc-price-block">
                  <div class="rc-price">₹<?= number_format($rm['price_per_night'],0) ?></div>
                  <div class="rc-per-night">per night</div>
                  <div class="rc-total">₹<?= number_format($room_total,0) ?> · <?=$nights?> night<?=$nights>1?'s':''?></div>
                  <a href="<?= $book_url ?>" class="btn-book-room">Book This Room</a>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Reviews -->
      <div class="section-card">
        <div class="sc-head">
          <div class="sc-head-icon" style="background:#fff8e1;color:#f57f17"><i class="fas fa-star"></i></div>
          <h3>Guest Reviews <?php if ($rev_count): ?><span style="font-size:13px;color:var(--t3);font-weight:400">(<?=$rev_count?>)</span><?php endif; ?></h3>
        </div>
        <div class="sc-body">
          <?php if (!empty($reviews)): ?>
          <div class="reviews-grid" style="margin-bottom:20px">
            <?php foreach ($reviews as $rev): ?>
            <div class="rev-card">
              <div class="rev-header">
                <div class="rev-user">
                  <div class="rev-avatar"><?= strtoupper(substr($rev['full_name'] ?? 'G', 0, 1)) ?></div>
                  <div>
                    <div class="rev-name"><?= htmlspecialchars($rev['full_name'] ?? 'Guest') ?></div>
                    <div class="rev-date"><?= date('d M Y', strtotime($rev['created_at'])) ?></div>
                  </div>
                </div>
                <div class="rev-score"><?= $rev['rating'] ?>/5</div>
              </div>
              <div class="rev-text"><?= htmlspecialchars($rev['comment'] ?? '') ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <p style="color:var(--t3);font-size:13px;margin-bottom:16px">No reviews yet. Be the first to review!</p>
          <?php endif; ?>

          <!-- Submit review (logged in only) -->
          <?php if (isLoggedIn()): ?>
          <div class="rev-form">
            <h4>Write a Review</h4>
            <form method="POST" action="stay_details.php?id=<?=$id?>&check_in=<?=$check_in?>&check_out=<?=$check_out?>&guests=<?=$guests?>">
              <div style="font-size:11.5px;color:var(--t3);margin-bottom:6px;font-weight:700">Your Rating</div>
              <div class="star-select" id="starSelect">
                <?php for($s=1;$s<=5;$s++): ?>
                <i class="fas fa-star" data-val="<?=$s?>" onclick="setRevStar(<?=$s?>)"></i>
                <?php endfor; ?>
              </div>
              <input type="hidden" name="rating" id="revRating" value="5"/>
              <textarea class="rev-textarea" name="comment" placeholder="Share your experience — what did you love?"></textarea>
              <button type="submit" name="submit_review" class="btn-submit-rev"><i class="fas fa-paper-plane"></i> Submit Review</button>
            </form>
          </div>
          <?php else: ?>
          <div style="background:#f5f7fa;border-radius:10px;padding:14px;text-align:center;font-size:13px;color:var(--t2)">
            <a href="login.php" style="color:var(--blue);font-weight:700">Login</a> to write a review
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Similar hotels -->
      <?php if (!empty($similar)): ?>
      <div class="section-card">
        <div class="sc-head">
          <div class="sc-head-icon" style="background:#f3e5f5;color:#7c3aed"><i class="fas fa-th-large"></i></div>
          <h3>Similar Hotels in <?= htmlspecialchars(ucfirst($hotel['city'])) ?></h3>
        </div>
        <div class="sc-body" style="padding-bottom:10px">
          <div class="similar-scroll">
            <?php foreach ($similar as $s):
              $s_img = !empty($s['primary_image']) ? $s['primary_image'] : $gallery_imgs[0];
              $s_url = "stay_details.php?id={$s['id']}&check_in={$check_in}&check_out={$check_out}&guests={$guests}";
            ?>
            <a href="<?=$s_url?>" class="sim-card">
              <img class="sim-img" src="<?=htmlspecialchars($s_img)?>" alt="<?=htmlspecialchars($s['name'])?>"/>
              <div class="sim-body">
                <div class="sim-name"><?=htmlspecialchars($s['name'])?></div>
                <div class="sim-price">₹<?=number_format($s['base_price'],0)?></div>
                <div class="sim-per">per night</div>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

    </div><!-- /left-col -->

    <!-- BOOKING WIDGET -->
    <div>
      <div class="booking-widget">
        <div class="bw-header">
          <h3>Book Your Stay</h3>
          <p>Best price guaranteed · Free cancellation</p>
        </div>
        <form action="stay_checkout_details.php" method="GET" class="bw-body">
          <input type="hidden" name="hotel_id" value="<?= $hotel['id'] ?>"/>
          <div class="bw-row">
            <div class="bw-field">
              <div class="bw-field-label"><i class="fas fa-calendar-alt"></i> Check-in</div>
              <input class="bw-input" type="date" name="check_in" id="bw_ci" value="<?=$check_in?>" min="<?=date('Y-m-d')?>" onchange="updateNights()"/>
            </div>
            <div class="bw-field">
              <div class="bw-field-label"><i class="fas fa-calendar-check"></i> Check-out</div>
              <input class="bw-input" type="date" name="check_out" id="bw_co" value="<?=$check_out?>" onchange="updateNights()"/>
            </div>
          </div>
          <div class="bw-row">
            <div class="bw-field">
              <div class="bw-field-label"><i class="fas fa-users"></i> Guests</div>
              <select class="bw-input" name="guests">
                <?php for($i=1;$i<=10;$i++): ?>
                <option value="<?=$i?>" <?=$guests==$i?'selected':''?>><?=$i?> Guest<?=$i>1?'s':''?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="bw-field">
              <div class="bw-field-label"><i class="fas fa-door-open"></i> Rooms</div>
              <select class="bw-input" name="rooms">
                <?php for($i=1;$i<=5;$i++): ?>
                <option value="<?=$i?>" <?=$rooms==$i?'selected':''?>><?=$i?> Room<?=$i>1?'s':''?></option>
                <?php endfor; ?>
              </select>
            </div>
          </div>

          <!-- Price summary -->
          <div class="bw-price-summary">
            <div class="bwps-row">
              <span class="bwps-label">₹<?=number_format($hotel['base_price'],0)?> × <span id="nightsCount"><?=$nights?></span> night<?=$nights>1?'s':''?></span>
              <span class="bwps-val" id="baseCalc">₹<?=number_format($hotel['base_price']*$nights,0)?></span>
            </div>
            <div class="bwps-row">
              <span class="bwps-label">Taxes & Fees (12%)</span>
              <span class="bwps-val" id="taxCalc">₹<?=number_format($hotel['base_price']*$nights*0.12,0)?></span>
            </div>
            <hr class="bwps-divider"/>
            <div class="bwps-total">
              <span>Total</span>
              <span class="bwps-total-val" id="totalCalc">₹<?=number_format($hotel['base_price']*$nights*1.12,0)?></span>
            </div>
          </div>

          <button type="submit" class="btn-book-now">
            <i class="fas fa-lock"></i> Reserve Now
          </button>
          <p class="bw-note">You won't be charged yet · Free cancellation up to 24h before check-in</p>
        </form>
        <div class="bw-perks">
          <div class="bw-perk"><i class="fas fa-check-circle"></i> Instant booking confirmation</div>
          <div class="bw-perk"><i class="fas fa-shield-alt"></i> Secure & encrypted payment</div>
          <div class="bw-perk"><i class="fas fa-headset"></i> 24/7 customer support</div>
          <div class="bw-perk"><i class="fas fa-tag"></i> Best price guarantee</div>
        </div>
      </div>
    </div>

  </div><!-- /content-grid -->
</div><!-- /detail-wrap -->

<?php
// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review']) && isLoggedIn()) {
    $uid     = (int)$_SESSION['user_id'];
    $rating  = min(5, max(1, (int)$_POST['rating']));
    $comment = clean($conn, $_POST['comment'] ?? '');
    if ($comment) {
        $conn->query("INSERT INTO reviews (hotel_id,user_id,rating,comment) VALUES ($id,$uid,$rating,'$comment')");
        echo '<script>jfToast("Review submitted! Thank you 🌟");</script>';
    }
}
?>

<script>
const basePrice = <?= $hotel['base_price'] ?>;

function updateNights() {
  const ci = new Date(document.getElementById('bw_ci').value);
  const co = new Date(document.getElementById('bw_co').value);
  const nights = Math.max(1, Math.round((co - ci) / 86400000));
  const base   = basePrice * nights;
  const tax    = base * 0.12;
  document.getElementById('nightsCount').textContent = nights;
  document.getElementById('baseCalc').textContent    = '₹' + base.toLocaleString('en-IN');
  document.getElementById('taxCalc').textContent     = '₹' + Math.round(tax).toLocaleString('en-IN');
  document.getElementById('totalCalc').textContent   = '₹' + Math.round(base + tax).toLocaleString('en-IN');
}

function setRevStar(n) {
  document.querySelectorAll('#starSelect i').forEach((s,i) => s.classList.toggle('on', i < n));
  document.getElementById('revRating').value = n;
}
// Default 5 stars highlighted
document.querySelectorAll('#starSelect i').forEach(s => s.classList.add('on'));

function openLightbox() {
  jfToast('Full photo gallery coming soon! 📸', 'warn');
}
</script>

<?php require_once 'footer.php'; ?>