<!-- <?php
session_start();
require_once 'includes/functions.php';
require_once 'includes/db.php';

$page_title = "Claim Tokens";
$error = '';
$success = '';

// Check if wallet is verified
if (empty($_SESSION['verified_wallet']) {
    header("Location: connect.php");
    exit;
}

$wallet = $_SESSION['verified_wallet'];

// Check if already claimed
$stmt = $pdo->prepare("SELECT * FROM claims WHERE wallet_address = ?");
$stmt->execute([$wallet]);
$existing = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'])) {
        $error = "Security validation failed. Please try again.";
    } elseif ($existing) {
        $error = "This wallet has already claimed tokens";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO claims (wallet_address) VALUES (?)");
            $stmt->execute([$wallet]);
            $success = "Tokens claimed successfully!";
            $existing = true;
        } catch (PDOException $e) {
            $error = "Error processing claim: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <div class="container">
        <div class="glass-card">
            <h1>Claim Your Tokens</h1>
            <p>Connected wallet: <?= htmlspecialchars($wallet) ?></p>
            
            <?php if ($error): ?>
                <div class="error-message"><?= $error ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message"><?= $success ?></div>
            <?php endif; ?>
            
            <?php if (!$existing): ?>
                <form method="POST">
                    <p>You're eligible to claim 1,000 HCT tokens</p>
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <button type="submit" class="cta-button">Claim HCT Tokens</button>
                </form>
            <?php else: ?>
                <p>✅ You've already claimed your tokens</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> -->

<?php
session_start();
require_once 'includes/functions.php';
require_once 'includes/db.php';

// Check if wallet is verified
if (!isset($_SESSION['verified_wallet']) || !isset($_SESSION['wallet_verified_at'])) {
    header('Location: connect.php');
    exit;
}

// Check if verification is still valid (1 hour limit)
if (time() - $_SESSION['wallet_verified_at'] > 3600) {
    unset($_SESSION['verified_wallet']);
    unset($_SESSION['wallet_verified_at']);
    header('Location: connect.php');
    exit;
}

$wallet_address = $_SESSION['verified_wallet'];
$error = '';
$success = '';
$claimed = false;

// Check if wallet has already claimed
$db = get_database_connection();
if ($db) {
    $stmt = $db->prepare("SELECT * FROM claims WHERE wallet_address = ? AND status = 'claimed'");
    $stmt->bind_param("s", $wallet_address);
    $stmt->execute();
    $result = $stmt->get_result();
    $claimed = $result->num_rows > 0;
    $stmt->close();
}

// Check eligibility (simplified - you can add more complex logic)
$eligible_amount = check_wallet_eligibility($wallet_address);
$is_eligible = $eligible_amount > 0;

// Process claim
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$claimed) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid security token. Please try again.';
    } elseif (!$is_eligible) {
        $error = 'Your wallet is not eligible for the airdrop.';
    } else {
        // Process the claim
        if ($db) {
            $stmt = $db->prepare("INSERT INTO claims (wallet_address, amount, status, claimed_at) VALUES (?, ?, 'claimed', NOW()) ON DUPLICATE KEY UPDATE status = 'claimed', claimed_at = NOW(), amount = ?");
            $stmt->bind_param("sdd", $wallet_address, $eligible_amount, $eligible_amount);
            
            if ($stmt->execute()) {
                $success = "Congratulations! You have successfully claimed {$eligible_amount} HCT tokens.";
                $claimed = true;
                
                // Log the claim
                log_claim($wallet_address, $eligible_amount);
            } else {
                $error = 'Failed to process claim. Please try again.';
            }
            $stmt->close();
        } else {
            $error = 'Database connection failed. Please try again later.';
        }
    }
}

// Generate new CSRF token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Get claim statistics
$total_claims = 0;
$total_distributed = 0;
if ($db) {
    $result = $db->query("SELECT COUNT(*) as count, SUM(amount) as total FROM claims WHERE status = 'claimed'");
    if ($result && $row = $result->fetch_assoc()) {
        $total_claims = $row['count'] ?? 0;
        $total_distributed = $row['total'] ?? 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claim Tokens - HumanChain</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <div class="container">
        <div class="hero-section">
            <div class="glass-card main-card">
                <div class="logo">
                    <h1>HumanChain</h1>
                    <div class="logo-accent"></div>
                </div>
                
                <div class="hero-content">
                    <h2>Claim Your HCT Tokens</h2>
                    <p class="hero-description">
                        Wallet: <strong style="color: var(--accent-color);"><?php echo mask_wallet_address($wallet_address); ?></strong>
                    </p>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-container">
                        <?php if ($claimed): ?>
                            <!-- Already Claimed -->
                            <div class="glass-card" style="padding: 40px; text-align: center;">
                                <div style="font-size: 4rem; margin-bottom: 20px;">🎉</div>
                                <h3 style="color: var(--success-color); margin-bottom: 15px;">Tokens Successfully Claimed!</h3>
                                <p style="font-size: 1.2rem; margin-bottom: 20px;">
                                    You have already claimed <strong style="color: var(--accent-color);"><?php echo number_format($eligible_amount); ?> HCT</strong> tokens.
                                </p>
                                <p style="color: var(--text-muted);">
                                    Your tokens will be distributed to your wallet within 24-48 hours.
                                </p>
                                
                                <div class="stats-row" style="margin-top: 30px;">
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo number_format($eligible_amount); ?></div>
                                        <div class="stat-label">Your HCT Tokens</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number">✓</div>
                                        <div class="stat-label">Claim Status</div>
                                    </div>
                                </div>
                            </div>
                            
                        <?php elseif ($is_eligible): ?>
                            <!-- Eligible to Claim -->
                            <div class="glass-card" style="padding: 30px; margin-bottom: 30px;">
                                <h3 style="color: var(--success-color); margin-bottom: 15px;">🎊 Congratulations!</h3>
                                <p style="margin-bottom: 20px;">
                                    Your wallet is eligible to claim <strong style="color: var(--accent-color); font-size: 1.3rem;"><?php echo number_format($eligible_amount); ?> HCT</strong> tokens.
                                </p>
                                
                                <div class="eligibility-details" style="background: var(--secondary-bg); padding: 20px; border-radius: 10px; margin-bottom: 25px;">
                                    <h4 style="color: var(--text-secondary); margin-bottom: 10px;">Eligibility Details:</h4>
                                    <ul style="list-style: none; padding: 0;">
                                        <li style="margin-bottom: 8px;">✓ Valid Ethereum wallet</li>
                                        <li style="margin-bottom: 8px;">✓ Signature verified</li>
                                        <li style="margin-bottom: 8px;">✓ First-time claimant</li>
                                        <li style="margin-bottom: 8px;">✓ Allocation: <?php echo number_format($eligible_amount); ?> HCT</li>
                                    </ul>
                                </div>
                                
                                <form method="POST" action="" class="claim-form">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    
                                    <div style="background: var(--glass-bg); padding: 20px; border-radius: 10px; margin-bottom: 25px; border: 1px solid var(--glass-border);">
                                        <h4 style="color: var(--accent-color); margin-bottom: 15px;">Important Notice:</h4>
                                        <ul style="text-align: left; color: var(--text-secondary); line-height: 1.6;">
                                            <li>Tokens will be distributed within 24-48 hours</li>
                                            <li>You can only claim once per wallet</li>
                                            <li>Make sure your wallet can receive ERC-20 tokens</li>
                                            <li>Keep your transaction receipt for records</li>
                                        </ul>
                                    </div>
                                    
                                    <button type="submit" class="form-button" style="font-size: 1.2rem; padding: 18px;">
                                        🚀 Claim <?php echo number_format($eligible_amount); ?> HCT Tokens
                                    </button>
                                </form>
                            </div>
                            
                        <?php else: ?>
                            <!-- Not Eligible -->
                            <div class="glass-card" style="padding: 40px; text-align: center;">
                                <div style="font-size: 4rem; margin-bottom: 20px;">😔</div>
                                <h3 style="color: var(--warning-color); margin-bottom: 15px;">Not Eligible</h3>
                                <p style="font-size: 1.1rem; margin-bottom: 20px;">
                                    Unfortunately, your wallet is not eligible for the HumanChain airdrop.
                                </p>
                                
                                <div style="background: var(--glass-bg); padding: 20px; border-radius: 10px; margin-bottom: 25px; border: 1px solid var(--glass-border); text-align: left;">
                                    <h4 style="color: var(--text-secondary); margin-bottom: 15px;">Possible reasons:</h4>
                                    <ul style="color: var(--text-muted); line-height: 1.6;">
                                        <li>Wallet not in the eligibility list</li>
                                        <li>Already claimed from another wallet</li>
                                        <li>Insufficient activity requirements</li>
                                        <li>Airdrop allocation exhausted</li>
                                    </ul>
                                </div>
                                
                                <p style="color: var(--text-muted);">
                                    Stay tuned for future airdrops and opportunities!
                                </p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Statistics -->
                        <div class="stats-row" style="margin-top: 40px;">
                            <div class="stat-item">
                                <div class="stat-number"><?php echo number_format($total_claims); ?></div>
                                <div class="stat-label">Total Claims</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo number_format($total_distributed); ?></div>
                                <div class="stat-label">HCT Distributed</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo number_format(500000 - $total_distributed); ?></div>
                                <div class="stat-label">HCT Remaining</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="cta-section" style="margin-top: 40px;">
                        <form method="GET" action="index.php" style="display: inline-block; margin-right: 15px;">
                            <button type="submit" class="form-button" style="background: transparent; border: 1px solid var(--glass-border); color: var(--text-secondary); width: auto;">
                                ← Back to Home
                            </button>
                        </form>
                        
                        <form method="GET" action="connect.php" style="display: inline-block;">
                            <button type="submit" class="form-button" style="background: transparent; border: 1px solid var(--glass-border); color: var(--text-secondary); width: auto;">
                                🔄 Connect Different Wallet
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="background-effects">
                <div class="glow-orb orb-1"></div>
                <div class="glow-orb orb-2"></div>
                <div class="glow-orb orb-3"></div>
            </div>
        </div>
        
        <footer class="footer">
            <p>&copy; 2025 HumanChain. All rights reserved.</p>
            <div class="footer-links">
                <a href="#terms">Terms</a>
                <a href="#privacy">Privacy</a>
                <a href="#security">Security</a>
            </div>
        </footer>
    </div>
</body>
</html>