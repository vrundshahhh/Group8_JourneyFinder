<?php
// attraction_results.php
require 'db.php';
require 'header.php';

$location = isset($_GET['location']) ? trim($_GET['location']) : '';

try {
    $stmt = $pdo->prepare("SELECT * FROM attractions WHERE location LIKE ? OR name LIKE ?");
    $stmt->execute(["%$location%", "%$location%"]);
    $attractions = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<style>
    .results-container { max-width: 1400px; margin: 100px auto 50px auto; padding: 0 4rem; }
    .results-header { margin-bottom: 3rem; border-bottom: 1px solid var(--border-glass); padding-bottom: 20px; }
    .results-header h2 { font-family: var(--font-serif); font-size: 3rem; margin-bottom: 10px; }
    
    .attr-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 25px; }
    .attr-card { background: #0a0a0a; border: 1px solid var(--border-glass); border-radius: var(--radius-lg); overflow: hidden; transition: 0.4s ease; display: flex; flex-direction: column; }
    .attr-card:hover { transform: translateY(-10px); border-color: var(--accent); box-shadow: 0 15px 30px rgba(0,0,0,0.8); }
    .attr-img-wrapper { position: relative; height: 200px; }
    .attr-img { width: 100%; height: 100%; object-fit: cover; }
    
    .badge-permit { position: absolute; top: 15px; left: 15px; background: #ff4d4d; color: #fff; padding: 5px 12px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; border-radius: 4px; letter-spacing: 1px; box-shadow: 0 2px 10px rgba(255, 77, 77, 0.4); }
    
    .attr-info { padding: 20px; display: flex; flex-direction: column; flex-grow: 1; }
    .attr-title { font-family: var(--font-serif); font-size: 1.5rem; margin-bottom: 5px; }
    .attr-location { color: var(--accent); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; }
    .attr-desc { color: var(--text-muted); font-size: 0.85rem; line-height: 1.5; margin-bottom: 20px; flex-grow: 1; }
    
    .attr-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-glass); padding-top: 15px; }
    .attr-price { font-size: 1.3rem; font-weight: 700; color: #fff; }
    .attr-duration { font-size: 0.85rem; color: var(--text-muted); display: flex; align-items: center; gap: 5px; }
    .btn-book { background: var(--accent); color: #000; padding: 8px 15px; border-radius: 6px; font-weight: 600; font-size: 0.85rem; transition: 0.3s; }
    .btn-book:hover { background: #fff; box-shadow: 0 0 15px var(--accent-glow); }
</style>

<div class="results-container animate-up">
    <div class="results-header">
        <h2>Experiences in <i><?php echo htmlspecialchars($location ? $location : 'All Destinations'); ?></i></h2>
        <p style="color: var(--text-muted);"><?php echo count($attractions); ?> exclusive activities found.</p>
    </div>

    <div class="attr-grid">
        <?php if(empty($attractions)): ?>
            <p style="color: #ccc; font-size: 1.2rem; grid-column: span 4;">No experiences found. Let us customize a journey for you.</p>
        <?php else: ?>
            <?php foreach ($attractions as $attr): ?>
                <div class="attr-card">
                    <div class="attr-img-wrapper">
                        <img src="<?php echo htmlspecialchars($attr['image_url']); ?>" class="attr-img" alt="Attraction">
                        <?php if($attr['requires_permit']): ?>
                            <span class="badge-permit"><i class="ri-error-warning-line"></i> Permit Required</span>
                        <?php endif; ?>
                    </div>
                    <div class="attr-info">
                        <div class="attr-title"><?php echo htmlspecialchars($attr['name']); ?></div>
                        <div class="attr-location"><i class="ri-map-pin-line"></i> <?php echo htmlspecialchars($attr['location']); ?></div>
                        <div class="attr-desc"><?php echo htmlspecialchars(substr($attr['description'], 0, 100)) . '...'; ?></div>
                        
                        <div class="attr-duration" style="margin-bottom: 10px;">
                            <i class="ri-time-line"></i> Duration: <?php echo htmlspecialchars($attr['duration']); ?>
                        </div>
                        
                        <div class="attr-footer">
                            <div class="attr-price">₹<?php echo number_format($attr['price'], 2); ?></div>
                            <a href="checkout.php?type=attraction&id=<?php echo $attr['attraction_id']; ?>" class="btn-book">Reserve</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require 'footer.php'; ?>