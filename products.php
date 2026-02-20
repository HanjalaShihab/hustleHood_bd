<?php
session_start();
require_once 'config.php';

// Check for login/registration messages
$login_error = $_SESSION['login_error'] ?? '';
$login_success = $_SESSION['login_success'] ?? '';
$register_error = $_SESSION['register_error'] ?? '';
$register_success = $_SESSION['register_success'] ?? '';

// Clear the messages after displaying
unset($_SESSION['login_error']);
unset($_SESSION['login_success']);
unset($_SESSION['register_error']);
unset($_SESSION['register_success']);

// Get filters from URL
$selected_category = $_GET['category'] ?? 'all';
$search_query = $_GET['search'] ?? '';
$sort_by = $_GET['sort'] ?? 'name';

// Get products based on filters
if ($selected_category === 'all' && empty($search_query)) {
    $products_grouped = getProductsGroupedByCategory();
    $all_products = getAllProducts();
} else {
    $all_products = getProductsWithFilters($selected_category, $search_query, $sort_by);
    $products_grouped = [];
    foreach ($all_products as $product) {
        $category = $product['category'];
        if (!isset($products_grouped[$category])) {
            $products_grouped[$category] = [];
        }
        $products_grouped[$category][] = $product;
    }
}

$categories = getProductCategories();
$total_products = count($all_products);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #e74c3c;
            --accent: #f39c12;
            --success: #27ae60;
        }
        
        .navbar-brand {
            font-family: 'Roboto', sans-serif;
            font-weight: 900;
            font-size: 1.8rem;
            color: var(--primary) !important;
        }
        
        .navbar-brand span {
            color: var(--secondary);
        }
        
        .category-section {
            margin-bottom: 4rem;
        }
        
        .category-header {
            background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px 10px 0 0;
            margin-bottom: 2rem;
        }
        
        .product-card {
            border: none;
            border-radius: 10px;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
            height: 100%;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            cursor: pointer;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .product-image {
            height: 250px;
            object-fit: cover;
            border-radius: 10px 10px 0 0;
            transition: transform 0.3s ease;
        }
        
        .product-card:hover .product-image {
            transform: scale(1.05);
        }
        
        .product-price {
            color: var(--secondary);
            font-weight: 700;
            font-size: 1.25rem;
        }
        
        .product-category {
            background: var(--primary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
        }
        
        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 1;
        }
        
        .filter-section {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .results-count {
            color: var(--secondary);
            font-weight: 600;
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
        
        .category-nav {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
        }
        
        .category-nav .nav-link {
            color: var(--primary);
            padding: 0.5rem 1rem;
            margin: 0.25rem 0;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .category-nav .nav-link:hover,
        .category-nav .nav-link.active {
            background: var(--primary);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .navbar-brand span {
            color: var(--secondary);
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
        
        .clickable-product {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .clickable-product:hover {
            opacity: 0.9;
        }
        
        .product-title {
            color: var(--primary);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .product-title:hover {
            color: var(--secondary);
        }
        
        .btn-group {
            flex-wrap: wrap;
            gap: 5px;
        }
        
        .btn-group .btn {
            flex: 1;
            min-width: 120px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">Hustle<span>Hood</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="products.php">Products</a>
                    </li>
                     <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="carts/cart.php">
                                      Cart <span class="badge bg-secondary"><?php echo getCartCount(); ?></span>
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
                            <li><a class="dropdown-item" href="admin.php"><i class="fas fa-cog me-2"></i>Admin Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo isAdmin() ? 'orders.php' : 'user_orders.php'; ?>">
    <i class="fas fa-shopping-bag me-2"></i>
    <?php echo isAdmin() ? 'Order Management' : 'My Orders'; ?>
</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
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
                            
                            <form method="POST" action="login.php">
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
                            
                            <form method="POST" action="register.php">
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

    <!-- Page Header -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h3 class="display-5 fw-bold">Our Collection</h3>
                    <p class="lead mb-0">Discover premium streetwear for those who define their hustle.</p>
                </div>
                <div class="col-lg-6 text-lg-end">
                    <p class="results-count mb-0">
                        Showing <strong><?php echo $total_products; ?></strong> 
                        product<?php echo $total_products !== 1 ? 's' : ''; ?>
                        <?php if ($selected_category !== 'all'): ?>
                            in <strong><?php echo htmlspecialchars($selected_category); ?></strong>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Sidebar Filters -->
                <div class="col-lg-3 mb-4">
                    <div class="category-nav sticky-top" style="top: 100px;">
                        <h5 class="mb-3">Categories</h5>
                        <nav class="nav flex-column">
                            <a class="nav-link <?php echo $selected_category === 'all' ? 'active' : ''; ?>" 
                               href="products.php?category=all">
                                <i class="fas fa-th me-2"></i>All Products
                            </a>
                            <?php foreach ($categories as $category): ?>
                            <a class="nav-link <?php echo $selected_category === $category ? 'active' : ''; ?>" 
                               href="products.php?category=<?php echo urlencode($category); ?>">
                                <i class="fas fa-tag me-2"></i><?php echo htmlspecialchars($category); ?>
                            </a>
                            <?php endforeach; ?>
                        </nav>
                        
                        <hr class="my-4">
                        
                        <h5 class="mb-3">Quick Links</h5>
                        <div class="d-grid gap-2">
                            <?php if (isAdmin()): ?>
                            <a href="admin_tasks/add_product.php" class="btn btn-success btn-sm">
                                <i class="fas fa-plus me-1"></i>Add New Product
                            </a>
                            <?php endif; ?>
                            <a href="#featured" class="btn btn-outline-custom btn-sm">Featured Items</a>
                        </div>
                    </div>
                </div>

                <!-- Products Grid -->
                <div class="col-lg-9">
                    <!-- Filters Bar -->
                    <div class="filter-section">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <form method="GET" class="d-flex">
                                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($selected_category); ?>">
                                    <input type="text" name="search" class="form-control me-2" 
                                           placeholder="Search products..." value="<?php echo htmlspecialchars($search_query); ?>">
                                    <button type="submit" class="btn btn-hustle">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </form>
                            </div>
                            <div class="col-md-6 text-md-end mt-2 mt-md-0">
                                <form method="GET" class="d-inline-block">
                                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($selected_category); ?>">
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                                    <select name="sort" class="form-select d-inline-block w-auto" onchange="this.form.submit()">
                                        <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Sort by Name</option>
                                        <option value="price" <?php echo $sort_by === 'price' ? 'selected' : ''; ?>>Sort by Price</option>
                                        <option value="category" <?php echo $sort_by === 'category' ? 'selected' : ''; ?>>Sort by Category</option>
                                    </select>
                                </form>
                                <?php if ($search_query || $selected_category !== 'all'): ?>
                                <a href="products.php" class="btn btn-outline-custom ms-2">
                                    <i class="fas fa-times"></i> Clear
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Products Display -->
                    <?php if (empty($products_grouped)): ?>
                        <div class="empty-state">
                            <i class="fas fa-search"></i>
                            <h3>No Products Found</h3>
                            <p>We couldn't find any products matching your criteria.</p>
                            <a href="products.php" class="btn btn-hustle">View All Products</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($products_grouped as $category => $products): ?>
                        <div class="category-section" id="<?php echo strtolower(str_replace(' ', '-', $category)); ?>">
                            <div class="category-header">
                                <h2 class="mb-0">
                                    <i class="fas fa-tag me-2"></i><?php echo htmlspecialchars($category); ?>
                                    <span class="badge bg-light text-dark ms-2"><?php echo count($products); ?></span>
                                </h2>
                            </div>
                            
                            <div class="row">
                                <?php foreach ($products as $product): 
                                    $product_url = getProductUrl($product);
                                ?>
                                <div class="col-xl-4 col-md-6">
                                    <div class="card product-card" onclick="window.location.href='<?php echo $product_url; ?>'">
                                        <div class="position-relative">
                                            <div class="clickable-product">
                                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
     class="card-img-top product-image" 
     alt="<?php echo htmlspecialchars($product['name']); ?>"
     onerror="this.src='https://via.placeholder.com/300x200?text=No+Image'">
                                            </div>
                                            <?php if ($product['stock_quantity'] > 0): ?>
                                                <span class="stock-badge badge bg-success">In Stock</span>
                                            <?php else: ?>
                                                <span class="stock-badge badge bg-danger">Out of Stock</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-body">
                                            <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
                                            <h5 class="card-title mt-2">
                                                <a href="<?php echo $product_url; ?>" class="product-title text-decoration-none">
                                                    <?php echo htmlspecialchars($product['name']); ?>
                                                </a>
                                            </h5>
                                            <p class="card-text text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...</p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="product-price"><?php echo number_format($product['price'], 2); ?>Tk</span>
                                            </div>
                                            <div class="btn-group mt-3">
                                                <a href="<?php echo $product_url; ?>" class="btn btn-outline-primary btn-sm flex-fill text-nowrap d-flex align-items-center justify-content-center">
                                                    <i class="fas fa-eye me-1"></i> View Details
                                                </a>
                                                <form method="POST" action="cart.php" class="d-inline flex-fill">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <input type="hidden" name="action" value="add">
                                                    <input type="hidden" name="redirect_to_cart" value="true">
                                                    <button type="submit" class="btn btn-hustle btn-sm w-100" 
                                                            <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                                        <i class="fas fa-shopping-cart me-1"></i>
                                                        <?php echo $product['stock_quantity'] > 0 ? 'Add to cart' : 'Stock Out'; ?>
                                                    </button>
                                                </form>
                                            </div>
                                            <?php if ($product['stock_quantity'] > 0 && $product['stock_quantity'] <= 10): ?>
                                            <small class="text-warning mt-2 d-block">
                                                <i class="fas fa-exclamation-triangle"></i> 
                                                Only <?php echo $product['stock_quantity']; ?> left in stock!
                                            </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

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

        // Product card click handler
        document.addEventListener('DOMContentLoaded', function() {
            const productCards = document.querySelectorAll('.product-card');
            productCards.forEach(card => {
                card.addEventListener('click', function(e) {
                    // Don't redirect if clicking on buttons or links
                    if (e.target.tagName === 'BUTTON' || e.target.tagName === 'A' || 
                        e.target.closest('button') || e.target.closest('a')) {
                        return;
                    }
                    const link = this.querySelector('a.product-title');
                    if (link) {
                        window.location.href = link.href;
                    }
                });
            });
        });
    </script>
</body>
</html>