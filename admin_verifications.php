<?php
// admin_verification.php
session_start();
require 'db.php';
require 'header.php';

// Strict Admin Access Control
if (!isset($_SESSION['user_logged_in']) || $_SESSION['role'] !== 'admin') {
    die("<div class='top-spacer' style='text-align:center; color:#ff4d4d; padding:100px;'><h3>Access Denied</h3></div>");
}

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $user_id = (int)$_POST['target_user_id'];
    $action = $_POST['action'];

    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE users SET vip_status = 'verified', is_vip = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE users SET vip_status = 'rejected', is_vip = 0 WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }
}

try {
    // Fetch pending users
    $stmt = $pdo->query("SELECT user_id, full_name, email, created_at FROM users WHERE vip_status = 'pending' ORDER BY created_at ASC");
    $pending_users = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database Error.");
}
?>

<style>
    .admin-wrapper { max-width: 1400px; margin: 150px auto 100px auto; padding: 0 5vw; }
    .admin-header { border-bottom: 1px solid var(--border-subtle); padding-bottom: 30px; margin-bottom: 50px; display: flex; justify-content: space-between; align-items: flex-end; }
    .admin-header h1 { font-family: var(--font-display); font-size: 3rem; color: var(--gold-primary); margin-bottom: 5px; }
    
    .table-container { background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 16px; overflow: hidden; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 25px; text-align: left; border-bottom: 1px solid var(--border-subtle); }
    th { color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 2px; background: rgba(255,255,255,0.02); }
    td { color: #fff; font-size: 1rem; vertical-align: middle; }
    
    .btn-action { padding: 10px 20px; border-radius: 6px; font-size: 0.8rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; border: none; transition: 0.3s; }
    .btn-approve { background: rgba(40, 167, 69, 0.1); color: #28a745; border: 1px solid #28a745; }
    .btn-approve:hover { background: #28a745; color: #000; }
    .btn-reject { background: rgba(255, 77, 77, 0.1); color: #ff4d4d; border: 1px solid #ff4d4d; margin-left: 10px; }
    .btn-reject:hover { background: #ff4d4d; color: #fff; }
</style>

<div class="admin-wrapper reveal-up">
    <div class="admin-header">
        <div>
            <h1>VIP Verifications</h1>
            <p style="color: var(--text-muted);">Review and authenticate elite client profiles.</p>
        </div>
        <a href="admin_dashboard.php" style="color: var(--gold-primary); text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1px;"><i class="ri-arrow-left-line"></i> Back to Hub</a>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Applicant Name</th>
                    <th>Secure Email</th>
                    <th>Application Date</th>
                    <th>Submitted Credentials</th>
                    <th>Decision</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($pending_users)): ?>
                    <tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 50px;">No pending VIP applications. The queue is clear.</td></tr>
                <?php else: ?>
                    <?php foreach($pending_users as $user): ?>
                        <tr>
                            <td style="font-weight: bold;"><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td style="color: var(--text-muted);"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td style="color: var(--text-muted);"><?php echo date('d M Y, H:i', strtotime($user['created_at'])); ?></td>
                            <td><a href="#" style="color: var(--gold-primary); font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase;"><i class="ri-attachment-2"></i> View Passport PDF</a></td>
                            <td>
                                <form method="POST" style="display: inline-flex;">
                                    <input type="hidden" name="target_user_id" value="<?php echo $user['user_id']; ?>">
                                    <button type="submit" name="action" value="approve" class="btn-action btn-approve"><i class="ri-check-line"></i> Approve</button>
                                    <button type="submit" name="action" value="reject" class="btn-action btn-reject"><i class="ri-close-line"></i> Reject</button>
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