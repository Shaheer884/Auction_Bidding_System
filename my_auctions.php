<?php
$page_title = "My Active Auctions";
require_once __DIR__ . '/header.php';

// Check seller auth
check_auth('seller');

$user_id = $_SESSION['user_id'];

// Handle delete auction request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $auction_id = isset($_POST['auction_id']) ? (int)$_POST['auction_id'] : 0;
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF and ownership
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Security token validation failed. Please try again.');
    } else {
        // Confirm owner is the logged in seller
        $chk_stmt = $pdo->prepare("SELECT image FROM auctions WHERE id = ? AND user_id = ?");
        $chk_stmt->execute([$auction_id, $user_id]);
        $auction = $chk_stmt->fetch();

        if ($auction) {
            try {
                // Delete associated image file from server if it exists
                if (!empty($auction['image'])) {
                    $img_path = UPLOAD_DIR . $auction['image'];
                    if (file_exists($img_path)) {
                        unlink($img_path);
                    }
                }
                
                // Delete auction record from database
                $del_stmt = $pdo->prepare("DELETE FROM auctions WHERE id = ?");
                $del_stmt->execute([$auction_id]);

                set_flash('success', 'Auction listing deleted successfully.');
            } catch (PDOException $e) {
                set_flash('danger', 'Failed to delete the auction listing.');
            }
        } else {
            set_flash('danger', 'Unauthorized delete request.');
        }
    }
    redirect('my_auctions.php');
}

// Fetch only active auctions created by this seller
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category_name,
    (SELECT COUNT(*) FROM bids b WHERE b.auction_id = a.id) as total_bids
    FROM auctions a
    JOIN categories c ON a.category_id = c.id
    WHERE a.user_id = ? AND a.status = 'active' AND a.end_date > NOW()
    ORDER BY a.created_at DESC
");
$stmt->execute([$user_id]);
$auctions = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold m-0"><i class="fa-solid fa-list me-2 text-info"></i>My Active Auctions</h2>
        <p class="text-muted small mb-0">Manage your active items currently accepting bids</p>
    </div>
    <div class="d-flex gap-2">
        <a href="add_auctions.php" class="btn btn-gradient btn-sm">
            <i class="fa-solid fa-plus me-1"></i>Add Auction
        </a>
        <a href="expired_auctions.php" class="btn btn-gradient-outline btn-sm">
            <i class="fa-solid fa-clock-rotate-left me-1"></i>Expired Auctions
        </a>
    </div>
</div>

<?php if (empty($auctions)): ?>
    <div class="card glass-card text-center p-5">
        <i class="fa-solid fa-hourglass-empty fa-3x text-muted mb-3"></i>
        <h4>No Active Auctions Found</h4>
        <p class="text-muted">You do not have any active auctions at the moment.</p>
        <div class="d-flex justify-content-center mt-3">
            <a href="add_auctions.php" class="btn btn-gradient btn-sm"><i class="fa-solid fa-plus me-1"></i>List First Item</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($auctions as $auc): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card glass-card h-100 overflow-hidden d-flex flex-column">
                    <!-- Image -->
                    <?php if (!empty($auc['image']) && file_exists(UPLOAD_DIR . $auc['image'])): ?>
                        <img src="<?php echo UPLOAD_URL . sanitize($auc['image']); ?>" class="card-img-top auction-card-img" alt="<?php echo sanitize($auc['item_name']); ?>">
                    <?php else: ?>
                        <div class="bg-dark text-muted d-flex align-items-center justify-content-center auction-card-img">
                            <i class="fa-solid fa-image fa-3x"></i>
                        </div>
                    <?php endif; ?>

                    <!-- Body -->
                    <div class="card-body p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-secondary text-capitalize"><?php echo sanitize($auc['category_name']); ?></span>
                            <span class="badge badge-active"><i class="fa-solid fa-circle fa-2xs me-1"></i>Active</span>
                        </div>

                        <h4 class="card-title fw-bold text-white mb-2"><?php echo sanitize($auc['item_name']); ?></h4>
                        <p class="card-text text-secondary small flex-grow-1">
                            <?php echo sanitize(substr($auc['description'], 0, 100)) . (strlen($auc['description']) > 100 ? '...' : ''); ?>
                        </p>

                        <!-- Dates and Pricing details -->
                        <div class="border-top border-secondary pt-3 mt-3">
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <span class="text-muted small d-block">Starting Price</span>
                                    <span class="text-secondary small fw-semibold">$<?php echo number_format($auc['starting_price'], 2); ?></span>
                                </div>
                                <div class="col-6 text-end">
                                    <span class="text-muted small d-block">Current Bid</span>
                                    <span class="text-success fw-bold">$<?php echo number_format($auc['current_price'], 2); ?></span>
                                    <span class="badge bg-dark border border-secondary text-2xs d-inline-block"><?php echo $auc['total_bids']; ?> Bids</span>
                                </div>
                            </div>

                            <div class="row g-1 small text-muted">
                                <div class="col-12"><i class="fa-regular fa-calendar-days me-1 text-info"></i>Start: <?php echo format_datetime($auc['start_date']); ?></div>
                                <div class="col-12"><i class="fa-regular fa-clock me-1 text-danger"></i>End: <?php echo format_datetime($auc['end_date']); ?></div>
                                <div class="col-12 mt-2">
                                    <span class="text-muted small">Ends In:</span>
                                    <div class="fw-bold" data-countdown="<?php echo $auc['end_date']; ?>">--:--:--</div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Footer actions -->
                        <div class="row g-2 mt-4 pt-2 border-top border-secondary align-items-center">
                            <div class="col-6">
                                <a href="auction_detail.php?id=<?php echo $auc['id']; ?>" class="btn btn-gradient-outline btn-sm w-100">
                                    <i class="fa-solid fa-eye me-1"></i>View Item
                                </a>
                            </div>
                            <div class="col-6">
                                <form action="my_auctions.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this auction? This action cannot be undone.');">
                                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                    <input type="hidden" name="auction_id" value="<?php echo $auc['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-danger btn-sm w-100">
                                        <i class="fa-solid fa-trash-can me-1"></i>Delete
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
