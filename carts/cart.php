<?php
session_start();
require_once '../config.php';

// Check for cart messages
$cart_success = $_SESSION['cart_success'] ?? '';
$cart_error = $_SESSION['cart_error'] ?? '';
unset($_SESSION['cart_success']);
unset($_SESSION['cart_error']);

// Handle size update
if ($_POST && isset($_POST['update_size'])) {
    $product_id = $_POST['product_id'] ?? '';
    $old_size = $_POST['old_size'] ?? '';
    $new_size = $_POST['size'] ?? '';
    
    if ($product_id && $old_size && $new_size) {
        $old_cart_key = $product_id . '_' . $old_size;
        $new_cart_key = $product_id . '_' . $new_size;
        
        if (isset($_SESSION['cart'][$old_cart_key])) {
            $quantity = $_SESSION['cart'][$old_cart_key];
            
            // Remove old entry
            unset($_SESSION['cart'][$old_cart_key]);
            
            // Add new entry with updated size
            $_SESSION['cart'][$new_cart_key] = $quantity;
            
            $_SESSION['cart_success'] = "Size updated successfully!";
        }
    }
    header("Location: cart.php");
    exit();
}

// Get cart items with product details using the improved function from config.php
$cart_items = getCartItemsWithSizes();
$cart_total = getCartTotal();
$item_count = getCartCount();
$has_unsized_items = false;

// Check if any items don't have size specified
foreach ($cart_items as $item) {
    if ($item['size'] === 'Not specified') {
        $has_unsized_items = true;
        break;
    }
}

// Check for login/registration messages
$login_error = $_SESSION['login_error'] ?? '';
$login_success = $_SESSION['login_success'] ?? '';
$register_error = $_SESSION['register_error'] ?? '';
$register_success = $_SESSION['register_success'] ?? '';
unset($_SESSION['login_error']);
unset($_SESSION['login_success']);
unset($_SESSION['register_error']);
unset($_SESSION['register_success']);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;900&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #e74c3c;
            --accent: #f39c12;
        }
        
        body {
            font-family: 'Roboto', sans-serif;
        }
        
        .navbar-brand {
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            font-size: 1.8rem;
            color: var(--primary) !important;
        }
        
        .navbar-brand span {
            color: var(--secondary);
        }
        
        .cart-item {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .cart-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .product-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .quantity-input {
            width: 80px;
            text-align: center;
        }
        
        .summary-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            position: sticky;
            top: 100px;
        }
        
        .btn-hustle {
            background-color: var(--secondary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-hustle:hover {
            background-color: var(--accent);
            color: white;
        }
        
        .btn-outline-custom {
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 10px 25px;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-outline-custom:hover {
            background-color: var(--primary);
            color: white;
        }
        
        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            color: #6c757d;
        }
        
        .empty-cart i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .stock-warning {
            color: #dc3545;
            font-size: 0.875rem;
        }
        
        .size-badge {
            background-color: var(--primary);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .size-warning {
            background-color: var(--secondary);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .size-select {
            max-width: 120px;
            display: inline-block;
            margin-left: 10px;
        }
        
        .size-update-form {
            display: inline-block;
            margin-left: 10px;
        }
        
        .checkout-disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .alert-warning-custom {
            background-color: #fff3cd;
            border-color: #ffeaa7;
            color: #856404;
        }

        /* Auth Modal Styles */
        .auth-modal .modal-content {
            border-radius: 10px;
            border: none;
        }
        
        .auth-modal .modal-header {
            background: var(--primary);
            color: white;
            border-bottom: none;
            border-radius: 10px 10px 0 0;
        }
        
        .auth-tabs .nav-link {
            color: var(--primary);
            font-weight: 600;
            border: none;
            border-radius: 0;
            padding: 1rem;
        }
        
        .auth-tabs .nav-link.active {
            background: var(--primary);
            color: white;
            border: none;
        }
        
        .size-option-unavailable {
            color: #6c757d;
            text-decoration: line-through;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="../index.php">Hustle<span>Hood</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Home</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Products
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="../products.php?category=Hoodies">Hoodies</a></li>
                            <li><a class="dropdown-item" href="../products.php?category=Sweatshirts">Sweatshirts</a></li>
                            <li><a class="dropdown-item" href="../products.php?category=T-Shirts">T-Shirts</a></li>
                            <li><a class="dropdown-item" href="../products.php?category=Panjabi">Panjabi</a></li>
                            <li><a class="dropdown-item" href="../products.php?category=Pants">Pants</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../products.php">All Products</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="cart.php">
                            Cart <span class="badge bg-secondary"><?php echo $item_count; ?></span>
                        </a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user me-1"></i> 
                            <?php 
                            $user = getCurrentUser();
                            echo htmlspecialchars($user['username']); 
                            if (isAdmin()) {
                                echo ' <span class="badge bg-danger">Admin</span>';
                            }
                            ?>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="userDropdown">
                            <?php if (isAdmin()): ?>
                            <li><a class="dropdown-item" href="../admin.php"><i class="fas fa-cog me-2"></i>Admin Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="../profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo isAdmin() ? '../orders.php' : '../user_orders.php'; ?>">
                                <i class="fas fa-shopping-bag me-2"></i>
                                <?php echo isAdmin() ? 'Order Management' : 'My Orders'; ?>
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item ms-lg-3">
                        <button class="btn btn-outline-dark me-2" data-bs-toggle="modal" data-bs-target="#authModal">Login</button>
                    </li>
                    <li class="nav-item">
                        <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#authModal">Register</button>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Auth Modal -->
    <?php if (!isLoggedIn()): ?>
    <div class="modal fade auth-modal" id="authModal" tabindex="-1" aria-labelledby="authModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="authModalLabel">Hustle<span style="color: var(--secondary)">Hood</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs auth-tabs mb-4" id="authTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login" type="button" role="tab">Login</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register" type="button" role="tab">Register</button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="authTabsContent">
                        <!-- Login Tab -->
                        <div class="tab-pane fade show active" id="login" role="tabpanel">
                            <?php if ($login_error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo $login_error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($login_success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo $login_success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="../login.php">
                                <div class="mb-3">
                                    <label for="loginUsername" class="form-label">Username or Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" id="loginUsername" name="username" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="loginPassword" class="form-label">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="loginPassword" name="password" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="remember">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                
                                <button type="submit" class="btn btn-hustle w-100 mb-3">Sign In</button>
                                
                                <div class="text-center">
                                    <p class="mb-0">Don't have an account? <a href="#" class="text-decoration-none" onclick="switchToRegister()">Create one here</a></p>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Register Tab -->
                        <div class="tab-pane fade" id="register" role="tabpanel">
                            <?php if ($register_error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo $register_error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($register_success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo $register_success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="../register.php">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="firstName" class="form-label">First Name</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                                <input type="text" class="form-control" id="firstName" name="first_name" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="lastName" class="form-label">Last Name</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                                <input type="text" class="form-control" id="lastName" name="last_name" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="registerUsername" class="form-label">Username</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-at"></i></span>
                                        <input type="text" class="form-control" id="registerUsername" name="username" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="registerEmail" class="form-label">Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="registerEmail" name="email" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="registerPassword" class="form-label">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="registerPassword" name="password" required>
                                    </div>
                                    <div class="form-text">Password must be at least 6 characters long</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirmPassword" class="form-label">Confirm Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-hustle w-100 mb-3">Create Account</button>
                                
                                <div class="text-center">
                                    <p class="mb-0">Already have an account? <a href="#" class="text-decoration-none" onclick="switchToLogin()">Sign in here</a></p>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-shopping-cart me-2"></i>Shopping Cart</h1>
                    <span class="badge bg-primary fs-6"><?php echo $item_count; ?> Item<?php echo $item_count !== 1 ? 's' : ''; ?></span>
                </div>

                <?php if ($cart_success): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4">
                    <i class="fas fa-check-circle me-2"></i><?php echo $cart_success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($cart_error): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $cart_error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($has_unsized_items): ?>
                <div class="alert alert-warning-custom alert-dismissible fade show mb-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Size Selection Required!</strong> Please select sizes for all items before proceeding to checkout.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (empty($cart_items)): ?>
                    <div class="empty-cart">
                        <i class="fas fa-shopping-cart"></i>
                        <h3>Your cart is empty</h3>
                        <p class="text-muted mb-4">Looks like you haven't added any items to your cart yet.</p>
                        <a href="../products.php" class="btn btn-hustle">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <!-- Cart Items -->
                        <div class="col-lg-8">
                            <?php foreach ($cart_items as $index => $item): 
                                $product = $item['product'];
                                $quantity = $item['quantity'];
                                $subtotal = $item['subtotal'];
                                $size = $item['size'];
                                $cart_key = $item['cart_key'];
                                $available_sizes = $item['available_sizes'];
                            ?>
                            <div class="cart-item">
                                <div class="row align-items-center">
                                    <div class="col-md-2">
                                        <img src="<?php echo htmlspecialchars(getProductImageUrl($product['image_url'])); ?>" 
     class="product-image" 
     alt="<?php echo htmlspecialchars($product['name']); ?>"
     onerror="this.src='https://via.placeholder.com/100x100?text=No+Image'">
                                    </div>
                                    <div class="col-md-4">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h5>
                                        <p class="text-muted mb-1"><?php echo htmlspecialchars($product['category']); ?></p>
                                        <!-- Display Size Information -->
                                        <div class="mb-2">
                                            <?php if ($size === 'Not specified'): ?>
                                                <span class="size-warning">
                                                    <i class="fas fa-exclamation-circle me-1"></i>Size: Not Selected
                                                </span>
                                                <!-- Size Selection Form -->
                                                <form method="POST" class="size-update-form">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <input type="hidden" name="old_size" value="<?php echo $size; ?>">
                                                    <input type="hidden" name="update_size" value="1">
                                                    <select name="size" class="form-select form-select-sm size-select" onchange="this.form.submit()" required>
                                                        <option value="">Select Size</option>
                                                        <?php 
                                                        $all_sizes = getAvailableSizes();
                                                        foreach ($all_sizes as $avail_size): 
                                                            $is_available = in_array($avail_size, $available_sizes);
                                                        ?>
                                                            <option value="<?php echo $avail_size; ?>" 
                                                                <?php echo !$is_available ? 'disabled' : ''; ?>>
                                                                <?php echo $avail_size; ?>
                                                                <?php if (!$is_available): ?> (Unavailable)<?php endif; ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            <?php else: ?>
                                                <span class="size-badge">Size: <?php echo htmlspecialchars($size); ?></span>
                                                <!-- Size Change Option -->
                                                <form method="POST" class="size-update-form">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <input type="hidden" name="old_size" value="<?php echo $size; ?>">
                                                    <input type="hidden" name="update_size" value="1">
                                                    <select name="size" class="form-select form-select-sm size-select" onchange="this.form.submit()">
                                                        <option value="<?php echo $size; ?>" selected><?php echo $size; ?></option>
                                                        <?php 
                                                        $all_sizes = getAvailableSizes();
                                                        foreach ($all_sizes as $avail_size): 
                                                            if ($avail_size === $size) continue; // Skip current size
                                                            $is_available = in_array($avail_size, $available_sizes);
                                                        ?>
                                                            <option value="<?php echo $avail_size; ?>" 
                                                                <?php echo !$is_available ? 'disabled' : ''; ?>>
                                                                <?php echo $avail_size; ?>
                                                                <?php if (!$is_available): ?> (Unavailable)<?php endif; ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                        <p class="product-price mb-0"><?php echo number_format($product['price'], 2); ?>Tk</p>
                                        <?php if ($quantity > $product['stock_quantity']): ?>
                                        <p class="stock-warning mb-0">
                                            <i class="fas fa-exclamation-triangle"></i> 
                                            Only <?php echo $product['stock_quantity']; ?> available
                                        </p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-3">
                                        <form method="POST" action="../cart.php" class="d-flex align-items-center">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <input type="hidden" name="size" value="<?php echo $size; ?>">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="redirect_url" value="carts/cart.php">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="updateQuantity('<?php echo $cart_key; ?>', -1)">-</button>
                                            <input type="number" name="quantity" value="<?php echo $quantity; ?>" 
                                                   min="0" max="<?php echo $product['stock_quantity']; ?>" 
                                                   class="form-control quantity-input mx-2" 
                                                   onchange="this.form.submit()">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="updateQuantity('<?php echo $cart_key; ?>', 1)">+</button>
                                        </form>
                                    </div>
                                    <div class="col-md-2 text-center">
                                        <h5 class="mb-0"><?php echo number_format($subtotal, 2); ?>Tk</h5>
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <form method="POST" action="../cart.php">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <input type="hidden" name="size" value="<?php echo $size; ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="redirect_url" value="carts/cart.php">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>

                            <!-- Clear Cart Button -->
                            <div class="text-end mb-4">
                                <form method="POST" action="../cart.php" class="d-inline">
                                    <input type="hidden" name="action" value="clear">
                                    <input type="hidden" name="redirect_url" value="carts/cart.php">
                                    <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to clear your cart?')">
                                        <i class="fas fa-trash me-1"></i>Clear Cart
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Order Summary -->
                        <div class="col-lg-4">
                            <div class="summary-card">
                                <h4 class="mb-4">Order Summary</h4>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Items (<?php echo $item_count; ?>):</span>
                                    <span><?php echo number_format($cart_total, 2); ?>Tk</span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Shipping:</span>
                                    <span>Free</span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Tax:</span>
                                    <span>0.00Tk</span>
                                </div>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between mb-4">
                                    <strong>Total:</strong>
                                    <strong><?php echo number_format($cart_total, 2); ?>Tk</strong>
                                </div>

                                <?php if (isLoggedIn()): ?>
                                    <?php if ($has_unsized_items): ?>
                                        <button class="btn btn-hustle w-100 mb-3 checkout-disabled" disabled title="Please select sizes for all items">
                                            <i class="fas fa-exclamation-triangle me-1"></i>Select Sizes to Checkout
                                        </button>
                                    <?php else: ?>
                                        <a href="checkout.php" class="btn btn-hustle w-100 mb-3">
                                            <i class="fas fa-lock me-1"></i>Proceed to Checkout
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button class="btn btn-hustle w-100 mb-3" data-bs-toggle="modal" data-bs-target="#authModal">
                                        <i class="fas fa-user me-1"></i>Login to Checkout
                                    </button>
                                <?php endif; ?>
                                
                                <a href="../products.php" class="btn btn-outline-custom w-100">
                                    <i class="fas fa-arrow-left me-1"></i>Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center">
                    <p class="mb-0">&copy; 2025 HustleHood. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function updateQuantity(cartKey, change) {
            // Find the input field for this cart item
            const inputs = document.querySelectorAll('input[name="quantity"]');
            let targetInput = null;
            
            inputs.forEach(input => {
                const form = input.closest('form');
                const hiddenInput = form.querySelector('input[name="size"]');
                const productInput = form.querySelector('input[name="product_id"]');
                if (hiddenInput && productInput) {
                    const currentKey = productInput.value + '_' + hiddenInput.value;
                    if (currentKey === cartKey) {
                        targetInput = input;
                    }
                }
            });
            
            if (!targetInput) return;
            
            let newQuantity = parseInt(targetInput.value) + change;
            const maxQuantity = parseInt(targetInput.max);
            
            if (newQuantity < 0) newQuantity = 0;
            if (newQuantity > maxQuantity) newQuantity = maxQuantity;
            
            targetInput.value = newQuantity;
            
            // Auto-submit the form if quantity changed
            if (newQuantity !== parseInt(targetInput.defaultValue)) {
                targetInput.form.submit();
            }
        }

        // Switch to register tab
        function switchToRegister() {
            const registerTab = new bootstrap.Tab(document.getElementById('register-tab'));
            registerTab.show();
        }

        // Switch to login tab
        function switchToLogin() {
            const loginTab = new bootstrap.Tab(document.getElementById('login-tab'));
            loginTab.show();
        }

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

        // Check if all sizes are selected
        function checkSizesSelected() {
            const sizeSelects = document.querySelectorAll('select[name="size"]');
            let allSizesSelected = true;
            
            sizeSelects.forEach(select => {
                if (!select.value) {
                    allSizesSelected = false;
                }
            });
            
            return allSizesSelected;
        }
    </script>
</body>
</html>