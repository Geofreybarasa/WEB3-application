<!-- <?php
session_start();
require_once 'includes/functions.php';

$page_title = "Connect Wallet";
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'])) {
        $error = "Security validation failed. Please try again.";
    } else {
        $address = trim($_POST['address']);
        $signature = trim($_POST['signature']);
        
        if (!is_valid_eth_address($address)) {
            $error = "Invalid Ethereum address format";
        } elseif (empty($signature)) {
            $error = "Signature cannot be empty";
        } else {
            $message = "HumanChain Verification: " . bin2hex(random_bytes(16));
            if (verify_signature($address, $signature, $message)) {
                $_SESSION['verified_wallet'] = $address;
                $_SESSION['verified_at'] = time();
                header("Location: claim.php");
                exit;
            } else {
                $error = "Signature verification failed";
            }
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
            <h1>Connect Wallet</h1>
            <p>Sign the verification message in your wallet and paste the signature below</p>
            
            <?php if ($error): ?>
                <div class="error-message"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="text" name="address" placeholder="0xWalletAddress" required>
                <textarea name="signature" placeholder="Paste wallet signature here" required></textarea>
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <button type="submit" class="cta-button">Verify Signature</button>
            </form>
        </div>
    </div>
</body>
</html> -->

<?php
session_start();
require_once 'includes/functions.php';

// Initialize variables
$error = '';
$success = '';

// Verify CSRF token
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $wallet_address = sanitize_input($_POST['wallet_address'] ?? '');
        $signed_message = sanitize_input($_POST['signed_message'] ?? '');
        $message_to_sign = sanitize_input($_POST['message_to_sign'] ?? '');
        
        // Validate inputs
        if (empty($wallet_address) || empty($signed_message) || empty($message_to_sign)) {
            $error = 'All fields are required.';
        } elseif (!is_valid_ethereum_address($wallet_address)) {
            $error = 'Invalid Ethereum wallet address format.';
        } else {
            // Verify signature (simplified - in production use proper signature verification)
            if (verify_wallet_signature($wallet_address, $message_to_sign, $signed_message)) {
                $_SESSION['verified_wallet'] = $wallet_address;
                $_SESSION['wallet_verified_at'] = time();
                header('Location: claim.php');
                exit;
            } else {
                $error = 'Signature verification failed. Please ensure you signed the correct message with the correct wallet.';
            }
        }
    }
}

// Generate new CSRF token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Generate message to sign
$message_to_sign = "I want to claim HCT tokens from HumanChain. Timestamp: " . time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connect Wallet - HumanChain</title>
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
                    <h2>Connect Your Wallet</h2>
                    <p class="hero-description">
                        Please provide your wallet address and signature to verify ownership.
                        Sign the message below with your OKX or Binance Wallet.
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
                        <!-- Message to Sign -->
                        <div class="glass-card" style="margin-bottom: 30px; padding: 20px;">
                            <h3 style="color: var(--accent-color); margin-bottom: 15px;">Message to Sign:</h3>
                            <div style="background: var(--secondary-bg); padding: 15px; border-radius: 8px; font-family: monospace; word-break: break-all;">
                                <?php echo htmlspecialchars($message_to_sign); ?>
                            </div>
                            <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 10px;">
                                Copy this message and sign it with your wallet. Then paste the signature below.
                            </p>
                        </div>
                        
                        <!-- Wallet Connection Form -->
                        <form method="POST" action="" class="wallet-form">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="message_to_sign" value="<?php echo htmlspecialchars($message_to_sign); ?>">
                            
                            <div class="form-group">
                                <label for="wallet_address">Wallet Address</label>
                                <input 
                                    type="text" 
                                    id="wallet_address" 
                                    name="wallet_address" 
                                    class="form-input" 
                                    placeholder="0x1234...abcd"
                                    value="<?php echo htmlspecialchars($_POST['wallet_address'] ?? ''); ?>"
                                    required
                                >
                                <small style="color: var(--text-muted); font-size: 0.8rem;">
                                    Enter your Ethereum wallet address (42 characters starting with 0x)
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <label for="signed_message">Signed Message</label>
                                <textarea 
                                    id="signed_message" 
                                    name="signed_message" 
                                    class="form-input form-textarea" 
                                    placeholder="Paste your wallet signature here..."
                                    required
                                ><?php echo htmlspecialchars($_POST['signed_message'] ?? ''); ?></textarea>
                                <small style="color: var(--text-muted); font-size: 0.8rem;">
                                    Sign the message above using your OKX/Binance Wallet and paste the signature here
                                </small>
                            </div>
                            
                            <button type="submit" class="form-button">
                                Verify Wallet & Continue
                            </button>
                        </form>
                        
                        <!-- Instructions -->
                        <div class="glass-card" style="margin-top: 30px; padding: 20px;">
                            <h3 style="color: var(--accent-color); margin-bottom: 15px;">How to Sign:</h3>
                            <div style="text-align: left;">
                                <p style="margin-bottom: 10px;"><strong>OKX Wallet:</strong></p>
                                <ol style="margin-left: 20px; margin-bottom: 20px; color: var(--text-secondary);">
                                    <li>Copy the message above</li>
                                    <li>Open OKX Wallet → Settings → Sign Message</li>
                                    <li>Paste the message and sign</li>
                                    <li>Copy the signature and paste it in the form</li>
                                </ol>
                                
                                <p style="margin-bottom: 10px;"><strong>Binance Wallet:</strong></p>
                                <ol style="margin-left: 20px; color: var(--text-secondary);">
                                    <li>Copy the message above</li>
                                    <li>Open Binance Wallet → More → Sign Message</li>
                                    <li>Paste the message and sign with your private key</li>
                                    <li>Copy the signature and paste it in the form</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                    
                    <div class="cta-section" style="margin-top: 40px;">
                        <form method="GET" action="index.php">
                            <button type="submit" class="form-button" style="background: transparent; border: 1px solid var(--glass-border); color: var(--text-secondary);">
                                ← Back to Home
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