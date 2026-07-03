<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// Validate admin auth
check_auth('admin');

// Get filter selection
$filter = $_GET['filter'] ?? 'all';

// Build SQL where clause based on timeframe filter
$where_clause = "p.payment_status = 'completed'";
$params = [];

if ($filter === 'daily') {
    $where_clause .= " AND DATE(p.created_at) = CURDATE()";
} elseif ($filter === 'weekly') {
    $where_clause .= " AND p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($filter === 'monthly') {
    $where_clause .= " AND p.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

// Prepare report queries
$sql = "
    SELECT p.id as payment_id, p.amount, p.created_at as paid_at,
           a.item_name, a.id as auction_id,
           u.username as winner_name, u.email as winner_email
    FROM payments p
    JOIN auctions a ON p.auction_id = a.id
    JOIN users u ON p.user_id = u.id
    WHERE {$where_clause}
    ORDER BY p.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$report_rows = $stmt->fetchAll();

// Calculate total revenue from filtered rows
$filtered_revenue = 0.0;
foreach ($report_rows as $row) {
    $filtered_revenue += (float)$row['amount'];
}

// -------------------------------------------------------------
// CSV Export Handler
// -------------------------------------------------------------
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Clear buffer to prevent injection of template HTML in CSV output
    ob_end_clean();
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="revenue_report_' . $filter . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Write headers
    fputcsv($output, ['Payment ID', 'Auction ID', 'Item Name', 'Winner Name', 'Winner Email', 'Amount Paid ($)', 'Payment Date']);
    
    // Write data rows
    foreach ($report_rows as $row) {
        fputcsv($output, [
            $row['payment_id'],
            $row['auction_id'],
            $row['item_name'],
            $row['winner_name'],
            $row['winner_email'],
            number_format($row['amount'], 2),
            $row['paid_at']
        ]);
    }
    
    // Write Summary
    fputcsv($output, []);
    fputcsv($output, ['Total Filtered Revenue:', '', '', '', '', '$' . number_format($filtered_revenue, 2), '']);
    
    fclose($output);
    exit();
}

$page_title = "Financial Revenue Reports";
require_once __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 no-print">
    <div>
        <h2 class="fw-bold m-0"><i class="fa-solid fa-chart-pie me-2 text-info"></i>Financial & Revenue Reports</h2>
        <p class="text-muted small mb-0">Track winning payments, filter transaction periods, and export reports</p>
    </div>
    <div class="d-flex gap-2">
        <a href="dashboard.php" class="btn btn-gradient-outline btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i>Back to Control Panel
        </a>
    </div>
</div>

<!-- Timeframe filter controls -->
<div class="card glass-card p-3 mb-4 no-print border-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex gap-2 align-items-center">
            <span class="text-muted small fw-bold">Timeframe:</span>
            <a href="reports.php?filter=all" class="btn btn-sm <?php echo ($filter === 'all') ? 'btn-info' : 'btn-gradient-outline'; ?> px-3">All Time</a>
            <a href="reports.php?filter=daily" class="btn btn-sm <?php echo ($filter === 'daily') ? 'btn-info' : 'btn-gradient-outline'; ?> px-3">Daily</a>
            <a href="reports.php?filter=weekly" class="btn btn-sm <?php echo ($filter === 'weekly') ? 'btn-info' : 'btn-gradient-outline'; ?> px-3">Weekly</a>
            <a href="reports.php?filter=monthly" class="btn btn-sm <?php echo ($filter === 'monthly') ? 'btn-info' : 'btn-gradient-outline'; ?> px-3">Monthly</a>
        </div>
        <div class="d-flex gap-2">
            <a href="reports.php?filter=<?php echo $filter; ?>&export=csv" class="btn btn-success btn-sm">
                <i class="fa-solid fa-file-csv me-1"></i>Export CSV
            </a>
            <button onclick="window.print()" class="btn btn-gradient btn-sm">
                <i class="fa-solid fa-file-pdf me-1"></i>Print / Save PDF
            </button>
        </div>
    </div>
</div>

<!-- Report Summary Card -->
<div class="card glass-card p-4 mb-4 border-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap border-bottom border-secondary pb-3 mb-4">
        <div>
            <h4 class="fw-bold text-white mb-1">
                <span class="text-capitalize text-info"><?php echo $filter; ?></span> Revenue Invoice Statement
            </h4>
            <p class="text-muted small m-0">Statement Generated on: <?php echo date('M d, Y h:i A'); ?></p>
        </div>
        <div class="text-end">
            <span class="text-muted small d-block">Period Earnings</span>
            <h3 class="text-success fw-extrabold m-0">$<?php echo number_format($filtered_revenue, 2); ?></h3>
        </div>
    </div>

    <!-- Data Table -->
    <?php if (empty($report_rows)): ?>
        <p class="text-muted text-center py-5 m-0">No completed payments found for the selected timeframe.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle m-0">
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Auction ID</th>
                        <th>Item Details</th>
                        <th>Winner Account</th>
                        <th>Date Processed</th>
                        <th class="text-end">Amount Paid</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report_rows as $row): ?>
                        <tr>
                            <td><span class="font-monospace text-muted">#<?php echo $row['payment_id']; ?></span></td>
                            <td><span class="font-monospace text-muted">#<?php echo $row['auction_id']; ?></span></td>
                            <td><strong class="text-white"><?php echo sanitize($row['item_name']); ?></strong></td>
                            <td>
                                <div class="text-white small"><?php echo sanitize($row['winner_name']); ?></div>
                                <div class="text-muted small" style="font-size: 0.8rem;"><?php echo sanitize($row['winner_email']); ?></div>
                            </td>
                            <td class="text-muted small"><?php echo format_datetime($row['paid_at']); ?></td>
                            <td class="text-end text-success fw-bold">$<?php echo number_format($row['amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
