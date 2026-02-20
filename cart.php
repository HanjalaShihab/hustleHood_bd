<?php
session_start();
require_once 'config.php';

if ($_POST) {
    $product_id = $_POST['product_id'] ?? '';
    $action = $_POST['action'] ?? '';
    $quantity = $_POST['quantity'] ?? 1;
    $size = $_POST['size'] ?? '';

    // For clear action, skip product validation
    if ($action !== 'clear') {
        // Validate product exists for other actions
        $product = getProductById($product_id);
        if (!$product) {
            $_SESSION['cart_error'] = "Product not found!";
            header("Location: products.php");
            exit();
        }
    }

    switch ($action) {
        case 'add':
            // Check stock availability
            if ($product['stock_quantity'] <= 0) {
                $_SESSION['cart_error'] = "Sorry, this product is out of stock!";
                break;
            }

            // Create cart key with product ID and size - FIXED CODE
            $cart_key = $product_id . ($size ? '_' . $size : '_nosize'); // Always include size part

            // Check if we're trying to add more than available
            $current_quantity = $_SESSION['cart'][$cart_key] ?? 0;
            if (($current_quantity + $quantity) > $product['stock_quantity']) {
                $_SESSION['cart_error'] = "Only {$product['stock_quantity']} items available in stock!";
                break;
            }

            // Add to cart - FIXED CODE
            if (isset($_SESSION['cart'][$cart_key])) {
                $_SESSION['cart'][$cart_key] += $quantity;
            } else {
                $_SESSION['cart'][$cart_key] = $quantity;
            }
            
            $_SESSION['cart_success'] = "{$product['name']} added to cart!";
            break;

        case 'update':
            // Create cart key with product ID and size - FIXED CODE
            $cart_key = $product_id . ($size ? '_' . $size : '_nosize');
            
            if ($quantity <= 0) {
                unset($_SESSION['cart'][$cart_key]);
                $_SESSION['cart_success'] = "Item removed from cart!";
            } else {
                // Check stock availability
                if ($quantity > $product['stock_quantity']) {
                    $_SESSION['cart_error'] = "Only {$product['stock_quantity']} items available in stock!";
                    break;
                }
                $_SESSION['cart'][$cart_key] = $quantity;
                $_SESSION['cart_success'] = "Cart updated!";
            }
            break;
        
        case 'remove':
            // Create cart key with product ID and size - FIXED CODE
            $cart_key = $product_id . ($size ? '_' . $size : '_nosize');
            unset($_SESSION['cart'][$cart_key]);
            $_SESSION['cart_success'] = "Item removed from cart!";
            break;

        case 'clear':
            $_SESSION['cart'] = [];
            $_SESSION['cart_success'] = "Cart cleared successfully!";
            break;
    }

    // ========== FIX: REDIRECT LOGIC ==========
    // Check if we should redirect to cart page (for "Add to cart" from products)
    if ($action === 'add' && isset($_POST['redirect_to_cart']) && $_POST['redirect_to_cart'] === 'true') {
        header("Location: carts/cart.php");
        exit();
    }
    
    // Otherwise use the redirect_url or default to cart page
    $redirect_url = $_POST['redirect_url'] ?? 'carts/cart.php';
    header("Location: $redirect_url");
    exit();
}

// If no POST data, redirect to cart page
header("Location: carts/cart.php");
exit();
?>