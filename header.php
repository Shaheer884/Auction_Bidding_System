<?php
// Ensure config and functions are loaded
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// Dynamically process expired auctions to ensure database sync
update_expired_auctions($pdo);

// Define Base URL for asset path referencing
$base_url = BASE_URL;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? sanitize($page_title) . " | " . SITE_NAME : SITE_NAME; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom Stylesheet -->
    <link href="<?php echo $base_url; ?>style.css?v=1.0.2" rel="stylesheet">
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark glass-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?php echo $base_url; ?>index.php">
            <i class="fa-solid fa-gavel me-2"></i><?php echo SITE_NAME; ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base_url; ?>index.php">Home</a>
                </li>
                <?php if (is_logged_in()): ?>
                    <?php if (has_role('seller')): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_url; ?>my_auctions.php">My Auctions</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_url; ?>add_auctions.php">Add Auction</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_url; ?>expired_auctions.php">Expired Auctions</a>
                        </li>
                    <?php elseif (has_role('bidder')): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_url; ?>available_auctions.php">Available Auctions</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_url; ?>my_bids.php">My Bids</a>
                        </li>
                    <?php elseif (has_role('admin')): ?>
                        <li class="nav-item">
                            <a class="nav-link text-warning fw-bold" href="<?php echo $base_url; ?>dashboard.php"><i class="fa-solid fa-screwdriver-wrench me-1"></i>Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_url; ?>manage_users.php">Manage Users</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_url; ?>manage_auctions.php">Manage Auctions</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_url; ?>reports.php">Reports</a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $base_url; ?>available_auctions.php">Auctions</a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (is_logged_in()): ?>
                    <span class="text-secondary me-2 d-none d-lg-inline">
                        Welcome, <strong><?php echo sanitize($_SESSION['username']); ?></strong> 
                        <span class="badge bg-secondary text-capitalize ms-1"><?php echo sanitize($_SESSION['role']); ?></span>
                    </span>
                    <a href="<?php echo $base_url; ?>profile.php" class="btn btn-outline-light rounded-circle p-2" title="My Profile" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                        <?php if (!empty($_SESSION['profile_image']) && file_exists(UPLOAD_DIR . $_SESSION['profile_image'])): ?>
                            <img src="<?php echo UPLOAD_URL . sanitize($_SESSION['profile_image']); ?>" alt="Profile" class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover;">
                        <?php else: ?>
                            <i class="fa-solid fa-user text-white"></i>
                        <?php endif; ?>
                    </a>
                    <a href="<?php echo $base_url; ?>logout.php" class="btn btn-gradient ms-2">
                        <i class="fa-solid fa-right-from-bracket me-1"></i>Logout
                    </a>
                <?php else: ?>
                    <a href="<?php echo $base_url; ?>login.php" class="btn btn-gradient-outline">
                        <i class="fa-solid fa-right-to-bracket me-1"></i>Login
                    </a>
                    <a href="<?php echo $base_url; ?>register.php" class="btn btn-gradient">
                        <i class="fa-solid fa-user-plus me-1"></i>Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<div class="container my-4">
    <?php display_flash(); ?>
