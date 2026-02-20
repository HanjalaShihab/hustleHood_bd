<?php
session_start();
require_once 'config.php';

// Get product ID or slug from URL
$product_id = $_GET['id'] ?? '';
$product_slug = $_GET['slug'] ?? '';

// Fetch product data
if (!empty($product_slug)) {
    $product = getProductBySlug($product_slug);
} elseif (!empty($product_id)) {
    $product = getProductById($product_id);
} else {
    header("Location: products.php");
    exit();
}

// Product not found
if (!$product) {
    header("Location: products.php");
    exit();
}

// Handle add to cart
if ($_POST && isset($_POST['add_to_cart'])) {
    $quantity = $_POST['quantity'] ?? 1;
    $size = $_POST['size'] ?? '';
    
    // Validate size selection
    if (empty($size)) {
        $_SESSION['error_message'] = "Please select a size.";
        header("Location: product.php?id=" . $product['id']);
        exit();
    }
    
    // Check if product has sizes and validate
    $available_sizes = getProductSizes($product['id']);
    if (!empty($available_sizes) && !in_array($size, $available_sizes)) {
        $_SESSION['error_message'] = "Selected size is not available for this product.";
        header("Location: product.php?id=" . $product['id']);
        exit();
    }
    
    // Check stock availability
    if ($product['stock_quantity'] <= 0) {
        $_SESSION['error_message'] = "Sorry, this product is out of stock!";
        header("Location: product.php?id=" . $product['id']);
        exit();
    }
    
    // Check if we're trying to add more than available
    $cart_key = $product['id'] . '_' . $size;
    $current_quantity = $_SESSION['cart'][$cart_key] ?? 0;
    if (($current_quantity + $quantity) > $product['stock_quantity']) {
        $_SESSION['error_message'] = "Only {$product['stock_quantity']} items available in stock!";
        header("Location: product.php?id=" . $product['id']);
        exit();
    }
    
    // Add to cart using session
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key] += $quantity;
    } else {
        $_SESSION['cart'][$cart_key] = $quantity;
    }
    
    $_SESSION['success_message'] = "{$product['name']} added to cart successfully!";
    
    // Redirect to cart or stay on product page
    if (isset($_POST['redirect_to_cart']) && $_POST['redirect_to_cart'] === 'true') {
        header("Location: carts/cart.php");
    } else {
        header("Location: product.php?id=" . $product['id']);
    }
    exit();
}

// Handle review submission (NO LOGIN REQUIRED)
if ($_POST && isset($_POST['submit_review'])) {
    $rating = $_POST['rating'] ?? 0;
    $comment = $_POST['comment'] ?? '';
    $user_name = $_POST['user_name'] ?? 'Anonymous';
    
    if ($rating < 1 || $rating > 5) {
        $_SESSION['error_message'] = "Please select a valid rating.";
    } elseif (empty($comment)) {
        $_SESSION['error_message'] = "Please write a review comment.";
    } else {
        if (addProductReviewGuest($product['id'], $user_name, $rating, $comment)) {
            $_SESSION['success_message'] = "Review submitted successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to submit review. Please try again.";
        }
    }
    header("Location: product.php?id=" . $product['id']);
    exit();
}

// Handle comment submission (NO LOGIN REQUIRED)
if ($_POST && isset($_POST['submit_comment'])) {
    $comment_text = $_POST['comment_text'] ?? '';
    $user_name = $_POST['user_name'] ?? 'Anonymous';
    
    if (empty($comment_text)) {
        $_SESSION['error_message'] = "Please write a comment.";
    } else {
        if (addProductCommentGuest($product['id'], $user_name, $comment_text)) {
            $_SESSION['success_message'] = "Comment posted successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to post comment. Please try again.";
        }
    }
    header("Location: product.php?id=" . $product['id']);
    exit();
}

// Handle reply submission (ADMIN ONLY)
if ($_POST && isset($_POST['submit_reply']) && isAdmin()) {
    $comment_id = $_POST['comment_id'] ?? 0;
    $reply_text = $_POST['reply_text'] ?? '';
    
    if (empty($reply_text)) {
        $_SESSION['error_message'] = "Please write a reply.";
    } else {
        // Admin replies will use "HustleHood" as the user_name
        if (addCommentReplyGuest($comment_id, 'HustleHood', $reply_text)) {
            $_SESSION['success_message'] = "Reply posted successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to post reply. Please try again.";
        }
    }
    header("Location: product.php?id=" . $product['id']);
    exit();
}

// Handle image upload (Admin only) - Keep admin restrictions
if ($_POST && isset($_POST['upload_image']) && isAdmin()) {
    $image_url = $_POST['new_image_url'] ?? '';
    if (!empty($image_url)) {
        if (addProductImage($product['id'], $image_url)) {
            $_SESSION['success_message'] = "Product image added successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to add product image.";
        }
        header("Location: product.php?id=" . $product['id']);
        exit();
    }
}

// Handle image deletion (Admin only) - Keep admin restrictions
if ($_POST && isset($_POST['delete_image']) && isAdmin()) {
    $image_url = $_POST['image_url'] ?? '';
    if (!empty($image_url)) {
        if (deleteProductImage($product['id'], $image_url)) {
            $_SESSION['success_message'] = "Product image deleted successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to delete product image.";
        }
        header("Location: product.php?id=" . $product['id']);
        exit();
    }
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Get additional product data
$additional_images = getProductImages($product['id']);
$all_images = array_merge([$product['image_url']], $additional_images);
$available_sizes = getProductSizes($product['id']);
$reviews = getProductReviews($product['id']);
$rating_info = getProductAverageRating($product['id']);
$comments = getProductComments($product['id']);

// UPDATED Guest review and comment functions - NOW INCLUDES user_name FIELD
function addProductReviewGuest($product_id, $user_name, $rating, $comment) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO product_reviews (product_id, user_id, user_name, rating, comment) 
            VALUES (?, NULL, ?, ?, ?)
        ");
        return $stmt->execute([$product_id, $user_name, $rating, $comment]);
    } catch (PDOException $e) {
        error_log("Error adding product review: " . $e->getMessage());
        return false;
    }
}

function addProductCommentGuest($product_id, $user_name, $comment) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO product_comments (product_id, user_id, user_name, comment) 
            VALUES (?, NULL, ?, ?)
        ");
        return $stmt->execute([$product_id, $user_name, $comment]);
    } catch (PDOException $e) {
        error_log("Error adding product comment: " . $e->getMessage());
        return false;
    }
}

function addCommentReplyGuest($comment_id, $user_name, $reply) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO comment_replies (comment_id, user_id, user_name, reply) 
            VALUES (?, NULL, ?, ?)
        ");
        return $stmt->execute([$comment_id, $user_name, $reply]);
    } catch (PDOException $e) {
        error_log("Error adding comment reply: " . $e->getMessage());
        return false;
    }
}

// Get additional product images
function getProductImages($product_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ? ORDER BY display_order");
        $stmt->execute([$product_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Error fetching product images: " . $e->getMessage());
        return [];
    }
}

// Add product image
function addProductImage($product_id, $image_url) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
        return $stmt->execute([$product_id, $image_url]);
    } catch (PDOException $e) {
        error_log("Error adding product image: " . $e->getMessage());
        return false;
    }
}

// Delete product image
function deleteProductImage($product_id, $image_url) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("DELETE FROM product_images WHERE product_id = ? AND image_url = ?");
        return $stmt->execute([$product_id, $image_url]);
    } catch (PDOException $e) {
        error_log("Error deleting product image: " . $e->getMessage());
        return false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #e74c3c;
            --accent: #f39c12;
            --light-bg: #f8f9fa;
            --card-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
        }
        
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .main-container {
            background: white;
            border-radius: 15px;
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
        
        .product-image-container {
            position: relative;
            overflow: hidden;
            border-radius: 15px;
            background: var(--light-bg);
            padding: 2rem;
        }
        
        .main-product-image {
            width: 100%;
            height: 500px;
            object-fit: contain;
            transition: transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            cursor: crosshair;
            border-radius: 10px;
        }
        
        .image-zoom-container {
            position: relative;
            overflow: hidden;
        }
        
        .image-zoom-container:hover .main-product-image {
            transform: scale(2.5);
        }
        
        .zoom-lens {
            position: absolute;
            border: 2px solid var(--primary);
            background: rgba(44, 62, 80, 0.1);
            cursor: crosshair;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .image-zoom-container:hover .zoom-lens {
            opacity: 1;
        }
        
        .thumbnail-gallery {
            display: flex;
            gap: 10px;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 3px solid transparent;
            transition: all 0.3s ease;
            opacity: 0.7;
            position: relative;
        }
        
        .thumbnail:hover, .thumbnail.active {
            border-color: var(--primary);
            opacity: 1;
            transform: scale(1.05);
        }
        
        .delete-thumbnail {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--secondary);
            color: white;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: none;
            cursor: pointer;
            z-index: 10;
        }
        
        .thumbnail:hover .delete-thumbnail {
            display: block;
        }
        
        .product-info {
            padding: 2rem;
        }
        
        .price-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
        }
        
        .current-price {
            font-size: 1.5rem;
            font-weight: 900;
            line-height: 1;
        }
        
        .original-price {
            font-size: 1.3rem;
            text-decoration: line-through;
            opacity: 0.8;
        }
        
        .discount-badge {
            background: var(--secondary);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .stock-badge {
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .quantity-input {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px;
            text-align: center;
            font-weight: 600;
            width: 100px;
        }
        
        .btn-add-to-cart {
            background: linear-gradient(135deg, var(--secondary) 0%, #c0392b 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .btn-add-to-cart:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(231, 76, 60, 0.3);
            color: white;
        }
        
        .btn-add-to-cart:disabled {
            background: #6c757d;
            transform: none;
            box-shadow: none;
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .feature-item {
            background: var(--light-bg);
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .feature-item:hover {
            transform: translateY(-3px);
        }
        
        .feature-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.5rem;
            font-weight: 700;
        }
        
        .related-product-card {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .related-product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        
        .related-product-image {
            height: 200px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .related-product-card:hover .related-product-image {
            transform: scale(1.05);
        }
        
        .zoom-hint {
            position: absolute;
            bottom: 20px;
            right: 20px;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 8px 15px;
            border-radius: 25px;
            font-size: 0.9rem;
            opacity: 0;
            transition: opacity 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .image-zoom-container:hover .zoom-hint {
            opacity: 1;
        }
        
        .admin-section {
            background: var(--light-bg);
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
            border-left: 4px solid var(--primary);
        }
        
        .admin-badge {
            background: var(--secondary);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        /* Admin Reply Styles */
        .admin-reply {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            border-left: 4px solid #e74c3c;
        }

        .admin-reply .admin-badge {
            background: #e74c3c;
            font-size: 0.7rem;
            padding: 3px 10px;
        }

        /* Size Selection Styles */
        .size-options .form-check-input {
            display: none;
        }

        .size-options .form-check-label {
            display: inline-block;
            padding: 10px 20px;
            margin: 5px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 60px;
            text-align: center;
        }

        .size-options .form-check-input:checked + .form-check-label {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .size-options .form-check-input:disabled + .form-check-label {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .size-options .form-check-label:hover:not(:disabled) {
            border-color: var(--primary);
        }

        /* Rating Stars Styles */
        .rating-stars {
            color: #ffc107;
        }

        .rating-input {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 5px;
        }

        .rating-input input {
            display: none;
        }

        .rating-input label {
            cursor: pointer;
            font-size: 1.5rem;
            color: #ddd;
            transition: color 0.2s;
        }

        .rating-input input:checked ~ label,
        .rating-input label:hover,
        .rating-input label:hover ~ label {
            color: #ffc107;
        }

        /* Reviews and Comments Styles */
        .review-item, .comment-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .reply-form {
            border-left: 3px solid var(--primary);
            padding-left: 1rem;
            margin-top: 1rem;
        }

        .replies-list .reply-item {
            background: white;
            border-radius: 8px;
            padding: 0.75rem;
            margin: 0.5rem 0;
            border-left: 2px solid var(--accent);
        }

        .review-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
        }

        .average-rating {
            font-size: 3rem;
            font-weight: bold;
            line-height: 1;
        }

        .review-count {
            opacity: 0.9;
        }

        .rating-breakdown {
            margin-top: 1rem;
        }

        .rating-bar {
            background: rgba(255,255,255,0.3);
            border-radius: 10px;
            height: 8px;
            margin: 5px 0;
            overflow: hidden;
        }

        .rating-fill {
            background: #ffc107;
            height: 100%;
            border-radius: 10px;
        }

        @media (max-width: 768px) {
            .main-container {
                margin: 1rem;
                border-radius: 15px;
            }
            
            .main-product-image {
                height: 300px;
            }
            
            .current-price {
                font-size: 2rem;
            }
            
            .feature-grid {
                grid-template-columns: 1fr;
            }
            
            .thumbnail-gallery {
                justify-content: center;
            }

            .size-options .form-check-label {
                padding: 8px 15px;
                min-width: 50px;
            }
        }
        
        /* Size Chart Styles */
.size-chart-section {
    background: var(--light-bg);
    border-radius: 15px;
    padding: 2rem;
    margin: 2rem 0;
    border-left: 4px solid var(--primary);
}

.size-chart-toggle {
    background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
    cursor: pointer;
}

.size-chart-toggle:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(44, 62, 80, 0.3);
}

.size-chart-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    z-index: 1050;
    backdrop-filter: blur(5px);
}

.size-chart-content {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    border-radius: 20px;
    padding: 2rem;
    max-width: 600px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}


.size-chart-title {
    font-size: 1.8rem;
    font-weight: 900;
    color: var(--primary);
    margin-bottom: 0.5rem;
}

.size-chart-subtitle {
    color: var(--secondary);
    font-weight: 600;
    font-size: 1.1rem;
}

.size-chart-table {
    width: 100%;
    border-collapse: collapse;
    margin: 1rem 0;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.size-chart-table th {
    background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);
    color: white;
    padding: 1rem;
    text-align: center;
    font-weight: 700;
    font-size: 1.1rem;
}

.size-chart-table td {
    padding: 1rem;
    text-align: center;
    border-bottom: 1px solid #f0f0f0;
    font-weight: 600;
}

.size-chart-table tr:last-child td {
    border-bottom: none;
}

.size-chart-table tr:nth-child(even) {
    background: #f8f9fa;
}

.size-chart-table tr:hover {
    background: #e9ecef;
    transform: scale(1.02);
    transition: all 0.2s ease;
}

.size-note {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 10px;
    padding: 1rem;
    margin-top: 1.5rem;
    text-align: center;
    font-size: 0.9rem;
}

.size-note strong {
    color: #e74c3c;
}

.close-chart {
    position: absolute;
    top: 15px;
    right: 20px;
    background: var(--secondary);
    color: white;
    border: none;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    font-size: 1.2rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.close-chart:hover {
    transform: rotate(90deg);
    background: #c0392b;
}

@media (max-width: 768px) {
    .size-chart-content {
        padding: 1.5rem;
        width: 95%;
    }
    
    .size-chart-table th,
    .size-chart-table td {
        padding: 0.75rem 0.5rem;
        font-size: 0.9rem;
    }
    
    .size-chart-title {
        font-size: 1.5rem;
    }
}
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-crown me-2"></i>Hustle<span>Hood</span>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="products.php">
                    <i class="fas fa-arrow-left me-1"></i>Back to Products
                </a>
                <a class="nav-link" href="carts/cart.php">
                    <i class="fas fa-shopping-cart me-1"></i>
                    Cart <span class="badge bg-light text-dark"><?php echo getCartCount(); ?></span>
                </a>
                <?php if (isAdmin()): ?>
                    <a class="nav-link" href="admin_tasks/product_management.php">
                        <i class="fas fa-cog me-1"></i>Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="main-container">
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show m-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle fa-2x me-3"></i>
                        <div class="flex-grow-1">
                            <strong>Success!</strong> <?php echo $success_message; ?>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show m-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-circle fa-2x me-3"></i>
                        <div class="flex-grow-1">
                            <strong>Error!</strong> <?php echo $error_message; ?>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-0">
                <!-- Product Images Section -->
                <div class="col-lg-6">
                    <div class="product-image-container">
                        <div class="image-zoom-container">
                            <?php if (!empty($all_images[0])): ?>
                                <img src="<?php echo htmlspecialchars($all_images[0]); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     class="main-product-image" 
                                     id="mainProductImage">
                                <div class="zoom-lens" id="zoomLens"></div>
                                <div class="zoom-hint">
                                    <i class="fas fa-search-plus me-2"></i>Hover to zoom
                                </div>
                            <?php else: ?>
                                <div class="main-product-image bg-light d-flex align-items-center justify-content-center">
                                    <i class="fas fa-image fa-5x text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Thumbnail Gallery -->
                        <div class="thumbnail-gallery" id="thumbnailGallery">
                            <?php foreach ($all_images as $index => $image_url): ?>
                                <div class="thumbnail-container position-relative">
                                    <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                         class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                                         alt="Thumbnail <?php echo $index + 1; ?>"
                                         data-image="<?php echo htmlspecialchars($image_url); ?>"
                                         onclick="changeProductImage(this, '<?php echo htmlspecialchars($image_url); ?>')">
                                    <?php if (isAdmin() && $index > 0): ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this image?');">
                                            <input type="hidden" name="image_url" value="<?php echo htmlspecialchars($image_url); ?>">
                                            <button type="submit" name="delete_image" class="delete-thumbnail">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Admin Image Upload Section -->
                        <?php if (isAdmin()): ?>
                            <div class="admin-section mt-4">
                                <div class="d-flex align-items-center mb-3">
                                    <h5 class="mb-0 me-3"><i class="fas fa-images me-2"></i>Manage Product Images</h5>
                                    <span class="admin-badge">ADMIN</span>
                                </div>
                                
                                <form method="POST" class="row g-3">
                                    <div class="col-md-8">
                                        <input type="url" name="new_image_url" class="form-control" 
                                               placeholder="Enter image URL (e.g., https://images.unsplash.com/photo-...)" 
                                               required>
                                        <div class="form-text">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Enter direct image URLs from services like Unsplash, Imgur, etc.
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" name="upload_image" class="btn btn-primary w-100">
                                            <i class="fas fa-upload me-2"></i>Add Image
                                        </button>
                                    </div>
                                </form>

                                <!-- Sample Image URLs for Admin -->
                                <div class="mt-3">
                                    <small class="text-muted fw-bold">Sample URLs (copy & paste):</small>
                                    <div class="mt-2">
                                        <code class="bg-light p-2 rounded d-block small">
                                            https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=500
                                        </code>
                                        <code class="bg-light p-2 rounded d-block small mt-1">
                                            https://images.unsplash.com/photo-1576566588028-4147f3842f27?auto=format&fit=crop&w=500
                                        </code>
                                        <code class="bg-light p-2 rounded d-block small mt-1">
                                            https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=500
                                        </code>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Product Details Section -->
                <div class="col-lg-6">
                    <div class="product-info">
                        <h1 class="display-5 fw-bold mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
                        
                        <!-- Price Section -->
                        <div class="price-section">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                                        <div class="current-price"><?php echo number_format($product['price'], 2); ?>Tk</div>
                                        <div class="original-price"><?php echo number_format($product['original_price'], 2); ?>Tk</div>
                                    <?php else: ?>
                                        <div class="current-price"><?php echo number_format($product['price'], 2); ?>Tk</div>
                                    <?php endif; ?>
                                </div>
                                <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                                    <div class="discount-badge">
                                        Save <?php echo number_format($product['original_price'] - $product['price'], 2); ?>Tk
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Stock Status -->
                        <div class="mb-4 text-light">
                            <span class="stock-badge bg-<?php echo $product['stock_quantity'] > 0 ? 'success' : 'danger'; ?>">
                                <i class="fas fa-<?php echo $product['stock_quantity'] > 0 ? 'check' : 'times'; ?> me-2"></i>
                                <?php echo $product['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                            </span>
                            <?php if ($product['stock_quantity'] > 0): ?>
                                <small class="text-muted ms-3">
                                    <i class="fas fa-box me-1"></i><?php echo $product['stock_quantity']; ?> items available
                                </small>
                            <?php endif; ?>
                        </div>

                        
                        <!-- Size Chart Section - ALWAYS VISIBLE -->
<div class="size-chart-section">
    <div class="size-chart-header">
        <div class="size-chart-subtitle">DROPSHOULDER ACID WASH HOODIE SIZE CHART</div>
    </div>
    
    <table class="size-chart-table">
        <thead>
            <tr>
                <th>Size</th>
                <th>Chest (in)</th>
                <th>Length (in)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>M</strong></td>
                <td>42</td>
                <td>27</td>
            </tr>
            <tr>
                <td><strong>L</strong></td>
                <td>44</td>
                <td>28</td>
            </tr>
            <tr>
                <td><strong>XL</strong></td>
                <td>46</td>
                <td>29</td>
            </tr>
            <tr>
                <td><strong>XXL</strong></td>
                <td>48</td>
                <td>30</td>
            </tr>
        </tbody>
    </table>
    
    <div class="size-note">
        <i class="fas fa-info-circle me-2"></i>
        <strong>*Expected Deviation 1 (+/-) inch</strong><br>
        <small>*size measurements in inches*</small>
    </div>
</div>

                        <!-- Product Description -->
                        <div class="mb-4">
                            <p class="lead"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                        </div>
                        
                        <!-- Size Selection -->
                        <div class="size-section mb-4">
                            <h5 class="fw-bold mb-3">Select Size</h5>
                            <div class="size-options">
                                <?php
                                $all_sizes = getAvailableSizes();
                                foreach ($all_sizes as $size): 
                                    $is_available = in_array($size, $available_sizes);
                                ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="size" 
                                           id="size<?php echo $size; ?>" value="<?php echo $size; ?>"
                                           <?php echo $is_available ? '' : 'disabled'; ?> required>
                                    <label class="form-check-label" for="size<?php echo $size; ?>">
                                        <?php echo $size; ?>
                                        <?php if (!$is_available): ?>
                                            <small class="d-block text-danger">Out of Stock</small>
                                        <?php else: ?>
                                            <small class="d-block text-muted">Available</small>
                                        <?php endif; ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                     <!-- Add to Cart Form - FIXED VERSION -->
<form method="POST" class="mb-4" id="addToCartForm">
    <input type="hidden" name="add_to_cart" value="1">
    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
    
    <div class="row g-3 align-items-center">
        <div class="col-auto">
            <label for="quantity" class="form-label fw-bold h5">Quantity:</label>
        </div>
        <div class="col-auto">
            <input type="number" name="quantity" id="quantity" 
                   class="form-control quantity-input" 
                   value="1" min="1" max="<?php echo $product['stock_quantity']; ?>"
                   <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
        </div>
        <div class="col-auto">
            <button type="submit" name="add_to_cart" 
                    class="btn btn-add-to-cart"
                    <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                <i class="fas fa-shopping-cart me-2"></i>
                <?php echo $product['stock_quantity'] > 0 ? 'Add to Cart' : 'Out of Stock'; ?>
            </button>
        </div>
    </div>
    
    <!-- Make sure size selection is included in the form -->
    <input type="hidden" name="size" id="selectedSize" value="" required>
</form>

                        <!-- Features Grid -->
                        <div class="feature-grid">
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="fas fa-undo"></i>
                                </div>
                                <div>
                                    <strong>48 hours Returns</strong>
                                    <div class="text-muted small">No questions asked</div>
                                </div>
                            </div>
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <div>
                                    <strong>Secure Payment</strong>
                                    <div class="text-muted small">Cash on delivery</div>
                                </div>
                            </div>
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="fas fa-headset"></i>
                                </div>
                                <div>
                                    <strong>24/7 Support</strong>
                                    <div class="text-muted small">Always here to help</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reviews Section -->
            <div class="row m-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="mb-0"><i class="fas fa-star me-2"></i>Customer Reviews</h4>
                        </div>
                        <div class="card-body">
                            <!-- Rating Summary -->
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="review-summary">
                                        <div class="average-rating">
                                            <?php echo number_format($rating_info['average_rating'], 1); ?>
                                        </div>
                                        <div class="rating-stars mb-2">
                                            <?php
                                            $avg_rating = $rating_info['average_rating'];
                                            for ($i = 1; $i <= 5; $i++):
                                                if ($i <= floor($avg_rating)):
                                                    echo '<i class="fas fa-star"></i>';
                                                elseif ($i - 0.5 <= $avg_rating):
                                                    echo '<i class="fas fa-star-half-alt"></i>';
                                                else:
                                                    echo '<i class="far fa-star"></i>';
                                                endif;
                                            endfor;
                                            ?>
                                        </div>
                                        <div class="review-count">
                                            Based on <?php echo $rating_info['review_count']; ?> reviews
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="rating-breakdown">
                                        <?php
                                        $rating_counts = array_count_values(array_column($reviews, 'rating'));
                                        for ($i = 5; $i >= 1; $i--):
                                            $count = $rating_counts[$i] ?? 0;
                                            $percentage = $rating_info['review_count'] > 0 ? ($count / $rating_info['review_count']) * 100 : 0;
                                        ?>
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="me-2" style="width: 60px;">
                                                <?php echo $i; ?> <i class="fas fa-star text-warning"></i>
                                            </div>
                                            <div class="flex-grow-1 me-2">
                                                <div class="rating-bar">
                                                    <div class="rating-fill" style="width: <?php echo $percentage; ?>%"></div>
                                                </div>
                                            </div>
                                            <div style="width: 40px; text-align: right;">
                                                <?php echo $count; ?>
                                            </div>
                                        </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Add Review Form - NO LOGIN REQUIRED -->
                            <div class="add-review-form mb-4 p-4 border rounded">
                                <h5>Write a Review</h5>
                                <form method="POST">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="user_name" class="form-label">Your Name</label>
                                            <input type="text" name="user_name" class="form-control" 
                                                   placeholder="Enter your name" value="Anonymous" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Rating</label>
                                            <div class="rating-input">
                                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                                                <label for="star<?php echo $i; ?>"><i class="far fa-star"></i></label>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <textarea name="comment" class="form-control" rows="4" 
                                                  placeholder="Share your experience with this product..." required></textarea>
                                    </div>
                                    <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
                                </form>
                            </div>

                            <!-- Reviews List -->
<div class="reviews-list">
    <?php 
    foreach ($reviews as $review): 
        // ADD THIS LINE: Get replies for this review
        $review_replies = getReviewReplies($review['id']);
    ?>
    <div class="review-item">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <strong><?php echo htmlspecialchars($review['user_name'] ?? ($review['user_id'] ? ($review['first_name'] . ' ' . $review['last_name']) : 'Guest')); ?></strong>
                <div class="rating-stars">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                    <?php endfor; ?>
                </div>
            </div>
            <small class="text-muted"><?php echo formatDateForDisplay($review['created_at']); ?></small>
        </div>
        <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
        
        <!-- ADD THIS: Display replies for reviews -->
        <?php if (!empty($review_replies)): ?>
        <div class="replies-list mt-2">
            <?php foreach ($review_replies as $reply): ?>
            <div class="reply-item <?php echo ($reply['user_name'] === 'HustleHood') ? 'admin-reply' : ''; ?>">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <strong class="small text-dark"><?php echo htmlspecialchars($reply['user_name'] ?? ($reply['user_id'] ? ($reply['first_name'] . ' ' . $reply['last_name']) : 'Guest')); ?></strong>
                        <?php if ($reply['user_name'] === 'HustleHood'): ?>
                            <span class="admin-badge ms-2">ADMIN</span>
                        <?php endif; ?>
                    </div>
                    <small class="text-muted"><?php echo formatDateForDisplay($reply['created_at']); ?></small>
                </div>
                <p class="small text-dark mb-0"><?php echo nl2br(htmlspecialchars($reply['reply'])); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Admin Reply Form - ONLY VISIBLE TO ADMINS -->
        <?php if (isAdmin()): ?>
        <form method="POST" class="reply-form">
            <input type="hidden" name="comment_id" value="<?php echo $review['id']; ?>">
            <div class="input-group">
                <input type="text" name="reply_text" class="form-control" placeholder="Write a reply as HustleHood..." required>
                <button type="submit" name="submit_reply" class="btn btn-outline-secondary">Reply as Admin</button>
            </div>
            <small class="text-muted">You are replying as <strong>HustleHood</strong></small>
        </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    
    <?php if (empty($reviews)): ?>
    <p class="text-muted text-center py-4">No reviews yet. Be the first to review this product!</p>
    <?php endif; ?>
</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Comments Section -->
            <div class="row m-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="mb-0"><i class="fas fa-comments me-2"></i>Product Discussions</h4>
                        </div>
                        <div class="card-body">
                            <!-- Add Comment Form - NO LOGIN REQUIRED -->
                            <div class="add-comment-form mb-4 p-4 border rounded">
                                <form method="POST">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="comment_user_name" class="form-label">Your Name</label>
                                            <input type="text" name="user_name" class="form-control" 
                                                   placeholder="Enter your name" value="Anonymous" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <textarea name="comment_text" class="form-control" rows="3" 
                                                  placeholder="Ask a question or share your thoughts about this product..." required></textarea>
                                    </div>
                                    <button type="submit" name="submit_comment" class="btn btn-outline-primary">Post Comment</button>
                                </form>
                            </div>

                            <!-- Comments List -->
                            <div class="comments-list">
                                <?php
                                foreach ($comments as $comment):
                                    $replies = getCommentReplies($comment['id']);
                                ?>
                                <div class="comment-item">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <strong><?php echo htmlspecialchars($comment['user_name'] ?? ($comment['user_id'] ? ($comment['first_name'] . ' ' . $comment['last_name']) : 'Guest')); ?></strong>
                                        <small class="text-muted"><?php echo formatDateForDisplay($comment['created_at']); ?></small>
                                    </div>
                                    <p class="mb-2"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                                    
                                    <!-- Admin Reply Form - ONLY VISIBLE TO ADMINS -->
                                    <?php if (isAdmin()): ?>
                                    <form method="POST" class="reply-form">
                                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                        <div class="input-group">
                                            <input type="text" name="reply_text" class="form-control" placeholder="Write a reply as HustleHood..." required>
                                            <button type="submit" name="submit_reply" class="btn btn-outline-secondary">Reply as Admin</button>
                                        </div>
                                        <small class="text-muted">You are replying as <strong>HustleHood</strong></small>
                                    </form>
                                    <?php endif; ?>

                                    <!-- Replies List -->
                                    <?php if (!empty($replies)): ?>
                                    <div class="replies-list mt-2">
                                        <?php foreach ($replies as $reply): ?>
                                        <div class="reply-item <?php echo ($reply['user_name'] === 'HustleHood') ? 'admin-reply' : ''; ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <strong class="small text-dark"><?php echo htmlspecialchars($reply['user_name'] ?? ($reply['user_id'] ? ($reply['first_name'] . ' ' . $reply['last_name']) : 'Guest')); ?></strong>
                                                    <?php if ($reply['user_name'] === 'HustleHood'): ?>
                                                        <span class="admin-badge ms-2">ADMIN</span>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted"><?php echo formatDateForDisplay($reply['created_at']); ?></small>
                                            </div>
                                            <p class="small text-dark mb-0"><?php echo nl2br(htmlspecialchars($reply['reply'])); ?></p>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                                
                                <?php if (empty($comments)): ?>
                                <p class="text-muted text-center py-4">No discussions yet. Start the conversation!</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Products Section -->
            <div class="row m-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="mb-0"><i class="fas fa-fire me-2"></i>You May Also Like</h4>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <?php
                                $related_products = getProductsByCategory($product['category']);
                                $displayed = 0;
                                foreach ($related_products as $related_product):
                                    if ($related_product['id'] != $product['id'] && $displayed < 4):
                                        $related_product_url = getProductUrl($related_product);
                                ?>
                                <div class="col-lg-3 col-md-6">
                                    <div class="related-product-card">
                                        <a href="<?php echo $related_product_url; ?>" class="text-decoration-none">
                                            <img src="<?php echo htmlspecialchars($related_product['image_url']); ?>" 
                                                 class="related-product-image w-100" 
                                                 alt="<?php echo htmlspecialchars($related_product['name']); ?>">
                                            <div class="p-3">
                                                <h6 class="text-dark mb-2"><?php echo htmlspecialchars($related_product['name']); ?></h6>
                                                <div class="text-success fw-bold fs-5">
                                                    <?php echo number_format($related_product['price'], 2); ?>Tk
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                                <?php
                                        $displayed++;
                                    endif;
                                endforeach;
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced image change function
        function changeProductImage(element, imageUrl) {
            const mainImage = document.getElementById('mainProductImage');
            if (mainImage && imageUrl) {
                // Add fade out effect
                mainImage.style.opacity = '0';
                
                setTimeout(() => {
                    mainImage.src = imageUrl;
                    mainImage.style.opacity = '1';
                    
                    // Update active thumbnail
                    document.querySelectorAll('.thumbnail').forEach(thumb => {
                        thumb.classList.remove('active');
                    });
                    element.classList.add('active');
                    
                    // Reset zoom functionality for the new image
                    initImageZoom();
                }, 200);
            }
        }

        // Enhanced zoom functionality
        function initImageZoom() {
            const imageContainer = document.querySelector('.image-zoom-container');
            const mainImage = document.getElementById('mainProductImage');
            const zoomLens = document.getElementById('zoomLens');
            
            if (!imageContainer || !mainImage || !zoomLens) return;
            
            const zoom = 2.5;
            const lensSize = 150;
            
            // Set lens size
            zoomLens.style.width = lensSize + 'px';
            zoomLens.style.height = lensSize + 'px';
            
            // Remove existing event listeners by cloning and replacing
            const newImageContainer = imageContainer.cloneNode(true);
            imageContainer.parentNode.replaceChild(newImageContainer, imageContainer);
            
            const newMainImage = document.getElementById('mainProductImage');
            const newZoomLens = document.getElementById('zoomLens');
            
            newImageContainer.addEventListener('mousemove', function(e) {
                const rect = newImageContainer.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                // Calculate lens position
                let lensX = x - lensSize / 2;
                let lensY = y - lensSize / 2;
                
                // Keep lens within image bounds
                lensX = Math.max(0, Math.min(lensX, rect.width - lensSize));
                lensY = Math.max(0, Math.min(lensY, rect.height - lensSize));
                
                // Move lens
                newZoomLens.style.left = lensX + 'px';
                newZoomLens.style.top = lensY + 'px';
                
                // Apply zoom transform
                newMainImage.style.transformOrigin = `${x}px ${y}px`;
                newMainImage.style.transform = `scale(${zoom})`;
            });
            
            newImageContainer.addEventListener('mouseleave', function() {
                newMainImage.style.transform = 'scale(1)';
                newMainImage.style.transformOrigin = 'center';
                newZoomLens.style.opacity = '0';
            });
            
            newImageContainer.addEventListener('mouseenter', function() {
                newZoomLens.style.opacity = '1';
            });
        }

        // Rating stars interaction
        function initRatingStars() {
            const ratingInputs = document.querySelectorAll('.rating-input input');
            ratingInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const labels = this.parentElement.querySelectorAll('label');
                    labels.forEach(label => {
                        label.querySelector('i').className = 'far fa-star';
                    });
                    
                    let current = this;
                    while (current) {
                        current.previousElementSibling.querySelector('i').className = 'fas fa-star';
                        current = current.previousElementSibling;
                    }
                });
            });
        }

        // Size Chart Functions
        function openSizeChart() {
            const modal = document.getElementById('sizeChartModal');
            if (modal) {
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
        }

        function closeSizeChart() {
            const modal = document.getElementById('sizeChartModal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initImageZoom();
            initRatingStars();
            
            // Close size chart modal when clicking outside
            const modal = document.getElementById('sizeChartModal');
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        closeSizeChart();
                    }
                });
            }
            
            // Close with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeSizeChart();
                }
            });
            
            // Handle size selection for the form
            const sizeInputs = document.querySelectorAll('input[name="size"]');
            const selectedSizeInput = document.getElementById('selectedSize');
            const addToCartForm = document.getElementById('addToCartForm');
            
            // Set initial selected size if any size is pre-selected
            sizeInputs.forEach(input => {
                if (input.checked) {
                    selectedSizeInput.value = input.value;
                }
                
                input.addEventListener('change', function() {
                    if (this.checked) {
                        selectedSizeInput.value = this.value;
                    }
                });
            });
            
            // Validate size selection before form submission
            if (addToCartForm) {
                addToCartForm.addEventListener('submit', function(e) {
                    const selectedSize = selectedSizeInput.value;
                    if (!selectedSize) {
                        e.preventDefault();
                        alert('Please select a size before adding to cart.');
                        // Highlight size selection area
                        const sizeSection = document.querySelector('.size-section');
                        if (sizeSection) {
                            sizeSection.style.border = '2px solid red';
                            sizeSection.style.padding = '10px';
                            sizeSection.style.borderRadius = '8px';
                            setTimeout(() => {
                                sizeSection.style.border = '';
                                sizeSection.style.padding = '';
                            }, 3000);
                        }
                        return false;
                    }
                    return true;
                });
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
        });
    </script>
</body>
</html>