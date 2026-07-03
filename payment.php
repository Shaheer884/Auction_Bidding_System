<?php
$page_title = "Checkout & Payment";
require_once __DIR__ . '/header.php';

// Validate bidder auth
check_auth('bidder');

$user_id = $_SESSION['user_id'];
$auction_id = isset($_GET['auction_id']) ? (int)$_GET['auction_id'] : (isset($_POST['auction_id']) ? (int)$_POST['auction_id'] : 0);

if ($auction_id <= 0) {
    set_flash('danger', 'Invalid transaction request.');
    redirect('my_bids.php');
}

// Fetch auction details to confirm user is the winner
$stmt = $pdo->prepare("
    SELECT a.*, u.username as seller_name, u.email as seller_email 
    FROM auctions a 
    JOIN users u ON a.user_id = u.id 
    WHERE a.id = ? AND a.status = 'expired' AND a.winner_id = ?
");
$stmt->execute([$auction_id, $user_id]);
$auction = $stmt->fetch();

if (!$auction) {
    set_flash('danger', 'You do not have access to pay for this item, or the auction is not yet complete.');
    redirect('my_bids.php');
}

// Check if payment already exists
$pay_stmt = $pdo->prepare("SELECT id FROM payments WHERE auction_id = ? AND user_id = ? AND payment_status = 'completed'");
$pay_stmt->execute([$auction_id, $user_id]);
$payment_exists = $pay_stmt->fetch();

if ($payment_exists) {
    set_flash('info', 'This item has already been paid for.');
    redirect('my_bids.php');
}

$payment_success = false;
$transaction_id = '';

// Handle Checkout Form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_now'])) {
    $card_holder = trim($_POST['card_holder'] ?? '');
    $card_number = str_replace(' ', '', $_POST['card_number'] ?? '');
    $expiry = trim($_POST['expiry'] ?? '');
    $cvv = trim($_POST['cvv'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Security token validation failed. Please try again.');
    } else {
        $errors = [];

        // Dummy CC validations
        if (empty($card_holder)) {
            $errors[] = "Cardholder name is required.";
        }
        if (strlen($card_number) < 13 || strlen($card_number) > 19 || !is_numeric($card_number)) {
            $errors[] = "Please enter a valid credit card number.";
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/[0-9]{2}$/', $expiry)) {
            $errors[] = "Expiry date must be in MM/YY format.";
        }
        if (strlen($cvv) < 3 || strlen($cvv) > 4 || !is_numeric($cvv)) {
            $errors[] = "Please enter a valid 3 or 4-digit CVV.";
        }

        if (empty($errors)) {
            try {
                // Record completed payment
                $insert_pay = $pdo->prepare("
                    INSERT INTO payments (auction_id, user_id, amount, payment_status)
                    VALUES (?, ?, ?, 'completed')
                ");
                $insert_pay->execute([
                    $auction_id,
                    $user_id,
                    $auction['current_price']
                ]);

                $payment_success = true;
                $transaction_id = 'TXN-' . strtoupper(bin2hex(random_bytes(6)));
                set_flash('success', 'Payment successful! Order processed.');
            } catch (PDOException $e) {
                $errors[] = "Payment transaction failed. Please try again.";
            }
        }

        if (!empty($errors)) {
            foreach ($errors as $error) {
                set_flash('danger', $error);
            }
        }
    }
}
?>

<?php if ($payment_success): ?>
    <!-- SUCCESS PAGE -->
    <div class="row justify-content-center py-5">
        <div class="col-md-7 col-lg-6">
            <div class="card glass-card text-center p-5 border-success">
                <div class="mb-4">
                    <i class="fa-solid fa-circle-check fa-5x text-success animate__animated animate__bounceIn"></i>
                </div>
                
                <h1 class="fw-bold text-white mb-2">Payment Successful!</h1>
                <p class="text-secondary mb-4">Your payment has been securely processed and received.</p>
                
                <div class="bg-black bg-opacity-20 p-4 rounded text-start mb-4 border border-secondary">
                    <h5 class="fw-bold text-info border-bottom border-secondary pb-2 mb-3">Order Receipt</h5>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Item Name:</span>
                        <span class="text-white fw-semibold"><?php echo sanitize($auction['item_name']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Seller:</span>
                        <span class="text-white"><?php echo sanitize($auction['seller_name']); ?> (<?php echo sanitize($auction['seller_email']); ?>)</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Transaction ID:</span>
                        <span class="text-warning font-monospace"><?php echo $transaction_id; ?></span>
                    </div>
                    <hr class="border-secondary my-2">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted fw-bold">Amount Paid:</span>
                        <span class="text-success fw-bold fs-5">$<?php echo number_format($auction['current_price'], 2); ?></span>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-center no-print">
                    <button onclick="window.print()" class="btn btn-gradient-outline px-4"><i class="fa-solid fa-print me-2"></i>Print Invoice</button>
                    <a href="my_bids.php" class="btn btn-gradient px-4"><i class="fa-solid fa-arrow-left me-2"></i>Back to My Bids</a>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- CHECKOUT FORM -->
    <div class="row g-4 justify-content-center">
        <!-- Form Details -->
        <div class="col-md-7 col-lg-5">
            <div class="card glass-card p-4">
                <div class="mb-4">
                    <h3 class="fw-bold m-0"><i class="fa-regular fa-credit-card me-2 text-info"></i>Secure Payment</h3>
                    <p class="text-muted small">Enter credit card details below</p>
                </div>

                <form action="payment.php?auction_id=<?php echo $auction_id; ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                    <input type="hidden" name="auction_id" value="<?php echo $auction_id; ?>">
                    <input type="hidden" name="pay_now" value="1">

                    <!-- Cardholder -->
                    <div class="mb-3">
                        <label for="card_holder" class="form-label">Cardholder Name</label>
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-secondary text-muted"><i class="fa-solid fa-user"></i></span>
                            <input type="text" class="form-control border-secondary" id="card_holder" name="card_holder" placeholder="John Doe" required>
                        </div>
                    </div>

                    <!-- Card Number -->
                    <div class="mb-3">
                        <label for="card_number" class="form-label">Card Number</label>
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-secondary text-muted"><i class="fa-regular fa-credit-card"></i></span>
                            <input type="text" class="form-control border-secondary" id="card_number" name="card_number" placeholder="1111 2222 3333 4444" pattern="[0-9\s]{13,19}" required>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <!-- Expiry -->
                        <div class="col-6">
                            <label for="expiry" class="form-label">Expiry Date</label>
                            <input type="text" class="form-control border-secondary" id="expiry" name="expiry" placeholder="MM/YY" maxlength="5" pattern="^(0[1-9]|1[0-2])\/[0-9]{2}$" required>
                        </div>
                        <!-- CVV -->
                        <div class="col-6">
                            <label for="cvv" class="form-label">CVV</label>
                            <input type="password" class="form-control border-secondary" id="cvv" name="cvv" placeholder="123" maxlength="4" pattern="[0-9]{3,4}" required>
                        </div>
                    </div>

                    <div class="d-grid pt-2">
                        <button type="submit" class="btn btn-gradient py-2.5">
                            <i class="fa-solid fa-shield-halved me-2"></i>Pay $<?php echo number_format($auction['current_price'], 2); ?> Securely
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Order Summary Card -->
        <div class="col-md-5 col-lg-4">
            <div class="card glass-card p-4">
                <h4 class="fw-bold mb-3 border-bottom border-secondary pb-2">Order Summary</h4>
                
                <div class="mb-3 text-center">
                    <?php if (!empty($auction['image']) && file_exists(UPLOAD_DIR . $auction['image'])): ?>
                        <img src="<?php echo UPLOAD_URL . sanitize($auction['image']); ?>" alt="Order Item" class="rounded border border-secondary mb-3 img-fluid" style="max-height: 150px; object-fit: contain; background: rgba(0,0,0,0.1);">
                    <?php endif; ?>
                </div>

                <div class="mb-2">
                    <span class="text-muted small d-block">Item Description</span>
                    <strong class="text-white"><?php echo sanitize($auction['item_name']); ?></strong>
                </div>
                <div class="mb-3">
                    <span class="text-muted small d-block">Seller</span>
                    <span class="text-secondary small"><?php echo sanitize($auction['seller_name']); ?> (<?php echo sanitize($auction['seller_email']); ?>)</span>
                </div>

                <hr class="border-secondary mb-3">

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Bid Amount:</span>
                    <span class="text-white fw-bold">$<?php echo number_format($auction['current_price'], 2); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Platform Fee:</span>
                    <span class="text-success small">FREE</span>
                </div>
                <hr class="border-secondary mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted fw-bold">Total Amount Due:</span>
                    <span class="text-success fw-extrabold fs-4">$<?php echo number_format($auction['current_price'], 2); ?></span>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
