<?php
require_once __DIR__ . '/config.php';

/**
 * Escapes HTML output to prevent XSS attacks.
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect helper
 */
function redirect($path) {
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        header("Location: " . $path);
    } else {
        // Strip out the legacy hardcoded folder path to maintain full backward compatibility
        $path = str_ireplace('/auction_bidding_system/', '/', $path);
        
        // Clean leading slash and prepend BASE_URL
        $clean_path = ltrim($path, '/');
        header("Location: " . BASE_URL . $clean_path);
    }
    exit();
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if logged in user has specific role
 */
function has_role($role) {
    return is_logged_in() && $_SESSION['role'] === $role;
}

/**
 * Restrict page access based on user role(s)
 * @param array|string $allowed_roles
 */
function check_auth($allowed_roles) {
    if (!is_logged_in()) {
        set_flash('danger', 'Please log in to access this page.');
        redirect('login.php');
    }

    $roles = is_array($allowed_roles) ? $allowed_roles : [$allowed_roles];
    if (!in_array($_SESSION['role'], $roles)) {
        // Logged in but unauthorized role
        if ($_SESSION['role'] === 'admin') {
            redirect('dashboard.php');
        } elseif ($_SESSION['role'] === 'seller') {
            redirect('my_auctions.php');
        } else {
            redirect('available_auctions.php');
        }
    }
}

/**
 * Set flash messages
 */
function set_flash($type, $message) {
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Display flash messages
 */
function display_flash() {
    if (isset($_SESSION['flash']) && !empty($_SESSION['flash'])) {
        foreach ($_SESSION['flash'] as $flash) {
            $type = $flash['type'];
            $msg = $flash['message'];
            echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                    {$msg}
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
        }
        unset($_SESSION['flash']);
    }
}

/**
 * CSRF Protection - Generate token
 */
function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Protection - Verify token
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

/**
 * Dynamic runner: checks all active auctions, sets their status to 'expired' and marks winners if end_date <= current_time.
 */
function update_expired_auctions($pdo) {
    $now = date('Y-m-d H:i:s');
    
    // Find active auctions that have ended
    $stmt = $pdo->prepare("SELECT id FROM auctions WHERE status = 'active' AND end_date <= ?");
    $stmt->execute([$now]);
    $ended_auctions = $stmt->fetchAll();

    if ($ended_auctions) {
        foreach ($ended_auctions as $auction) {
            $auction_id = $auction['id'];
            
            // Get highest bid for this auction
            $bid_stmt = $pdo->prepare("SELECT user_id, bid_amount FROM bids WHERE auction_id = ? ORDER BY bid_amount DESC LIMIT 1");
            $bid_stmt->execute([$auction_id]);
            $highest_bid = $bid_stmt->fetch();
            
            if ($highest_bid) {
                // We have a winner
                $winner_id = $highest_bid['user_id'];
                $update_stmt = $pdo->prepare("UPDATE auctions SET status = 'expired', winner_id = ? WHERE id = ?");
                $update_stmt->execute([$winner_id, $auction_id]);
            } else {
                // No bids, expired without a winner
                $update_stmt = $pdo->prepare("UPDATE auctions SET status = 'expired', winner_id = NULL WHERE id = ?");
                $update_stmt->execute([$auction_id]);
            }
        }
    }
}

/**
 * Format date for human readability
 */
function format_datetime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

/**
 * Count rows helpers for dashboard statistics
 */
function db_count($pdo, $table, $condition = '', $params = []) {
    $sql = "SELECT COUNT(*) as cnt FROM `{$table}`";
    if ($condition) {
        $sql .= " WHERE {$condition}";
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return (int)$row['cnt'];
}
?>
