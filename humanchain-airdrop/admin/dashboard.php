<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$page_title = "Admin Dashboard";
$success = '';

// Handle claim status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_claim'])) {
        $id = (int)$_POST['claim_id'];
        $stmt = $pdo->prepare("DELETE FROM claims WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Claim record deleted";
    }
}

// Get all claims
$stmt = $pdo->query("SELECT * FROM claims ORDER BY claimed_at DESC");
$claims = $stmt->fetchAll();

// Get stats
$total_claims = $pdo->query("SELECT COUNT(*) FROM claims")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <div class="container">
        <div class="glass-card">
            <h1>Admin Dashboard</h1>
            
            <?php if ($success): ?>
                <div class="success-message"><?= $success ?></div>
            <?php endif; ?>
            
            <div class="stats">
                <h2>Total Claims: <?= $total_claims ?></h2>
            </div>
            
            <h2>Claimed Wallets</h2>
            <table class="claims-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Wallet Address</th>
                        <th>Claimed At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($claims as $claim): ?>
                    <tr>
                        <td><?= $claim['id'] ?></td>
                        <td><?= htmlspecialchars($claim['wallet_address']) ?></td>
                        <td><?= date('M d, Y H:i', strtotime($claim['claimed_at'])) ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Are you sure?');">
                                <input type="hidden" name="claim_id" value="<?= $claim['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <button type="submit" name="delete_claim" class="btn-delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>