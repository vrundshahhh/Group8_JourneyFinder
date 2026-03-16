<?php
// partner_dashboard.php
session_start();
require 'db.php';
require 'header.php';

// 1. Check if logged in
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// 2. Strict Role Security: Kick out normal users and admins
if ($_SESSION['role'] !== 'partner') {
    die("<div class='top-spacer' style='text-align:center; padding:150px 5vw;'>
            <h3 style='font-size: 3rem; color: #ff4d4d;'>Access Denied</h3>
            <p style='color: var(--text-muted);'>You are not registered as an Estate Partner.</p>
            <a href='dashboard.php' style='color: var(--gold-primary); text-transform: uppercase; margin-top: 20px; display: inline-block;'>Return to Standard Portal</a>
         </div>");
}

$user_id = $_SESSION['user_id'];
$properties = []; // Initialize as an empty array to PREVENT the count() crash

try {
    $stmt = $pdo->prepare("SELECT * FROM partner_profiles WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $partner = $stmt->fetch();
    
    // Only search for hotels if the partner has a city defined
    if ($partner && !empty($partner['city'])) {
        $hotel_stmt = $pdo->prepare("SELECT * FROM hotels WHERE city = ?");
        $hotel_stmt->execute([$partner['city']]);
        $fetched_props = $hotel_stmt->fetchAll();
        
        // Ensure it's an array before passing it to the HTML
        if ($fetched_props) {
            $properties = $fetched_props;
        }
    }
} catch (PDOException $e) {
    die("Secure Database Connection Failed.");
}

// Fallback just in case the profile is missing
if (!$partner) {
    $partner = [
        'business_name' => 'Pending Registration',
        'verification_status' => 'pending',
        'city' => 'Unknown'
    ];
}
?>

<style>
    .dash-container { max-width: 1600px; margin: 150px auto 100px auto; padding: 0 5vw; }
    .dash-header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 1px solid var(--border-subtle); padding-bottom: 30px; margin-bottom: 50px; }
    .dash-header h2 { font-family: var(--font-display); font-size: 3.5rem; color: var(--text-light); line-height: 1; }
    .status-badge { padding: 10px 20px; border-radius: 50px; font-size: 0.85rem; font-weight: bold; text-transform: uppercase; letter-spacing: 2px; }
    .status-verified { background: rgba(212, 175, 55, 0.1); color: var(--gold-primary); border: 1px solid var(--gold-primary); box-shadow: var(--gold-glow); }
    .status-pending { background: rgba(255, 165, 0, 0.1); color: orange; border: 1px solid orange; }
    .overview-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px; margin-bottom: 60px; }
    .stat-card { background: var(--bg-surface); border: 1px solid var(--border-subtle); padding: 40px; border-radius: 16px; }
    .stat-card h4 { font-family: var(--font-ui); color: var(--text-muted); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 15px; }
    .stat-card .val { font-family: var(--font-display); font-size: 4rem; color: var(--gold-primary); line-height: 1; }
    .property-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .btn-add { background: var(--gold-primary); color: #000; padding: 12px 30px; border-radius: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; transition: 0.4s; display: flex; align-items: center; gap: 8px; }
    .btn-add:hover { background: #fff; box-shadow: var(--gold-glow); }
    .property-list { display: grid; grid-template-columns: repeat(3, 1fr); gap: 40px; }
    .prop-card { background: var(--bg-elevated); border: 1px solid var(--border-subtle); border-radius: 16px; overflow: hidden; transition: 0.4s; }
    .prop-card:hover { border-color: var(--gold-primary); transform: translateY(-10px); }
    .prop-img { width: 100%; height: 250px; object-fit: cover; filter: brightness(0.8); }
    .prop-info { padding: 35px; }
    .prop-info h3 { font-family: var(--font-display); font-size: 2rem; margin-bottom: 10px; }
    .prop-actions { margin-top: 30px; display: flex; gap: 15px; border-top: 1px solid var(--border-subtle); padding-top: 20px; }
    .btn-action { background: rgba(255,255,255,0.02); border: 1px solid var(--border-subtle); color: #fff; padding: 10px 20px; border-radius: 6px; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: 0.4s; flex: 1; text-align: center; }
    .btn-action:hover { background: var(--gold-primary); color: #000; border-color: var(--gold-primary); }
</style>

<div class="dash-container reveal-up">
    <div class="dash-header">
        <div>
            <h2 style="color: var(--gold-primary);">Director's Desk</h2>
            <p style="color: var(--text-muted); margin-top: 10px; font-size: 1.1rem;">Welcome, Executive Team of <?php echo htmlspecialchars($partner['business_name']); ?></p>
        </div>
        <div>
            <span class="status-badge <?php echo $partner['verification_status'] == 'verified' ? 'status-verified' : 'status-pending'; ?>">
                <i class="ri-shield-check-fill"></i> Status: <?php echo htmlspecialchars($partner['verification_status']); ?>
            </span>
        </div>
    </div>

    <div class="overview-grid reveal-up delay-1">
        <div class="stat-card">
            <h4>Active Estates</h4>
            <div class="val"><?php echo count($properties); ?></div>
        </div>
        <div class="stat-card">
            <h4>VIP Bookings (YTD)</h4>
            <div class="val">42</div>
        </div>
        <div class="stat-card">
            <h4>Total Revenue</h4>
            <div class="val" style="font-size: 3rem; margin-top: 10px;">₹4.2M</div>
        </div>
    </div>

    <div class="property-header reveal-up delay-2">
        <h3 style="font-family: var(--font-display); font-size: 3rem;">Your Registry</h3>
        <a href="#" class="btn-add"><i class="ri-add-line"></i> Add New Estate</a>
    </div>

    <div class="property-list reveal-up delay-2">
        <?php if(empty($properties)): ?>
            <div style="padding: 50px; grid-column: span 3; text-align: center; border: 1px dashed var(--border-subtle); border-radius: 16px; color: var(--text-muted);">
                No properties are currently linked to this director account.
            </div>
        <?php else: ?>
            <?php foreach($properties as $prop): ?>
                <div class="prop-card">
                    <img src="<?php echo htmlspecialchars($prop['primary_image'] ?: 'https://images.unsplash.com/photo-1542314831-c6a4d27ce006'); ?>" class="prop-img">
                    <div class="prop-info">
                        <h3><?php echo htmlspecialchars($prop['name']); ?></h3>
                        <p style="color: var(--gold-primary); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 2px;"><i class="ri-map-pin-line"></i> <?php echo htmlspecialchars($prop['city']); ?></p>
                        
                        <div style="margin-top: 25px; font-size: 1.1rem; color: #fff;">
                            <strong>Starting Rate:</strong> ₹<?php echo number_format($prop['base_price'], 2); ?>
                        </div>
                        
                        <div class="prop-actions">
                            <button class="btn-action"><i class="ri-edit-line"></i> Edit</button>
                            <button class="btn-action"><i class="ri-hotel-bed-line"></i> Suites</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require 'footer.php'; ?>