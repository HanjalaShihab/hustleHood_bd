<?php
session_start();
require_once 'config.php'; // Include config to use isAdmin() function

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user = $_SESSION['user'];

// Handle profile updates
$update_success = false;
$update_error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    
    // Basic validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($username)) {
        $update_error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $update_error = "Please enter a valid email address.";
    } else {
        // Check if username or email already exists (excluding current user)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->execute([$username, $email, $user['id']]);
        
        if ($stmt->rowCount() > 0) {
            $update_error = "Username or email already exists.";
        } else {
            // Update user profile
            $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, username = ? WHERE id = ?");
            if ($stmt->execute([$first_name, $last_name, $email, $username, $user['id']])) {
                // Update session data
                $_SESSION['user']['first_name'] = $first_name;
                $_SESSION['user']['last_name'] = $last_name;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['username'] = $username;
                $user = $_SESSION['user']; // Refresh user data
                $update_success = "Profile updated successfully!";
            } else {
                $update_error = "Failed to update profile. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - HustleHood</title>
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
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f8f9fa;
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
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary) 0%, #333 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        
        .profile-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: var(--secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            margin: 0 auto 1rem;
        }
        
        .admin-avatar {
            background: #dc3545;
        }
        
        .btn-hustle {
            background-color: var(--secondary);
            color: white;
            padding: 10px 25px;
            border-radius: 0;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        
        .btn-hustle:hover {
            background-color: var(--accent);
            color: var(--primary);
        }
        
        .btn-edit {
            background-color: #28a745;
            color: white;
            padding: 8px 20px;
            border-radius: 5px;
            font-weight: 600;
        }
        
        .btn-edit:hover {
            background-color: #218838;
            color: white;
        }
        
        .btn-admin {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-admin:hover {
            background-color: #c82333;
            color: white;
        }
        
        .admin-badge {
            background-color: #dc3545;
            font-size: 0.8rem;
            margin-left: 5px;
        }
        
        .admin-features {
            border-left: 4px solid #dc3545;
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
        }
        
        .edit-form {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .profile-info-row {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .profile-info-row:last-child {
            border-bottom: none;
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
                        <a class="nav-link" href="cart.php">Cart</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user me-1"></i> 
                            <?php echo htmlspecialchars($user['username']); ?>
                            <?php if (isAdmin()): ?>
                                <span class="badge admin-badge">Admin</span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="userDropdown">
                            <?php if (isAdmin()): ?>
                            <li><a class="dropdown-item" href="admin.php"><i class="fas fa-cog me-2"></i>Admin Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item active" href="profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo isAdmin() ? 'orders.php' : 'user_orders.php'; ?>">
    <i class="fas fa-shopping-bag me-2"></i>
    <?php echo isAdmin() ? 'Order Management' : 'My Orders'; ?>
</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Profile Header -->
    <section class="profile-header <?php echo isAdmin() ? 'admin-header' : ''; ?>">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-2 text-center">
                    <div class="profile-avatar <?php echo isAdmin() ? 'admin-avatar' : ''; ?>">
                        <span class="bg-success text-white p-3 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 100px; height: 100px">
                             <i class="fas fa-user"></i>
                        </span>
                    </div>
                </div>
                <div class="col-md-10">
                    <h1 class="display-5">
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                        <?php if (isAdmin()): ?>
                            <span class="badge bg-light text-dark ms-2"><i class="fas fa-crown me-1"></i>Administrator</span>
                        <?php endif; ?>
                    </h1>
                    <p class="lead mb-0">@<?php echo htmlspecialchars($user['username']); ?></p>
                    <p class="mb-0">
                        <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($user['email']); ?>
                        <?php if (isAdmin()): ?>
                            <span class="badge bg-warning text-dark ms-2"><i class="fas fa-shield-alt me-1"></i>Full Access</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Profile Content -->
    <section class="profile-content">
        <div class="container">
            <!-- Success/Error Messages -->
            <?php if ($update_success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $update_success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($update_error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $update_error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card profile-card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h4 class="mb-0"><i class="fas fa-user-circle me-2"></i>Profile Information</h4>
                            <button type="button" class="btn btn-edit" data-bs-toggle="collapse" data-bs-target="#editProfileForm">
                                <i class="fas fa-edit me-1"></i>Edit Profile
                            </button>
                        </div>
                        <div class="card-body">
                            <!-- Edit Profile Form (Collapsible) -->
                            <div class="collapse edit-form" id="editProfileForm">
                                <h5 class="mb-3"><i class="fas fa-user-edit me-2"></i>Edit Your Information</h5>
                                <form method="POST" action="">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="first_name" class="form-label">First Name</label>
                                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="last_name" class="form-label">Last Name</label>
                                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                                   value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username</label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" name="update_profile" class="btn btn-hustle">
                                            <i class="fas fa-save me-1"></i>Save Changes
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editProfileForm">
                                            Cancel
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <!-- Profile Information Display -->
                            <div class="profile-info-row">
                                <div class="row">
                                    <div class="col-sm-4"><strong>Username:</strong></div>
                                    <div class="col-sm-8">
                                        <?php echo htmlspecialchars($user['username']); ?>
                                        <?php if (isAdmin()): ?>
                                            <span class="badge admin-badge ms-2">Admin Account</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="profile-info-row">
                                <div class="row">
                                    <div class="col-sm-4"><strong>Email:</strong></div>
                                    <div class="col-sm-8"><?php echo htmlspecialchars($user['email']); ?></div>
                                </div>
                            </div>
                            <div class="profile-info-row">
                                <div class="row">
                                    <div class="col-sm-4"><strong>Full Name:</strong></div>
                                    <div class="col-sm-8"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                </div>
                            </div>
                            <div class="profile-info-row">
                                <div class="row">
                                    <div class="col-sm-4"><strong>Account Type:</strong></div>
                                    <div class="col-sm-8">
                                        <?php if (isAdmin()): ?>
                                            <span class="badge bg-danger">Administrator</span>
                                            <small class="text-muted ms-2">Full system access</small>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Standard User</span>
                                            <small class="text-muted ms-2">Shopping access only</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="profile-info-row">
                                <div class="row">
                                    <div class="col-sm-4"><strong>Member Since:</strong></div>
                                    <div class="col-sm-8">
                                         <?php 
                                         // Get the actual registration date from the database
                                         if (isset($user['created_at'])) {
                                             $registration_date = date('F j, Y', strtotime($user['created_at']));
                                             echo $registration_date;
                                         } else {
                                             // Fallback if created_at doesn't exist
                                             echo "November 15, 2025"; // Replace with actual date if known
                                         }
                                         ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Features Section -->
                    <?php if (isAdmin()): ?>
                    <div class="card profile-card admin-features">
                        <div class="card-header bg-white">
                            <h4 class="mb-0 text-danger"><i class="fas fa-crown me-2"></i>Administrator Tools</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100 border-danger">
                                        <div class="card-body text-center">
                                            <i class="fas fa-users fa-2x text-danger mb-3"></i>
                                            <h5>User Management</h5>
                                            <p class="text-muted">Manage all users and permissions</p>
                                            <a href="admin.php" class="btn btn-admin btn-sm">Go to User Management</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100 border-danger">
                                        <div class="card-body text-center">
                                            <i class="fas fa-boxes fa-2x text-danger mb-3"></i>
                                            <h5>Product Management</h5>
                                            <p class="text-muted">Add, edit, or remove products</p>
                                            <a href="admin_tasks/product_management.php" class="btn btn-admin btn-sm">Manage Products</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100 border-danger">
                                        <div class="card-body text-center">
                                            <i class="fas fa-chart-bar fa-2x text-danger mb-3"></i>
                                            <h5>Sales Analytics</h5>
                                            <p class="text-muted">View sales reports and analytics</p>
                                            <a href="#" class="btn btn-admin btn-sm">View Reports</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100 border-danger">
                                        <div class="card-body text-center">
                                            <i class="fas fa-cog fa-2x text-danger mb-3"></i>
                                            <h5>System Settings</h5>
                                            <p class="text-muted">Configure store settings</p>
                                            <a href="#" class="btn btn-admin btn-sm">Settings</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-lg-4">
                    <div class="card profile-card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="products.php" class="btn btn-outline-primary">
                                    <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                                </a>
                                <a class="btn btn-outline-dark" href="<?php echo isAdmin() ? 'orders.php' : 'user_orders.php'; ?>">
                                    <i class="fas fa-shopping-bag me-2"></i>
                                <?php echo isAdmin() ? 'Order Management' : 'My Orders'; ?>
                                </a>
                                <?php if (isAdmin()): ?>
                                <a href="admin.php" class="btn btn-admin">
                                    <i class="fas fa-cog me-2"></i>Admin Dashboard
                                </a>
                                <?php endif; ?>
                                <a href="logout.php" class="btn btn-outline-danger">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card profile-card mt-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Account Stats</h5>
                        </div>
                        <div class="card-body">
                            <div class="text-center">
                                <h3>0</h3>
                                <p class="text-muted">Orders Placed</p>
                            </div>
                            <div class="text-center mt-3">
                                <h3>$0.00</h3>
                                <p class="text-muted">Total Spent</p>
                            </div>
                            <?php if (isAdmin()): ?>
                            <hr>
                            <div class="text-center mt-3">
                                <h3 class="text-danger">Admin</h3>
                                <p class="text-muted">Privileged Access</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5">
        <div class="container py-4">
            <div class="row">
                <div class="col-12 text-center">
                    <p class="mb-0">&copy; 2025 HustleHood. All rights reserved.</p>
                    <?php if (isAdmin()): ?>
                    <small class="text-muted">Logged in as Administrator</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>