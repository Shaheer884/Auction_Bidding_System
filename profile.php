<?php
$page_title = "My Profile";
require_once __DIR__ . '/header.php';

// Check login auth
check_auth(['seller', 'bidder', 'admin']);

$user_id = $_SESSION['user_id'];

// Fetch current user data from database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'User details not found.');
    redirect('index.php');
}

// Handle profile update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Security token validation failed. Please try again.');
    } else {
        $errors = [];

        // Validations
        if (empty($username)) {
            $errors[] = "Name cannot be empty.";
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "A valid email is required.";
        }

        // Email uniqueness validation
        if ($email !== $user['email']) {
            $email_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $email_stmt->execute([$email, $user_id]);
            if ($email_stmt->fetch()) {
                $errors[] = "This email is already taken by another account.";
            }
        }

        // Profile Picture Upload
        $profile_image = $user['profile_image'];
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['profile_image']['tmp_name'];
            $file_name = $_FILES['profile_image']['name'];
            $file_size = $_FILES['profile_image']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($file_ext, $allowed_exts)) {
                $errors[] = "Only JPG, JPEG, PNG, GIF, and WEBP formats are allowed.";
            }
            if ($file_size > 3 * 1024 * 1024) { // 3MB limit
                $errors[] = "Profile picture size exceeds the 3MB limit.";
            }

            if (empty($errors)) {
                // Delete old profile image if present
                if (!empty($user['profile_image'])) {
                    $old_path = UPLOAD_DIR . $user['profile_image'];
                    if (file_exists($old_path)) {
                        unlink($old_path);
                    }
                }

                // Generate new file name
                $profile_image = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
                if (!move_uploaded_file($file_tmp, UPLOAD_DIR . $profile_image)) {
                    $errors[] = "Failed to upload profile picture.";
                    $profile_image = $user['profile_image'];
                }
            }
        }

        // Build update SQL
        if (empty($errors)) {
            try {
                if (!empty($password)) {
                    // Update password, email, username, image
                    if (strlen($password) < 6) {
                        $errors[] = "Password must be at least 6 characters long.";
                    } else {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $update_stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, profile_image = ? WHERE id = ?");
                        $update_stmt->execute([$username, $email, $hashed_password, $profile_image, $user_id]);
                    }
                } else {
                    // Update email, username, image (keep old password)
                    $update_stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, profile_image = ? WHERE id = ?");
                    $update_stmt->execute([$username, $email, $profile_image, $user_id]);
                }

                if (empty($errors)) {
                    set_flash('success', 'Profile updated successfully.');
                    
                    // Synchronize updated profile session details
                    $_SESSION['username'] = $username;
                    $_SESSION['email'] = $email;
                    $_SESSION['profile_image'] = $profile_image;

                    redirect('profile.php');
                }
            } catch (PDOException $e) {
                $errors[] = "Failed to update profile settings.";
            }
        }

        // Display errors
        if (!empty($errors)) {
            foreach ($errors as $error) {
                set_flash('danger', $error);
            }
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card glass-card p-4 my-4">
            <h2 class="fw-bold mb-4 border-bottom border-secondary pb-3"><i class="fa-solid fa-user-gear me-2 text-info"></i>Account Settings</h2>

            <form action="profile.php" method="POST" enctype="multipart/form-data" id="register-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                <div class="row g-4">
                    <!-- Left: Profile picture upload preview -->
                    <div class="col-md-4 text-center border-end border-secondary py-3">
                        <label class="form-label d-block mb-3">Profile Picture</label>
                        
                        <div class="preview-container mb-3" style="width: 150px; height: 150px; border-radius: 50%;">
                            <?php if (!empty($user['profile_image']) && file_exists(UPLOAD_DIR . $user['profile_image'])): ?>
                                <img src="<?php echo UPLOAD_URL . sanitize($user['profile_image']); ?>" class="image-preview-target" alt="Profile">
                            <?php else: ?>
                                <div class="preview-placeholder text-muted d-flex flex-column align-items-center justify-content-center w-100 h-100">
                                    <i class="fa-solid fa-user fa-3x"></i>
                                </div>
                                <img src="" class="image-preview-target" style="display: none;">
                            <?php endif; ?>
                        </div>

                        <div class="mb-3 px-2">
                            <input type="file" class="form-control form-control-sm image-preview-input" id="profile_image" name="profile_image" accept="image/*">
                            <div class="form-text text-muted small mt-1">PNG, JPG, WEBP (Max 3MB)</div>
                        </div>
                    </div>

                    <!-- Right: Info inputs -->
                    <div class="col-md-8">
                        <!-- Username / Name -->
                        <div class="mb-3">
                            <label for="username" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo sanitize($user['username']); ?>" required>
                        </div>

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($user['email']); ?>" required>
                        </div>

                        <!-- Account Role (Locked) -->
                        <div class="mb-3">
                            <label class="form-label">Account Role</label>
                            <input type="text" class="form-control text-capitalize" value="<?php echo sanitize($user['role']); ?>" readonly>
                            <div class="form-text text-muted small">You cannot modify your account role.</div>
                        </div>

                        <hr class="border-secondary my-4">

                        <h5 class="fw-bold text-warning mb-3">Change Password</h5>
                        <p class="small text-muted mb-3">Leave blank if you do not wish to update your password.</p>

                        <!-- Password -->
                        <div class="mb-3">
                            <label for="password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="••••••••">
                            <div id="password-strength"></div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="••••••••">
                            <div id="password-match"></div>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="d-flex justify-content-end border-top border-secondary pt-3 mt-4 gap-2">
                    <a href="<?php echo ($user['role'] === 'seller') ? 'my_auctions.php' : ($user['role'] === 'admin' ? 'dashboard.php' : 'available_auctions.php'); ?>" class="btn btn-gradient-outline btn-sm px-4">Cancel</a>
                    <button type="submit" class="btn btn-gradient btn-sm px-4">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
