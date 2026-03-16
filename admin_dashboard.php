<?php
// admin_dashboard.php
session_start();
require 'db.php';
require 'header.php';

// Strict Admin Access Control
if (!isset($_SESSION['user_logged_in']) || $_SESSION['role'] !== 'admin') {
    die("<div class='top-spacer' style='text-align:center; color:#ff4d4d; padding:100px;'><h3>Access Denied</h3><p>Level 5 Security Clearance Required.</p></div>");
}

try {
    // Get VIP Application Stats
    $stmt_vip = $pdo->query("SELECT COUNT(*) FROM users WHERE vip_status = 'pending'");
    $pending_vips = $stmt_vip->fetchColumn();

    // Get Permit Stats
    $stmt_permits = $pdo->query("SELECT COUNT(*) FROM permits WHERE status = 'pending'");
    $pending_permits = $stmt_permits->fetchColumn();

} catch (PDOException $e) {
    die("Admin Database Error.");
}
?>

<style>
    .admin-wrapper { max-width: 1400px; margin: 150px auto 100px auto; padding: 0 5vw; }
    .admin-header { border-bottom: 1px solid var(--border-subtle); padding-bottom: 30px; margin-bottom: 50px; }
    .admin-header h1 { font-family: var(--font-display); font-size: 3.5rem; color: var(--gold-primary); margin-bottom: 10px; }
    
    .dashboard-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 40px; margin-bottom: 60px; }
    
    .admin-card { background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 16px; padding: 40px; text-align: center; transition: 0.4s; }
    .admin-card:hover { border-color: var(--gold-primary); transform: translateY(-5px); box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
    .admin-card i { font-size: 4rem; color: var(--gold-primary); margin-bottom: 20px; display: block; }
    .admin-card h3 { font-size: 1.5rem; margin-bottom: 10px; color: #fff; }
    .admin-card p { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 30px; }
    
    .stat-badge { background: rgba(255, 77, 77, 0.1); border: 1px solid #ff4d4d; color: #ff4d4d; padding: 5px 15px; border-radius: 50px; font-weight: bold; margin-bottom: 20px; display: inline-block; font-size: 0.85rem; letter-spacing: 1px; }
    
    .btn-admin { background: var(--gold-primary); color: #000; padding: 15px 30px; border-radius: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; font-size: 0.9rem; transition: 0.3s; display: inline-block; }
    .btn-admin:hover { background: #fff; box-shadow: var(--gold-glow); }
</style>

<div class="admin-wrapper reveal-up">
    <div class="admin-header">
        <h1>Command Center</h1>
        <p style="color: var(--text-muted); font-size: 1.1rem; letter-spacing: 1px;">Director Operations & Curation Board</p>
    </div>

    <div class="dashboard-grid">
        <div class="admin-card">
            <i class="ri-vip-crown-fill"></i>
            <h3>Diplomat & VIP Verification</h3>
            <p>Review uploaded government IDs and diplomatic passports to grant elite platform access.</p>
            
            <?php if($pending_vips > 0): ?>
                <div class="stat-badge"><?php echo $pending_vips; ?> Action Required</div><br>
            <?php else: ?>
                <div style="color: #28a745; margin-bottom: 20px; font-size: 0.85rem; text-transform: uppercase; font-weight: bold;">All Clear</div>
            <?php endif; ?>
            
            <a href="admin_verification.php" class="btn-admin">Access Board</a>
        </div>

        <div class="admin-card">
            <i class="ri-passport-fill"></i>
            <h3>Government Clearances (ILP/PAP)</h3>
            <p>Process travel permits for restricted frontiers like Ladakh, Sikkim, and the Andamans.</p>
            
            <?php if($pending_permits > 0): ?>
                <div class="stat-badge" style="background: rgba(255, 165, 0, 0.1); color: orange; border-color: orange;">
                    <?php echo $pending_permits; ?> Action Required
                </div><br>
            <?php else: ?>
                <div style="color: #28a745; margin-bottom: 20px; font-size: 0.85rem; text-transform: uppercase; font-weight: bold;">All Clear</div>
            <?php endif; ?>
            
            <a href="admin_permits.php" class="btn-admin">Process Permits</a>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>