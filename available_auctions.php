<?php
$page_title = "Available Live Auctions";
require_once __DIR__ . '/header.php';

// Pagination setup
$limit = 6;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Filter inputs
$search = trim($_GET['search'] ?? '');
$category_id = $_GET['category'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'ending_soon';

// Build SQL conditions
$conditions = ["a.status = 'active'", "a.end_date > NOW()"];
$params = [];

if ($search !== '') {
    $conditions[] = "(a.item_name LIKE :search OR a.description LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($category_id !== '') {
    $conditions[] = "a.category_id = :category_id";
    $params['category_id'] = (int)$category_id;
}

if ($min_price !== '') {
    $conditions[] = "a.current_price >= :min_price";
    $params['min_price'] = (float)$min_price;
}

if ($max_price !== '') {
    $conditions[] = "a.current_price <= :max_price";
    $params['max_price'] = (float)$max_price;
}

$where_clause = implode(" AND ", $conditions);

// Sorting logic
$order_clause = "ORDER BY a.end_date ASC"; // default ending soon
if ($sort === 'newest') {
    $order_clause = "ORDER BY a.created_at DESC";
} elseif ($sort === 'price_high') {
    $order_clause = "ORDER BY a.current_price DESC";
} elseif ($sort === 'price_low') {
    $order_clause = "ORDER BY a.current_price ASC";
}

// Count total records for pagination
$count_sql = "SELECT COUNT(*) as cnt FROM auctions a WHERE {$where_clause}";
$count_stmt = $pdo->prepare($count_sql);
foreach ($params as $key => $val) {
    $count_stmt->bindValue($key, $val);
}
$count_stmt->execute();
$total_records = $count_stmt->fetch()['cnt'];
$total_pages = ceil($total_records / $limit);

// Fetch paginated results
$sql = "
    SELECT a.*, c.name as category_name, u.username as seller_name,
    (SELECT COUNT(*) FROM bids b WHERE b.auction_id = a.id) as total_bids
    FROM auctions a 
    JOIN categories c ON a.category_id = c.id 
    JOIN users u ON a.user_id = u.id 
    WHERE {$where_clause}
    {$order_clause}
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
// Bind search and filter params
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
// Bind limit/offset as integer (PDO emulation off rules)
$stmt->bindValue('limit', $limit, PDO::PARAM_INT);
$stmt->bindValue('offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$auctions = $stmt->fetchAll();

// Fetch categories for filter dropdown
$cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $cat_stmt->fetchAll();
?>

<div class="row">
    <!-- Filters Sidebar -->
    <div class="col-lg-3 mb-4">
        <div class="card glass-card p-4 sticky-lg-top" style="top: 100px; z-index: 10;">
            <h4 class="fw-bold mb-3 text-white"><i class="fa-solid fa-filter me-2 text-info"></i>Filters</h4>
            
            <form action="available_auctions.php" method="GET">
                <!-- Search -->
                <div class="mb-3">
                    <label for="search" class="form-label small text-muted">Search Item</label>
                    <input type="text" class="form-control" id="search" name="search" placeholder="Laptop, Rolex..." value="<?php echo sanitize($search); ?>">
                </div>

                <!-- Category -->
                <div class="mb-3">
                    <label for="category" class="form-label small text-muted">Category</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($category_id == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo sanitize($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Price Range -->
                <div class="mb-3">
                    <label class="form-label small text-muted">Price Range ($)</label>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="number" class="form-control" name="min_price" placeholder="Min" min="0" value="<?php echo sanitize($min_price); ?>">
                        </div>
                        <div class="col-6">
                            <input type="number" class="form-control" name="max_price" placeholder="Max" min="0" value="<?php echo sanitize($max_price); ?>">
                        </div>
                    </div>
                </div>

                <!-- Sort -->
                <div class="mb-4">
                    <label for="sort" class="form-label small text-muted">Sort By</label>
                    <select class="form-select" id="sort" name="sort">
                        <option value="ending_soon" <?php echo ($sort === 'ending_soon') ? 'selected' : ''; ?>>Ending Soon</option>
                        <option value="newest" <?php echo ($sort === 'newest') ? 'selected' : ''; ?>>Newest Listings</option>
                        <option value="price_high" <?php echo ($sort === 'price_high') ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="price_low" <?php echo ($sort === 'price_low') ? 'selected' : ''; ?>>Price: Low to High</option>
                    </select>
                </div>

                <!-- Submit and Clear -->
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-gradient btn-sm">Apply Filters</button>
                    <a href="available_auctions.php" class="btn btn-gradient-outline btn-sm">Clear All</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Auctions Grid -->
    <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 class="fw-bold m-0 text-white">Live Active Auctions</h2>
                <p class="text-muted small mb-0">Showing <?php echo count($auctions); ?> of <?php echo $total_records; ?> live items</p>
            </div>
        </div>

        <?php if (empty($auctions)): ?>
            <div class="card glass-card text-center p-5">
                <i class="fa-solid fa-gavel fa-3x text-muted mb-3"></i>
                <h4 class="text-white">No Matching Auctions Found</h4>
                <p class="text-muted mb-0">Try adjusting your filters or search keywords.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($auctions as $auc): ?>
                    <div class="col-md-6 col-lg-6">
                        <div class="card glass-card h-100 overflow-hidden">
                            <!-- Image -->
                             <?php if (!empty($auc['image']) && file_exists(UPLOAD_DIR . $auc['image'])): ?>
                                 <img src="<?php echo UPLOAD_URL . sanitize($auc['image']); ?>" class="card-img-top auction-card-img" alt="<?php echo sanitize($auc['item_name']); ?>">
                             <?php else: ?>
                                <div class="bg-dark text-muted d-flex align-items-center justify-content-center auction-card-img">
                                    <i class="fa-solid fa-image fa-3x"></i>
                                </div>
                            <?php endif; ?>

                            <!-- Body -->
                            <div class="card-body d-flex flex-column p-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-secondary text-capitalize"><?php echo sanitize($auc['category_name']); ?></span>
                                    <span class="badge badge-active"><i class="fa-solid fa-circle fa-2xs me-1"></i>Active</span>
                                </div>

                                <h4 class="card-title fw-bold text-white mb-1"><?php echo sanitize($auc['item_name']); ?></h4>
                                <p class="text-muted small mb-3">Seller: <strong class="text-info"><?php echo sanitize($auc['seller_name']); ?></strong></p>
                                
                                <p class="card-text text-secondary small flex-grow-1">
                                    <?php echo sanitize(substr($auc['description'], 0, 120)) . (strlen($auc['description']) > 120 ? '...' : ''); ?>
                                </p>

                                <div class="row g-2 border-top border-secondary pt-3 mt-3 align-items-center">
                                    <div class="col-6">
                                        <span class="text-muted small d-block">Starting Price</span>
                                        <span class="text-secondary small d-block">$<?php echo number_format($auc['starting_price'], 2); ?></span>
                                        
                                        <span class="text-muted small d-block mt-1">Current Bid</span>
                                        <span class="text-white fw-bold fs-5">$<?php echo number_format($auc['current_price'], 2); ?></span>
                                        <span class="badge badge-highest text-2xs d-inline-block"><?php echo $auc['total_bids']; ?> Bids</span>
                                    </div>
                                    <div class="col-6 text-end">
                                        <span class="text-muted small d-block">Remaining Time</span>
                                        <div class="fw-bold fs-6 mt-1" data-countdown="<?php echo $auc['end_date']; ?>">--:--:--</div>
                                    </div>
                                </div>

                                <div class="d-grid mt-4">
                                    <a href="auction_detail.php?id=<?php echo $auc['id']; ?>" class="btn btn-gradient w-100">
                                        <i class="fa-solid fa-gavel me-2"></i>Place Bid
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination Nav -->
            <?php if ($total_pages > 1): ?>
                <nav class="d-flex justify-content-center mt-5">
                    <ul class="pagination">
                        <!-- Prev Page -->
                        <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="available_auctions.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_id); ?>&min_price=<?php echo urlencode($min_price); ?>&max_price=<?php echo urlencode($max_price); ?>&sort=<?php echo urlencode($sort); ?>">&laquo; Previous</a>
                        </li>

                        <!-- Numeric Pages -->
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo ($page === $i) ? 'active' : ''; ?>">
                                <a class="page-link" href="available_auctions.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_id); ?>&min_price=<?php echo urlencode($min_price); ?>&max_price=<?php echo urlencode($max_price); ?>&sort=<?php echo urlencode($sort); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>

                        <!-- Next Page -->
                        <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="available_auctions.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_id); ?>&min_price=<?php echo urlencode($min_price); ?>&max_price=<?php echo urlencode($max_price); ?>&sort=<?php echo urlencode($sort); ?>">Next &raquo;</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
