<?php
session_start();
$page_title = "HumanChain Airdrop";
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
            <h1>HumanChain Airdrop</h1>
            <p>Claim your HCT tokens securely on the blockchain</p>
            <form action="connect.php" method="GET">
                <button type="submit" class="cta-button">Connect Wallet</button>
            </form>
        </div>
        <div class="disclaimer">
  <h3>Security Notice</h3>
  <p>By connecting your wallet, you only prove ownership of a public address.</p>
  <p>This action:</p>
  <ul>
    <li>✅ DOES NOT grant access to your funds</li>
    <li>✅ DOES NOT reveal private keys</li>
    <li> we assure compliance with Web3 policy</li>
  </ul>
  <p>We only store your public wallet address for airdrop distribution.</p>
</div>
    </div>
</body>
</html>


<!-- 
<?php
session_start();

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HumanChain - Claim your HCT Tokens</title>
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
                    <h2>Welcome to the Future of Human-Centric Blockchain</h2>
                    <p class="hero-description">
                        Claim your HCT tokens and join the revolutionary blockchain network 
                        that puts humanity at the center of decentralized technology.
                    </p>
                    
                    <div class="features-grid">
                        <div class="feature-item">
                            <div class="feature-icon">🚀</div>
                            <h3>Fast Claiming</h3>
                            <p>Quick and secure token distribution</p>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">🔒</div>
                            <h3>Secure Verification</h3>
                            <p>Military-grade wallet verification</p>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">🌐</div>
                            <h3>Web3 Ready</h3>
                            <p>Built for the decentralized future</p>
                        </div>
                    </div>
                    
                    <div class="cta-section">
                        <form method="GET" action="connect.php" class="cta-form">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <button type="submit" class="cta-button">
                                <span class="button-text">Connect Wallet</span>
                                <span class="button-arrow">→</span>
                            </button>
                        </form>
                        
                        <div class="stats-row">
                            <div class="stat-item">
                                <div class="stat-number">1,000,000</div>
                                <div class="stat-label">Total HCT Supply</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number">500,000</div>
                                <div class="stat-label">Available for Airdrop</div>
                            </div>
                        </div>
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
</html> -->