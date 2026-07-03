<?php
$page_title = "Register";
require_once __DIR__ . '/header.php';

// If already logged in, redirect
if (is_logged_in()) {
    if (has_role('seller')) {
        redirect('my_auctions.php');
    } elseif (has_role('admin')) {
        redirect('dashboard.php');
    } else {
        redirect('available_auctions.php');
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Security token validation failed. Please try again.');
    } else {
        // Validation Checks
        $errors = [];

        if (empty($username)) {
            $errors[] = "Username is required.";
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "A valid email is required.";
        }
        if (empty($password) || strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        }
        if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }
        if (!in_array($role, ['seller', 'bidder'])) {
            $errors[] = "Invalid role selected.";
        }

        // Check if email already exists
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "This email is already registered.";
            }
        }

        // Insert into database
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            try {
                $insert_stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                $insert_stmt->execute([$username, $email, $hashed_password, $role]);
                
                set_flash('success', 'Registration successful! You can now log in.');
                redirect('login.php');
            } catch (PDOException $e) {
                $errors[] = "Registration failed. Please try again later.";
            }
        }

        // If there are errors, display them
        if (!empty($errors)) {
            foreach ($errors as $error) {
                set_flash('danger', $error);
            }
            redirect('register.php');
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card glass-card p-4 my-4">
            <div class="text-center mb-4">
                <i class="fa-solid fa-user-plus fa-3x text-info mb-3"></i>
                <h2 class="fw-bold">Create Account</h2>
                <p class="text-muted">Join the elite auction network</p>
            </div>
            
            <form action="register.php" method="POST" id="register-form" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                <!-- Username -->
                <div class="mb-3">
                    <label for="username" class="form-label">Full Name</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-user text-secondary"></i></span>
                        <input type="text" class="form-control border-start-0 border-secondary" id="username" name="username" placeholder="John Doe" required value="<?php echo isset($username) ? sanitize($username) : ''; ?>">
                    </div>
                </div>

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-envelope text-secondary"></i></span>
                        <input type="email" class="form-control border-start-0 border-secondary" id="email" name="email" placeholder="name@example.com" required value="<?php echo isset($email) ? sanitize($email) : ''; ?>">
                    </div>
                </div>

                <!-- Role Selection -->
                <div class="mb-3">
                    <label for="role" class="form-label">I want to</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-tags text-secondary"></i></span>
                        <select class="form-select border-start-0 border-secondary" id="role" name="role" required>
                            <option value="" disabled selected>Select your role</option>
                            <option value="bidder" <?php echo (isset($role) && $role === 'bidder') ? 'selected' : ''; ?>>Bid on Items (Bidder)</option>
                            <option value="seller" <?php echo (isset($role) && $role === 'seller') ? 'selected' : ''; ?>>Sell Items (Seller)</option>
                        </select>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-lock text-secondary"></i></span>
                        <input type="password" class="form-control border-start-0 border-secondary" id="password" name="password" placeholder="Min 6 characters" required>
                    </div>
                    <div id="password-strength"></div>
                </div>

                <!-- Confirm Password -->
                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-circle-check text-secondary"></i></span>
                        <input type="password" class="form-control border-start-0 border-secondary" id="confirm_password" name="confirm_password" placeholder="Repeat password" required>
                    </div>
                    <div id="password-match"></div>
                </div>

                <!-- Submit Button -->
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-gradient py-2">
                        <i class="fa-solid fa-user-plus me-2"></i>Sign Up
                    </button>
                </div>
                
                <div class="text-center">
                    <p class="small text-muted mb-0">Already have an account? <a href="login.php" class="text-info text-decoration-none fw-bold">Login here</a></p>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
