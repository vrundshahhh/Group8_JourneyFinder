<?php
// car_results.php
require 'db.php';
require 'header.php';

$pickup_loc = isset($_GET['pickup_loc']) ? trim($_GET['pickup_loc']) : '';

try {
    $stmt = $pdo->prepare("SELECT * FROM cars WHERE location LIKE ?");
    $stmt->execute(["%$pickup_loc%"]);
    $cars = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database Error.");
}
?>

<style>
    .fleet-hero { padding: 200px 5vw 100px 5vw; background: var(--bg-surface); border-bottom: 1px solid var(--border-subtle); text-align: center; }
    .fleet-hero h1 { font-size: 5rem; margin-bottom: 15px; }
    .fleet-hero p { color: var(--text-muted); font-size: 1.1rem; letter-spacing: 3px; text-transform: uppercase; }

    .fleet-container { max-width: 1600px; margin: 0 auto; padding: 100px 5vw; }
    
    .car-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 40px; }
    .car-card { background: var(--bg-elevated); border: 1px solid var(--border-subtle); border-radius: 16px; overflow: hidden; transition: 0.5s; display: flex; flex-direction: column; }
    .car-card:hover { border-color: var(--gold-primary); transform: translateY(-15px); box-shadow: 0 20px 50px rgba(0,0,0,0.8); }
    
    .car-img-wrapper { height: 300px; background: #000; position: relative; }
    .car-img { width: 100%; height: 100%; object-fit: cover; opacity: 0.8; transition: 0.8s; }
    .car-card:hover .car-img { opacity: 1; transform: scale(1.05); }
    .car-badge { position: absolute; top: 20px; left: 20px; background: var(--gold-primary); color: #000; padding: 6px 15px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; border-radius: 4px; }
    
    .car-info { padding: 35px; flex-grow: 1; display: flex; flex-direction: column; }
    .car-title { font-family: var(--font-display); font-size: 2.2rem; margin-bottom: 5px; }
    .car-type { color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 25px; }
    
    .specs-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; flex-grow: 1; }
    .spec-item { display: flex; align-items: center; gap: 12px; font-size: 0.95rem; color: #ccc; }
    .spec-item i { color: var(--gold-primary); font-size: 1.3rem; }
    
    .car-footer { border-top: 1px solid var(--border-subtle); padding-top: 25px; display: flex; justify-content: space-between; align-items: flex-end; }
    .car-price { font-size: 1.8rem; font-weight: 600; color: #fff; }
    .car-price span { font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; }
    .btn-reserve { border: 1px solid var(--gold-primary); color: var(--gold-primary); padding: 12px 30px; border-radius: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; font-size: 0.85rem; transition: 0.4s; }
    .btn-reserve:hover { background: var(--gold-primary); color: #000; box-shadow: var(--gold-glow); }
</style>

<div class="fleet-hero reveal-up">
    <h1>The Motorcade in <i class="text-gold"><?php echo htmlspecialchars($pickup_loc ? $pickup_loc : 'India'); ?></i></h1>
    <p>Chauffeur-Driven & Executive Self-Drive Fleet</p>
</div>

<div class="fleet-container">
    <div class="car-grid">
        <?php if(empty($cars)): ?>
            <div style="text-align: center; padding: 100px; grid-column: span 3; border: 1px dashed var(--border-subtle); border-radius: 16px;" class="reveal-up delay-1">
                <h3 style="font-size: 2rem; color: var(--text-muted); margin-bottom: 15px;">No Vehicles Available</h3>
                <p style="color: var(--text-muted);">Our fleet is fully booked in this location. Please contact your concierge.</p>
            </div>
        <?php else: ?>
            <?php foreach ($cars as $index => $car): ?>
                <?php $delay = ($index % 3) * 0.2; ?>
                <div class="car-card reveal-up" style="animation-delay: <?php echo $delay; ?>s;">
                    <div class="car-img-wrapper">
                        <img src="<?php echo htmlspecialchars($car['image_url']); ?>" class="car-img" alt="Car">
                        <span class="car-badge"><?php echo htmlspecialchars($car['type']); ?></span>
                    </div>
                    <div class="car-info">
                        <div class="car-title"><?php echo htmlspecialchars($car['model']); ?></div>
                        <div class="car-type">Journey Finder Premium Fleet</div>
                        <div class="specs-grid">
                            <div class="spec-item"><i class="ri-user-star-line"></i> <?php echo $car['passengers']; ?> Guests</div>
                            <div class="spec-item"><i class="ri-settings-4-line"></i> <?php echo htmlspecialchars($car['transmission']); ?></div>
                            <div class="spec-item"><i class="ri-suitcase-2-line"></i> Secure Trunk</div>
                            <div class="spec-item"><i class="ri-steering-2-line"></i> Chauffeur Opt.</div>
                        </div>
                        <div class="car-footer">
                            <div class="car-price">₹<?php echo number_format($car['price_per_day'], 2); ?><br><span>Per Day</span></div>
                            <a href="checkout.php?type=car&id=<?php echo $car['car_id']; ?>" class="btn-reserve">Reserve</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require 'footer.php'; ?>