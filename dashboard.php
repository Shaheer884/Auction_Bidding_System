<?php
$page_title = "Admin Dashboard";
require_once __DIR__ . '/header.php';

// Validate admin auth
check_auth('admin');

// Fetch statistics
$total_users = db_count($pdo, 'users');
$total_sellers = db_count($pdo, 'users', "role = 'seller'");
$total_bidders = db_count($pdo, 'users', "role = 'bidder'");
$total_admins = db_count($pdo, 'users', "role = 'admin'");

$total_auctions = db_count($pdo, 'auctions');
$active_auctions = db_count($pdo, 'auctions', "status = 'active'");
$expired_auctions = db_count($pdo, 'auctions', "status = 'expired'");

// Total revenue
$rev_stmt = $pdo->query("SELECT SUM(amount) as rev FROM payments WHERE payment_status = 'completed'");
$rev_row = $rev_stmt->fetch();
$total_revenue = (float)($rev_row['rev'] ?? 0);

// Total bids count
$total_bids = db_count($pdo, 'bids');
?>

<div class="mb-4">
    <h2 class="fw-bold m-0"><i class="fa-solid fa-screwdriver-wrench me-2 text-warning"></i>Admin Control Panel</h2>
    <p class="text-muted small mb-0">System performance, users, listings, and transaction metrics</p>
</div>

<!-- Row 1: Users stats -->
<h4 class="fw-bold text-white mb-3 mt-4 border-bottom border-secondary pb-2"><i class="fa-solid fa-users me-2 text-info"></i>User Demographics</h4>
<div class="row g-4 mb-4">
    <div class="col-lg-3 col-md-6">
        <div class="card glass-card p-4 border-0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">Total Users</span>
                <i class="fa-solid fa-users fa-lg text-info"></i>
            </div>
            <h3 class="fw-bold text-white m-0"><?php echo number_format($total_users); ?></h3>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="card glass-card p-4 border-0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">Active Sellers</span>
                <i class="fa-solid fa-store fa-lg text-purple" style="color: var(--neon-purple);"></i>
            </div>
            <h3 class="fw-bold text-white m-0"><?php echo number_format($total_sellers); ?></h3>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="card glass-card p-4 border-0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">Registered Bidders</span>
                <i class="fa-solid fa-gavel fa-lg text-success"></i>
            </div>
            <h3 class="fw-bold text-white m-0"><?php echo number_format($total_bidders); ?></h3>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="card glass-card p-4 border-0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">Administrators</span>
                <i class="fa-solid fa-user-shield fa-lg text-warning"></i>
            </div>
            <h3 class="fw-bold text-white m-0"><?php echo number_format($total_admins); ?></h3>
        </div>
    </div>
</div>

<!-- Row 2: Listings stats -->
<h4 class="fw-bold text-white mb-3 border-bottom border-secondary pb-2"><i class="fa-solid fa-box-open me-2 text-info"></i>Auction Listings</h4>
<div class="row g-4 mb-4">
    <div class="col-lg-4 col-md-6">
        <div class="card glass-card p-4 border-0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">Total Created Listings</span>
                <i class="fa-solid fa-boxes-stacked fa-lg text-info"></i>
            </div>
            <h3 class="fw-bold text-white m-0"><?php echo number_format($total_auctions); ?></h3>
        </div>
    </div>
    <div class="col-lg-4 col-md-6">
        <div class="card glass-card p-4 border-0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">Active Auctions</span>
                <i class="fa-solid fa-circle-play fa-lg text-success"></i>
            </div>
            <h3 class="fw-bold text-white m-0"><?php echo number_format($active_auctions); ?></h3>
        </div>
    </div>
    <div class="col-lg-4 col-md-6">
        <div class="card glass-card p-4 border-0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">Expired/Closed Auctions</span>
                <i class="fa-solid fa-circle-stop fa-lg text-danger"></i>
            </div>
            <h3 class="fw-bold text-white m-0"><?php echo number_format($expired_auctions); ?></h3>
        </div>
    </div>
</div>

<!-- Row 3: Revenue & Bids stats -->
<h4 class="fw-bold text-white mb-3 border-bottom border-secondary pb-2"><i class="fa-solid fa-chart-line me-2 text-info"></i>Financials & Activity</h4>
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card glass-card p-4 border-0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">Gross Revenue (Winning Transactions)</span>
                <i class="fa-solid fa-dollar-sign fa-lg text-success"></i>
            </div>
            <h2 class="fw-extrabold text-success m-0">$<?php echo number_format($total_revenue, 2); ?></h2>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card glass-card p-4 border-0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">Total Bids Processed</span>
                <i class="fa-solid fa-gavel fa-lg text-warning"></i>
            </div>
            <h2 class="fw-bold text-white m-0"><?php echo number_format($total_bids); ?></h2>
        </div>
    </div>
</div>

<!-- Quick Link Dashboard Controls -->
<div class="card glass-card p-4 text-center mt-5">
    <h5 class="fw-bold mb-3 text-white">Administrative Actions</h5>
    <div class="d-flex gap-3 justify-content-center flex-wrap">
        <a href="manage_users.php" class="btn btn-gradient btn-sm px-4"><i class="fa-solid fa-users me-1"></i>Manage Users</a>
        <a href="manage_auctions.php" class="btn btn-gradient px-4 btn-sm"><i class="fa-solid fa-box-open me-1"></i>Manage Auctions</a>
        <a href="reports.php" class="btn btn-gradient-outline px-4 btn-sm"><i class="fa-solid fa-chart-pie me-1"></i>Financial Reports</a>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
