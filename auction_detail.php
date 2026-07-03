<?php
$page_title = "Auction Details";
require_once __DIR__ . '/header.php';

// Validate auction ID
$auction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($auction_id <= 0) {
    set_flash('danger', 'Invalid auction selected.');
    redirect('available_auctions.php');
}

// Fetch auction details with seller and category
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category_name, u.username as seller_name, u.email as seller_email
    FROM auctions a 
    JOIN categories c ON a.category_id = c.id 
    JOIN users u ON a.user_id = u.id 
    WHERE a.id = ?
");
$stmt->execute([$auction_id]);
$auction = $stmt->fetch();

if (!$auction) {
    set_flash('danger', 'Auction not found.');
    redirect('available_auctions.php');
}

// Fetch bid history for this auction
$bids_stmt = $pdo->prepare("
    SELECT b.*, u.username 
    FROM bids b 
    JOIN users u ON b.user_id = u.id 
    WHERE b.auction_id = ? 
    ORDER BY b.bid_amount DESC
");
$bids_stmt->execute([$auction_id]);
$bid_history = $bids_stmt->fetchAll();

// Determine minimum bid required
$min_bid = max($auction['starting_price'] + 0.01, $auction['current_price'] + 0.01);
?>

<div class="row g-4">
    <!-- Item Image & Description -->
    <div class="col-lg-7">
        <div class="card glass-card p-4 h-100">
            <div class="text-center mb-4">
                <?php if (!empty($auction['image']) && file_exists(UPLOAD_DIR . $auction['image'])): ?>
                    <img src="<?php echo UPLOAD_URL . sanitize($auction['image']); ?>" class="img-fluid auction-detail-img w-100" alt="<?php echo sanitize($auction['item_name']); ?>">
                <?php else: ?>
                    <div class="bg-dark text-muted d-flex align-items-center justify-content-center rounded" style="height: 350px;">
                        <i class="fa-solid fa-image fa-4x"></i>
                    </div>
                <?php endif; ?>
            </div>
            
            <h2 class="fw-bold text-white mb-2"><?php echo sanitize($auction['item_name']); ?></h2>
            <div class="d-flex gap-2 mb-3">
                <span class="badge bg-secondary text-capitalize"><?php echo sanitize($auction['category_name']); ?></span>
                <?php if ($auction['status'] === 'active'): ?>
                    <span class="badge badge-active"><i class="fa-solid fa-circle fa-2xs me-1"></i>Active</span>
                <?php else: ?>
                    <span class="badge badge-expired"><i class="fa-solid fa-circle fa-2xs me-1"></i>Expired</span>
                <?php endif; ?>
            </div>
            
            <h5 class="fw-bold mt-2 text-white">Item Description</h5>
            <p class="text-secondary" style="white-space: pre-line; line-height: 1.6;">
                <?php echo sanitize($auction['description']); ?>
            </p>
        </div>
    </div>

    <!-- Bidding & Status Information -->
    <div class="col-lg-5">
        <div class="d-flex flex-column gap-4">
            
            <!-- Live Status Card -->
            <div class="card glass-card p-4">
                <h4 class="fw-bold mb-3 border-bottom border-secondary pb-2"><i class="fa-solid fa-chart-line me-2 text-info"></i>Live Bid Status</h4>
                
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <span class="text-muted small">Starting Price</span>
                        <h5 class="text-secondary fw-semibold m-0">$<?php echo number_format($auction['starting_price'], 2); ?></h5>
                    </div>
                    <div class="col-6 text-end">
                        <span class="text-muted small">Current Highest Bid</span>
                        <h3 class="text-success fw-bold m-0">$<?php echo number_format($auction['current_price'], 2); ?></h3>
                    </div>
                </div>

                <div class="mb-4">
                    <span class="text-muted small d-block">Time Remaining</span>
                    <div class="fs-4 fw-bold text-info" data-countdown="<?php echo $auction['end_date']; ?>" data-refresh="true">
                        --:--:--
                    </div>
                    <div class="form-text text-muted small mt-1">Start Date: <?php echo format_datetime($auction['start_date']); ?></div>
                    <div class="form-text text-muted small">End Date: <?php echo format_datetime($auction['end_date']); ?></div>
                </div>

                <div class="mb-3 small text-secondary">
                    <span>Seller: <strong><?php echo sanitize($auction['seller_name']); ?></strong> (<?php echo sanitize($auction['seller_email']); ?>)</span>
                </div>

                <!-- Bid Submission Form -->
                <?php if ($auction['status'] === 'active'): ?>
                    <?php if (is_logged_in()): ?>
                        <?php if (has_role('bidder')): ?>
                            <form action="place_bid.php" method="POST" class="border-top border-secondary pt-3 mt-3">
                                <!-- CSRF and ID -->
                                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                <input type="hidden" name="auction_id" value="<?php echo $auction['id']; ?>">
                                
                                <div class="mb-3">
                                    <label for="bid_amount" class="form-label">Place Your Bid ($)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-dollar-sign text-success"></i></span>
                                        <input type="number" class="form-control border-start-0 border-secondary" id="bid_amount" name="bid_amount" step="0.01" min="<?php echo $min_bid; ?>" placeholder="Min $<?php echo number_format($min_bid, 2); ?>" required>
                                    </div>
                                    <div class="form-text text-muted small">Bidding again will update your existing bid instead of duplicate creation.</div>
                                </div>
                                
                                <button type="submit" class="btn btn-gradient w-100 py-2">
                                    <i class="fa-solid fa-gavel me-2"></i>Place / Update Bid
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-warning m-0 text-center" role="alert">
                                <i class="fa-solid fa-circle-info me-2"></i>Only users registered as <strong>Bidders</strong> can submit bids.
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-secondary m-0 text-center" role="alert">
                            <i class="fa-solid fa-lock me-2"></i>Please <a href="login.php" class="text-info fw-bold">Login</a> or <a href="register.php" class="text-info fw-bold">Register</a> to bid.
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-danger m-0 text-center" role="alert">
                        <i class="fa-solid fa-circle-xmark me-2"></i>This auction has expired and is no longer accepting bids.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Bid History Card -->
            <div class="card glass-card p-4">
                <h4 class="fw-bold mb-3"><i class="fa-solid fa-list-ul me-2 text-info"></i>Bid History</h4>
                
                <?php if (empty($bid_history)): ?>
                    <p class="text-muted small m-0 text-center py-3">No bids have been placed yet. Be the first to bid!</p>
                <?php else: ?>
                    <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                        <table class="table table-sm m-0">
                            <thead>
                                <tr>
                                    <th>Bidder</th>
                                    <th>Amount</th>
                                    <th class="text-end">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bid_history as $index => $bid): ?>
                                    <tr class="<?php echo ($index === 0) ? 'table-dark' : ''; ?>">
                                        <td>
                                            <?php echo sanitize($bid['username']); ?>
                                            <?php if ($index === 0): ?>
                                                <span class="badge badge-highest ms-1">Highest</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold text-success">$<?php echo number_format($bid['bid_amount'], 2); ?></td>
                                        <td class="text-end text-muted small"><?php echo format_datetime($bid['bid_time']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
