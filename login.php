<?php
$page_title = "Login";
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

$show_forgot_link = false;
$submitted_email = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    $submitted_email = $email;

    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Security token validation failed. Please try again.');
    } else {
        // Fetch user from DB
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Verify Password
            if (password_verify($password, $user['password'])) {
                // Password matches, log in the user
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['profile_image'] = $user['profile_image'];

                set_flash('success', 'Welcome back, ' . sanitize($user['username']) . '!');

                // Redirect based on role
                if ($_SESSION['role'] === 'seller') {
                    redirect('my_auctions.php');
                } elseif ($_SESSION['role'] === 'admin') {
                    redirect('dashboard.php');
                } else {
                    redirect('available_auctions.php');
                }
            } else {
                // Correct email, wrong password -> Display "Invalid Password" and show Forgot Password link
                set_flash('danger', 'Invalid Password');
                $show_forgot_link = true;
            }
        } else {
            // No user found with this email
            set_flash('danger', 'No account found with that email address.');
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card glass-card p-4 my-4">
            <div class="text-center mb-4">
                <i class="fa-solid fa-lock-open fa-3x text-info mb-3"></i>
                <h2 class="fw-bold">Sign In</h2>
                <p class="text-muted">Enter your secure credentials</p>
            </div>
            
            <form action="login.php" method="POST" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-envelope text-secondary"></i></span>
                        <input type="email" class="form-control border-start-0 border-secondary" id="email" name="email" placeholder="name@example.com" required value="<?php echo isset($submitted_email) ? sanitize($submitted_email) : ''; ?>">
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 border-secondary"><i class="fa-solid fa-key text-secondary"></i></span>
                        <input type="password" class="form-control border-start-0 border-secondary" id="password" name="password" placeholder="••••••••" required>
                    </div>
                </div>

                <!-- Forgot Password helper link if invalid password was submitted -->
                <?php if ($show_forgot_link): ?>
                    <div class="mb-3 text-end">
                        <a href="forgot_password.php?email=<?php echo urlencode($submitted_email); ?>" class="text-warning text-decoration-none fw-bold small">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>Forgot Password?
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Submit Button -->
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-gradient py-2">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>Login
                    </button>
                </div>
                
                <div class="text-center">
                    <p class="small text-muted mb-0">Don't have an account? <a href="register.php" class="text-info text-decoration-none fw-bold">Register here</a></p>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
