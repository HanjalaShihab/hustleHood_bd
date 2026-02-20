<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header("Location: index.php");
    exit();
}

// Handle export to CSV
if (isset($_GET['export_csv'])) {
    exportOrdersToCSV();
    exit();
}

// Handle search
$search_order_id = $_GET['search_order_id'] ?? '';

// Handle order actions
if ($_POST) {
    if (isset($_POST['update_status'])) {
        updateOrderStatus($_POST['order_id'], $_POST['status']);
        $_SESSION['admin_message'] = "Order status updated successfully!";
    } elseif (isset($_POST['delete_order'])) {
        deleteOrder($_POST['order_id']);
        $_SESSION['admin_message'] = "Order deleted successfully!";
    }
    header("Location: orders.php" . ($search_order_id ? "?search_order_id=$search_order_id" : ""));
    exit();
}

// Get orders based on search
if (!empty($search_order_id)) {
    // Clean the search term - remove # symbol and trim
    $clean_search_term = trim($search_order_id, "# \t\n\r\0\x0B");
    
    // Search for orders with flexible matching
    $order = searchOrderFlexible($clean_search_term);
    $orders = $order ? [$order] : [];
} else {
    // Get all orders for admin
    $orders = getAllOrders();
}

$admin_message = $_SESSION['admin_message'] ?? '';
unset($_SESSION['admin_message']);

// Status colors for badges
$status_colors = [
    'pending' => 'bg-warning',
    'processing' => 'bg-info',
    'shipped' => 'bg-primary',
    'delivered' => 'bg-success',
    'cancelled' => 'bg-danger'
];

/**
 * Export orders to CSV file
 */
function exportOrdersToCSV() {
    // Get all orders with their items
    $orders = getAllOrders();
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="orders_export_' . date('Y-m-d_H-i-s') . '.csv"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8 to help with Excel compatibility
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    // CSV headers - ADD SIZE
$headers = [
    'Order Number', 
    'Order Date', 
    'Customer Name', 
    'Customer Email', 
    'Phone Number',
    'Country',
    'Shipping Address',
    'Customer Notes',
    'Order Status',
    'Total Amount (Tk)',
    'Product Names',
    'Product Sizes', // NEW COLUMN
    'Product Quantities',
    'Product Prices',
    'Order Items Total'
];

fputcsv($output, $headers);

// Add order data - UPDATE THIS PART
foreach ($orders as $order) {
    // ... existing code ...
    
    $productNames = [];
    $productSizes = []; // NEW ARRAY FOR SIZES
    $productQuantities = [];
    $productPrices = [];
    $itemsTotal = 0;
    
    foreach ($orderItems as $item) {
        $productNames[] = $item['name'];
        $productSizes[] = $item['size'] ?? 'Not specified'; // ADD SIZE
        $productQuantities[] = $item['quantity'];
        $productPrices[] = number_format($item['price'], 2) . 'Tk';
        $itemsTotal += $item['price'] * $item['quantity'];
    }
    
    $orderData = [
        $order['order_number'],
        date('Y-m-d H:i:s', strtotime($order['created_at'])),
        $customerName,
        getCustomerEmail($order),
        $order['phone_number'] ?? 'N/A',
        $order['country'] ?? 'N/A',
        $order['shipping_address'] ?? 'N/A',
        $order['customer_notes'] ?? 'N/A',
        ucfirst($order['status']),
        number_format($order['total_amount'], 2),
        implode('; ', $productNames),
        implode('; ', $productSizes), // ADD SIZE DATA
        implode('; ', $productQuantities),
        implode('; ', $productPrices),
        number_format($itemsTotal, 2)
    ];
    
    fputcsv($output, $orderData);
}
    
    fclose($output);
    exit();
}

/**
 * Flexible order search function
 * Searches across multiple order ID fields
 */
function searchOrderFlexible($search_term) {
    global $pdo;
    
    if (empty($search_term)) {
        return null;
    }
    
    try {
        // Search in multiple fields: order_number, id, and any other relevant fields
        $sql = "SELECT * FROM orders 
                WHERE order_number LIKE ? 
                   OR id LIKE ? 
                   OR id = ?
                ORDER BY created_at DESC 
                LIMIT 1";
        
        $stmt = $pdo->prepare($sql);
        
        // Search with wildcards for partial matching
        $like_term = "%$search_term%";
        $stmt->execute([$like_term, $like_term, $search_term]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Order search error: " . $e->getMessage());
        return null;
    }
}

/**
 * Get customer name for display - uses submitted data if available, falls back to user data
 */
function getCustomerDisplayName($order) {
    // Use submitted customer name if available
    if (!empty($order['customer_first_name']) && !empty($order['customer_last_name'])) {
        return $order['customer_first_name'] . ' ' . $order['customer_last_name'];
    }
    
    // Fall back to user account name
    if (!empty($order['first_name']) && !empty($order['last_name'])) {
        return $order['first_name'] . ' ' . $order['last_name'];
    }
    
    return 'Unknown Customer';
}

/**
 * Get customer email for display - uses submitted data if available, falls back to user data
 */
function getCustomerEmail($order) {
    // Use submitted customer email if available
    if (!empty($order['customer_email'])) {
        return $order['customer_email'];
    }
    
    // Fall back to user account email
    if (!empty($order['email'])) {
        return $order['email'];
    }
    
    return 'No email provided';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .status-badge { font-size: 0.8rem; }
        .order-card { border-left: 4px solid #007bff; }
        .order-card.pending { border-left-color: #ffc107; }
        .order-card.processing { border-left-color: #17a2b8; }
        .order-card.shipped { border-left-color: #007bff; }
        .order-card.delivered { border-left-color: #28a745; }
        .order-card.cancelled { border-left-color: #dc3545; }
        
        .search-box {
            max-width: 400px;
        }
        
        .navbar-brand {
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            font-size: 1.8rem;
            color: white !important;
        }
        
        .navbar-brand span {
            color: red;
        }
        
        .search-help {
            font-size: 0.875rem;
        }
        
        .customer-info-badge {
            font-size: 0.7rem;
        }
        
        .export-btn {
            background-color: #28a745;
            border-color: #28a745;
        }
        
        .export-btn:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">Hustle<span>Hood</span></a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="admin.php">← Back to Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-shopping-bag me-2"></i>Order Management</h1>
                    <div>
                        <span class="badge bg-primary fs-6 me-2"><?php echo count($orders); ?> Orders</span>
                        <a href="orders.php?export_csv=1" class="btn export-btn">
                            <i class="fas fa-file-csv me-2"></i>Export to CSV
                        </a>
                    </div>
                </div>

                <!-- Search Box -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-search me-2"></i>Search Orders</h5>
                        <form method="GET" class="d-flex">
                            <div class="input-group search-box">
                                <input type="text" class="form-control" name="search_order_id" 
                                       value="<?php echo htmlspecialchars($search_order_id); ?>" 
                                       placeholder="Enter Order ID (with or without # symbol)...">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i> Search
                                </button>
                                <?php if (!empty($search_order_id)): ?>
                                <a href="orders.php" class="btn btn-outline-secondary">Clear</a>
                                <?php endif; ?>
                            </div>
                        </form>
                        
                        <!-- Search Help Text -->
                        <div class="search-help mt-2">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                You can search by Order Number (e.g., HH202511143874) or Order ID
                            </small>
                        </div>
                        
                        <?php if (!empty($search_order_id)): ?>
                        <div class="mt-2">
                            <small class="text-muted">
                                <?php if (count($orders) > 0): ?>
                                    Showing results for: <strong><?php echo htmlspecialchars($search_order_id); ?></strong>
                                    <?php if (isset($orders[0]['order_number'])): ?>
                                        <br>Order Number: <strong>#<?php echo htmlspecialchars($orders[0]['order_number']); ?></strong>
                                    <?php endif; ?>
                                <?php else: ?>
                                    No orders found for: <strong><?php echo htmlspecialchars($search_order_id); ?></strong>
                                    <br><small>Try searching with just the order number without special characters.</small>
                                <?php endif; ?>
                            </small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($admin_message): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4">
                    <i class="fas fa-check-circle me-2"></i><?php echo $admin_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (count($orders) > 0): ?>
                    <?php foreach ($orders as $order): ?>
                    <div class="card order-card mb-4 <?php echo $order['status']; ?>">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0">Order #<?php echo $order['order_number']; ?></h5>
                                <small class="text-muted">Placed on <?php echo formatDateForDisplay($order['created_at']); ?></small>
                                <?php if (!empty($order['customer_first_name']) || !empty($order['customer_email'])): ?>
                                <div class="mt-1">
                                    <span class="badge customer-info-badge bg-info" title="Used custom checkout information">
                                        <i class="fas fa-edit me-1"></i>Custom Info
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="badge status-badge <?php echo $status_colors[$order['status']]; ?> me-2">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#orderDetails<?php echo $order['id']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this order?');">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" name="delete_order" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="collapse" id="orderDetails<?php echo $order['id']; ?>">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Customer Information</h6>
                                        <p class="mb-1"><strong>Name:</strong> <?php echo getCustomerDisplayName($order); ?></p>
                                        <?php if (!empty($order['username'])): ?>
                                        <p class="mb-1"><strong>Username:</strong> <?php echo htmlspecialchars($order['username']); ?></p>
                                        <?php endif; ?>
                                        <p class="mb-1"><strong>Email:</strong> <?php echo getCustomerEmail($order); ?></p>
                                        <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone_number'] ?? 'N/A'); ?></p>
                                        <p class="mb-1"><strong>Country:</strong> <?php echo htmlspecialchars($order['country'] ?? 'N/A'); ?></p>
                                        <?php if ($order['shipping_address']): ?>
                                        <p class="mb-1"><strong>Shipping Address:</strong> <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                                        <?php endif; ?>
                                        <?php if ($order['customer_notes']): ?>
                                        <p class="mb-1"><strong>Customer Notes:</strong> <?php echo htmlspecialchars($order['customer_notes']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Order Details</h6>
                                        <p class="mb-1"><strong>Order ID:</strong> #<?php echo $order['id']; ?></p>
                                        <p class="mb-1"><strong>Order Number:</strong> #<?php echo $order['order_number']; ?></p>
                                        <p class="mb-1"><strong>Total Amount:</strong> <?php echo number_format($order['total_amount'], 2); ?>Tk</p>
                                        <p class="mb-1"><strong>Status:</strong> 
                                            <span class="badge <?php echo $status_colors[$order['status']]; ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </p>
                                        
                                        <form method="POST" class="mt-3">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <div class="input-group input-group-sm">
                                                <select name="status" class="form-select" required>
                                                    <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                                    <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                                    <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                                    <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <button type="submit" name="update_status" class="btn btn-primary">Update</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <h6>Order Items</h6>
<?php 
$order_items = getOrderItems($order['id']);
if (count($order_items) > 0): 
?>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Size</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($item['name']); ?>
                        <?php if ($item['image_url']): ?>
                        <br><small><img src="<?php echo htmlspecialchars($item['image_url']); ?>" width="30" height="30" style="object-fit: cover;"></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($item['size'] ?? 'Not specified'); ?></span>
                    </td>
                    <td><?php echo number_format($item['price'], 2); ?>Tk</td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo number_format($item['price'] * $item['quantity'], 2); ?>Tk</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="text-muted">No items found for this order.</p>
<?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-bag fa-4x text-muted mb-3"></i>
                        <h3><?php echo empty($search_order_id) ? 'No Orders Yet' : 'No Orders Found'; ?></h3>
                        <p class="text-muted">
                            <?php echo empty($search_order_id) 
                                ? 'Orders will appear here when customers make purchases.' 
                                : 'No orders found with the specified ID. Try searching with different formats.'; ?>
                        </p>
                        <?php if (!empty($search_order_id)): ?>
                        <div class="mt-3">
                            <a href="orders.php" class="btn btn-primary">View All Orders</a>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>