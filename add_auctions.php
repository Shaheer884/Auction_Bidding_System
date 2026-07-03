<?php
$page_title = "Add New Auction";
require_once __DIR__ . '/header.php';

// Check seller authorization
check_auth('seller');

// Fetch categories for the select dropdown
$cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $cat_stmt->fetchAll();

// Handle Form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = trim($_POST['item_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $starting_price = isset($_POST['starting_price']) ? (float)$_POST['starting_price'] : 0.0;
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Security token validation failed. Please try again.');
    } else {
        $errors = [];

        // Validation Checks
        if (empty($item_name)) {
            $errors[] = "Item name is required.";
        }
        if (empty($description)) {
            $errors[] = "Description is required.";
        }
        if ($starting_price <= 0) {
            $errors[] = "Starting price must be greater than zero.";
        }
        if ($category_id <= 0) {
            $errors[] = "Please select a valid category.";
        }
        if (empty($start_date) || empty($end_date)) {
            $errors[] = "Both start and end dates are required.";
        }
        
        $now = time();
        $start_timestamp = strtotime($start_date);
        $end_timestamp = strtotime($end_date);

        if ($start_timestamp === false || $end_timestamp === false) {
            $errors[] = "Invalid date formatting provided.";
        } else {
            if ($end_timestamp <= $start_timestamp) {
                $errors[] = "End date must be after the start date.";
            }
            if ($end_timestamp <= $now) {
                $errors[] = "End date must be in the future.";
            }
        }

        // Image Upload Validation
        $image_name = NULL;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['image']['tmp_name'];
            $file_name = $_FILES['image']['name'];
            $file_size = $_FILES['image']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($file_ext, $allowed_exts)) {
                $errors[] = "Only JPG, JPEG, PNG, GIF, and WEBP image uploads are allowed.";
            }
            
            // Limit image size to 5MB
            if ($file_size > 5 * 1024 * 1024) {
                $errors[] = "Image size exceeds the 5MB maximum limit.";
            }
            
            if (empty($errors)) {
                // Ensure unique name
                $image_name = time() . '_' . bin2hex(random_bytes(8)) . '.' . $file_ext;
                $dest_path = UPLOAD_DIR . $image_name;
                
                if (!move_uploaded_file($file_tmp, $dest_path)) {
                    $errors[] = "Failed to upload image. Please try again.";
                    $image_name = NULL;
                }
            }
        }

        // Save to Database
        if (empty($errors)) {
            try {
                $status = ($start_timestamp <= $now) ? 'active' : 'active'; // Future starts still set as active for simple XAMPP polling
                
                $insert_stmt = $pdo->prepare("
                    INSERT INTO auctions (user_id, category_id, item_name, description, starting_price, current_price, image, status, start_date, end_date)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $insert_stmt->execute([
                    $_SESSION['user_id'],
                    $category_id,
                    $item_name,
                    $description,
                    $starting_price,
                    $starting_price, // initial current price matches starting price
                    $image_name,
                    $status,
                    $start_date,
                    $end_date
                ]);

                set_flash('success', 'Auction listing created successfully!');
                redirect('my_auctions.php');
            } catch (PDOException $e) {
                $errors[] = "Failed to save auction listing. Please try again.";
            }
        }

        // If errors, display them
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
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-secondary pb-3">
                <div>
                    <h2 class="fw-bold m-0"><i class="fa-solid fa-plus-minus me-2 text-info"></i>Add Auction Item</h2>
                    <p class="text-muted small mb-0">Fill in details to list an item for live bidding</p>
                </div>
                <a href="my_auctions.php" class="btn btn-gradient-outline btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Back to My Listings</a>
            </div>

            <form action="add_auctions.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                <div class="row">
                    <!-- Left: Form inputs -->
                    <div class="col-md-7">
                        <!-- Item Name -->
                        <div class="mb-3">
                            <label for="item_name" class="form-label">Item / Product Name</label>
                            <input type="text" class="form-control" id="item_name" name="item_name" placeholder="Vintage Leather Jacket" required value="<?php echo isset($item_name) ? sanitize($item_name) : ''; ?>">
                        </div>

                        <!-- Category Selection -->
                        <div class="mb-3">
                            <label for="category_id" class="form-label">Category</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="" disabled selected>Select category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo (isset($category_id) && $category_id == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo sanitize($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Starting Price -->
                        <div class="mb-3">
                            <label for="starting_price" class="form-label">Starting Price ($)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-secondary text-success"><i class="fa-solid fa-dollar-sign"></i></span>
                                <input type="number" class="form-control border-secondary" id="starting_price" name="starting_price" placeholder="50.00" step="0.01" min="0.01" required value="<?php echo isset($starting_price) ? sanitize($starting_price) : ''; ?>">
                            </div>
                        </div>

                        <!-- Start and End Dates -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="start_date" class="form-label">Start Date & Time</label>
                                <input type="datetime-local" class="form-control" id="start_date" name="start_date" required value="<?php echo isset($start_date) ? sanitize($start_date) : date('Y-m-d\TH:i'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="end_date" class="form-label">End Date & Time</label>
                                <input type="datetime-local" class="form-control" id="end_date" name="end_date" required value="<?php echo isset($end_date) ? sanitize($end_date) : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Right: Image upload & preview -->
                    <div class="col-md-5 d-flex flex-column align-items-center justify-content-center border-start border-secondary py-3">
                        <label class="form-label mb-2">Item Image</label>
                        
                        <div class="preview-container mb-3" style="width: 200px; height: 200px; border-radius: 12px;">
                            <span class="preview-placeholder text-muted small"><i class="fa-solid fa-cloud-arrow-up fa-3x mb-2 d-block text-center"></i>Click Browse Below</span>
                            <img src="" class="image-preview-target" style="display: none; border-radius: 10px;">
                        </div>

                        <div class="mb-3 w-100">
                            <input type="file" class="form-control image-preview-input" id="image" name="image" accept="image/*" required>
                            <div class="form-text text-muted small text-center mt-1">Accepts JPG, PNG, GIF, WEBP (Max 5MB)</div>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div class="mb-4">
                    <label for="description" class="form-label">Item Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4" placeholder="Provide a detailed description of the item condition, history, shipping details..." required><?php echo isset($description) ? sanitize($description) : ''; ?></textarea>
                </div>

                <!-- Action Button -->
                <div class="d-grid pt-2">
                    <button type="submit" class="btn btn-gradient py-2">
                        <i class="fa-solid fa-circle-check me-2"></i>Create Listing
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
