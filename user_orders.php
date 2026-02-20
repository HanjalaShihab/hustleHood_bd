<?php
session_start();
require_once 'config.php';

// Check if user is logged in (but doesn't need to be admin)
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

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

// Get orders for the current user only
$user_id = $_SESSION['user_id'];
$user_orders = getUserOrders($user_id);

// Status colors for badges
$status_colors = [
    'pending' => 'bg-warning',
    'processing' => 'bg-info',
    'shipped' => 'bg-primary',
    'delivered' => 'bg-success',
    'cancelled' => 'bg-danger'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - HustleHood</title>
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
        
        .status-badge { font-size: 0.8rem; }
        .order-card { border-left: 4px solid #007bff; }
        .order-card.pending { border-left-color: #ffc107; }
        .order-card.processing { border-left-color: #17a2b8; }
        .order-card.shipped { border-left-color: #007bff; }
        .order-card.delivered { border-left-color: #28a745; }
        .order-card.cancelled { border-left-color: #dc3545; }
        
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
                        <a class="nav-link" href="cart.php">
                            Cart <span class="badge bg-secondary"><?php echo getCartCount(); ?></span>
                        </a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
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
                            <li><a class="dropdown-item active" href="<?php echo isAdmin() ? 'orders.php' : 'user_orders.php'; ?>">
                                <i class="fas fa-shopping-bag me-2"></i>
                                <?php echo isAdmin() ? 'Order Management' : 'My Orders'; ?>
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item ms-lg-3">
                        <button class="btn btn-outline-custom me-2" data-bs-toggle="modal" data-bs-target="#authModal">Login</button>
                    </li>
                    <li class="nav-item">
                        <button class="btn btn-hustle" data-bs-toggle="modal" data-bs-target="#authModal">Register</button>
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
    <?php endif; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-shopping-bag me-2"></i>My Orders</h1>
                    <span class="badge bg-primary fs-6"><?php echo count($user_orders); ?> Orders</span>
                </div>

                <?php if (count($user_orders) > 0): ?>
                    <?php foreach ($user_orders as $order): ?>
                    <div class="card order-card mb-4 <?php echo $order['status']; ?>">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0">Order #<?php echo $order['order_number']; ?></h5>
                                <small class="text-muted">Placed on <?php echo formatDateForDisplay($order['created_at']); ?></small>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="badge status-badge <?php echo $status_colors[$order['status']]; ?> me-2">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#orderDetails<?php echo $order['id']; ?>">
                                    <i class="fas fa-eye"></i> Details
                                </button>
                            </div>
                        </div>
                        
                        <div class="collapse" id="orderDetails<?php echo $order['id']; ?>">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Order Information</h6>
                                        <p class="mb-1"><strong>Order Number:</strong> <?php echo $order['order_number']; ?></p>
                                        <p class="mb-1"><strong>Total Amount:</strong> <?php echo number_format($order['total_amount'], 2); ?>Tk</p>
                                        <p class="mb-1"><strong>Status:</strong> 
                                            <span class="badge <?php echo $status_colors[$order['status']]; ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Shipping Information</h6>
                                        <?php if ($order['shipping_address']): ?>
                                        <p class="mb-1"><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                                        <?php endif; ?>
                                        <?php if ($order['customer_notes']): ?>
                                        <p class="mb-1"><strong>Notes:</strong> <?php echo htmlspecialchars($order['customer_notes']); ?></p>
                                        <?php endif; ?>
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
                        <h3>No Orders Yet</h3>
                        <p class="text-muted">You haven't placed any orders yet.</p>
                        <a href="products.php" class="btn btn-hustle">Start Shopping</a>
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