<?php
$page_title = "Premium Online Bidding Platform";
require_once __DIR__ . '/header.php';

// Fetch stats dynamically
$total_users = db_count($pdo, 'users');
$total_bids = db_count($pdo, 'bids');
$active_auctions = db_count($pdo, 'auctions', "status = 'active'");

// Revenue sum
$rev_stmt = $pdo->query("SELECT SUM(amount) as rev FROM payments WHERE payment_status = 'completed'");
$rev_row = $rev_stmt->fetch();
$total_revenue = number_format((float)($rev_row['rev'] ?? 0), 2);

// Fetch categories (up to 6)
$cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC LIMIT 6");
$categories = $cat_stmt->fetchAll();

// Fetch featured auctions (highest priced active)
$feat_stmt = $pdo->query("
    SELECT a.*, c.name as category_name, u.username as seller_name,
    (SELECT COUNT(*) FROM bids b WHERE b.auction_id = a.id) as total_bids
    FROM auctions a 
    JOIN categories c ON a.category_id = c.id 
    JOIN users u ON a.user_id = u.id 
    WHERE a.status = 'active' AND a.end_date > NOW()
    ORDER BY a.current_price DESC LIMIT 3
");
$featured_auctions = $feat_stmt->fetchAll();

// Fetch latest auctions (newest active)
$lat_stmt = $pdo->query("
    SELECT a.*, c.name as category_name, u.username as seller_name,
    (SELECT COUNT(*) FROM bids b WHERE b.auction_id = a.id) as total_bids
    FROM auctions a 
    JOIN categories c ON a.category_id = c.id 
    JOIN users u ON a.user_id = u.id 
    WHERE a.status = 'active' AND a.end_date > NOW()
    ORDER BY a.created_at DESC LIMIT 3
");
$latest_auctions = $lat_stmt->fetchAll();
?>

<!-- Hero Banner Section -->
<section class="hero-section text-center py-5">
    <div class="row justify-content-center align-items-center">
        <div class="col-lg-10">
            <h1 class="hero-title display-4 fw-extrabold mb-3">Discover, Bid, and Win <br><span class="text-info">Exclusive Treasures</span></h1>
            <p class="hero-subtitle mb-5">
                Join the ultimate web auction destination. Real-time bidding, glassmorphism aesthetics, transparent security, and instant payments all in one spot.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="available_auctions.php" class="btn btn-gradient btn-lg px-4 py-3">
                    <i class="fa-solid fa-gavel me-2"></i>Explore Live Bids
                </a>
                <?php if (!is_logged_in()): ?>
                    <a href="register.php" class="btn btn-gradient-outline btn-lg px-4 py-3">
                        <i class="fa-solid fa-user-plus me-2"></i>Create Free Account
                    </a>
                <?php else: ?>
                    <a href="<?php echo ($_SESSION['role'] === 'seller') ? 'my_auctions.php' : 'available_auctions.php'; ?>" class="btn btn-gradient-outline btn-lg px-4 py-3">
                        <i class="fa-solid fa-circle-user me-2"></i>My Dashboard
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Stats Counters Grid -->
<section class="py-5">
    <div class="row g-4 text-center">
        <div class="col-md-3 col-sm-6">
            <div class="card glass-card p-4 h-100 border-0">
                <div class="display-5 text-info mb-2"><i class="fa-solid fa-users-line"></i></div>
                <h3 class="fw-bold m-0"><?php echo number_format($total_users); ?></h3>
                <p class="text-muted small mb-0">Total Active Users</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card glass-card p-4 h-100 border-0">
                <div class="display-5 text-purple mb-2" style="color: var(--neon-purple);"><i class="fa-solid fa-gavel"></i></div>
                <h3 class="fw-bold m-0"><?php echo number_format($total_bids); ?></h3>
                <p class="text-muted small mb-0">Bids Placed</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card glass-card p-4 h-100 border-0">
                <div class="display-5 text-success mb-2"><i class="fa-solid fa-box-open"></i></div>
                <h3 class="fw-bold m-0"><?php echo number_format($active_auctions); ?></h3>
                <p class="text-muted small mb-0">Active Live Auctions</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card glass-card p-4 h-100 border-0">
                <div class="display-5 text-warning mb-2"><i class="fa-solid fa-dollar-sign"></i></div>
                <h3 class="fw-bold m-0">$<?php echo $total_revenue; ?></h3>
                <p class="text-muted small mb-0">Total Transaction Value</p>
            </div>
        </div>
    </div>
</section>

<!-- Featured Categories Grid -->
<section class="py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold m-0">Featured Categories</h2>
            <p class="text-muted small mb-0">Browse auctions by specialty</p>
        </div>
    </div>
    <div class="row g-3">
        <?php 
        $cat_icons = [
            'Electronics' => 'fa-laptop-code',
            'Fashion & Apparel' => 'fa-shirt',
            'Art & Collectibles' => 'fa-palette',
            'Jewelry & Watches' => 'fa-clock',
            'Home & Garden' => 'fa-house-chimney',
            'Sports Equipment' => 'fa-dumbbell'
        ];
        foreach ($categories as $cat): 
            $icon = $cat_icons[$cat['name']] ?? 'fa-tags';
        ?>
            <div class="col-md-4 col-sm-6">
                <a href="available_auctions.php?category=<?php echo $cat['id']; ?>" class="text-decoration-none text-white">
                    <div class="card glass-card p-3 d-flex flex-row align-items-center gap-3 h-100">
                        <div class="rounded-3 bg-dark border border-secondary p-3 d-flex align-items-center justify-content-center text-info" style="width: 55px; height: 55px;">
                            <i class="fa-solid <?php echo $icon; ?> fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="m-0 fw-bold"><?php echo sanitize($cat['name']); ?></h5>
                            <span class="text-muted small">View Items &rarr;</span>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Featured Auctions Section -->
<section class="py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold m-0">Featured Premium Items</h2>
            <p class="text-muted small mb-0">Auctions with the highest interest and activity right now</p>
        </div>
        <a href="available_auctions.php" class="btn btn-gradient-outline btn-sm">View All</a>
    </div>
    
    <div class="row g-4">
        <?php if (empty($featured_auctions)): ?>
            <div class="col-12">
                <div class="card glass-card text-center p-5 border-dashed">
                    <div class="mb-3 text-muted"><i class="fa-solid fa-hourglass-empty fa-3x"></i></div>
                    <h4>No Active Auctions Found</h4>
                    <p class="text-muted">Be the first to list an item or register as a seller to get started.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="register.php" class="btn btn-gradient btn-sm">Register Now</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($featured_auctions as $auc): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card glass-card h-100 overflow-hidden">
                        <?php if (!empty($auc['image']) && file_exists(UPLOAD_DIR . $auc['image'])): ?>
                            <img src="<?php echo UPLOAD_URL . sanitize($auc['image']); ?>" class="card-img-top auction-card-img" alt="<?php echo sanitize($auc['item_name']); ?>">
                        <?php else: ?>
                            <div class="bg-dark text-muted d-flex align-items-center justify-content-center auction-card-img">
                                <i class="fa-solid fa-image fa-3x"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-secondary text-capitalize"><?php echo sanitize($auc['category_name']); ?></span>
                                <span class="badge badge-active"><i class="fa-solid fa-circle fa-2xs me-1"></i>Active</span>
                            </div>
                            
                            <h4 class="card-title fw-bold text-white mb-2"><?php echo sanitize($auc['item_name']); ?></h4>
                            <p class="card-text text-secondary small flex-grow-1"><?php echo sanitize(substr($auc['description'], 0, 100)) . (strlen($auc['description']) > 100 ? '...' : ''); ?></p>
                            
                            <div class="row g-2 border-top border-secondary pt-3 mt-3 align-items-center">
                                <div class="col-6">
                                    <span class="text-muted small d-block">Current Bid</span>
                                    <span class="text-white fw-bold fs-5">$<?php echo number_format($auc['current_price'], 2); ?></span>
                                    <span class="badge badge-highest text-2xs d-inline-block"><?php echo $auc['total_bids']; ?> Bids</span>
                                </div>
                                <div class="col-6 text-end">
                                    <span class="text-muted small d-block">Ends In</span>
                                    <div class="small fw-semibold" data-countdown="<?php echo $auc['end_date']; ?>">--:--:--</div>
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
        <?php endif; ?>
    </div>
</section>

<!-- Latest Auctions Section -->
<section class="py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold m-0">Latest Added Items</h2>
            <p class="text-muted small mb-0">Check out the newest listings that were just posted</p>
        </div>
        <a href="available_auctions.php?sort=newest" class="btn btn-gradient-outline btn-sm">View Latest</a>
    </div>
    
    <div class="row g-4">
        <?php if (empty($latest_auctions)): ?>
            <div class="col-12">
                <div class="card glass-card text-center p-5 border-dashed">
                    <div class="mb-3 text-muted"><i class="fa-solid fa-hourglass-empty fa-3x"></i></div>
                    <h4>No Listings Available</h4>
                    <p class="text-muted">Stay tuned for new additions.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($latest_auctions as $auc): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card glass-card h-100 overflow-hidden">
                        <?php if (!empty($auc['image']) && file_exists(UPLOAD_DIR . $auc['image'])): ?>
                            <img src="<?php echo UPLOAD_URL . sanitize($auc['image']); ?>" class="card-img-top auction-card-img" alt="<?php echo sanitize($auc['item_name']); ?>">
                        <?php else: ?>
                            <div class="bg-dark text-muted d-flex align-items-center justify-content-center auction-card-img">
                                <i class="fa-solid fa-image fa-3x"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-secondary text-capitalize"><?php echo sanitize($auc['category_name']); ?></span>
                                <span class="badge badge-active"><i class="fa-solid fa-circle fa-2xs me-1"></i>Active</span>
                            </div>
                            
                            <h4 class="card-title fw-bold text-white mb-2"><?php echo sanitize($auc['item_name']); ?></h4>
                            <p class="card-text text-secondary small flex-grow-1"><?php echo sanitize(substr($auc['description'], 0, 100)) . (strlen($auc['description']) > 100 ? '...' : ''); ?></p>
                            
                            <div class="row g-2 border-top border-secondary pt-3 mt-3 align-items-center">
                                <div class="col-6">
                                    <span class="text-muted small d-block">Starting Price</span>
                                    <span class="text-white fw-bold fs-5">$<?php echo number_format($auc['starting_price'], 2); ?></span>
                                </div>
                                <div class="col-6 text-end">
                                    <span class="text-muted small d-block">Time Left</span>
                                    <div class="small fw-semibold" data-countdown="<?php echo $auc['end_date']; ?>">--:--:--</div>
                                </div>
                            </div>
                            
                            <div class="d-grid mt-4">
                                <a href="auction_detail.php?id=<?php echo $auc['id']; ?>" class="btn btn-gradient w-100">
                                    <i class="fa-solid fa-gavel me-2"></i>Bid Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- How It Works Section -->
<section class="py-5 my-3">
    <div class="text-center mb-5">
        <h2 class="fw-bold">How It Works</h2>
        <p class="text-muted">Start buying and selling in 4 easy steps</p>
    </div>
    
    <div class="row g-4 text-center">
        <div class="col-md-3">
            <div class="card glass-card p-4 h-100">
                <div class="text-info display-6 mb-3"><i class="fa-solid fa-user-plus"></i></div>
                <h5 class="fw-bold">1. Create Account</h5>
                <p class="small text-muted mb-0">Register as a Seller to list products, or a Bidder to view and place bids on live items.</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card glass-card p-4 h-100">
                <div class="text-info display-6 mb-3"><i class="fa-solid fa-magnifying-glass"></i></div>
                <h5 class="fw-bold">2. Browse Auctions</h5>
                <p class="small text-muted mb-0">Explore our dynamic search directory. Filter by starting price, category, or sorting tags.</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card glass-card p-4 h-100">
                <div class="text-info display-6 mb-3"><i class="fa-solid fa-gavel"></i></div>
                <h5 class="fw-bold">3. Place Bids</h5>
                <p class="small text-muted mb-0">Set your maximum bid. The system prevents duplicates by automatically updating your previous bid.</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card glass-card p-4 h-100">
                <div class="text-info display-6 mb-3"><i class="fa-solid fa-trophy"></i></div>
                <h5 class="fw-bold">4. Claim & Pay</h5>
                <p class="small text-muted mb-0">Once the clock runs out, the highest bidder automatically wins. Check out via dummy credit card gateways.</p>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-5">
    <div class="text-center mb-5">
        <h2 class="fw-bold">What Our Users Say</h2>
        <p class="text-muted">Real reviews from our transparent auction community</p>
    </div>
    
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card glass-card p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle bg-dark border border-secondary d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-user-tie fa-lg text-info"></i>
                    </div>
                    <div>
                        <h6 class="m-0 fw-bold">David S.</h6>
                        <span class="text-muted small">Power Seller</span>
                    </div>
                </div>
                <p class="small text-muted italic mb-0">
                    "I sold my art collection here in less than two weeks! The bidding triggers worked flawlessly and the winner payment details were instantly available once the clock expired."
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card glass-card p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle bg-dark border border-secondary d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-user fa-lg text-info"></i>
                    </div>
                    <div>
                        <h6 class="m-0 fw-bold">Sarah T.</h6>
                        <span class="text-muted small">Avid Bidder</span>
                    </div>
                </div>
                <p class="small text-muted italic mb-0">
                    "The glassmorphic dashboard is extremely responsive on my iPhone. Placing and updating bids is super easy and the live countdown works perfectly."
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card glass-card p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle bg-dark border border-secondary d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-user-astronaut fa-lg text-info"></i>
                    </div>
                    <div>
                        <h6 class="m-0 fw-bold">Michael R.</h6>
                        <span class="text-muted small">Tech Collector</span>
                    </div>
                </div>
                <p class="small text-muted italic mb-0">
                    "Awesome platform! The outbid notifications and leading tags let me trace my status in real time. Very transparent and highly recommended for electronics."
                </p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
