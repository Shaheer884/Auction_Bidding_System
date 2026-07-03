<?php
$page_title = "My Bids";
require_once __DIR__ . '/header.php';

// Check bidder auth
check_auth('bidder');

$user_id = $_SESSION['user_id'];

// Fetch all bids placed by the user with auction and payment details
$stmt = $pdo->prepare("
    SELECT b.bid_amount, b.bid_time, a.id as auction_id, a.item_name, a.image, a.current_price, a.status as auction_status, a.winner_id, a.end_date,
    (SELECT payment_status FROM payments p WHERE p.auction_id = a.id AND p.user_id = ? LIMIT 1) as pay_status
    FROM bids b
    JOIN auctions a ON b.auction_id = a.id
    WHERE b.user_id = ?
    ORDER BY b.bid_time DESC
");
$stmt->execute([$user_id, $user_id]);
$my_bids = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold m-0"><i class="fa-solid fa-gavel me-2 text-info"></i>My Bid Activities</h2>
        <p class="text-muted small mb-0">Monitor your bidding statuses and check out won auctions</p>
    </div>
    <a href="available_auctions.php" class="btn btn-gradient btn-sm">
        <i class="fa-solid fa-plus me-1"></i>Find More Auctions
    </a>
</div>

<?php if (empty($my_bids)): ?>
    <div class="card glass-card text-center p-5">
        <i class="fa-solid fa-folder-open fa-3x text-muted mb-3"></i>
        <h4>No Bids Placed Yet</h4>
        <p class="text-muted">You haven't placed bids on any items yet.</p>
        <div class="d-flex justify-content-center mt-3">
            <a href="available_auctions.php" class="btn btn-gradient btn-sm"><i class="fa-solid fa-magnifying-glass me-1"></i>Browse Auctions</a>
        </div>
    </div>
<?php else: ?>
    <div class="card glass-card p-4 overflow-hidden border-0">
        <div class="table-responsive">
            <table class="table align-middle m-0">
                <thead>
                    <tr>
                        <th>Item Details</th>
                        <th>My Bid</th>
                        <th>Current Price</th>
                        <th>Status</th>
                        <th>Time Left / Ended</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_bids as $bid): 
                        // Determine Bidding Status Badge
                        $status_badge = '';
                        $action_btn = '';
                        
                        if ($bid['auction_status'] === 'active') {
                            if ($bid['bid_amount'] >= $bid['current_price']) {
                                $status_badge = '<span class="badge bg-success bg-opacity-25 text-success border border-success px-3 py-2"><i class="fa-solid fa-crown me-1 text-warning"></i>Leading</span>';
                            } else {
                                $status_badge = '<span class="badge bg-danger bg-opacity-25 text-danger border border-danger px-3 py-2"><i class="fa-solid fa-arrow-down-long me-1"></i>Outbid</span>';
                            }
                        } else { // Expired
                            if ($bid['winner_id'] == $user_id) {
                                if ($bid['pay_status'] === 'completed') {
                                    $status_badge = '<span class="badge bg-success bg-opacity-25 text-success border border-success px-3 py-2"><i class="fa-solid fa-circle-check me-1"></i>Won & Paid</span>';
                                } else {
                                    $status_badge = '<span class="badge bg-warning bg-opacity-25 text-warning border border-warning px-3 py-2"><i class="fa-solid fa-trophy me-1"></i>Won (Pending Payment)</span>';
                                    $action_btn = '<a href="payment.php?auction_id=' . $bid['auction_id'] . '" class="btn btn-warning btn-sm fw-bold px-3 py-1"><i class="fa-solid fa-credit-card me-1"></i>Pay Now</a>';
                                }
                            } else {
                                $status_badge = '<span class="badge bg-secondary bg-opacity-25 text-secondary border border-secondary px-3 py-2">Lost</span>';
                            }
                        }
                    ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                     <?php if (!empty($bid['image']) && file_exists(UPLOAD_DIR . $bid['image'])): ?>
                                         <img src="<?php echo UPLOAD_URL . sanitize($bid['image']); ?>" alt="<?php echo sanitize($bid['item_name']); ?>" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                     <?php else: ?>
                                        <div class="bg-dark text-muted d-flex align-items-center justify-content-center rounded" style="width: 50px; height: 50px;">
                                            <i class="fa-solid fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h6 class="fw-bold text-white mb-0"><?php echo sanitize($bid['item_name']); ?></h6>
                                        <span class="text-muted small">ID: #<?php echo $bid['auction_id']; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="fw-bold text-info">$<?php echo number_format($bid['bid_amount'], 2); ?></td>
                            <td class="fw-bold text-success">$<?php echo number_format($bid['current_price'], 2); ?></td>
                            <td><?php echo $status_badge; ?></td>
                            <td>
                                <?php if ($bid['auction_status'] === 'active'): ?>
                                    <div class="small fw-semibold" data-countdown="<?php echo $bid['end_date']; ?>">--:--:--</div>
                                <?php else: ?>
                                    <span class="text-muted small">Ended <?php echo date('M d, Y', strtotime($bid['end_date'])); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-2 justify-content-end align-items-center">
                                    <?php echo $action_btn; ?>
                                    <a href="auction_detail.php?id=<?php echo $bid['auction_id']; ?>" class="btn btn-gradient-outline btn-sm">
                                        <i class="fa-solid fa-eye me-1"></i>View Details
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
