<?php
// admin_permits.php
require 'db.php';
require 'header.php'; // In production, an admin should have an exclusive header

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_permit'])) {
    $permit_id = $_POST['permit_id'];
    $new_status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE permits SET status = ? WHERE permit_id = ?");
    $stmt->execute([$new_status, $permit_id]);
}

try {
    $stmt = $pdo->query("SELECT * FROM permits ORDER BY submitted_at DESC");
    $permits = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database Error.");
}
?>

<style>
    .admin-wrapper { max-width: 1600px; margin: 150px auto 100px auto; padding: 0 5vw; }
    
    .admin-header { border-bottom: 1px solid var(--border-subtle); padding-bottom: 30px; margin-bottom: 50px; }
    .admin-header h2 { font-family: var(--font-display); font-size: 3.5rem; color: var(--gold-primary); margin-bottom: 10px; line-height: 1; }
    .admin-header p { color: var(--text-muted); font-size: 1.1rem; letter-spacing: 1px; }
    
    .permit-table-container { background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 16px; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.5); }
    .permit-table { width: 100%; border-collapse: collapse; }
    .permit-table th { background: rgba(255,255,255,0.02); padding: 25px; text-align: left; font-size: 0.8rem; text-transform: uppercase; color: var(--gold-primary); letter-spacing: 2px; border-bottom: 1px solid var(--border-subtle); }
    .permit-table td { padding: 25px; border-bottom: 1px solid var(--border-subtle); font-size: 1rem; vertical-align: middle; color: #fff; }
    .permit-table tr:hover { background: rgba(255,255,255,0.01); }
    
    .badge-status { padding: 8px 15px; border-radius: 6px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
    .bg-pending { background: rgba(255, 165, 0, 0.1); color: orange; border: 1px solid orange; }
    .bg-approved { background: rgba(40, 167, 69, 0.1); color: #28a745; border: 1px solid #28a745; }
    .bg-rejected { background: rgba(255, 77, 77, 0.1); color: #ff4d4d; border: 1px solid #ff4d4d; }
    
    .action-form { display: flex; gap: 15px; align-items: center; }
    .action-select { background: rgba(0,0,0,0.8); color: #fff; border: 1px solid var(--border-subtle); padding: 10px 15px; border-radius: 6px; outline: none; font-size: 0.9rem; cursor: pointer; }
    .action-select:focus { border-color: var(--gold-primary); }
    .btn-update { background: var(--gold-primary); color: #000; border: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; font-size: 0.8rem; cursor: pointer; transition: 0.3s; }
    .btn-update:hover { background: #fff; box-shadow: var(--gold-glow); }
</style>

<div class="admin-wrapper reveal-up">
    <div class="admin-header">
        <h2>Government Clearances</h2>
        <p>Command center for processing Inner Line Permits (ILP) and Diplomatic Visas for restricted frontiers.</p>
    </div>

    <div class="permit-table-container reveal-up delay-1">
        <table class="permit-table">
            <thead>
                <tr>
                    <th>Ref ID</th>
                    <th>Traveler ID</th>
                    <th>Restricted Frontier</th>
                    <th>Filing Date</th>
                    <th>Govt. Status</th>
                    <th>Action Command</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($permits)): ?>
                    <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 60px; font-style: italic;">No clearance requests currently in the queue.</td></tr>
                <?php else: ?>
                    <?php foreach($permits as $p): ?>
                        <tr>
                            <td style="color: var(--text-muted);">#JF-<?php echo str_pad($p['permit_id'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td>Diplomat <?php echo $p['user_id']; ?></td>
                            <td style="font-weight: bold; letter-spacing: 1px;"><i class="ri-map-pin-2-fill" style="color: var(--gold-primary);"></i> <?php echo htmlspecialchars($p['location_name']); ?></td>
                            <td style="color: var(--text-muted);"><?php echo date('d M, Y', strtotime($p['submitted_at'])); ?></td>
                            <td>
                                <span class="badge-status <?php echo $p['status'] == 'pending' ? 'bg-pending' : ($p['status'] == 'approved' ? 'bg-approved' : 'bg-rejected'); ?>">
                                    <?php echo htmlspecialchars($p['status']); ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="permit_id" value="<?php echo $p['permit_id']; ?>">
                                    <select name="status" class="action-select">
                                        <option value="pending" <?php if($p['status'] == 'pending') echo 'selected'; ?>>Processing</option>
                                        <option value="approved" <?php if($p['status'] == 'approved') echo 'selected'; ?>>Issue ILP Clearance</option>
                                        <option value="rejected" <?php if($p['status'] == 'rejected') echo 'selected'; ?>>Deny Clearance</option>
                                    </select>
                                    <button type="submit" name="update_permit" class="btn-update">Execute</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'footer.php'; ?>