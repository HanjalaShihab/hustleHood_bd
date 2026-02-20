<?php
session_start();
require_once '../config.php';

// Redirect if cart is empty or user not logged in
if (!isLoggedIn()) {
    header("Location: cart.php");
    exit();
}

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

// Get cart items with size information
$cart_items = [];
$cart_total = 0;
$item_count = 0;

foreach ($_SESSION['cart'] as $cart_key => $quantity) {
    // Parse cart key to get product_id and size
    $parts = explode('_', $cart_key);
    $product_id = $parts[0];
    $size = $parts[1] ?? 'Not specified';
    
    $product = getProductById($product_id);
    if ($product) {
        $subtotal = $product['price'] * $quantity;
        $cart_items[] = [
            'product' => $product,
            'quantity' => $quantity,
            'subtotal' => $subtotal,
            'size' => $size,
            'cart_key' => $cart_key
        ];
        $cart_total += $subtotal;
        $item_count += $quantity;
    }
}

// =====================
// HANDLE CHECKOUT
// =====================
if ($_POST) {
    $order_number = 'HH' . date('YmdHis') . mt_rand(100, 999);

    $user_id = $_SESSION['user_id'];
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';
    $country = $_POST['country'] ?? '';
    $shipping_address = $_POST['shipping_address'] ?? '';
    $customer_notes = $_POST['customer_notes'] ?? '';

    try {
        $pdo->beginTransaction();

        // Insert order with customer information
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, order_number, total_amount, phone_number, country, shipping_address, customer_notes, customer_first_name, customer_last_name, customer_email) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id, 
            $order_number, 
            $cart_total, 
            $phone_number, 
            $country, 
            $shipping_address, 
            $customer_notes,
            $first_name,
            $last_name,
            $email
        ]);
        $order_id = $pdo->lastInsertId();

        // Insert order items and update stock
        foreach ($cart_items as $item) {
            $product = $item['product'];
            $quantity = $item['quantity'];
            $size = $item['size'];

            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price, size) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$order_id, $product['id'], $quantity, $product['price'], $size]);

            $stmt = $pdo->prepare("
                UPDATE products 
                SET stock_quantity = stock_quantity - ? 
                WHERE id = ? AND stock_quantity >= ?
            ");
            $stmt->execute([$quantity, $product['id'], $quantity]);
        }

        $pdo->commit();

        // =====================
        // SEND EMAIL NOTIFICATIONS USING BREVO
        // =====================
        
        // Build order details for CUSTOMER email
        $customer_order_details = "Hello " . $first_name . "!\n\n";
        $customer_order_details .= "Thank you for your order at HustleHood! Your order has been received and is being processed.\n\n";
        $customer_order_details .= "ORDER SUMMARY:\n";
        $customer_order_details .= "Order Number: $order_number\n";
        $customer_order_details .= "Order Date: " . date('F j, Y g:i A') . "\n";
        $customer_order_details .= "Shipping Address: $shipping_address, $country\n";
        $customer_order_details .= "Phone: $phone_number\n\n";
        
        $customer_order_details .= "ORDER ITEMS:\n";
        foreach ($cart_items as $item) {
            $product = $item['product'];
            $customer_order_details .= "• {$product['name']}\n";
            $customer_order_details .= "  Size: {$item['size']}\n";
            $customer_order_details .= "  Quantity: {$item['quantity']} × " . number_format($product['price'], 2) . "Tk\n";
            $customer_order_details .= "  Subtotal: " . number_format($item['subtotal'], 2) . "Tk\n\n";
        }
        $customer_order_details .= "TOTAL AMOUNT: " . number_format($cart_total, 2) . "Tk\n\n";
        
        if (!empty($customer_notes)) {
            $customer_order_details .= "Your Notes: $customer_notes\n\n";
        }
        
        $customer_order_details .= "We'll contact you shortly to confirm delivery details.\n\n";
        $customer_order_details .= "You can track your order status by logging into your account at any time.\n\n";
        $customer_order_details .= "Thank you for choosing HustleHood!\n\n";
        $customer_order_details .= "Best regards,\n";
        $customer_order_details .= "HustleHood Team";

        // Build order details for ADMIN email
        $admin_order_details = "🛍️ NEW ORDER RECEIVED!\n\n";
        $admin_order_details .= "ORDER DETAILS:\n";
        $admin_order_details .= "Order Number: $order_number\n";
        $admin_order_details .= "Order Date: " . date('F j, Y g:i A') . "\n";
        $admin_order_details .= "Customer: " . $first_name . " " . $last_name . "\n";
        $admin_order_details .= "Email: " . $email . "\n";
        $admin_order_details .= "Phone: $phone_number\n";
        $admin_order_details .= "Country: $country\n";
        $admin_order_details .= "Shipping Address: $shipping_address\n";
        
        if (!empty($customer_notes)) {
            $admin_order_details .= "Customer Notes: $customer_notes\n";
        }
        
        $admin_order_details .= "\nORDER ITEMS:\n";
        foreach ($cart_items as $item) {
            $product = $item['product'];
            $admin_order_details .= "• {$product['name']} (ID: {$product['id']})\n";
            $admin_order_details .= "  Size: {$item['size']}\n";
            $admin_order_details .= "  Quantity: {$item['quantity']}\n";
            $admin_order_details .= "  Price: " . number_format($product['price'], 2) . "Tk each\n";
            $admin_order_details .= "  Subtotal: " . number_format($item['subtotal'], 2) . "Tk\n\n";
        }
        $admin_order_details .= "TOTAL AMOUNT: " . number_format($cart_total, 2) . "Tk\n\n";
        
        $admin_order_details .= "ACTION REQUIRED:\n";
        $admin_order_details .= "• Contact customer to confirm order\n";
        $admin_order_details .= "• Prepare items for shipping\n";
        $admin_order_details .= "• Update order status in admin panel\n\n";
        $admin_order_details .= "Please process this order as soon as possible.";

        // 1. Send email to CUSTOMER using the new function from config.php
        $customer_name = $first_name . ' ' . $last_name;
        $customer_subject = "✅ Order Confirmation #$order_number - HustleHood";
        
        $customer_email_sent = sendOrderEmailBrevo($email, $customer_subject, $customer_order_details, $customer_name, 'customer');

        // 2. Send email to ADMIN (you) using the new function from config.php
        $admin_email = "hustlehoodbd@gmail.com"; // Changed to your new email
        $admin_subject = "🛍️ NEW ORDER #$order_number - HustleHood";
        
        $admin_email_sent = sendOrderEmailBrevo($admin_email, $admin_subject, $admin_order_details, 'HustleHood Admin', 'admin');

        // Log email status for debugging
        error_log("Order #$order_number - Customer email to $email: " . ($customer_email_sent ? 'SENT' : 'FAILED'));
        error_log("Order #$order_number - Admin email to $admin_email: " . ($admin_email_sent ? 'SENT' : 'FAILED'));

        // Clear cart and redirect
        $_SESSION['cart'] = [];
        
        // Store email status in session for display
        if ($customer_email_sent && $admin_email_sent) {
            $_SESSION['order_success'] = "Order #$order_number placed successfully! Confirmation email sent to your email.";
        } elseif ($customer_email_sent) {
            $_SESSION['order_success'] = "Order #$order_number placed successfully! (Admin notification failed)";
        } elseif ($admin_email_sent) {
            $_SESSION['order_success'] = "Order #$order_number placed successfully! (Confirmation email failed - please save your order number)";
        } else {
            $_SESSION['order_success'] = "Order #$order_number placed successfully! (Email notifications failed - please save your order number)";
        }
        
        header("Location: ../user_orders.php");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['checkout_error'] = "Sorry, there was an error processing your order: " . $e->getMessage();
        header("Location: checkout.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #e74c3c;
            --accent: #f39c12;
        }
        
        .checkout-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .order-summary {
            position: sticky;
            top: 100px;
        }
        
        .btn-hustle {
            background-color: var(--secondary);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-hustle:hover {
            background-color: var(--accent);
            color: white;
        }
        
        .email-notification {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid #2196f3;
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
        }
        
        .navbar-brand {
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            font-size: 1.8rem;
            color: black !important;
        }
        
        .navbar-brand span {
            color: red;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
            margin-left: 10px;
        }
        
        .size-badge {
            background-color: var(--primary);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="../index.php">Hustle<span>Hood</span></a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="cart.php">← Back to Cart</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4"><i class="fas fa-shopping-bag me-2"></i>Checkout</h1>
                
                <?php if (isset($_SESSION['checkout_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['checkout_error']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['checkout_error']); ?>
                <?php endif; ?>

                <!-- Updated Email Notification -->
                <div class="email-notification">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-envelope fa-2x me-3 text-primary"></i>
                        <div>
                            <strong>Instant Email Confirmation!</strong>
                            <p class="mb-0">You'll receive a detailed order confirmation via email immediately after placing your order using Brevo.</p>
                        </div>
                    </div>
                </div>

                <form method="POST" id="checkoutForm">
                    <div class="row">
                        <!-- Checkout Form -->
                        <div class="col-lg-8">
                            <div class="checkout-section">
                                <h3 class="mb-4">Shipping Information</h3>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="first_name" class="form-label">First Name *</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" required 
                                               value="<?php echo htmlspecialchars($_POST['first_name'] ?? $_SESSION['user']['first_name'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="last_name" class="form-label">Last Name *</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" required 
                                               value="<?php echo htmlspecialchars($_POST['last_name'] ?? $_SESSION['user']['last_name'] ?? ''); ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="email" name="email" required 
                                           value="<?php echo htmlspecialchars($_POST['email'] ?? $_SESSION['user']['email'] ?? ''); ?>">
                                    <div class="form-text">Order confirmation will be sent to this email</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="phone_number" class="form-label">Phone Number *</label>
                                    <input type="tel" class="form-control" id="phone_number" name="phone_number" required 
                                           placeholder="Enter your phone number for delivery"
                                           value="<?php echo htmlspecialchars($_POST['phone_number'] ?? $_SESSION['user']['phone_number'] ?? ''); ?>">
                                    <div class="form-text">We'll contact you on this number for delivery</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="country" class="form-label">Country *</label>
                                    <select class="form-select" id="country" name="country" required>
                                        <option value="">Select Country</option>
                                        <option value="Bangladesh" <?php echo ($_POST['country'] ?? '') == 'Bangladesh' ? 'selected' : ''; ?>>Bangladesh</option>
                                        <option value="India" <?php echo ($_POST['country'] ?? '') == 'India' ? 'selected' : ''; ?>>India</option>
                                        <option value="Other" <?php echo ($_POST['country'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="shipping_address" class="form-label">Shipping Address *</label>
                                    <textarea class="form-control" id="shipping_address" name="shipping_address" rows="3" required 
                                              placeholder="Enter your complete shipping address (House#, Road#, Area, City)"><?php echo htmlspecialchars($_POST['shipping_address'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="customer_notes" class="form-label">Delivery Instructions (Optional)</label>
                                    <textarea class="form-control" id="customer_notes" name="customer_notes" rows="2" 
                                              placeholder="Any special delivery instructions..."><?php echo htmlspecialchars($_POST['customer_notes'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="checkout-section">
                                <h3 class="mb-4">Payment Method</h3>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Cash on Delivery</strong> - Pay when you receive your order
                                </div>
                                <p class="text-muted">We'll contact you to confirm the order before delivery.</p>
                            </div>
                        </div>

                        <!-- Order Summary -->
                        <div class="col-lg-4">
                            <div class="checkout-section order-summary">
                                <h3 class="mb-4">Order Summary</h3>
                                
                                <?php foreach ($cart_items as $item): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <strong><?php echo htmlspecialchars($item['product']['name']); ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            Size: <span class="size-badge"><?php echo htmlspecialchars($item['size']); ?></span>
                                        </small>
                                        <br>
                                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?> × <?php echo number_format($item['product']['price'], 2); ?>Tk</small>
                                    </div>
                                    <span><?php echo number_format($item['subtotal'], 2); ?>Tk</span>
                                </div>
                                <?php endforeach; ?>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal:</span>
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

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-hustle btn-lg" id="placeOrderBtn">
                                        <i class="fas fa-paper-plane me-2"></i>
                                        <span class="btn-text">Place Order</span>
                                        <div class="loading-spinner d-none" id="loadingSpinner"></div>
                                    </button>
                                </div>
                                
                                <div class="text-center mt-3">
                                    <a href="cart.php" class="text-muted">← Return to Cart</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const firstName = document.getElementById('first_name').value.trim();
            const lastName = document.getElementById('last_name').value.trim();
            const email = document.getElementById('email').value.trim();
            const phoneNumber = document.getElementById('phone_number').value.trim();
            const country = document.getElementById('country').value;
            const shippingAddress = document.getElementById('shipping_address').value.trim();
            
            // Validate all required fields
            if (!firstName) {
                e.preventDefault();
                alert('Please enter your first name.');
                document.getElementById('first_name').focus();
                return;
            }
            
            if (!lastName) {
                e.preventDefault();
                alert('Please enter your last name.');
                document.getElementById('last_name').focus();
                return;
            }
            
            if (!email) {
                e.preventDefault();
                alert('Please enter your email address.');
                document.getElementById('email').focus();
                return;
            }
            
            if (!phoneNumber) {
                e.preventDefault();
                alert('Please enter your phone number for delivery.');
                document.getElementById('phone_number').focus();
                return;
            }
            
            if (!country) {
                e.preventDefault();
                alert('Please select your country.');
                document.getElementById('country').focus();
                return;
            }
            
            if (!shippingAddress) {
                e.preventDefault();
                alert('Please enter your shipping address.');
                document.getElementById('shipping_address').focus();
                return;
            }
            
            // Basic email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                document.getElementById('email').focus();
                return;
            }
            
            if (!confirm('Ready to place your order? You will receive email confirmation via Brevo.')) {
                e.preventDefault();
                return;
            }
            
            // Show loading state
            const placeOrderBtn = document.getElementById('placeOrderBtn');
            const btnText = document.querySelector('.btn-text');
            const loadingSpinner = document.getElementById('loadingSpinner');
            
            placeOrderBtn.disabled = true;
            btnText.textContent = 'Processing Order...';
            loadingSpinner.classList.remove('d-none');
        });

        // Auto-select Bangladesh as default country
        document.addEventListener('DOMContentLoaded', function() {
            const countrySelect = document.getElementById('country');
            if (countrySelect && !countrySelect.value) {
                countrySelect.value = 'Bangladesh';
            }
        });
    </script>
</body>
</html>