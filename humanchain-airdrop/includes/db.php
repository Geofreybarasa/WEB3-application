<!-- <?php
$host = 'localhost';
$dbname = 'humanchain_airdrop';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}
?> -->

<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'humanchain_airdrop');

/**
 * Get database connection
 */
function get_database_connection() {
    static $connection = null;
    
    if ($connection === null) {
        try {
            $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($connection->connect_error) {
                error_log("Database connection failed: " . $connection->connect_error);
                return false;
            }
            
            $connection->set_charset("utf8mb4");
        } catch (Exception $e) {
            error_log("Database connection error: " . $e->getMessage());
            return false;
        }
    }
    
    return $connection;
}

/**
 * Initialize database tables
 */
function initialize_database() {
    $db = get_database_connection();
    if (!$db) {
        return false;
    }
    
    // Create claims table
    $sql = "CREATE TABLE IF NOT EXISTS claims (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wallet_address VARCHAR(42) NOT NULL UNIQUE,
        amount DECIMAL(20,8) NOT NULL DEFAULT 0,
        status ENUM('pending', 'claimed', 'rejected') NOT NULL DEFAULT 'pending',
        claimed_at TIMESTAMP NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        INDEX idx_wallet (wallet_address),
        INDEX idx_status (status),
        INDEX idx_claimed_at (claimed_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if (!$db->query($sql)) {
        error_log("Failed to create claims table: " . $db->error);
        return false;
    }
    
    // Create admin users table
    $sql = "CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        email VARCHAR(100) NULL,
        is_active BOOLEAN DEFAULT TRUE,
        last_login TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if (!$db->query($sql)) {
        error_log("Failed to create admin_users table: " . $db->error);
        return false;
    }
    
    // Create eligible wallets table (optional - for whitelist)
    $sql = "CREATE TABLE IF NOT EXISTS eligible_wallets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wallet_address VARCHAR(42) NOT NULL UNIQUE,
        allocation DECIMAL(20,8) NOT NULL DEFAULT 100,
        reason VARCHAR(255) NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_wallet (wallet_address),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if (!$db->query($sql)) {
        error_log("Failed to create eligible_wallets table: " . $db->error);
        return false;
    }
    
    // Create claim logs table
    $sql = "CREATE TABLE IF NOT EXISTS claim_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wallet_address VARCHAR(42) NOT NULL,
        action VARCHAR(50) NOT NULL,
        amount DECIMAL(20,8) NULL,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        details JSON NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_wallet (wallet_address),
        INDEX idx_action (action),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if (!$db->query($sql)) {
        error_log("Failed to create claim_logs table: " . $db->error);
        return false;
    }
    
    // Insert default admin user (password: admin123)
    $admin_password = password_hash('admin123', PASSWORD_ARGON2ID);
    $sql = "INSERT IGNORE INTO admin_users (username, password_hash, email) VALUES ('admin', ?, 'admin@humanchain.com')";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("s", $admin_password);
    $stmt->execute();
    $stmt->close();
    
    // Insert some sample eligible wallets for testing
    $sample_wallets = [
        ['0x742d35Cc6634C0532925a3b8D8a4B9b6a0ec3a8d', 100],
        ['0x8ba1f109551bD432803012645Hac136c22C501Ca', 250],
        ['0x2546BcD3c84621e976D8185a91A922aE77ECEc30', 500],
        ['0xbDA5747bFD65F08deb54cb465eB87D40e51B197E', 150],
        ['0xdD2FD4581271e230360230F9337D5c0430Bf44C0', 300]
    ];
    
    foreach ($sample_wallets as $wallet) {
        $sql = "INSERT IGNORE INTO eligible_wallets (wallet_address, allocation, reason) VALUES (?, ?, 'Sample eligible wallet')";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("sd", $wallet[0], $wallet[1]);
        $stmt->execute();
        $stmt->close();
    }
    
    return true;
}

/**
 * Check if wallet has already claimed
 */
function has_wallet_claimed($wallet_address) {
    $db = get_database_connection();
    if (!$db) return false;
    
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM claims WHERE wallet_address = ? AND status = 'claimed'");
    $stmt->bind_param("s", $wallet_address);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['count'] > 0;
}

/**
 * Get wallet claim info
 */
function get_wallet_claim_info($wallet_address) {
    $db = get_database_connection();
    if (!$db) return null;
    
    $stmt = $db->prepare("SELECT * FROM claims WHERE wallet_address = ?");
    $stmt->bind_param("s", $wallet_address);
    $stmt->execute();
    $result = $stmt->get_result();
    $claim = $result->fetch_assoc();
    $stmt->close();
    
    return $claim;
}

/**
 * Get total claims statistics
 */
function get_claims_statistics() {
    $db = get_database_connection();
    if (!$db) return null;
    
    $sql = "SELECT 
                COUNT(*) as total_claims,
                COUNT(CASE WHEN status = 'claimed' THEN 1 END) as successful_claims,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_claims,
                COALESCE(SUM(CASE WHEN status = 'claimed' THEN amount END), 0) as total_distributed
            FROM claims";
    
    $result = $db->query($sql);
    $stats = $result->fetch_assoc();
    
    return $stats;
}

// Initialize database on first load
if (!file_exists(__DIR__ . '/../.db_initialized')) {
    if (initialize_database()) {
        file_put_contents(__DIR__ . '/../.db_initialized', date('Y-m-d H:i:s'));
    }
}
?>