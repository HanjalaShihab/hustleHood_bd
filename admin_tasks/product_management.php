<?php
session_start();
require_once '../config.php';

// Check if user is admin
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

// Handle product actions
if ($_POST) {
    if (isset($_POST['delete_product'])) {
        $product_id = $_POST['product_id'];
        if (deleteProduct($product_id)) {
            $_SESSION['admin_message'] = "Product deleted successfully!";
        } else {
            $_SESSION['admin_message'] = "Error deleting product!";
        }
    } elseif (isset($_POST['update_stock'])) {
        $product_id = $_POST['product_id'];
        $new_stock = $_POST['stock_quantity'];
        
        // Get current product data
        $product = getProductById($product_id);
        if ($product) {
            // Get current sizes to preserve them
            $current_sizes = getProductSizes($product_id);
            
            if (updateProduct(
                $product_id,
                $product['name'],
                $product['description'],
                $product['price'],
                $product['image_url'],
                $product['category'],
                $new_stock,
                $current_sizes
            )) {
                $_SESSION['admin_message'] = "Stock quantity updated successfully!";
            } else {
                $_SESSION['admin_message'] = "Error updating stock quantity!";
            }
        }
    }
    header("Location: product_management.php");
    exit();
}

$products = getAllProductsForAdmin();
$categories = getProductCategories();
$admin_message = $_SESSION['admin_message'] ?? '';
unset($_SESSION['admin_message']);

// Statistics
$total_products = count($products);
$low_stock_products = array_filter($products, function($product) {
    return $product['stock_quantity'] > 0 && $product['stock_quantity'] <= 10;
});
$out_of_stock_products = array_filter($products, function($product) {
    return $product['stock_quantity'] <= 0;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    :root {
        --primary: #2c3e50;
        --secondary: #e74c3c;
        --accent: #f39c12;
        --success: #27ae60;
    }
    
    .stat-card {
        border: none;
        border-radius: 10px;
        transition: transform 0.3s ease;
        margin-bottom: 20px;
        color: white;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
    }
    
    .stat-card.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .stat-card.low-stock { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
    .stat-card.out-of-stock { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
    
    .product-image-admin {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 5px;
    }
    
    .stock-input {
        width: 80px;
        display: inline-block;
    }
    
    .btn-custom {
        background-color: var(--primary);
        color: white;
        border: none;
        padding: 8px 15px;
        border-radius: 5px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .card {
        overflow-x: auto;
    }
    
    .btn-custom:hover {
        background-color: var(--accent);
        color: white;
    }
    
    .btn-danger-custom {
        background-color: var(--secondary);
        color: white;
        border: none;
    }
    
    .btn-danger-custom:hover {
        background-color: #c0392b;
        color: white;
    }
    
    .table-responsive {
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        min-width: 900px; /* Increased for better mobile scrolling */
    }
    
    .low-stock-warning {
        background-color: #fff3cd !important;
        border-left: 4px solid #ffc107;
    }
    
    .out-of-stock-warning {
        background-color: #f8d7da !important;
        border-left: 4px solid #dc3545;
    }
    
    .category-badge {
        background-color: var(--primary);
        color: white;
    }
    
    .action-buttons {
        white-space: nowrap;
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
    
    .size-badge {
        background-color: var(--success);
        color: white;
        font-size: 0.7rem;
        margin: 1px;
    }

    /* Mobile-specific styles */
    @media (max-width: 768px) {
        .container {
            padding-left: 10px;
            padding-right: 10px;
        }
        
        .table-responsive {
            min-width: 1000px; /* Increased for better mobile scrolling */
            margin-left: -10px;
            margin-right: -10px;
            border-radius: 0;
        }
        
        .card-body {
            padding-left: 10px;
            padding-right: 10px;
        }
        
        .stat-card .card-body {
            padding: 1rem;
        }
        
        .stat-card h2 {
            font-size: 1.5rem;
        }
        
        .stat-card h4 {
            font-size: 0.9rem;
        }
        
        .product-image-admin {
            width: 50px;
            height: 50px;
        }
        
        .stock-input {
            width: 70px;
        }
        
        .btn-group-sm > .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        h1 {
            font-size: 1.5rem;
        }
        
        .card-header h4 {
            font-size: 1.2rem;
        }
    }

    @media (max-width: 576px) {
        .table-responsive {
            min-width: 1100px; /* Even wider for very small screens */
        }
        
        .stat-card .row {
            flex-direction: column;
            text-align: center;
        }
        
        .stat-card .col-auto {
            margin-top: 10px;
        }
        
        .action-buttons .btn-group {
            display: flex;
            flex-direction: column;
        }
        
        .action-buttons .btn {
            margin-bottom: 5px;
        }
        
        .navbar-brand {
            font-size: 1.5rem;
        }
    }

    /* Ensure proper scrolling on all devices */
    .table-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch; /* Smooth scrolling on iOS */
    }
   </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
                <a class="navbar-brand" href="../index.php">Hustle<span>Hood</span></a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../admin.php">← Back to Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h1><i class="fas fa-boxes me-2"></i>Product Management</h1>
            
                </div>
                <p class="text-muted">Manage your product inventory and listings</p>
            </div>
        </div>

        <?php if ($admin_message): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="fas fa-check-circle me-2"></i><?php echo $admin_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-5">
            <div class="col-xl-4 col-md-6">
                <div class="card stat-card total">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h4 class="card-title">Total Products</h4>
                                <h2 class="mb-0"><?php echo $total_products; ?></h2>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-box fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="card stat-card low-stock">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h4 class="card-title">Low Stock</h4>
                                <h2 class="mb-0"><?php echo count($low_stock_products); ?></h2>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-exclamation-triangle fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="card stat-card out-of-stock">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h4 class="card-title">Out of Stock</h4>
                                <h2 class="mb-0"><?php echo count($out_of_stock_products); ?></h2>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-times-circle fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="card">
            <div class="card-header bg-white">
                <h4 class="mb-0"><i class="fas fa-list me-2"></i>All Products</h4>
            </div>
            <div class="card-body">
                <?php if (count($products) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Image</th>
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Sizes</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): 
                                    $row_class = '';
                                    if ($product['stock_quantity'] <= 0) {
                                        $row_class = 'out-of-stock-warning';
                                    } elseif ($product['stock_quantity'] <= 10) {
                                        $row_class = 'low-stock-warning';
                                    }
                                    
                                    // Get product sizes
                                    $product_sizes = getProductSizes($product['id']);
                                ?>
                                <tr class="<?php echo $row_class; ?>">
                                    <td>
    <img src="../<?php echo htmlspecialchars($product['image_url']); ?>" 
         class="product-image-admin" 
         alt="<?php echo htmlspecialchars($product['name']); ?>"
         onerror="this.src='https://via.placeholder.com/60x60?text=No+Image'">
</td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                        <?php if ($product['description']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 50)); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge category-badge"><?php echo htmlspecialchars($product['category']); ?></span>
                                    </td>
                                    <td>
                                        <strong><?php echo number_format($product['price'], 2); ?>Tk</strong>
                                    </td>
                                    <td>
                                        <?php if (!empty($product_sizes)): ?>
                                            <?php foreach ($product_sizes as $size): ?>
                                                <span class="badge size-badge"><?php echo $size; ?></span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted small">No sizes</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <input type="number" name="stock_quantity" 
                                                   class="form-control form-control-sm stock-input" 
                                                   value="<?php echo $product['stock_quantity']; ?>" 
                                                   min="0" required>
                                            <button type="submit" name="update_stock" class="btn btn-sm btn-success ms-1" title="Update Stock">
                                                <i class="fas fa-save"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <?php if ($product['stock_quantity'] > 10): ?>
                                            <span class="badge bg-success">In Stock</span>
                                        <?php elseif ($product['stock_quantity'] > 0): ?>
                                            <span class="badge bg-warning">Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Out of Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small><?php echo date('M j, Y', strtotime($product['created_at'])); ?></small>
                                    </td>
                                    <td class="action-buttons">
                                        <div class="btn-group btn-group-sm">
                                            <a href="edit_product.php?id=<?php echo $product['id']; ?>" 
                                               class="btn btn-outline-primary" title="Edit Product">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" class="d-inline" 
                                                  onsubmit="return confirm('Are you sure you want to delete this product? This action cannot be undone.');">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                <button type="submit" name="delete_product" class="btn btn-outline-danger" title="Delete Product">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-boxes fa-4x text-muted mb-3"></i>
                        <h3>No Products Found</h3>
                        <p class="text-muted">Get started by adding your first product.</p>
                        <a href="add_product.php" class="btn btn-custom">
                            <i class="fas fa-plus-circle me-1"></i>Add Your First Product
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-plus-circle fa-2x text-success mb-3"></i>
                        <h5>Add Product</h5>
                        <p class="text-muted">Create a new product listing</p>
                        <a href="add_product.php" class="btn btn-success">Add Product</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-file-export fa-2x text-primary mb-3"></i>
                        <h5>Export Products</h5>
                        <p class="text-muted">Export product data to CSV</p>
                        <button class="btn btn-primary" onclick="exportProducts()">Export CSV</button>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-sync-alt fa-2x text-warning mb-3"></i>
                        <h5>Bulk Actions</h5>
                        <p class="text-muted">Manage multiple products at once</p>
                        <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#bulkActionsModal">Bulk Actions</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bulk Actions Modal -->
    <div class="modal fade" id="bulkActionsModal" tabindex="-1" aria-labelledby="bulkActionsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bulkActionsModalLabel">Bulk Actions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Bulk action features will be implemented here.</p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Future features: Bulk stock update, category change, price adjustment, etc.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportProducts() {
            alert('Export feature will be implemented in the future!');
            // Future implementation: Generate and download CSV file
        }

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Quick stock update with Enter key
        document.querySelectorAll('.stock-input').forEach(input => {
            input.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    this.closest('form').querySelector('button[type="submit"]').click();
                }
            });
        });
    </script>
</body>
</html>