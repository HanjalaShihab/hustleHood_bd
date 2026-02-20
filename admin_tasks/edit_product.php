<?php
session_start();
require_once '../config.php';

// Check if user is admin
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

// Get product ID from URL
$product_id = $_GET['id'] ?? null;

if (!$product_id) {
    header("Location: product_management.php");
    exit();
}

// Get product data
$product = getProductById($product_id);

if (!$product) {
    header("Location: product_management.php");
    exit();
}

// Fix categories - if empty, use default categories
$categories = getProductCategories();
if (empty($categories)) {
    $categories = ['T-Shirt', 'Hoodie', 'Jacket', 'Pants', 'Accessories', 'Sweatshirt', 'Shorts'];
}

$message = '';

// Handle form submission
if ($_POST) {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? '';
    $image_url = $_POST['image_url'] ?? '';
    $category = $_POST['category'] ?? '';
    $stock_quantity = $_POST['stock_quantity'] ?? '';
    $sizes = $_POST['sizes'] ?? [];

    // Validation
    if (empty($name) || empty($price) || empty($category)) {
        $message = '<div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>Please fill in all required fields.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif (!is_numeric($price) || $price <= 0) {
        $message = '<div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>Please enter a valid price.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif (!is_numeric($stock_quantity) || $stock_quantity < 0) {
        $message = '<div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>Please enter a valid stock quantity.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif (empty($sizes)) {
        $message = '<div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>Please select at least one size.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } else {
        // Handle new category if "other" is selected
        if ($category === 'other' && !empty($_POST['new_category'])) {
            $category = trim($_POST['new_category']);
        }

        // Debug information
        error_log("Updating product ID: $product_id");
        error_log("Category: $category");
        error_log("Sizes: " . implode(',', $sizes));
        
        // Update the product
        $result = updateProduct($product_id, $name, $description, $price, $image_url, $category, $stock_quantity, $sizes);
        
        if ($result) {
            $message = '<div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>Product updated successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
            // Refresh product data
            $product = getProductById($product_id);
        } else {
            $message = '<div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>Failed to update product. Please try again.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
            error_log("Failed to update product ID: $product_id");
        }
    }
}

// Get current product sizes
$current_sizes = getProductSizes($product_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #e74c3c;
            --accent: #f39c12;
            --light-bg: #f8f9fa;
            --card-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-secondary: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .main-container {
            background: white;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            margin: 2rem auto;
            overflow: hidden;
        }
        
        .navbar-brand {
            font-weight: 900;
            font-size: 1.8rem;
        }
        
        .navbar-brand span {
            color: var(--secondary);
        }
        
        .form-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .preview-image {
            width: 100%;
            max-width: 300px;
            height: 200px;
            object-fit: cover;
            border-radius: 12px;
            border: 3px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .preview-image:hover {
            transform: scale(1.02);
            border-color: var(--primary);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
        }
        
        .card-header {
            background: var(--gradient-primary);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.5rem;
            font-weight: 700;
        }
        
        .btn-primary-custom {
            background: var(--gradient-primary);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
            color: white;
        }
        
        .btn-danger-custom {
            background: var(--gradient-secondary);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-danger-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245, 87, 108, 0.3);
            color: white;
        }
        
        .product-info-sidebar {
            background: var(--light-bg);
            border-radius: 15px;
            padding: 2rem;
            border-left: 4px solid var(--primary);
        }
        
        .info-item {
            padding: 1rem 0;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(44, 62, 80, 0.25);
        }
        
        .badge-custom {
            background: var(--gradient-primary);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .quick-action-btn {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
            text-align: center;
            color: var(--primary);
            text-decoration: none;
            display: block;
        }
        
        .quick-action-btn:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            color: var(--primary);
            text-decoration: none;
        }
        
        .sample-url {
            background: var(--light-bg);
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 8px;
            font-size: 0.8rem;
            border-left: 3px solid var(--primary);
        }
        
        .header-section {
            background: var(--gradient-primary);
            color: white;
            padding: 3rem 2rem;
            border-radius: 20px 20px 0 0;
            margin-bottom: 2rem;
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            padding: 1.2rem;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f1b0b7 100%);
            color: #721c24;
        }
        
        .size-checkbox {
            margin-right: 15px;
            margin-bottom: 10px;
        }
        
        .size-checkbox input {
            margin-right: 5px;
        }

        @media (max-width: 768px) {
            .main-container {
                margin: 1rem;
                border-radius: 15px;
            }
            
            .header-section {
                padding: 2rem 1rem;
                border-radius: 15px 15px 0 0;
            }
            
            .preview-image {
                max-width: 100%;
                height: 150px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: var(--gradient-primary);">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-crown me-2"></i>Hustle<span>Hood</span> Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="product_management.php">
                    <i class="fas fa-arrow-left me-1"></i>Back to Products
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="main-container">
            <!-- Header Section -->
            <div class="header-section">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-5 fw-bold mb-2">
                            <i class="fas fa-edit me-3"></i>Edit Product
                        </h1>
                        <p class="lead mb-0">Update product information and details</p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <span class="badge-custom">
                            <i class="fas fa-tag me-2"></i>Product ID: #<?php echo $product['id']; ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="p-4">
                <?php echo $message; ?>

                <div class="row">
                    <!-- Edit Form -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-pencil-alt me-2"></i>Product Details</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="productForm">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-4">
                                                <label for="name" class="form-label fw-bold">Product Name *</label>
                                                <input type="text" class="form-control" id="name" name="name" 
                                                       value="<?php echo htmlspecialchars($product['name']); ?>" required
                                                       placeholder="Enter product name">
                                            </div>
                                            
                                            <div class="mb-4">
                                                <label for="price" class="form-label fw-bold">Price (Tk) *</label>
                                                <input type="number" class="form-control" id="price" name="price" 
                                                       step="0.01" min="0" value="<?php echo htmlspecialchars($product['price']); ?>" required
                                                       placeholder="0.00">
                                            </div>
                                            
                                            <div class="mb-4">
                                                <label for="category" class="form-label fw-bold">Category *</label>
                                                <select class="form-select" id="category" name="category" required>
                                                    <option value="">Select a category</option>
                                                    <?php foreach ($categories as $cat): ?>
                                                        <option value="<?php echo htmlspecialchars($cat); ?>" 
                                                            <?php echo ($product['category'] == $cat) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($cat); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                    <option value="other" <?php echo (!in_array($product['category'], $categories)) ? 'selected' : ''; ?>>Other (specify below)</option>
                                                </select>
                                                <input type="text" class="form-control mt-2" id="newCategory" name="new_category" 
                                                       placeholder="Enter new category name" 
                                                       value="<?php echo (!in_array($product['category'], $categories)) ? htmlspecialchars($product['category']) : ''; ?>"
                                                       style="display: <?php echo (!in_array($product['category'], $categories)) ? 'block' : 'none'; ?>;">
                                            </div>
                                            
                                            <div class="mb-4">
                                                <label for="stock_quantity" class="form-label fw-bold">Stock Quantity *</label>
                                                <input type="number" class="form-control" id="stock_quantity" name="stock_quantity" 
                                                       min="0" value="<?php echo htmlspecialchars($product['stock_quantity']); ?>" required
                                                       placeholder="0">
                                                <div class="form-text">
                                                    <i class="fas fa-info-circle me-1"></i>Set to 0 for out of stock
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-4">
                                                <label for="image_url" class="form-label fw-bold">Product Image URL</label>
                                                <input type="url" class="form-control" id="image_url" name="image_url" 
                                                       value="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                                       placeholder="https://example.com/image.jpg">
                                                <div class="form-text">
                                                    <i class="fas fa-link me-1"></i>Enter a direct image URL for the product
                                                </div>
                                            </div>
                                            
                                            <div class="mb-4">
    <label class="form-label fw-bold">Image Preview</label>
    <div class="border rounded p-4 text-center bg-light">
        <?php 
        $image_url = !empty($product['image_url']) ? getProductImageUrl($product['image_url']) : '';
        if (!empty($image_url)): 
        ?>
            <img id="imagePreview" class="preview-image" 
                 src="<?php echo htmlspecialchars($image_url); ?>" 
                 alt="Product preview"
                 onerror="this.style.display='none'; document.getElementById('noPreview').style.display='block';">
            <div id="noPreview" class="text-muted mt-2" style="display: none;">
                <i class="fas fa-image fa-2x mb-2"></i><br>
                No image preview available
            </div>
        <?php else: ?>
            <img id="imagePreview" class="preview-image" src="" alt="Product preview" style="display: none;">
            <div id="noPreview" class="text-muted">
                <i class="fas fa-image fa-2x mb-2"></i><br>
                No image preview available
            </div>
        <?php endif; ?>
    </div>
</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Size Selection -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Available Sizes *</label>
                                        <div class="border rounded p-3">
                                            <div class="row">
                                                <?php
                                                $available_sizes = ['M', 'L', 'XL', 'XXL'];
                                                $selected_sizes = $_POST['sizes'] ?? $current_sizes;
                                                foreach ($available_sizes as $size):
                                                ?>
                                                <div class="col-md-3 col-6">
                                                    <div class="form-check size-checkbox">
                                                        <input class="form-check-input" type="checkbox" name="sizes[]" 
                                                               value="<?php echo $size; ?>" 
                                                               id="size_<?php echo $size; ?>"
                                                               <?php echo in_array($size, $selected_sizes) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="size_<?php echo $size; ?>">
                                                            <?php echo $size; ?>
                                                        </label>
                                                    </div>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="form-text">Select all sizes available for this product</div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="description" class="form-label fw-bold">Product Description</label>
                                        <textarea class="form-control" id="description" name="description" 
                                                  rows="5" placeholder="Enter detailed product description..."><?php echo htmlspecialchars($product['description']); ?></textarea>
                                    </div>
                                    
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                        <a href="product_management.php" class="btn btn-lg btn-outline-secondary me-md-2">
                                            <i class="fas fa-times me-1"></i>Cancel
                                        </a>
                                        <button type="submit" class="btn btn-primary-custom btn-lg">
                                            <i class="fas fa-save me-1"></i>Update Product
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product Information Sidebar -->
                    <div class="col-lg-4">
                        <div class="product-info-sidebar">
                            <h5 class="mb-4"><i class="fas fa-info-circle me-2"></i>Product Information</h5>
                            
                            <div class="info-item">
                                <strong><i class="fas fa-hashtag me-2"></i>Product ID:</strong>
                                <span class="badge bg-dark">#<?php echo $product['id']; ?></span>
                            </div>
                            
                            <div class="info-item">
                                <strong><i class="fas fa-calendar-plus me-2"></i>Created:</strong>
                                <small><?php echo date('M j, Y g:i A', strtotime($product['created_at'])); ?></small>
                            </div>
                            
                            <div class="info-item">
                                <strong><i class="fas fa-calendar-check me-2"></i>Last Updated:</strong>
                                <small><?php echo date('M j, Y g:i A', strtotime($product['updated_at'])); ?></small>
                            </div>
                            
                            <div class="info-item">
                                <strong><i class="fas fa-chart-line me-2"></i>Current Status:</strong>
                                <span>
                                    <?php if ($product['stock_quantity'] > 10): ?>
                                        <span class="status-badge bg-success">In Stock</span>
                                    <?php elseif ($product['stock_quantity'] > 0): ?>
                                        <span class="status-badge bg-warning">Low Stock</span>
                                    <?php else: ?>
                                        <span class="status-badge bg-danger">Out of Stock</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="info-item">
                                <strong><i class="fas fa-boxes me-2"></i>Stock Level:</strong>
                                <span class="fw-bold"><?php echo $product['stock_quantity']; ?> units</span>
                            </div>
                            
                            <div class="info-item">
                                <strong><i class="fas fa-ruler me-2"></i>Available Sizes:</strong>
                                <div>
                                    <?php if (!empty($current_sizes)): ?>
                                        <?php foreach ($current_sizes as $size): ?>
                                            <span class="badge bg-primary me-1"><?php echo $size; ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted">No sizes specified</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <h6 class="mb-3"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
                            <div class="d-grid gap-2">
                                <a href="../products.php" class="quick-action-btn">
                                    <i class="fas fa-store me-2"></i>View in Shop
                                </a>
                                <a href="add_product.php" class="quick-action-btn">
                                    <i class="fas fa-plus-circle me-2"></i>Add New Product
                                </a>
                                <button type="button" class="quick-action-btn text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                    <i class="fas fa-trash me-2"></i>Delete Product
                                </button>
                            </div>
                        </div>
                        
                        <!-- Sample Image URLs -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-lightbulb me-2"></i>Sample Image URLs</h6>
                            </div>
                            <div class="card-body">
                                <p class="text-muted mb-3 small">You can use these sample image URLs for testing:</p>
                                <div class="sample-url">
                                    <code class="text-primary small">https://images.unsplash.com/photo-1556821840-3a63f95609a7</code>
                                </div>
                                <div class="sample-url">
                                    <code class="text-primary small">https://images.unsplash.com/photo-1576566588028-4147f3842f27</code>
                                </div>
                                <div class="sample-url">
                                    <code class="text-primary small">https://images.unsplash.com/photo-1521572163474-6864f9cf17ab</code>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-exclamation-triangle text-warning me-2"></i>Confirm Deletion
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning border-0">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fa-2x me-3 text-warning"></i>
                            <div>
                                <strong>Warning:</strong> This action cannot be undone. The product will be permanently deleted from the system.
                            </div>
                        </div>
                    </div>
                    <p class="mb-0">Are you sure you want to delete <strong>"<?php echo htmlspecialchars($product['name']); ?>"</strong>?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancel
                    </button>
                    <form method="POST" action="product_management.php" class="d-inline">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <button type="submit" name="delete_product" class="btn btn-danger-custom">
                            <i class="fas fa-trash me-1"></i>Delete Product
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview functionality
        document.getElementById('image_url').addEventListener('input', function() {
            const preview = document.getElementById('imagePreview');
            const noPreview = document.getElementById('noPreview');
            const url = this.value;
            
            if (url) {
                preview.src = url;
                preview.style.display = 'block';
                noPreview.style.display = 'none';
            } else {
                preview.style.display = 'none';
                noPreview.style.display = 'block';
            }
        });

        // New category input
        document.getElementById('category').addEventListener('change', function() {
            const newCategoryInput = document.getElementById('newCategory');
            if (this.value === 'other') {
                newCategoryInput.style.display = 'block';
                newCategoryInput.required = true;
            } else {
                newCategoryInput.style.display = 'none';
                newCategoryInput.required = false;
            }
        });

        // Form validation
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const category = document.getElementById('category').value;
            const newCategory = document.getElementById('newCategory').value;
            const sizeCheckboxes = document.querySelectorAll('input[name="sizes[]"]:checked');
            
            if (category === 'other' && !newCategory.trim()) {
                e.preventDefault();
                alert('Please enter a new category name.');
                document.getElementById('newCategory').focus();
                return;
            }
            
            if (sizeCheckboxes.length === 0) {
                e.preventDefault();
                alert('Please select at least one size for the product.');
                return;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Updating Product...';
            submitBtn.disabled = true;
        });

        // Set category from new category input if "other" is selected
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const categorySelect = document.getElementById('category');
            const newCategoryInput = document.getElementById('newCategory');
            
            if (categorySelect.value === 'other' && newCategoryInput.value.trim()) {
                // Create a hidden input to submit the new category
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'category';
                hiddenInput.value = newCategoryInput.value.trim();
                this.appendChild(hiddenInput);
                
                // Disable the original select
                categorySelect.disabled = true;
            }
        });

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                if (alert.classList.contains('alert-dismissible')) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            });
        }, 5000);
    </script>
</body>
</html>