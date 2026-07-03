<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// Verify POST request and user auth
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('available_auctions.php');
}

check_auth('bidder');

$auction_id = isset($_POST['auction_id']) ? (int)$_POST['auction_id'] : 0;
$bid_amount = isset($_POST['bid_amount']) ? (float)$_POST['bid_amount'] : 0.0;
$csrf_token = $_POST['csrf_token'] ?? '';
$user_id = $_SESSION['user_id'];

// CSRF Validation
if (!verify_csrf_token($csrf_token)) {
    set_flash('danger', 'Security token validation failed. Please try again.');
    redirect('auction_detail.php?id=' . $auction_id);
}

if ($auction_id <= 0 || $bid_amount <= 0) {
    set_flash('danger', 'Invalid bidding details.');
    redirect('available_auctions.php');
}

try {
    // Start Transaction to prevent race conditions during bidding
    $pdo->beginTransaction();

    // Fetch and lock the auction row for update
    $stmt = $pdo->prepare("SELECT * FROM auctions WHERE id = ? FOR UPDATE");
    $stmt->execute([$auction_id]);
    $auction = $stmt->fetch();

    if (!$auction) {
        throw new Exception("Auction item not found.");
    }

    // Check if active
    $now = date('Y-m-d H:i:s');
    if ($auction['status'] !== 'active' || $auction['end_date'] <= $now) {
        throw new Exception("This auction has already expired.");
    }

    // Validate bid amount exceeds starting price
    if ($bid_amount <= $auction['starting_price']) {
        throw new Exception("Your bid must be higher than the starting price of $" . number_format($auction['starting_price'], 2));
    }

    // Validate bid amount exceeds current price
    if ($bid_amount <= $auction['current_price']) {
        throw new Exception("Your bid must be higher than the current highest bid of $" . number_format($auction['current_price'], 2));
    }

    // Check if user has already placed a bid on this auction
    $check_stmt = $pdo->prepare("SELECT id FROM bids WHERE auction_id = ? AND user_id = ? FOR UPDATE");
    $check_stmt->execute([$auction_id, $user_id]);
    $existing_bid = $check_stmt->fetch();

    if ($existing_bid) {
        // Update the previous bid instead of creating a duplicate row
        $update_bid = $pdo->prepare("UPDATE bids SET bid_amount = ?, bid_time = CURRENT_TIMESTAMP WHERE id = ?");
        $update_bid->execute([$bid_amount, $existing_bid['id']]);
    } else {
        // Insert new bid row
        $insert_bid = $pdo->prepare("INSERT INTO bids (auction_id, user_id, bid_amount) VALUES (?, ?, ?)");
        $insert_bid->execute([$auction_id, $user_id, $bid_amount]);
    }

    // Update auction current price to the new highest bid
    $update_auction = $pdo->prepare("UPDATE auctions SET current_price = ? WHERE id = ?");
    $update_auction->execute([$bid_amount, $auction_id]);

    // Commit transaction
    $pdo->commit();

    set_flash('success', 'Your bid of $' . number_format($bid_amount, 2) . ' was placed successfully!');
    redirect('auction_detail.php?id=' . $auction_id);

} catch (Exception $e) {
    // Rollback transaction on failure
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', $e->getMessage());
    redirect('auction_detail.php?id=' . $auction_id);
}
?>
