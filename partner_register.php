<?php
// partner_register.php
session_start();
require 'db.php';
require 'header.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $director_name = trim($_POST['director_name']);
    $email = trim($_POST['business_email']);
    $password = trim($_POST['password']);
    
    $b_name = trim($_POST['business_name']);
    $phone = trim($_POST['phone_number']);
    $type = trim($_POST['business_type']);
    $tax_id = trim($_POST['tax_id']); 
    $city = trim($_POST['city']);
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetchColumn() > 0) {
        $error = "An account with this email already exists. Please log in.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // 1. Create the Partner User Account
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'partner')");
            $stmt->execute([$director_name, $email, $hashed_password]);
            
            $new_user_id = $pdo->lastInsertId();
            
            // 2. Create the Business Profile linked to the new account
            $stmt = $pdo->prepare("INSERT INTO partner_profiles (user_id, business_name, business_email, phone_number, business_type, tax_id, city, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$new_user_id, $b_name, $email, $phone, $type, $tax_id, $city]);
            
            $pdo->commit();
            $message = "Your dossier has been securely submitted. You can now log in to your Director's Desk, pending full verification.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Secure transmission failed. Please contact our concierge directly.";
        }
    }
}
?>

<style>
    .partner-hero { height: 70vh; position: relative; display: flex; align-items: center; justify-content: center; text-align: center; background: linear-gradient(to bottom, rgba(0,0,0,0.5), var(--bg-base)), url('https://images.unsplash.com/photo-1542401886-65d6c61db217?q=80&w=2070') center/cover; background-attachment: fixed; margin-top: -100px; padding-top: 100px; }
    .partner-hero h1 { font-family: var(--font-display); font-size: 5rem; margin-bottom: 20px; line-height: 1; text-shadow: 0 10px 40px rgba(0,0,0,0.9); }
    .partner-hero p { font-size: 1.1rem; letter-spacing: 5px; text-transform: uppercase; color: var(--gold-primary); max-width: 800px; margin: 0 auto; line-height: 1.8; }

    .registry-container { max-width: 1000px; margin: -100px auto 100px auto; position: relative; z-index: 10; padding: 0 5vw; }
    
    .form-card { background: rgba(10,10,10,0.85); backdrop-filter: blur(30px); padding: 60px; border-radius: 20px; border: 1px solid var(--border-subtle); box-shadow: 0 30px 60px rgba(0,0,0,0.9); position: relative; overflow: hidden; }
    .form-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 3px; background: var(--gold-primary); }

    .form-header { text-align: center; margin-bottom: 50px; }
    .form-header h2 { font-family: var(--font-display); font-size: 3.5rem; margin-bottom: 10px; }
    .form-header p { color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; }

    .form-group { margin-bottom: 30px; }
    .form-group label { display: block; font-size: 0.75rem; color: var(--gold-primary); text-transform: uppercase; margin-bottom: 10px; letter-spacing: 2px; font-weight: 600; }
    .form-control { width: 100%; background: rgba(255,255,255,0.02); border: 1px solid var(--border-subtle); color: #fff; padding: 18px 25px; border-radius: 8px; font-size: 1.05rem; transition: 0.4s; outline: none; }
    .form-control:focus { border-color: var(--gold-primary); background: rgba(212,175,55,0.04); }
    select.form-control { appearance: none; cursor: pointer; }
    
    .row-split { display: flex; gap: 30px; }
    .row-split .form-group { flex: 1; }

    .btn-submit { width: 100%; background: var(--gold-primary); color: #000; padding: 22px; border-radius: 8px; font-size: 1.1rem; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; border: none; cursor: pointer; transition: 0.4s; margin-top: 20px; }
    .btn-submit:hover { background: #fff; box-shadow: var(--gold-glow); transform: translateY(-2px); }

    .alert-success { background: rgba(212, 175, 55, 0.1); border: 1px solid var(--gold-primary); color: var(--gold-primary); padding: 30px; border-radius: 12px; text-align: center; font-weight: 400; line-height: 1.8; font-size: 1.1rem; margin-bottom: 40px; }
    .alert-error { background: rgba(255, 77, 77, 0.1); border: 1px solid #ff4d4d; color: #ff4d4d; padding: 20px; border-radius: 12px; margin-bottom: 30px; font-size: 1rem; }
</style>

<div class="partner-hero reveal-up">
    <div>
        <h1>List Your <i class="text-gold">Estate</i></h1>
        <p>Gain access to India's most affluent demographic, diplomats, and global elite.</p>
    </div>
</div>

<div class="registry-container reveal-up delay-1">
    <div class="form-card">
        <?php if($message): ?>
            <div class="alert-success"><i class="ri-shield-check-fill" style="font-size: 2.5rem; display: block; margin-bottom: 15px;"></i> <?php echo $message; ?></div>
            <a href="login.php" class="btn-submit" style="text-align: center; display: block;">Proceed to Director's Portal</a>
        <?php else: ?>
            <div class="form-header">
                <h2>The Curation Board</h2>
                <p>Journey Finder operates on a strictly invite-only basis. Create your Director account and submit your estate's credentials below.</p>
            </div>

            <?php if($error): ?>
                <div class="alert-error"><i class="ri-error-warning-fill"></i> <?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                
                <h3 style="color: #fff; margin-bottom: 20px; font-family: var(--font-display); font-size: 1.5rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 10px;">Director Account Credentials</h3>
                <div class="row-split">
                    <div class="form-group">
                        <label>Director Full Name</label>
                        <input type="text" name="director_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Secure Passkey</label>
                        <input type="password" name="password" class="form-control" placeholder="Create a password" required>
                    </div>
                </div>

                <h3 style="color: #fff; margin: 40px 0 20px 0; font-family: var(--font-display); font-size: 1.5rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 10px;">Estate Information</h3>
                
                <div class="row-split">
                    <div class="form-group">
                        <label>Registered Estate Name</label>
                        <input type="text" name="business_name" class="form-control" placeholder="e.g. Taj Lake Palace" required>
                    </div>
                    <div class="form-group">
                        <label>Property Classification</label>
                        <select name="business_type" class="form-control" required>
                            <option value="Heritage Palace">Heritage Palace</option>
                            <option value="Private Villa">Private Villa / Estate</option>
                            <option value="Himalayan Lodge">Himalayan Lodge</option>
                            <option value="Wilderness Reserve">Wilderness Reserve</option>
                        </select>
                    </div>
                </div>
                
                <div class="row-split">
                    <div class="form-group">
                        <label>Corporate Email (Login ID)</label>
                        <input type="email" name="business_email" class="form-control" placeholder="director@estate.com" required>
                    </div>
                    <div class="form-group">
                        <label>Direct Secure Line</label>
                        <input type="text" name="phone_number" class="form-control" placeholder="+91" required>
                    </div>
                </div>

                <div class="row-split">
                    <div class="form-group">
                        <label>Geographic Region</label>
                        <input type="text" name="city" class="form-control" placeholder="e.g. Udaipur, Rajasthan" required>
                    </div>
                    <div class="form-group">
                        <label>Indian Govt. GSTIN</label>
                        <input type="text" name="tax_id" class="form-control" placeholder="Enter valid GST Number" required>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Register Estate & Create Account</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require 'footer.php'; ?>