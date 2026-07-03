<?php
$page_title = "Manage Users";
require_once __DIR__ . '/header.php';

// Validate admin auth
check_auth('admin');

$admin_id = $_SESSION['user_id'];

// Handle delete user request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Security token validation failed. Please try again.');
    } else {
        // Prevent deleting oneself
        if ($user_id === $admin_id) {
            set_flash('danger', 'Safety restriction: You cannot delete your own admin account.');
        } else {
            // Confirm user exists and fetch avatar image to delete from disk
            $chk_stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
            $chk_stmt->execute([$user_id]);
            $user_record = $chk_stmt->fetch();

            if ($user_record) {
                try {
                    // Start transaction (user bids, auctions, and payments will cascade or delete)
                    $pdo->beginTransaction();

                    // Delete profile picture
                    if (!empty($user_record['profile_image'])) {
                        $img_path = UPLOAD_DIR . $user_record['profile_image'];
                        if (file_exists($img_path)) {
                            unlink($img_path);
                        }
                    }

                    // Delete user record from database
                    $del_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $del_stmt->execute([$user_id]);

                    $pdo->commit();
                    set_flash('success', 'User account and all associated activities deleted successfully.');
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    set_flash('danger', 'Failed to delete the user account.');
                }
            } else {
                set_flash('danger', 'User record not found.');
            }
        }
    }
    redirect('manage_users.php');
}

// Fetch all users sorted by role and date
$stmt = $pdo->query("SELECT id, username, email, role, profile_image, created_at FROM users ORDER BY role ASC, created_at DESC");
$users = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold m-0"><i class="fa-solid fa-users-gear me-2 text-info"></i>Manage Users</h2>
        <p class="text-muted small mb-0">Monitor accounts, review role distribution, and terminate profiles</p>
    </div>
    <a href="dashboard.php" class="btn btn-gradient-outline btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i>Back to Control Panel
    </a>
</div>

<!-- Users List Card -->
<div class="card glass-card p-4 border-0">
    <div class="table-responsive">
        <table class="table align-middle m-0 text-dark">
            <thead class="text-dark opacity-75">
                <tr>
                    <th>Avatar</th>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Role</th>
                    <th>Created At</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <?php if (!empty($u['profile_image']) && file_exists(UPLOAD_DIR . $u['profile_image'])): ?>
                                <img src="<?php echo UPLOAD_URL . sanitize($u['profile_image']); ?>" alt="Profile" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                            <?php else: ?>
                                <div class="rounded-circle bg-dark text-muted d-flex align-items-center justify-content-center border border-secondary" style="width: 40px; height: 40px;">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong class="text-dark"><?php echo sanitize($u['username']); ?></strong>
                            <?php if ($u['id'] === $admin_id): ?>
                                <span class="badge bg-warning text-dark ms-1">You</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="text-dark opacity-75"><?php echo sanitize($u['email']); ?></span></td>
                        <td>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="badge bg-warning text-dark text-capitalize px-3 py-1.5"><i class="fa-solid fa-user-shield me-1"></i>Admin</span>
                            <?php elseif ($u['role'] === 'seller'): ?>
                                <span class="badge bg-primary text-white text-capitalize px-3 py-1.5"><i class="fa-solid fa-store me-1"></i>Seller</span>
                            <?php else: ?>
                                <span class="badge bg-success text-white text-capitalize px-3 py-1.5"><i class="fa-solid fa-gavel me-1"></i>Bidder</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-dark opacity-50 small"><?php echo format_datetime($u['created_at']); ?></td>
                        <td class="text-end">
                            <?php if ($u['id'] !== $admin_id): ?>
                                <form action="manage_users.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this user? This will also remove all their bids, listings, and details cascade.');" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fa-solid fa-trash-can me-1"></i>Delete
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-dark opacity-50 small italic">System Lock</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
