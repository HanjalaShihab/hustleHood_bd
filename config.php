<?php
session_start();

date_default_timezone_set('Asia/Dhaka');

// Database configuration
define('DB_HOST', 'sql108.infinityfree.com');
define('DB_NAME', 'if0_40399320_hustlehood');
define('DB_USER', 'if0_40399320');
define('DB_PASS', 'bqBc1VgjTKWXzx4');

// Create database connection with error handling
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Try connecting without database name to test access
    try {
        $pdo_temp = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
        die("✅ Can connect to MySQL server, but database '" . DB_NAME . "' may not exist or be misspelled.");
    } catch (PDOException $e2) {
        die("❌ Cannot connect to MySQL server. Check your credentials.<br>Error: " . $e->getMessage());
    }
}

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ========== IMPROVED EMAIL TEMPLATE FUNCTION ==========
function buildEmailTemplate($subject, $message, $unsubscribe_link = null) {
    $domain = $_SERVER['HTTP_HOST'];
    $current_year = date('Y');
    
    // Sanitize message - allow safe HTML tags
    $allowed_tags = '<br><strong><em><p><ul><li><ol><h1><h2><h3><h4><h5><h6><span><div>';
    $sanitized_message = strip_tags($message, $allowed_tags);
    
    return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>" . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "</title>
            <style>
                /* Inline CSS for better email client compatibility */
                body { 
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                    line-height: 1.6; 
                    color: #333333; 
                    margin: 0; 
                    padding: 0; 
                    background: #f8f9fa;
                    -webkit-font-smoothing: antialiased;
                }
                .email-container {
                    max-width: 600px;
                    margin: 0 auto;
                    background: #ffffff;
                }
                .header { 
                    background: #2c3e50; 
                    color: #ffffff; 
                    padding: 30px 20px; 
                    text-align: center; 
                    border-bottom: 4px solid #e74c3c;
                }
                .content { 
                    padding: 40px 30px; 
                    background: #ffffff;
                }
                .footer { 
                    padding: 25px 20px; 
                    background: #f8f9fa; 
                    font-size: 12px; 
                    color: #6c757d; 
                    text-align: center; 
                    border-top: 1px solid #dee2e6;
                    line-height: 1.5;
                }
                .unsubscribe-link { 
                    color: #e74c3c; 
                    text-decoration: none; 
                    font-weight: 500;
                }
                .unsubscribe-link:hover {
                    text-decoration: underline;
                }
                .btn {
                    display: inline-block;
                    padding: 14px 28px;
                    background: #e74c3c;
                    color: #ffffff;
                    text-decoration: none;
                    border-radius: 5px;
                    margin: 15px 10px 15px 0;
                    font-weight: 600;
                    text-align: center;
                    border: none;
                    font-size: 14px;
                }
                .btn-outline {
                    background: transparent;
                    border: 2px solid #2c3e50;
                    color: #2c3e50;
                }
                .brand-name {
                    font-size: 28px;
                    font-weight: 700;
                    margin: 0;
                    letter-spacing: 1px;
                }
                .brand-tagline {
                    font-size: 14px;
                    opacity: 0.9;
                    margin: 8px 0 0 0;
                    font-weight: 300;
                }
                .message-content {
                    line-height: 1.7;
                    color: #495057;
                    font-size: 15px;
                }
                .physical-address {
                    font-size: 11px;
                    color: #6c757d;
                    margin-top: 10px;
                }
                @media only screen and (max-width: 600px) {
                    .content { 
                        padding: 30px 20px; 
                    }
                    .btn {
                        display: block;
                        margin: 10px 0;
                        text-align: center;
                    }
                }
            </style>
        </head>
        <body>
            <div class='email-container'>
                <div class='header'>
                    <h1 class='brand-name'>Hustle<span style='color: #e74c3c;'>Hood</span></h1>
                    <p class='brand-tagline'>Premium Streetwear</p>
                </div>
                <div class='content'>
                    <div class='message-content'>
                        {$sanitized_message}
                    </div>
                    <br>
                    <a href='https://{$domain}' class='btn'>Visit Our Store</a>
                    <a href='https://{$domain}/contact.php' class='btn btn-outline'>Contact Support</a>
                </div>
                <div class='footer'>
                    <p>HustleHood - Premium Streetwear Collection</p>
                    <p class='physical-address'>
                        123 Fashion District, Downtown<br>
                        City, State 10001<br>
                        United States
                    </p>
                    " . ($unsubscribe_link ? "
                    <p>You received this email because you subscribed to HustleHood newsletter.</p>
                    <p><a href='{$unsubscribe_link}' class='unsubscribe-link'>Unsubscribe from our mailing list</a></p>
                    " : "") . "
                    <p>&copy; {$current_year} HustleHood. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
    ";
}

// ========== IMPROVED ORDER EMAIL TEMPLATE FUNCTION ==========
function buildOrderEmailTemplate($subject, $message, $order_type = 'customer') {
    $domain = $_SERVER['HTTP_HOST'];
    $current_year = date('Y');
    
    // Sanitize message for order emails
    $allowed_tags = '<br><strong><em><p><ul><li><ol><table><tr><td><th><h1><h2><h3><h4><h5><h6><span><div>';
    $sanitized_message = strip_tags($message, $allowed_tags);
    
    $template = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <meta name='x-apple-disable-message-reformatting'>
        <title>" . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "</title>
        <style>
            body { 
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                line-height: 1.6; 
                color: #333333; 
                margin: 0; 
                padding: 0; 
                background: #f8f9fa;
                -webkit-font-smoothing: antialiased;
            }
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background: #ffffff;
            }
            .header { 
                background: #2c3e50; 
                color: #ffffff; 
                padding: 30px 20px; 
                text-align: center; 
                border-bottom: 4px solid #27ae60;
            }
            .content { 
                padding: 40px 30px; 
                background: #ffffff;
            }
            .footer { 
                padding: 25px 20px; 
                background: #f8f9fa; 
                font-size: 12px; 
                color: #6c757d; 
                text-align: center; 
                border-top: 1px solid #dee2e6;
            }
            .btn {
                display: inline-block;
                padding: 14px 28px;
                background: #27ae60;
                color: #ffffff;
                text-decoration: none;
                border-radius: 5px;
                margin: 15px 10px 15px 0;
                font-weight: 600;
                text-align: center;
                font-size: 14px;
            }
            .btn-outline {
                background: transparent;
                border: 2px solid #2c3e50;
                color: #2c3e50;
            }
            .brand-name {
                font-size: 28px;
                font-weight: 700;
                margin: 0;
                letter-spacing: 1px;
            }
            .brand-tagline {
                font-size: 14px;
                opacity: 0.9;
                margin: 8px 0 0 0;
                font-weight: 300;
            }
            .order-content {
                line-height: 1.7;
                color: #495057;
                font-size: 15px;
            }
            .physical-address {
                font-size: 11px;
                color: #6c757d;
                margin-top: 10px;
            }
            @media only screen and (max-width: 600px) {
                .content { 
                    padding: 30px 20px; 
                }
                .btn {
                    display: block;
                    margin: 10px 0;
                    text-align: center;
                }
            }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='header'>
                <h1 class='brand-name'>Hustle<span style='color: #e74c3c;'>Hood</span></h1>
                <p class='brand-tagline'>Order Confirmation</p>
            </div>
            <div class='content'>
                <div class='order-content'>
                    {$sanitized_message}
                </div>
                <br>
                <a href='https://{$domain}/user_orders.php' class='btn'>View Your Orders</a>
                <a href='https://{$domain}' class='btn btn-outline'>Continue Shopping</a>
            </div>
            <div class='footer'>
                <p>HustleHood - Premium Streetwear Collection</p>
                <p class='physical-address'>
                    123 Fashion District, Downtown<br>
                    City, State 10001<br>
                    United States
                </p>
                <p>&copy; {$current_year} HustleHood. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return $template;
}

// Cart functions
function getCartCount() {
    return array_sum($_SESSION['cart']);
}

// Authentication functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    // Return the user data from session instead of querying database every time
    return $_SESSION['user'] ?? null;
}

// Product URL functions
function getProductUrl($product) {
    if (isset($product['slug']) && !empty($product['slug'])) {
        return "product.php?slug=" . urlencode($product['slug']);
    } else {
        return "product.php?id=" . $product['id'];
    }
}

function getProductBySlug($slug) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE slug = ?");
        $stmt->execute([$slug]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error fetching product by slug: " . $e->getMessage());
        return null;
    }
}

// Product functions
function getProductById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error fetching product: " . $e->getMessage());
        return null;
    }
}

function getAllProducts($limit = null, $offset = 0) {
    global $pdo;
    try {
        if ($limit) {
            $stmt = $pdo->prepare("SELECT * FROM products ORDER BY created_at DESC LIMIT ? OFFSET ?");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->bindValue(2, $offset, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
        }
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching products: " . $e->getMessage());
        return [];
    }
}

function getProductsByCategory($category) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? ORDER BY created_at DESC");
        $stmt->execute([$category]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching products by category: " . $e->getMessage());
        return [];
    }
}

function getTotalProducts() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM products");
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error counting products: " . $e->getMessage());
        return 0;
    }
}

//admin
// Admin functions
function isAdmin() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
}

function getAllUsers() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT id, username, email, first_name, last_name, role, created_at FROM users ORDER BY created_at DESC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching users: " . $e->getMessage());
        return [];
    }
}

function makeAdmin($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
        return $stmt->execute([$user_id]);
    } catch (PDOException $e) {
        error_log("Error making user admin: " . $e->getMessage());
        return false;
    }
}

function removeAdmin($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ?");
        return $stmt->execute([$user_id]);
    } catch (PDOException $e) {
        error_log("Error removing admin: " . $e->getMessage());
        return false;
    }
}

// Order management functions
function getAllOrders() {
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT o.*, u.username, u.email, u.first_name, u.last_name 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            ORDER BY o.created_at DESC
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching orders: " . $e->getMessage());
        return [];
    }
}

function getOrderById($order_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT o.*, u.username, u.email, u.first_name, u.last_name 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?
        ");
        $stmt->execute([$order_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error fetching order: " . $e->getMessage());
        return null;
    }
}

function getOrderItems($order_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT oi.*, p.name, p.image_url 
            FROM order_items oi 
            LEFT JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching order items: " . $e->getMessage());
        return [];
    }
}

function updateOrderStatus($order_id, $status) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $order_id]);
    } catch (PDOException $e) {
        error_log("Error updating order status: " . $e->getMessage());
        return false;
    }
}

function deleteOrder($order_id) {
    global $pdo;
    try {
        // First delete order items
        $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmt->execute([$order_id]);
        
        // Then delete the order
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        return $stmt->execute([$order_id]);
    } catch (PDOException $e) {
        error_log("Error deleting order: " . $e->getMessage());
        return false;
    }
}

// Product management functions
function addProduct($name, $description, $price, $image_url, $category, $stock_quantity, $sizes = []) {
    global $pdo;
    try {
        // Convert sizes array to comma-separated string
        $sizes_string = !empty($sizes) ? implode(',', $sizes) : 'M,L,XL,XXL';
        
        $stmt = $pdo->prepare("
            INSERT INTO products (name, description, price, image_url, category, stock_quantity, sizes) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$name, $description, $price, $image_url, $category, $stock_quantity, $sizes_string]);
    } catch (PDOException $e) {
        error_log("Error adding product: " . $e->getMessage());
        return false;
    }
}

function updateProduct($id, $name, $description, $price, $image_url, $category, $stock_quantity, $sizes = []) {
    global $pdo;
    try {
        // Convert sizes array to comma-separated string
        $sizes_string = !empty($sizes) ? implode(',', $sizes) : 'M,L,XL,XXL';
        
        $stmt = $pdo->prepare("
            UPDATE products 
            SET name = ?, description = ?, price = ?, image_url = ?, category = ?, stock_quantity = ?, sizes = ? 
            WHERE id = ?
        ");
        return $stmt->execute([$name, $description, $price, $image_url, $category, $stock_quantity, $sizes_string, $id]);
    } catch (PDOException $e) {
        error_log("Error updating product: " . $e->getMessage());
        return false;
    }
}

function deleteProduct($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        error_log("Error deleting product: " . $e->getMessage());
        return false;
    }
}

function getProductCategories() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
        $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Debug logging
        error_log("Database categories: " . print_r($categories, true));
        
        // If no categories found, return default categories
        if (empty($categories)) {
            $categories = ['T-Shirt', 'Hoodie', 'Jacket', 'Pants', 'Accessories', 'Sweatshirt', 'Shorts'];
            error_log("Using default categories");
        }
        
        return $categories;
    } catch (PDOException $e) {
        error_log("Error fetching categories: " . $e->getMessage());
        // Return default categories on error
        return ['T-Shirt', 'Hoodie', 'Jacket', 'Pants', 'Accessories', 'Sweatshirt', 'Shorts'];
    }
}

function getProductsGroupedByCategory() {
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT * FROM products 
            WHERE category IS NOT NULL AND category != ''
            ORDER BY category, name
        ");
        $products = $stmt->fetchAll();
        
        // Group by category
        $grouped = [];
        foreach ($products as $product) {
            $category = $product['category'];
            if (!isset($grouped[$category])) {
                $grouped[$category] = [];
            }
            $grouped[$category][] = $product;
        }
        
        return $grouped;
    } catch (PDOException $e) {
        error_log("Error fetching products by category: " . $e->getMessage());
        return [];
    }
}

function getProductsWithFilters($category = null, $search = null, $sort = 'name') {
    global $pdo;
    
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];
    
    if ($category && $category !== 'all') {
        $sql .= " AND category = ?";
        $params[] = $category;
    }
    
    if ($search) {
        $sql .= " AND (name LIKE ? OR description LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    // Add sorting
    $valid_sorts = ['name', 'price', 'created_at', 'category'];
    $sort_field = in_array($sort, $valid_sorts) ? $sort : 'name';
    $sql .= " ORDER BY $sort_field ASC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching filtered products: " . $e->getMessage());
        return [];
    }
}

// Add this function to your config.php after the existing product functions
function getAllProductsForAdmin() {
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT * FROM products 
            ORDER BY created_at DESC
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching products for admin: " . $e->getMessage());
        return [];
    }
}

function getUserOrders($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT o.*, u.username, u.email, u.first_name, u.last_name 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching user orders: " . $e->getMessage());
        return [];
    }
}

// Cart helper functions
function getCartItems() {
    $cart_items = [];
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $cart_key => $quantity) {
            // Parse cart key to get product_id and size
            $parts = explode('_', $cart_key);
            $product_id = $parts[0];
            $size = $parts[1] ?? 'Not specified';
            
            $product = getProductById($product_id);
            if ($product) {
                $cart_items[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => $product['price'] * $quantity,
                    'size' => $size,
                    'cart_key' => $cart_key
                ];
            }
        }
    }
    return $cart_items;
}

function getCartTotal() {
    $total = 0;
    $cart_items = getCartItems();
    foreach ($cart_items as $item) {
        $total += $item['subtotal'];
    }
    return $total;
}

function clearCart() {
    $_SESSION['cart'] = [];
}

function isInCart($product_id, $size = '') {
    if ($size) {
        $cart_key = $product_id . '_' . $size;
        return isset($_SESSION['cart'][$cart_key]);
    }
    
    // Check if product exists in cart with any size
    foreach ($_SESSION['cart'] as $cart_key => $quantity) {
        $parts = explode('_', $cart_key);
        if ($parts[0] == $product_id) {
            return true;
        }
    }
    return false;
}

function getCartQuantity($product_id, $size = '') {
    if ($size) {
        $cart_key = $product_id . '_' . $size;
        return $_SESSION['cart'][$cart_key] ?? 0;
    }
    
    // Sum quantities for all sizes of this product
    $total = 0;
    foreach ($_SESSION['cart'] as $cart_key => $quantity) {
        $parts = explode('_', $cart_key);
        if ($parts[0] == $product_id) {
            $total += $quantity;
        }
    }
    return $total;
}

// Newsletter functions
function subscribeToNewsletter($email) {
    global $pdo;
    try {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM newsletter_subscribers WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            return "already_subscribed";
        }
        
        // Insert new subscriber
        $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (email, subscribed_at) VALUES (?, NOW())");
        $stmt->execute([$email]);
        return "success";
    } catch (PDOException $e) {
        error_log("Error subscribing to newsletter: " . $e->getMessage());
        return "error";
    }
}

function getAllNewsletterSubscribers() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM newsletter_subscribers ORDER BY subscribed_at DESC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching newsletter subscribers: " . $e->getMessage());
        return [];
    }
}

function getNewsletterSubscriberCount() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers");
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error counting newsletter subscribers: " . $e->getMessage());
        return 0;
    }
}

function deleteNewsletterSubscriber($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?");
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        error_log("Error deleting newsletter subscriber: " . $e->getMessage());
        return false;
    }
}

function unsubscribeFromNewsletter($email) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE email = ?");
        return $stmt->execute([$email]);
    } catch (PDOException $e) {
        error_log("Error unsubscribing from newsletter: " . $e->getMessage());
        return false;
    }
}

// ========== NEWSLETTER FUNCTION (SEPARATE) ==========
function sendBulkNewsletterBrevo($subject, $message) {
    global $pdo;
    
    $subscribers = getAllNewsletterSubscribers();
    $sent_count = 0;
    $failed_count = 0;
    $failed_emails = [];
    
    $brevo_api_key = getenv('BREVO_API_KEY') ?: 'YOUR_BREVO_API_KEY';
    $brevo_url = 'https://api.brevo.com/v3/smtp/email';
    
    foreach ($subscribers as $subscriber) {
        $to = $subscriber['email'];
        $unsubscribe_link = "https://" . $_SERVER['HTTP_HOST'] . "/unsubscribe.php?email=" . urlencode($to);
        $email_content = buildEmailTemplate($subject, $message, $unsubscribe_link);
        
        $email_data = [
            'sender' => [
                'name' => 'HustleHood',
                'email' => 'hanjalashihab1@gmail.com'
            ],
            'to' => [
                ['email' => $to, 'name' => 'Subscriber']
            ],
            'subject' => $subject,
            'htmlContent' => $email_content,
            'headers' => [
                'List-Unsubscribe' => '<' . $unsubscribe_link . '>'
            ]
        ];
        
        $ch = curl_init($brevo_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($email_data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . $brevo_api_key
        ]);
        
        $response = curl_exec($ch);
        $curl_error = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($curl_error) {
            $failed_count++;
            $failed_emails[] = $to;
            error_log("cURL Error for $to: $curl_error");
            continue;
        }
        
        $response_data = json_decode($response, true);
        
        if ($http_code === 201) {
            $sent_count++;
        } else {
            $failed_count++;
            $failed_emails[] = $to;
            error_log("Brevo API Error for $to: HTTP $http_code - $response");
        }
        
        usleep(200000); // 0.2s delay
    }
    
    return [
        'sent' => $sent_count,
        'failed' => $failed_count,
        'failed_emails' => $failed_emails,
        'total' => count($subscribers)
    ];
}

// ========== ORDER EMAIL FUNCTION (SEPARATE) ==========
function sendOrderEmailBrevo($to, $subject, $message, $recipientName = 'Customer', $order_type = 'customer') {

    $brevo_api_key = getenv('BREVO_API_KEY') ?: 'YOUR_BREVO_API_KEY'; // <-- do NOT share this
    $brevo_url = 'https://api.brevo.com/v3/smtp/email';

    $message = nl2br($message);
    $email_content = buildOrderEmailTemplate($subject, $message, $order_type);

    $email_data = [
        'sender' => [
            'name' => 'HustleHood',
            'email' => 'hustlehoodbd@gmail.com' // Best practice
        ],
        'to' => [
            [
                'email' => $to,
                'name' => $recipientName
            ]
        ],
        'subject' => $subject,
        'htmlContent' => $email_content,
        'headers' => [
            'X-Sender-Domain' => 'hustlehood.gt.tc', // Your actual domain
            'List-Unsubscribe' => '<https://hustlehood.gt.tc/unsubscribe>'
        ]
    ];

    $ch = curl_init($brevo_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($email_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'accept: application/json',
        'content-type: application/json',
        'api-key: ' . $brevo_api_key
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($http_code === 201) {
        return true;
    } else {
        error_log("Brevo Order Email Error for $to: HTTP $http_code - $response - cURL Error: $curl_error");
        return false;
    }
}

// Add this function to config.php after the existing functions
function formatDateForDisplay($date_string, $format = 'M j, Y g:i A') {
    try {
        $date = new DateTime($date_string);
        $date->setTimezone(new DateTimeZone('Asia/Dhaka'));
        return $date->format($format);
    } catch (Exception $e) {
        error_log("Date formatting error: " . $e->getMessage());
        return date($format, strtotime($date_string));
    }
}

// Add these functions to config.php after existing product functions

// Size management functions
function getAvailableSizes() {
    return ['M', 'L', 'XL', 'XXL'];
}

function getProductSizes($product_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT sizes FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product && !empty($product['sizes'])) {
            // If sizes are stored as comma-separated string
            return explode(',', $product['sizes']);
        }
        
        // Default sizes if none specified
        return ['M', 'L', 'XL', 'XXL'];
    } catch (PDOException $e) {
        error_log("Error getting product sizes: " . $e->getMessage());
        return ['M', 'L', 'XL', 'XXL']; // Default fallback
    }
}

function updateProductSizeQuantity($product_id, $size, $quantity) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO product_sizes (product_id, size, quantity) 
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = ?
        ");
        return $stmt->execute([$product_id, $size, $quantity, $quantity]);
    } catch (PDOException $e) {
        error_log("Error updating product size quantity: " . $e->getMessage());
        return false;
    }
}

// Review management functions
function addProductReview($product_id, $user_id, $rating, $comment) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO product_reviews (product_id, user_id, rating, comment) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$product_id, $user_id, $rating, $comment]);
    } catch (PDOException $e) {
        error_log("Error adding product review: " . $e->getMessage());
        return false;
    }
}

// Add this function to get replies for REVIEWS
function getReviewReplies($review_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT cr.*, u.username, u.first_name, u.last_name 
            FROM comment_replies cr 
            LEFT JOIN users u ON cr.user_id = u.id 
            WHERE cr.comment_id = ? 
            ORDER BY cr.created_at ASC
        ");
        $stmt->execute([$review_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching review replies: " . $e->getMessage());
        return [];
    }
}

function getProductReviews($product_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT pr.*, u.username, u.first_name, u.last_name 
            FROM product_reviews pr 
            LEFT JOIN users u ON pr.user_id = u.id 
            WHERE pr.product_id = ? 
            ORDER BY pr.created_at DESC
        ");
        $stmt->execute([$product_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching product reviews: " . $e->getMessage());
        return [];
    }
}

function getProductAverageRating($product_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT AVG(rating) as average_rating, COUNT(*) as review_count 
            FROM product_reviews 
            WHERE product_id = ?
        ");
        $stmt->execute([$product_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error calculating average rating: " . $e->getMessage());
        return ['average_rating' => 0, 'review_count' => 0];
    }
}

function hasUserReviewedProduct($product_id, $user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT id FROM product_reviews 
            WHERE product_id = ? AND user_id = ?
        ");
        $stmt->execute([$product_id, $user_id]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        error_log("Error checking user review: " . $e->getMessage());
        return false;
    }
}

// Comments management functions
function addProductComment($product_id, $user_id, $comment) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO product_comments (product_id, user_id, comment) 
            VALUES (?, ?, ?)
        ");
        return $stmt->execute([$product_id, $user_id, $comment]);
    } catch (PDOException $e) {
        error_log("Error adding product comment: " . $e->getMessage());
        return false;
    }
}

function getProductComments($product_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT pc.*, u.username, u.first_name, u.last_name 
            FROM product_comments pc 
            LEFT JOIN users u ON pc.user_id = u.id 
            WHERE pc.product_id = ? 
            ORDER BY pc.created_at DESC
        ");
        $stmt->execute([$product_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching product comments: " . $e->getMessage());
        return [];
    }
}

function getCommentReplies($comment_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT cr.*, u.username, u.first_name, u.last_name 
            FROM comment_replies cr 
            LEFT JOIN users u ON cr.user_id = u.id 
            WHERE cr.comment_id = ? 
            ORDER BY cr.created_at ASC
        ");
        $stmt->execute([$comment_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching comment replies: " . $e->getMessage());
        return [];
    }
}

function addCommentReply($comment_id, $user_id, $reply) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO comment_replies (comment_id, user_id, reply) 
            VALUES (?, ?, ?)
        ");
        return $stmt->execute([$comment_id, $user_id, $reply]);
    } catch (PDOException $e) {
        error_log("Error adding comment reply: " . $e->getMessage());
        return false;
    }
}

// Add this function to handle cart operations with sizes
function addToCartWithSize($product_id, $quantity, $size = '') {
    if ($quantity <= 0) {
        return false;
    }
    
    $cart_key = $product_id . ($size ? '_' . $size : '');
    
    if (isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key] += $quantity;
    } else {
        $_SESSION['cart'][$cart_key] = $quantity;
    }
    
    return true;
}

function removeFromCartWithSize($product_id, $size = '') {
    $cart_key = $product_id . ($size ? '_' . $size : '');
    
    if (isset($_SESSION['cart'][$cart_key])) {
        unset($_SESSION['cart'][$cart_key]);
        return true;
    }
    
    return false;
}

function updateCartQuantityWithSize($product_id, $quantity, $size = '') {
    $cart_key = $product_id . ($size ? '_' . $size : '');
    
    if ($quantity <= 0) {
        return removeFromCartWithSize($product_id, $size);
    }
    
    if (isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key] = $quantity;
        return true;
    }
    
    return false;
}

// Add this function to check if product has size variations
function productHasSizes($product_id) {
    $sizes = getProductSizes($product_id);
    return !empty($sizes) && count($sizes) > 0;
}

// Add this function to get cart items with size information for display
function getCartItemsWithSizes() {
    $cart_items = [];
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $cart_key => $quantity) {
            // Parse cart key to get product_id and size
            $parts = explode('_', $cart_key);
            $product_id = $parts[0];
            $size = $parts[1] ?? 'Not specified';
            
            $product = getProductById($product_id);
            if ($product) {
                $subtotal = $product['price'] * $quantity;
                $available_sizes = getProductSizes($product_id);
                
                $cart_items[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                    'size' => $size,
                    'cart_key' => $cart_key,
                    'available_sizes' => $available_sizes
                ];
            }
        }
    }
    return $cart_items;
}


// Add this function to handle image paths properly
function getProductImageUrl($image_url) {
    if (empty($image_url)) {
        return 'https://via.placeholder.com/500x500?text=No+Image';
    }
    
    // If it's already a full URL, return as is
    if (strpos($image_url, 'http') === 0) {
        return $image_url;
    }
    
    // If it's a relative upload path, make it absolute from root
    if (strpos($image_url, 'uploads/') === 0) {
        return '../' . $image_url;
    }
    
    // Default fallback
    return $image_url;
}

// ========== ANALYTICS FUNCTIONS ==========

// Get total sales amount
function getTotalSales() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT SUM(total_amount) as total_sales FROM orders WHERE status = 'completed'");
        $result = $stmt->fetch();
        return $result['total_sales'] ? (float)$result['total_sales'] : 0;
    } catch (PDOException $e) {
        error_log("Error fetching total sales: " . $e->getMessage());
        return 0;
    }
}

// Get total orders count
function getTotalOrders() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total_orders FROM orders");
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error counting orders: " . $e->getMessage());
        return 0;
    }
}

// Get pending orders count
function getPendingOrders() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as pending_orders FROM orders WHERE status = 'pending'");
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error counting pending orders: " . $e->getMessage());
        return 0;
    }
}

// Get user registration trend (last 6 months)
function getUserRegistrationTrend() {
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT 
                DATE_FORMAT(created_at, '%b') as month,
                COUNT(*) as count
            FROM users 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%b')
            ORDER BY MIN(created_at) ASC
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching user registration trend: " . $e->getMessage());
        return [];
    }
}

// Get sales trend (last 6 months)
function getSalesTrend() {
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT 
                DATE_FORMAT(created_at, '%b') as month,
                SUM(total_amount) as amount
            FROM orders 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) 
            AND status = 'completed'
            GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%b')
            ORDER BY MIN(created_at) ASC
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching sales trend: " . $e->getMessage());
        return [];
    }
}

// Get top performing products
function getTopProducts() {
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT 
                p.name,
                p.image_url,
                SUM(oi.quantity) as total_sold,
                SUM(oi.quantity * oi.unit_price) as total_revenue
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            JOIN orders o ON oi.order_id = o.id
            WHERE o.status = 'completed'
            GROUP BY p.id, p.name, p.image_url
            ORDER BY total_sold DESC
            LIMIT 5
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching top products: " . $e->getMessage());
        return [];
    }
}

// Get recent activities
function getRecentActivities() {
    global $pdo;
    try {
        // Combine recent orders, user registrations, and product updates
        $activities = [];
        
        // Recent orders
        $stmt = $pdo->query("
            SELECT 
                'order' as type,
                id,
                CONCAT('New order #', id) as title,
                CONCAT('Order total: ৳', total_amount) as description,
                created_at
            FROM orders 
            ORDER BY created_at DESC 
            LIMIT 3
        ");
        $orders = $stmt->fetchAll();
        
        // Recent user registrations
        $stmt = $pdo->query("
            SELECT 
                'user' as type,
                id,
                CONCAT('New user: ', username) as title,
                CONCAT('Email: ', email) as description,
                created_at
            FROM users 
            ORDER BY created_at DESC 
            LIMIT 3
        ");
        $users = $stmt->fetchAll();
        
        // Combine and sort by date
        $activities = array_merge($orders, $users);
        usort($activities, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        return array_slice($activities, 0, 5);
    } catch (PDOException $e) {
        error_log("Error fetching recent activities: " . $e->getMessage());
        return [];
    }
}

// Get low stock products
function getLowStockProducts() {
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT name, stock_quantity 
            FROM products 
            WHERE stock_quantity > 0 AND stock_quantity <= 10
            ORDER BY stock_quantity ASC
            LIMIT 5
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching low stock products: " . $e->getMessage());
        return [];
    }
}

?>