<?php
// setup_admin.php
require 'db.php';

$email = 'director@journeyfinder.com';
$password = 'Admin@123'; // The password you will use to log in
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, vip_status, is_vip) VALUES ('Executive Director', ?, ?, 'admin', 'verified', 1)");
    $stmt->execute([$email, $hashed_password]);
    echo "<h2 style='font-family:sans-serif; color: green;'>Success! Admin account created.</h2>";
    echo "<p style='font-family:sans-serif;'><strong>Email:</strong> director@journeyfinder.com<br><strong>Password:</strong> Admin@123</p>";
    echo "<p style='font-family:sans-serif; color: red;'>Please delete this file (setup_admin.php) immediately for security.</p>";
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo "<h2 style='font-family:sans-serif; color: orange;'>Admin already exists! You can log in with director@journeyfinder.com</h2>";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>