<!-- <?php
require_once 'db.php';

function is_valid_eth_address($address) {
    if (!preg_match('/^0x[a-fA-F0-9]{40}$/', $address)) return false;
    
    $address = substr($address, 2);
    $hash = Keccak::hash(strtolower($address), 256);
    
    for ($i = 0; $i < 40; $i++) {
        if (ctype_alpha($address[$i])) {
            $char = hexdec($hash[$i]);
            if (($char > 7 && strtoupper($address[$i]) !== $address[$i]) || 
                ($char <= 7 && strtolower($address[$i]) !== $address[$i])) {
                return false;
            }
        }
    }
    return true;
}

function verify_signature($address, $signature, $message) {
    // In production, use a proper signature verification library
    // This is a placeholder implementation
    return true;
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Simple Keccak implementation for checksum validation
class Keccak {
    private static $keccakf_rotc = [1, 3, 6, 10, 15, 21, 28, 36, 45, 55, 2, 14, 27, 41, 56, 8, 25, 43, 62, 18, 39, 61, 20, 44];
    private static $keccakf_piln = [10, 7, 11, 17, 18, 3, 5, 16, 8, 21, 24, 4, 15, 23, 19, 13, 12, 2, 20, 14, 22, 9, 6, 1];

    public static function hash($in, $mdlen) {
        $rsiz = 200 - 2 * $mdlen;
        $rsizw = $rsiz / 8;
        $state = array_fill(0, 25, 0);
        $temp = "";
        
        for ($i = 0; $i < strlen($in); $i += $rsiz) {
            for ($j = 0; $j < $rsizw; $j++) {
                $state[$j] ^= self::load64($in, $i + $j * 8);
            }
            self::keccakf($state);
        }
        
        $out = "";
        for ($i = 0; $i < $mdlen; $i += 8) {
            $out .= self::store64($state[floor($i / 8) % $rsizw]);
        }
        return substr($out, 0, $mdlen / 8);
    }

    private static function load64($s, $offset) {
        // Implementation shortened for brevity
        return hexdec(bin2hex(substr($s, $offset, 8)));
    }
    
    private static function store64($v) {
        // Implementation shortened for brevity
        return hex2bin(str_pad(dechex($v), 16, '0', STR_PAD_LEFT));
    }
    
    private static function keccakf(&$st) {
        // Implementation shortened for brevity
    }
}
?> -->

<?php
/**
 * Security and utility functions for HumanChain Airdrop
 */

/**
 * Sanitize user input
 */
function sanitize_input($input) {
    if (is_array($input)) {
        return array_map('sanitize_input', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate Ethereum address format
 */
function is_valid_ethereum_address($address) {
    // Basic format check
    if (!preg_match('/^0x[a-fA-F0-9]{40}$/', $address)) {
        return false;
    }
    
    // Checksum validation (EIP-55)
    return is_valid_checksum_address($address);
}

/**
 * Validate EIP-55 checksum address
 */
function is_valid_checksum_address($address) {
    $address = substr($address, 2); // Remove 0x prefix
    $addressHash = hash('sha3-256', strtolower($address));
    
    for ($i = 0; $i < 40; $i++) {
        $char = $address[$i];
        $hashChar = $addressHash[$i];
        
        if (ctype_alpha($char)) {
            // If character is a letter
            if (ctype_upper($char) && intval($hashChar, 16) < 8) {
                return false;
            }
            if (ctype_lower($char) && intval($hashChar, 16) >= 8) {
                return false;
            }
        }
    }
    
    return true;
}

/**
 * Verify wallet signature (simplified version)
 * In production, use proper cryptographic signature verification
 */
function verify_wallet_signature($wallet_address, $message, $signature) {
    // Basic validation
    if (empty($wallet_address) || empty($message) || empty($signature)) {
        return false;
    }
    
    // Check signature format (should be hex string)
    if (!preg_match('/^0x[a-fA-F0-9]{130}$/', $signature)) {
        return false;
    }
    
    // For this demo, we'll do a simplified verification
    // In production, you should use proper ECDSA signature verification
    // using libraries like Web3.php or ethjs-util
    
    // Log the verification attempt
    log_verification_attempt($wallet_address, $message, $signature);
    
    // Simplified verification - in production use proper crypto verification
    $message_hash = hash('sha3-256', $message);
    $expected_length = strlen($signature);
    
    // Basic checks passed - for demo purposes, we'll accept valid format signatures
    return $expected_length === 132; // 0x + 130 hex chars
}

/**
 * Check wallet eligibility for airdrop
 */
function check_wallet_eligibility($wallet_address) {
    require_once __DIR__ . '/db.php';
    
    $db = get_database_connection();
    if (!$db) {
        return 0; // Default to not eligible if DB fails
    }
    
    // Check if wallet is in eligible list
    $stmt = $db->prepare("SELECT allocation FROM eligible_wallets WHERE wallet_address = ? AND is_active = 1");
    $stmt->bind_param("s", $wallet_address);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $allocation = $row['allocation'];
        $stmt->close();
        return $allocation;
    }
    
    $stmt->close();
    
    // If not in eligible list, check if it's a valid address and assign default amount
    if (is_valid_ethereum_address($wallet_address)) {
        // For demo purposes, give 100 HCT to any valid address
        // In production, you'd have more sophisticated eligibility criteria
        return 100;
    }
    
    return 0;
}

/**
 * Mask wallet address for display
 */
function mask_wallet_address($address) {
    if (strlen($address) < 10) {
        return $address;
    }
    
    return substr($address, 0, 6) . '...' . substr($address, -4);
}

/**
 * Log claim activity
 */
function log_claim($wallet_address, $amount) {
    require_once __DIR__ . '/db.php';
    
    $db = get_database_connection();
    if (!$db) return;
    
    $ip_address = get_client_ip();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $details = json_encode([
        'amount' => $amount,
        'timestamp' => time(),
        'session_id' => session_id()
    ]);
    
    $stmt = $db->prepare("INSERT INTO claim_logs (wallet_address, action, amount, ip_address, user_agent, details) VALUES (?, 'claim', ?, ?, ?, ?)");
    $stmt->bind_param("sdsss", $wallet_address, $amount, $ip_address, $user_agent, $details);
    $stmt->execute();
    $stmt->close();
}

/**
 * Log verification attempt
 */
function log_verification_attempt($wallet_address, $message, $signature) {
    require_once __DIR__ . '/db.php';
    
    $db = get_database_connection();
    if (!$db) return;
    
    $ip_address = get_client_ip();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $details = json_encode([
        'message_length' => strlen($message),
        'signature_length' => strlen($signature),
        'timestamp' => time(),
        'session_id' => session_id()
    ]);
    
    $stmt = $db->prepare("INSERT INTO claim_logs (wallet_address, action, ip_address, user_agent, details) VALUES (?, 'verify', ?, ?, ?)");
    $stmt->bind_param("ssss", $wallet_address, $ip_address, $user_agent, $details);
    $stmt->execute();
    $stmt->close();
}

/**
 * Get client IP address
 */
function get_client_ip() {
    $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            $ip = $_SERVER[$key];
            if (strpos($ip, ',') !== false) {
                $ip = explode(',', $ip)[0];
            }
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Generate secure CSRF token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if user is rate limited
 */
function is_rate_limited($identifier, $max_attempts = 5, $time_window = 300) {
    $cache_key = 'rate_limit_' . md5($identifier);
    $attempts = $_SESSION[$cache_key] ?? [];
    $current_time = time();
    
    // Clean old attempts
    $attempts = array_filter($attempts, function($timestamp) use ($current_time, $time_window) {
        return ($current_time - $timestamp) < $time_window;
    });
    
    if (count($attempts) >= $max_attempts) {
        return true;
    }
    
    // Add current attempt
    $attempts[] = $current_time;
    $_SESSION[$cache_key] = $attempts;
    
    return false;
}

/**
 * Format number with appropriate decimals
 */
function format_token_amount($amount) {