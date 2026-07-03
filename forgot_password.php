<?php
$page_title = "Reset Password";
require_once __DIR__ . '/header.php';

// Get email from URL (GET) or from POST if submitted
$email = $_GET['email'] ?? ($_POST['email'] ?? '');

if (empty($email)) {
    set_flash('danger', 'Invalid reset request. Please enter your email on the login page.');
    redirect('login.php');
}

// Handle password reset POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Security token validation failed. Please try again.');
    } else {
        $errors = [];

        if (empty($new_password) || strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters long.";
        }
        if ($new_password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }

        // Verify that user exists in database
        if (empty($errors)) {
            $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check_stmt->execute([$email]);
            $user = $check_stmt->fetch();

            if (!$user) {
                $errors[] = "No account found with this email.";
            }
        }

        // Update password
        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            try {
                $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
                $update_stmt->execute([$hashed_password, $email]);

                set_flash('success', 'Your password has been updated successfully! Please log in with your new password.');
                redirect('login.php');
            } catch (PDOException $e) {
                $errors[] = "Failed to update password. Please try again.";
            }
        }

        // Display errors if any
        if (!empty($errors)) {
            foreach ($errors as $error) {
                set_flash('danger', $error);
            }
            redirect('forgot_password.php?email=' . urlencode($email));
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card glass-card p-4 my-4">
            <div class="text-center mb-4">
                <i class="fa-solid fa-key fa-3x text-warning mb-3"></i>
                <h2 class="fw-bold">Reset Password</h2>
                <p class="text-muted">Enter a strong new password for your account</p>
            </div>
            
            <form action="forgot_password.php" method="POST" id="register-form" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                <!-- Email (Read-Only) -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-envelope text-muted"></i></span>
                        <input type="email" class="form-control border-start-0 border-secondary" id="email" name="email" value="<?php echo sanitize($email); ?>" readonly>
                    </div>
                    <div class="form-text text-muted small">You cannot modify the email address.</div>
                </div>

                <!-- New Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">New Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-lock text-secondary"></i></span>
                        <input type="password" class="form-control border-start-0 border-secondary" id="password" name="new_password" placeholder="Min 6 characters" required>
                    </div>
                    <div id="password-strength"></div>
                </div>

                <!-- Confirm Password -->
                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-circle-check text-secondary"></i></span>
                        <input type="password" class="form-control border-start-0 border-secondary" id="confirm_password" name="confirm_password" placeholder="Repeat new password" required>
                    </div>
                    <div id="password-match"></div>
                </div>

                <!-- Submit Button -->
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-gradient py-2">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Update Password
                    </button>
                </div>
                
                <div class="text-center">
                    <a href="login.php" class="text-info text-decoration-none small"><i class="fa-solid fa-arrow-left me-1"></i>Back to Login</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
