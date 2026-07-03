<?php
$page_title = "Expired Auctions";
require_once __DIR__ . '/header.php';

// Check seller auth
check_auth('seller');

$user_id = $_SESSION['user_id'];

// Fetch expired auctions created by this seller with winner details
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category_name, w.username as winner_name, w.email as winner_email
    FROM auctions a
    JOIN categories c ON a.category_id = c.id
    LEFT JOIN users w ON a.winner_id = w.id
    WHERE a.user_id = ? AND (a.status = 'expired' OR a.end_date <= NOW())
    ORDER BY a.end_date DESC
");
$stmt->execute([$user_id]);
$expired_auctions = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold m-0"><i class="fa-solid fa-clock-rotate-left me-2 text-warning"></i>Expired Auctions</h2>
        <p class="text-muted small mb-0">View completed listings and contact winners</p>
    </div>
    <div class="d-flex gap-2">
        <a href="my_auctions.php" class="btn btn-gradient-outline btn-sm">
            <i class="fa-solid fa-list me-1"></i>Active Auctions
        </a>
    </div>
</div>

<?php if (empty($expired_auctions)): ?>
    <div class="card glass-card text-center p-5">
        <i class="fa-solid fa-calendar-xmark fa-3x text-muted mb-3"></i>
        <h4>No Expired Auctions Found</h4>
        <p class="text-muted mb-0">You don't have any ended listings yet.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($expired_auctions as $auc): ?>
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
                            <span class="badge badge-expired"><i class="fa-solid fa-circle fa-2xs me-1"></i>Ended</span>
                        </div>

                        <h4 class="card-title fw-bold text-white mb-1"><?php echo sanitize($auc['item_name']); ?></h4>
                        <p class="text-muted small mb-3">Ended on: <?php echo format_datetime($auc['end_date']); ?></p>

                        <!-- Winner Information -->
                        <div class="border-top border-secondary pt-3 mt-auto bg-black bg-opacity-20 p-3 rounded">
                            <h6 class="fw-bold text-info mb-2"><i class="fa-solid fa-trophy me-1 text-warning"></i>Winner Details</h6>
                            <?php if ($auc['winner_id']): ?>
                                <div class="mb-1">
                                    <span class="text-muted small d-block">Winner Name</span>
                                    <span class="text-white fw-semibold small"><?php echo sanitize($auc['winner_name']); ?></span>
                                </div>
                                <div class="mb-2">
                                    <span class="text-muted small d-block">Winner Email</span>
                                    <span class="text-info fw-semibold small"><?php echo sanitize($auc['winner_email']); ?></span>
                                </div>
                                <div>
                                    <span class="text-muted small d-block">Winning Bid Amount</span>
                                    <span class="text-success fw-bold fs-5">$<?php echo number_format($auc['current_price'], 2); ?></span>
                                </div>
                            <?php else: ?>
                                <p class="text-muted small m-0 italic">No bids were received for this item. Winner status: Unsold.</p>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
