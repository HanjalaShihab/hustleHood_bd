<?php
session_start();
require_once 'config.php';

// Check if user is admin
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

// Handle admin actions
if ($_POST) {
    if (isset($_POST['make_admin'])) {
        makeAdmin($_POST['user_id']);
        $_SESSION['admin_message'] = "User promoted to admin successfully!";
    } elseif (isset($_POST['remove_admin'])) {
        removeAdmin($_POST['user_id']);
        $_SESSION['admin_message'] = "Admin privileges removed successfully!";
    } elseif (isset($_POST['delete_user'])) {
        // Prevent admin from deleting themselves
        if ($_POST['user_id'] != $_SESSION['user_id']) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_POST['user_id']]);
            $_SESSION['admin_message'] = "User deleted successfully!";
        } else {
            $_SESSION['admin_message'] = "You cannot delete your own account!";
        }
    }
    header("Location: admin.php");
    exit();
}

// Get data for dashboard
$users = getAllUsers();
$total_users = count($users);
$total_products = getTotalProducts();
$total_admins = 0;
foreach ($users as $user) {
    if ($user['role'] === 'admin') $total_admins++;
}

// Get REAL analytics data
$total_sales = getTotalSales();
$total_orders = getTotalOrders();
$pending_orders = getPendingOrders();
$user_trend = getUserRegistrationTrend();
$sales_trend = getSalesTrend();
$top_products = getTopProducts();
$recent_activities = getRecentActivities();
$low_stock_products = getLowStockProducts();

$admin_message = $_SESSION['admin_message'] ?? '';
unset($_SESSION['admin_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #000000;
            --secondary: #ff3a3a;
            --accent: #ffd700;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            min-height: 100vh;
            position: fixed;
            width: 250px;
            z-index: 1000;
            transition: transform 0.3s ease;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0 !important;
            }
        }
        
        @media (min-width: 769px) {
            .sidebar {
                transform: translateX(0) !important;
            }
            .main-content {
                margin-left: 250px;
            }
        }
        
        .sidebar .navbar-brand {
            color: white !important;
            font-weight: 900;
            font-size: 1.5rem;
            padding: 1rem;
            border-bottom: 1px solid #4a6572;
        }
        
        .sidebar .nav-link {
            color: #bdc3c7;
            padding: 0.8rem 1rem;
            margin: 0.2rem 0;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        
        .main-content {
            padding: 20px;
            transition: margin-left 0.3s ease;
        }
        
        .mobile-header {
            display: none;
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 1rem;
            position: sticky;
            top: 0;
            z-index: 999;
        }
        
        @media (max-width: 768px) {
            .mobile-header {
                display: flex;
                justify-content: between;
                align-items: center;
            }
        }
        
        .stat-card {
            border: none;
            border-radius: 10px;
            transition: transform 0.3s ease;
            margin-bottom: 20px;
            min-height: 120px;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.users { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .stat-card.products { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
        .stat-card.admins { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
        .stat-card.sales { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; }
        .stat-card.views { background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%); color: white; }
        .stat-card.orders { background: linear-gradient(135deg, #a1c4fd 0%, #c2e9fb 100%); color: white; }
        
        .admin-badge { background-color: #dc3545; }
        .user-badge { background-color: #28a745; }
        
        .btn-admin {
            background-color: #dc3545;
            color: white;
            border: none;
        }
        
        .btn-admin:hover {
            background-color: #c82333;
            color: white;
        }
        
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .dashboard-header {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .welcome-text {
            color: #2c3e50;
            font-weight: 600;
        }
        
        .section-title {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid var(--secondary);
        }
        
        .mobile-menu-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            padding: 0.5rem;
        }
        
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
        
        .overlay.show {
            display: block;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
        
        .activity-item {
            padding: 15px;
            border-left: 4px solid #007bff;
            background: #f8f9fa;
            margin-bottom: 10px;
            border-radius: 0 8px 8px 0;
        }
        
        .activity-item.success { border-left-color: #28a745; }
        .activity-item.warning { border-left-color: #ffc107; }
        .activity-item.danger { border-left-color: #dc3545; }
        
        /* Improved table for mobile */
        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.875rem;
            }
            .btn-group-sm .btn {
                padding: 0.25rem 0.5rem;
                font-size: 0.75rem;
            }
        }
        
        /* Stack stats cards on mobile */
        @media (max-width: 576px) {
            .stat-card .row {
                flex-direction: column;
                text-align: center;
            }
            .stat-card .col-auto {
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Header -->
    <div class="mobile-header">
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>
        <h5 class="mb-0 ms-3">Admin Dashboard</h5>
        <span class="badge admin-badge ms-auto">
            <i class="fas fa-crown me-1"></i>Admin
        </span>
    </div>

    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="text-center py-3">
        <a class="navbar-brand" href="index.php">Hustle<span style="color: var(--secondary)">Hood</span></a>
        </div>
        <nav class="nav flex-column p-3">
            <a class="nav-link active" href="admin.php">
                <i class="fas fa-tachometer-alt"></i>Dashboard
            </a>
            <a class="nav-link" href="#users">
                <i class="fas fa-users"></i>User Management
            </a>
            <a class="nav-link" href="admin_tasks/product_management.php">
                <i class="fas fa-boxes"></i>Product Management
            </a>
            <a class="nav-link" href="orders.php">
                <i class="fas fa-shopping-bag"></i>Order Management
            </a>
            <a class="nav-link" href="admin_newsletter.php">
                <i class="fas fa-newspaper"></i>Newsletter
            </a>
            <a class="nav-link" href="#analytics">
                <i class="fas fa-chart-bar"></i>Analytics
            </a>
            <a class="nav-link" href="../products.php">
                <i class="fas fa-store"></i>View Store
            </a>
            <a class="nav-link" href="../profile.php">
                <i class="fas fa-user-cog"></i>My Profile
            </a>
            <a class="nav-link" href="../logout.php">
                <i class="fas fa-sign-out-alt"></i>Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="row align-items-center">
                <div class="col">
                    <h2 class="welcome-text">Welcome back, <?php echo htmlspecialchars($_SESSION['user']['username']); ?>! 👋</h2>
                    <p class="text-muted mb-0">Here's what's happening with your store today.</p>
                </div>
                <div class="col-auto d-none d-md-block">
                    <span class="badge admin-badge fs-6 p-2">
                        <i class="fas fa-crown me-1"></i>Administrator
                    </span>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-5">
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card stat-card users">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="card-title">Total Users</h6>
                                <h4 class="mb-0"><?php echo $total_users; ?></h4>
                                <small class="opacity-75">
                                    <?php 
                                    $monthly_growth = count($user_trend) > 1 ? 
                                        round((end($user_trend)['count'] - reset($user_trend)['count']) / max(1, reset($user_trend)['count']) * 100) : 0;
                                    echo ($monthly_growth > 0 ? '+' : '') . $monthly_growth . '% growth';
                                    ?>
                                </small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-users fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card stat-card products">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="card-title">Products</h6>
                                <h4 class="mb-0"><?php echo $total_products; ?></h4>
                                <small class="opacity-75">
                                    <?php 
                                    $low_stock_count = count($low_stock_products);
                                    echo $low_stock_count . ' low stock';
                                    ?>
                                </small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-boxes fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card stat-card admins">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="card-title">Admins</h6>
                                <h4 class="mb-0"><?php echo $total_admins; ?></h4>
                                <small class="opacity-75">2 active</small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-crown fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card stat-card sales">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="card-title">Total Sales</h6>
                                <h4 class="mb-0">৳<?php echo number_format($total_sales, 2); ?></h4>
                                <small class="opacity-75">
                                    <?php 
                                    $sales_growth = count($sales_trend) > 1 ? 
                                        round((end($sales_trend)['amount'] - reset($sales_trend)['amount']) / max(1, reset($sales_trend)['amount']) * 100) : 0;
                                    echo ($sales_growth > 0 ? '+' : '') . $sales_growth . '% growth';
                                    ?>
                                </small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-dollar-sign fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card stat-card views">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="card-title">Total Orders</h6>
                                <h4 class="mb-0"><?php echo $total_orders; ?></h4>
                                <small class="opacity-75"><?php echo $pending_orders; ?> pending</small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-shopping-cart fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card stat-card orders">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="card-title">Completed</h6>
                                <h4 class="mb-0"><?php echo $total_orders - $pending_orders; ?></h4>
                                <small class="opacity-75">Orders delivered</small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-check-circle fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($admin_message): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="fas fa-check-circle me-2"></i><?php echo $admin_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Analytics Section -->
        <section id="analytics" class="mb-5">
            <div class="card">
                <div class="card-header bg-white">
                    <h4 class="section-title mb-0"><i class="fas fa-chart-bar me-2"></i>Store Analytics</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <h6><i class="fas fa-users me-2"></i>User Registration Trend</h6>
                            <div class="chart-container">
                                <canvas id="userRegistrationChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <h6><i class="fas fa-shopping-cart me-2"></i>Sales Overview</h6>
                            <div class="chart-container">
                                <canvas id="salesChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <h6><i class="fas fa-box me-2"></i>Product Performance</h6>
                            <div class="chart-container">
                                <canvas id="productPerformanceChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <h6><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alert</h6>
                            <div class="chart-container">
                                <canvas id="lowStockChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Recent Activity Section -->
        <section class="mb-5">
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h4 class="section-title mb-0"><i class="fas fa-history me-2"></i>Recent Activity</h4>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_activities)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No recent activities found</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($recent_activities as $activity): ?>
                                <div class="activity-item <?php echo $activity['type'] === 'order' ? 'success' : ''; ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo htmlspecialchars($activity['title']); ?></strong>
                                            <p class="mb-0 text-muted"><?php echo htmlspecialchars($activity['description']); ?></p>
                                            <small><?php echo formatDateForDisplay($activity['created_at']); ?></small>
                                        </div>
                                        <span class="badge bg-<?php echo $activity['type'] === 'order' ? 'success' : 'primary'; ?>">
                                            <?php echo ucfirst($activity['type']); ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h4 class="section-title mb-0"><i class="fas fa-fire me-2"></i>Top Performing Products</h4>
                        </div>
                        <div class="card-body">
                            <?php if (empty($top_products)): ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-box-open fa-2x text-muted mb-2"></i>
                                    <p class="text-muted small">No sales data available</p>
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($top_products as $product): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                            <small class="d-block text-muted"><?php echo $product['total_sold']; ?> units sold</small>
                                        </div>
                                        <span class="badge bg-success">৳<?php echo number_format($product['total_revenue'], 2); ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Low Stock Alert -->
                    <div class="card mt-4">
                        <div class="card-header bg-white">
                            <h4 class="section-title mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alert</h4>
                        </div>
                        <div class="card-body">
                            <?php if (empty($low_stock_products)): ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                    <p class="text-muted small">All products are well stocked</p>
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($low_stock_products as $product): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                            <small class="d-block text-muted">Only <?php echo $product['stock_quantity']; ?> left</small>
                                        </div>
                                        <span class="badge bg-warning">Low</span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- User Management Section -->
        <section id="users" class="mb-5">
            <div class="card">
                <div class="card-header bg-white">
                    <h4 class="section-title mb-0"><i class="fas fa-users me-2"></i>User Management</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th class="d-none d-md-table-cell">Email</th>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th class="d-none d-sm-table-cell">Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($user['username']); ?>
                                        <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                            <span class="badge bg-info">You</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d-none d-md-table-cell"><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $user['role'] === 'admin' ? 'admin-badge' : 'user-badge'; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td class="d-none d-sm-table-cell"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <?php if ($user['role'] === 'user'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="make_admin" class="btn btn-warning" title="Make Admin">
                                                    <i class="fas fa-user-plus"></i>
                                                    <span class="d-none d-sm-inline">Promote</span>
                                                </button>
                                            </form>
                                            <?php else: ?>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" name="remove_admin" class="btn btn-secondary" title="Remove Admin">
                                                        <i class="fas fa-user-minus"></i>
                                                        <span class="d-none d-sm-inline">Demote</span>
                                                    </button>
                                                </form>
                                                <?php else: ?>
                                                <button class="btn btn-outline-secondary" disabled title="This is you">
                                                    <i class="fas fa-user"></i>
                                                </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="delete_user" class="btn btn-danger" title="Delete User">
                                                    <i class="fas fa-trash"></i>
                                                    <span class="d-none d-sm-inline">Delete</span>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- Quick Actions Section -->
        <div class="row mb-5">
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-plus-circle fa-3x text-success mb-3"></i>
                        <h5>Add New Product</h5>
                        <p class="text-muted">Create a new product listing</p>
                        <a href="admin_tasks/add_product.php" class="btn btn-success">Add Product</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-chart-line fa-3x text-primary mb-3"></i>
                        <h5>View Reports</h5>
                        <p class="text-muted">Sales and analytics reports</p>
                        <button class="btn btn-primary" onclick="generateReport()">View Reports</button>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-cog fa-3x text-warning mb-3"></i>
                        <h5>Store Settings</h5>
                        <p class="text-muted">Configure store preferences</p>
                        <button class="btn btn-warning">Settings</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile menu functionality
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const mainContent = document.getElementById('mainContent');

        function toggleSidebar() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
            document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
        }

        mobileMenuBtn.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);

        // Close sidebar when clicking on a link (mobile)
        document.querySelectorAll('.sidebar .nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    toggleSidebar();
                }
                
                if (this.getAttribute('href').startsWith('#')) {
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });
        });

        // Smooth scrolling for sidebar links
        document.querySelectorAll('.sidebar .nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                if (this.getAttribute('href').startsWith('#')) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });
        });

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
                document.body.style.overflow = '';
            }
        });

        // Charts initialization with REAL data
        document.addEventListener('DOMContentLoaded', function() {
            // User Registration Chart
            const userCtx = document.getElementById('userRegistrationChart').getContext('2d');
            new Chart(userCtx, {
                type: 'line',
                data: {
                    labels: [<?php 
                        if (!empty($user_trend)) {
                            echo implode(',', array_map(function($item) { 
                                return "'" . $item['month'] . "'"; 
                            }, $user_trend));
                        } else {
                            echo "'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'";
                        }
                    ?>],
                    datasets: [{
                        label: 'New Users',
                        data: [<?php 
                            if (!empty($user_trend)) {
                                echo implode(',', array_map(function($item) { 
                                    return $item['count']; 
                                }, $user_trend));
                            } else {
                                echo "0,0,0,0,0,0";
                            }
                        ?>],
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // Sales Chart
            const salesCtx = document.getElementById('salesChart').getContext('2d');
            new Chart(salesCtx, {
                type: 'bar',
                data: {
                    labels: [<?php 
                        if (!empty($sales_trend)) {
                            echo implode(',', array_map(function($item) { 
                                return "'" . $item['month'] . "'"; 
                            }, $sales_trend));
                        } else {
                            echo "'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'";
                        }
                    ?>],
                    datasets: [{
                        label: 'Sales (৳)',
                        data: [<?php 
                            if (!empty($sales_trend)) {
                                echo implode(',', array_map(function($item) { 
                                    return $item['amount'] ?: 0; 
                                }, $sales_trend));
                            } else {
                                echo "0,0,0,0,0,0";
                            }
                        ?>],
                        backgroundColor: '#43e97b',
                        borderColor: '#38f9d7',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // Product Performance Chart
            const productCtx = document.getElementById('productPerformanceChart').getContext('2d');
            new Chart(productCtx, {
                type: 'bar',
                data: {
                    labels: [<?php 
                        if (!empty($top_products)) {
                            echo implode(',', array_map(function($item) { 
                                return "'" . substr($item['name'], 0, 15) . "'"; 
                            }, $top_products));
                        } else {
                            echo "'No Data'";
                        }
                    ?>],
                    datasets: [{
                        label: 'Units Sold',
                        data: [<?php 
                            if (!empty($top_products)) {
                                echo implode(',', array_map(function($item) { 
                                    return $item['total_sold']; 
                                }, $top_products));
                            } else {
                                echo "0";
                            }
                        ?>],
                        backgroundColor: [
                            '#667eea',
                            '#f093fb',
                            '#4facfe',
                            '#43e97b',
                            '#ff9a9e'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // Low Stock Chart
            const lowStockCtx = document.getElementById('lowStockChart').getContext('2d');
            new Chart(lowStockCtx, {
                type: 'doughnut',
                data: {
                    labels: [<?php 
                        if (!empty($low_stock_products)) {
                            echo implode(',', array_map(function($item) { 
                                return "'" . substr($item['name'], 0, 15) . "'"; 
                            }, $low_stock_products));
                        } else {
                            echo "'Well Stocked'";
                        }
                    ?>],
                    datasets: [{
                        data: [<?php 
                            if (!empty($low_stock_products)) {
                                echo implode(',', array_map(function($item) { 
                                    return $item['stock_quantity']; 
                                }, $low_stock_products));
                            } else {
                                echo "100";
                            }
                        ?>],
                        backgroundColor: [
                            '#ff9a9e',
                            '#fecfef',
                            '#a1c4fd',
                            '#c2e9fb',
                            '#667eea'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        });

        // Generate Report Function
        function generateReport() {
            alert('📊 Generating comprehensive analytics report...\nThis feature will export detailed store analytics in PDF format.');
            // Future implementation: Generate and download PDF report
        }
    </script>
</body>
</html>