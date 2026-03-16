<?php
// car_details.php
require 'db.php';
require 'header.php';

$car_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $stmt = $pdo->prepare("SELECT * FROM cars WHERE car_id = ?");
    $stmt->execute([$car_id]);
    $car = $stmt->fetch();
} catch (PDOException $e) {
    die("Fleet Database Error.");
}

if (!$car) {
    die("<div style='padding: 150px; color: white; text-align: center;'>Vehicle not found in the fleet.</div>");
}
?>

<style>
    .booking-flow { max-width: 1400px; margin: 150px auto 100px auto; padding: 0 5vw; display: grid; grid-template-columns: 1.5fr 1fr; gap: 60px; align-items: start; }
    
    .form-panel { background: var(--bg-surface); border: 1px solid var(--border-subtle); padding: 40px; border-radius: 16px; }
    .panel-title { font-family: var(--font-display); font-size: 2.5rem; margin-bottom: 20px; color: #fff; line-height: 1; }
    
    .form-group { margin-bottom: 25px; }
    .form-group label { display: block; font-size: 0.8rem; color: var(--gold-primary); text-transform: uppercase; margin-bottom: 10px; letter-spacing: 1px; font-weight: 600; }
    .form-control { width: 100%; background: rgba(255,255,255,0.02); border: 1px solid var(--border-subtle); color: #fff; padding: 15px; border-radius: 8px; outline: none; transition: 0.3s; }
    .form-control:focus { border-color: var(--gold-primary); }
    
    .summary-panel { background: var(--bg-elevated); border: 1px solid var(--border-subtle); border-radius: 16px; overflow: hidden; position: sticky; top: 120px; box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
    .sum-img { width: 100%; height: 250px; object-fit: cover; }
    .sum-body { padding: 30px; }
    
    .btn-continue { width: 100%; background: var(--gold-primary); color: #000; padding: 20px; border: none; font-size: 1.1rem; font-weight: bold; text-transform: uppercase; letter-spacing: 2px; cursor: pointer; transition: 0.3s; border-radius: 8px; }
    .btn-continue:hover { background: #fff; box-shadow: var(--gold-glow); }

    .checkbox-wrap { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: var(--text-light); }
    .checkbox-wrap input { accent-color: var(--gold-primary); width: 18px; height: 18px; }
</style>

<div class="booking-flow reveal-up">
    <div class="form-panel">
        <h2 class="panel-title">Fleet Reservation</h2>
        <p style="color: var(--text-muted); margin-bottom: 30px;">Confirm your logistics for the <?php echo htmlspecialchars($car['model']); ?>.</p>
        
        <form action="checkout.php" method="GET">
            <input type="hidden" name="type" value="car">
            <input type="hidden" name="id" value="<?php echo $car['car_id']; ?>">

            <div class="form-group">
                <label>Primary Driver Name</label>
                <input type="text" class="form-control" name="driver_name" required>
            </div>

            <div class="checkbox-wrap">
                <input type="checkbox" id="age_check" checked> 
                <label for="age_check" style="margin:0; font-size:0.9rem; text-transform:none; color:#fff;">Driver is between 30 - 65 years old?</label>
            </div>

            <div class="form-group" id="age_input_group" style="display:none;">
                <label style="color: #ff4d4d;">Enter Exact Driver Age</label>
                <input type="number" class="form-control" name="driver_age" placeholder="Required for insurance purposes" min="18" max="99">
            </div>

            <div class="checkbox-wrap" style="margin-top: 30px;">
                <input type="checkbox" id="diff_dropoff_check"> 
                <label for="diff_dropoff_check" style="margin:0; font-size:0.9rem; text-transform:none; color:#fff;">Drop off vehicle at a different location?</label>
            </div>

            <div class="form-group" id="dropoff_input_group" style="display:none;">
                <label>New Drop-off Location</label>
                <input type="text" class="form-control" name="custom_dropoff" placeholder="Enter city or airport code">
            </div>

            <button type="submit" class="btn-continue" style="margin-top: 20px;">Proceed to Encrypted Payment</button>
        </form>
    </div>

    <div class="summary-panel">
        <img src="<?php echo htmlspecialchars($car['image_url']); ?>" class="sum-img">
        <div class="sum-body">
            <div style="font-family: var(--font-display); font-size: 2rem; color: #fff; margin-bottom: 5px;"><?php echo htmlspecialchars($car['model']); ?></div>
            <div style="color: var(--gold-primary); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 20px;"><i class="ri-map-pin-line"></i> Pick-up: <?php echo htmlspecialchars($car['location']); ?></div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; color: #ccc; font-size: 0.9rem;">
                <div><i class="ri-user-star-line" style="color:var(--gold-primary);"></i> <?php echo $car['passengers']; ?> Seats</div>
                <div><i class="ri-settings-4-line" style="color:var(--gold-primary);"></i> <?php echo htmlspecialchars($car['transmission']); ?></div>
            </div>

            <div style="border-top: 1px solid var(--border-subtle); padding-top: 20px; display: flex; justify-content: space-between; align-items: center;">
                <span style="color: var(--text-muted);">Daily Rate</span>
                <span style="color: #fff; font-size: 1.5rem; font-weight: bold;">₹<?php echo number_format($car['price_per_day'], 2); ?></span>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle Driver Age Input
    const ageCheck = document.getElementById('age_check');
    const ageInputGroup = document.getElementById('age_input_group');
    ageCheck.addEventListener('change', function() {
        if(!this.checked) {
            ageInputGroup.style.display = 'block';
            ageInputGroup.querySelector('input').required = true;
        } else {
            ageInputGroup.style.display = 'none';
            ageInputGroup.querySelector('input').required = false;
        }
    });

    // Toggle Different Drop-off Location Input
    const dropoffCheck = document.getElementById('diff_dropoff_check');
    const dropoffInputGroup = document.getElementById('dropoff_input_group');
    dropoffCheck.addEventListener('change', function() {
        if(this.checked) {
            dropoffInputGroup.style.display = 'block';
            dropoffInputGroup.querySelector('input').required = true;
        } else {
            dropoffInputGroup.style.display = 'none';
            dropoffInputGroup.querySelector('input').required = false;
        }
    });
</script>

<?php require 'footer.php'; ?>