<?php
session_start();

// Include database configuration
include 'config.php';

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

// Pagination settings
$products_per_page = 8;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) $current_page = 1;

$offset = ($current_page - 1) * $products_per_page;

// Fetch featured products from database with pagination
try {
    // Get total number of products
    $total_products = getTotalProducts();
    
    // Calculate total pages
    $total_pages = ceil($total_products / $products_per_page);
    
    // Ensure current page is within valid range
    if ($current_page > $total_pages && $total_pages > 0) {
        $current_page = $total_pages;
        $offset = ($current_page - 1) * $products_per_page;
    }
    
    // Fetch products for current page
    $featuredProducts = getAllProducts($products_per_page, $offset);
    
} catch (PDOException $e) {
    $products_error = "Error loading products: " . $e->getMessage();
    $featuredProducts = [];
    $total_products = 0;
    $total_pages = 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HustleHood - Premium Streetwear</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;900&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #000000;
            --secondary: #ff3a3a;
            --accent: #ffd700;
            --light: #f8f9fa;
            --dark: #212529;
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            overflow-x: hidden;
        }
        
        h1, h2, h3, h4, h5 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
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
        
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1558769132-cb1aea458c5e?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            height: 100vh;
            color: white;
            display: flex;
            align-items: center;
            position: relative;
        }
        
        .hero-content {
            z-index: 2;
        }
        
        .hero-title {
            font-size: 4rem;
            font-weight: 900;
            text-transform: uppercase;
            margin-bottom: 1.5rem;
            line-height: 1.1;
        }
        
        .hero-title span {
            color: var(--secondary);
            text-shadow: 2px 2px 0px var(--accent);
        }
        
        .btn-hustle {
            background-color: var(--secondary);
            color: white;
            padding: 12px 30px;
            border-radius: 0;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        
        .btn-hustle:hover {
            background-color: var(--accent);
            color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        .btn-outline-hustle {
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 10px 25px;
            border-radius: 0;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        
        .btn-outline-hustle:hover {
            background-color: var(--primary);
            color: white;
        }
        
        .section-title {
            font-size: 2.5rem;
            margin-bottom: 3rem;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background-color: var(--secondary);
        }
        
        .product-card {
            border: none;
            border-radius: 0;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 30px;
            overflow: hidden;
            cursor: pointer;
        }
        
        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .product-img {
            height: 300px;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .product-card:hover .product-img {
            transform: scale(1.05);
        }
        
        .product-title {
            font-weight: 700;
            margin-top: 15px;
        }
        
        .product-title a {
            color: var(--dark);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .product-title a:hover {
            color: var(--secondary);
        }
        
        .product-price {
            color: var(--secondary);
            font-weight: 700;
            font-size: 1.2rem;
        }
        
        .feature-box {
            text-align: center;
            padding: 30px 20px;
            border: 1px solid #eee;
            transition: all 0.3s ease;
            margin-bottom: 30px;
        }
        
        .feature-box:hover {
            background-color: var(--primary);
            color: white;
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: var(--secondary);
        }
        
        .feature-box:hover .feature-icon {
            color: var(--accent);
        }
        
        .newsletter-section {
            background-color: var(--primary);
            color: white;
            padding: 80px 0;
        }
        
        .newsletter-form .form-control {
            border-radius: 0;
            border: none;
            padding: 12px 15px;
        }
        
        .newsletter-form .btn {
            border-radius: 0;
            background-color: var(--secondary);
            color: white;
            border: none;
            padding: 12px 30px;
        }
        
        footer {
            background-color: var(--dark);
            color: white;
            padding: 50px 0 20px;
        }
        
        .social-icons a {
            color: white;
            font-size: 1.2rem;
            margin-right: 15px;
            transition: color 0.3s ease;
        }
        
        .social-icons a:hover {
            color: var(--secondary);
        }
        
        .footer-links h5 {
            margin-bottom: 20px;
            position: relative;
            padding-bottom: 10px;
        }
        
        .footer-links h5:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 2px;
            background-color: var(--secondary);
        }
        
        .footer-links ul {
            list-style: none;
            padding: 0;
        }
        
        .footer-links ul li {
            margin-bottom: 10px;
        }
        
        .footer-links ul li a {
            color: #adb5bd;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .footer-links ul li a:hover {
            color: var(--secondary);
        }
        
        .copyright {
            border-top: 1px solid #444;
            padding-top: 20px;
            margin-top: 40px;
            text-align: center;
            color: #adb5bd;
        }
        
        /* Animation classes */
        .fade-in {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.5s ease, transform 0.5s ease;
        }
        
        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }
        
        /* Auth Modal Styles */
        .auth-modal .modal-content {
            border-radius: 10px;
            border: none;
        }
        
        .auth-modal .modal-header {
            background-color: #2c3e50;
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
        
        /* Pagination Styles */
        .pagination .page-link {
            color: var(--primary);
            border: 2px solid var(--primary);
            margin: 0 2px;
            border-radius: 0;
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary);
            border-color: var(--primary);
            color: white;
        }
        
        .pagination .page-link:hover {
            background-color: var(--primary);
            color: white;
        }
        
        .products-count {
            color: var(--secondary);
            font-weight: 700;
        }
        
        .clickable-product {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .clickable-product:hover {
            opacity: 0.8;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
        <div class="container py-2">
                <a class="navbar-brand" href="index.php">Hustle<span>Hood</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Products
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="products.php?category=Hoodies">Hoodies</a></li>
                            <li><a class="dropdown-item" href="products.php?category=Sweatshirts">Sweatshirts</a></li>
                            <li><a class="dropdown-item" href="products.php?category=T-Shirts">T-Shirts</a></li>
                            <li><a class="dropdown-item" href="products.php?category=Panjabi">Panjabi</a></li>
                            <li><a class="dropdown-item" href="products.php?category=Pants">Pants</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="products.php">All Products</a></li>
                        </ul>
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

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <h1 class="hero-title">Define Your <span>Hustle</span></h1>
                        <p class="lead mb-4">Premium streetwear for those who grind. Express your ambition with our exclusive collection of urban apparel.</p>
                        <a href="#products" class="btn btn-hustle">Explore Collection</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <div class="feature-box fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-tshirt"></i>
                        </div>
                        <h4>Premium Quality</h4>
                        <p>Our clothing is crafted from the finest materials for ultimate comfort and durability.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-box fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                        <h4>Fast Shipping</h4>
                        <p>Get your gear quickly with our expedited shipping options worldwide.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-box fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-recycle"></i>
                        </div>
                        <h4>Sustainable Fashion</h4>
                        <p>We're committed to ethical production and sustainable practices.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section id="products" class="py-5">
        <div class="container">
            <h2 class="section-title">Featured Collection</h2>
            
            <?php if (isset($products_error)): ?>
            <div class="alert alert-danger text-center"><?php echo $products_error; ?></div>
            <?php endif; ?>
            
            <!-- Products Count -->
            <div class="row mb-4">
                <div class="col-12">
                    <p class="text-center text-muted">
                        Showing <?php echo count($featuredProducts); ?> of <span class="products-count"><?php echo $total_products; ?></span> products
                    </p>
                </div>
            </div>
            
            <div class="row">
                <?php if (count($featuredProducts) > 0): ?>
                    <?php foreach ($featuredProducts as $product): 
                        $product_url = getProductUrl($product);
                    ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card product-card fade-in" onclick="window.location.href='<?php echo $product_url; ?>'" style="cursor: pointer;">
                            <div class="clickable-product">
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="card-img-top product-img" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            </div>
                            <div class="card-body">
                                <h5 class="card-title product-title">
                                    <a href="<?php echo $product_url; ?>" class="text-decoration-none text-dark"><?php echo htmlspecialchars($product['name']); ?></a>
                                </h5>
                                <p class="card-text"><?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...</p>
                                <p class="product-price"><?php echo number_format($product['price'], 2); ?>Tk</p>
                                <div class="d-flex gap-2">
                                    <a href="<?php echo $product_url; ?>" class="btn btn-outline-primary btn-sm flex-fill text-nowrap d-flex align-items-center justify-content-center">
                                        <i class="fas fa-eye me-1"></i> View Details
                                    </a>
                                    <form method="POST" action="cart.php" class="d-inline text-center flex-fill">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="redirect_to_cart" value="true">
                                        <button type="submit" class="btn btn-hustle btn-sm w-100 text-nowrap d-flex align-items-center justify-content-center" 
                                                style="min-height: 31px;"
                                                <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                            <i class="fas fa-shopping-cart me-1"></i>
                                            <?php echo $product['stock_quantity'] > 0 ? 'Add to Cart' : 'Stock Out'; ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <h3>No products found</h3>
                        <p class="text-muted">Check back soon for new arrivals!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="row mt-5">
                <div class="col-12">
                    <nav aria-label="Products pagination">
                        <ul class="pagination justify-content-center">
                            <!-- Previous Page -->
                            <li class="page-item <?php echo $current_page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="index.php?page=<?php echo $current_page - 1; ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            
                            <!-- Page Numbers -->
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                    <a class="page-link" href="index.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <!-- Next Page -->
                            <li class="page-item <?php echo $current_page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="index.php?page=<?php echo $current_page + 1; ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="text-center mt-4">
                <a href="products.php" class="btn btn-hustle">View All Products</a>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80" class="img-fluid rounded" alt="About HustleHood">
                </div>
                <div class="col-lg-6">
                    <h2 class="section-title text-start">Our Story</h2>
                    <p class="lead">Born from the streets, built for the grind.</p>
                    <p>HustleHood was founded in 2025 with a simple mission: to create premium streetwear that reflects the ambition and determination of today's hustlers. We believe that what you wear should empower you to conquer your goals.</p>
                    <p>Every piece in our collection is designed with attention to detail, quality materials, and the urban lifestyle in mind. From the boardroom to the streets, HustleHood has you covered.</p>
                    <a href="about.php" class="btn btn-hustle mt-3">Learn More</a>
                </div>
            </div>
        </div>
    </section>

    
    
<!-- Newsletter Section -->
<section class="newsletter-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 text-center">
                <h2 class="mb-4">Join the Hustle</h2>
                <p class="mb-4">Subscribe to our newsletter and be the first to know about new releases and exclusive deals.</p>
                
                <?php
                // Handle newsletter subscription
                if ($_POST && isset($_POST['newsletter_email'])) {
                    $newsletter_email = filter_var($_POST['newsletter_email'], FILTER_VALIDATE_EMAIL);
                    
                    if ($newsletter_email) {
                        $result = subscribeToNewsletter($newsletter_email);
                        
                        if ($result === "success") {
                            echo '<div class="alert alert-success alert-dismissible fade show mb-4">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <strong>Thank you for subscribing!</strong> You have been added to our newsletter list.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                  </div>';
                        } elseif ($result === "already_subscribed") {
                            echo '<div class="alert alert-info alert-dismissible fade show mb-4">
                                    <i class="fas fa-info-circle me-2"></i>You are already subscribed to our newsletter.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                  </div>';
                        } else {
                            echo '<div class="alert alert-danger alert-dismissible fade show mb-4">
                                    <i class="fas fa-exclamation-circle me-2"></i>Sorry, there was an error. Please try again.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                  </div>';
                        }
                    } else {
                        echo '<div class="alert alert-danger alert-dismissible fade show mb-4">
                                <i class="fas fa-exclamation-circle me-2"></i>Please enter a valid email address.
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                              </div>';
                    }
                }
                ?>
                
                <form method="POST" class="newsletter-form d-flex">
                    <input type="email" name="newsletter_email" class="form-control me-2" 
                           placeholder="Your email address" required
                           value="<?php echo $_POST['newsletter_email'] ?? ''; ?>">
                    <button type="submit" class="btn">
                          Subscribe
                    </button>
                </form>
                <small class="text-white-50 mt-2 d-block">
                    <i class="fas fa-lock me-1"></i> We respect your privacy. Unsubscribe at any time.
                </small>
            </div>
        </div>
    </div>
</section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h3 class="mb-3">Hustle<span style="color: var(--secondary)">Hood</span></h3>
                    <p class="mb-4">Premium streetwear for those who define their own hustle.</p>
                    <div class="social-icons">
                        <a href="https://www.facebook.com/profile.php?id=61582799755524"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4 mb-md-0">
                    <div class="footer-links">
                        <h5>Shop</h5>
                        <ul>
                            <li><a href="products.php">All Products</a></li>
                            <li><a href="products.php?category=Hoodies">Hoodies</a></li>
                            <li><a href="products.php?category=T-Shirts">T-Shirts</a></li>
                            <li><a href="products.php?category=Accessories">Accessories</a></li>
                            <li><a href="products.php?new=1">New Arrivals</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4 mb-md-0">
                    <div class="footer-links">
                        <h5>Support</h5>
                        <ul>
                            <li><a href="#">Contact Us</a></li>
                            <li><a href="#">Shipping Info</a></li>
                            <li><a href="#">Returns</a></li>
                            <li><a href="#">Size Guide</a></li>
                            <li><a href="#">FAQ</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-12">
                    <div class="footer-links">
                        <h5>Contact</h5>
                        <ul>
                            <li><i class="fas fa-map-marker-alt me-2"></i> Dhaka, Bangladesh</li>
                           <!-- <li><i class="fas fa-phone me-2"></i></li> -->
                            <li><i class="fas fa-envelope me-2"></i> hustlehoodbd@gmail.com</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="copyright">
                <p>&copy; 2025 HustleHood. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Fade in animation on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const fadeElements = document.querySelectorAll('.fade-in');
            
            const fadeInOnScroll = function() {
                fadeElements.forEach(element => {
                    const elementTop = element.getBoundingClientRect().top;
                    const elementVisible = 150;
                    
                    if (elementTop < window.innerHeight - elementVisible) {
                        element.classList.add('visible');
                    }
                });
            };
            
            // Check on load
            fadeInOnScroll();
            
            // Check on scroll
            window.addEventListener('scroll', fadeInOnScroll);

            // Auth modal tab switching
            const authModal = document.getElementById('authModal');
            if (authModal) {
                authModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    if (button.textContent.includes('Register')) {
                        const registerTab = new bootstrap.Tab(document.getElementById('register-tab'));
                        registerTab.show();
                    } else {
                        const loginTab = new bootstrap.Tab(document.getElementById('login-tab'));
                        loginTab.show();
                    }
                });
            }
        });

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
                    if (e.target.tagName === 'BUTTON' || e.target.tagName === 'A' || e.target.closest('button') || e.target.closest('a')) {
                        return;
                    }
                    const link = this.querySelector('a');
                    if (link) {
                        window.location.href = link.href;
                    }
                });
            });
        });
    </script>
</body>
</html>