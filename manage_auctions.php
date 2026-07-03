<?php
$page_title = "Manage Auctions";
require_once __DIR__ . '/header.php';

// Validate admin auth
check_auth('admin');

// Handle delete auction request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $auction_id = isset($_POST['auction_id']) ? (int)$_POST['auction_id'] : 0;
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Security token validation failed. Please try again.');
    } else {
        // Fetch image path to delete from disk
        $chk_stmt = $pdo->prepare("SELECT image FROM auctions WHERE id = ?");
        $chk_stmt->execute([$auction_id]);
        $auction = $chk_stmt->fetch();

        if ($auction) {
            try {
                // Delete image file from server if it exists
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
            set_flash('danger', 'Auction listing not found.');
        }
    }
    redirect('manage_auctions.php');
}

// Fetch all auctions with seller and category information
$stmt = $pdo->query("
    SELECT a.*, c.name as category_name, u.username as seller_name
    FROM auctions a
    JOIN categories c ON a.category_id = c.id
    JOIN users u ON a.user_id = u.id
    ORDER BY a.created_at DESC
");
$auctions = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold m-0"><i class="fa-solid fa-boxes-packing me-2 text-info"></i>Manage Auction Listings</h2>
        <p class="text-muted small mb-0">Oversee active/expired listings and delete items violating policy</p>
    </div>
    <a href="dashboard.php" class="btn btn-gradient-outline btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i>Back to Control Panel
    </a>
</div>

<!-- Auctions List Card -->
<div class="card glass-card p-4 border-0">
    <?php if (empty($auctions)): ?>
        <p class="text-muted text-center py-4 my-0">No auctions have been listed on the system yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle m-0">
                <thead>
                    <tr>
                        <th>Item Preview</th>
                        <th>Item Details</th>
                        <th>Seller</th>
                        <th>Price Status</th>
                        <th>Timeframe Details</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auctions as $auc): ?>
                        <tr>
                            <td>
                                <?php if (!empty($auc['image']) && file_exists(UPLOAD_DIR . $auc['image'])): ?>
                                    <img src="<?php echo UPLOAD_URL . sanitize($auc['image']); ?>" alt="Item" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-dark text-muted d-flex align-items-center justify-content-center rounded" style="width: 50px; height: 50px;">
                                        <i class="fa-solid fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong class="text-white"><?php echo sanitize($auc['item_name']); ?></strong>
                                <div class="text-muted small">Category: <?php echo sanitize($auc['category_name']); ?></div>
                            </td>
                            <td>
                                <span class="text-info"><?php echo sanitize($auc['seller_name']); ?></span>
                            </td>
                            <td>
                                <div class="small text-muted">Start: $<?php echo number_format($auc['starting_price'], 2); ?></div>
                                <div class="fw-bold text-success">Current: $<?php echo number_format($auc['current_price'], 2); ?></div>
                            </td>
                            <td>
                                <div class="small text-muted">Starts: <?php echo date('m/d/y H:i', strtotime($auc['start_date'])); ?></div>
                                <div class="small text-muted">Ends: <?php echo date('m/d/y H:i', strtotime($auc['end_date'])); ?></div>
                            </td>
                            <td>
                                <?php 
                                $now = date('Y-m-d H:i:s');
                                if ($auc['status'] === 'active' && $auc['end_date'] > $now): ?>
                                    <span class="badge badge-active"><i class="fa-solid fa-circle fa-2xs me-1"></i>Active</span>
                                <?php else: ?>
                                    <span class="badge badge-expired"><i class="fa-solid fa-circle fa-2xs me-1"></i>Expired</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="auction_detail.php?id=<?php echo $auc['id']; ?>" class="btn btn-gradient-outline btn-sm">
                                        <i class="fa-solid fa-eye me-1"></i>View
                                    </a>
                                    <form action="manage_auctions.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this auction listing? This cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                        <input type="hidden" name="auction_id" value="<?php echo $auc['id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="fa-solid fa-trash-can me-1"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
