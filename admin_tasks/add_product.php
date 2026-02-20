<?php
session_start();
require_once '../config.php';

// Check if user is admin
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

$categories = getProductCategories();
$message = '';

// Handle form submission
if ($_POST) {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? '';
    $image_url = ''; // We'll handle this differently now
    $category = $_POST['category'] ?? '';
    $stock_quantity = $_POST['stock_quantity'] ?? '';
    $sizes = $_POST['sizes'] ?? [];

    // Validation
    if (empty($name) || empty($price) || empty($category)) {
        $message = '<div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i>Please fill in all required fields.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif (!is_numeric($price) || $price <= 0) {
        $message = '<div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i>Please enter a valid price.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif (!is_numeric($stock_quantity) || $stock_quantity < 0) {
        $message = '<div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i>Please enter a valid stock quantity.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } else {
        // Handle new category if "other" is selected
        if ($category === 'other' && !empty($_POST['new_category'])) {
            $category = trim($_POST['new_category']);
        }

        // Handle file upload
        $uploaded_image_path = '';
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $upload_result = handleImageUpload($_FILES['product_image']);
            if ($upload_result['success']) {
                $uploaded_image_path = $upload_result['file_path'];
            } else {
                $message = '<div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i>' . $upload_result['message'] . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
            }
        }

        // If we have an uploaded image or no upload error occurred, proceed
        if (empty($message) || $uploaded_image_path) {
            // Use uploaded image path or empty string
            $image_url = $uploaded_image_path;
            
            // Add the product
            $result = addProduct($name, $description, $price, $image_url, $category, $stock_quantity, $sizes);
            
            if ($result) {
                $message = '<div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i>Product added successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
                // Clear form
                $_POST = [];
            } else {
                $message = '<div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i>Failed to add product. Please try again.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
            }
        }
    }
}

// Function to handle image upload
function handleImageUpload($file) {
    $upload_dir = '../uploads/products/';
    
    // Create upload directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Validate file type
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $file_type = $file['type'];
    
    if (!in_array($file_type, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Please upload JPG, PNG, GIF, or WEBP images only.'];
    }
    
    // Validate file size (5MB max)
    $max_size = 5 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File size too large. Maximum size is 5MB.'];
    }
    
    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $file_extension;
    $file_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        // Return relative path for database storage
        return ['success' => true, 'file_path' => 'uploads/products/' . $filename];
    } else {
        return ['success' => false, 'message' => 'Failed to upload image. Please try again.'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Add Product - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;900&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #e74c3c;
            --accent: #f39c12;
            --light-bg: #f8f9fa;
            --card-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .form-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .main-card {
            border: none;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-top: 2rem;
            margin-bottom: 2rem;
        }
        
        .card-header-custom {
            background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);
            color: white;
            padding: 2rem;
            border-bottom: none;
        }
        
        .card-body-custom {
            padding: 2.5rem;
            background: white;
        }
        
        .navbar-brand {
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            font-size: 1.8rem;
            color: white !important;
        }
        
        .navbar-brand span {
            color: var(--secondary);
        }
        
        .preview-container {
            border: 2px dashed #dee2e6;
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            background: var(--light-bg);
            transition: all 0.3s ease;
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .preview-container:hover {
            border-color: var(--primary);
        }
        
        .preview-image {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
        }
        
        .size-option {
            display: inline-block;
            margin: 5px;
        }
        
        .size-checkbox {
            display: none;
        }
        
        .size-label {
            display: inline-block;
            padding: 12px 20px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            min-width: 70px;
            text-align: center;
        }
        
        .size-checkbox:checked + .size-label {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: scale(1.05);
        }
        
        .size-label:hover {
            border-color: var(--primary);
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(44, 62, 80, 0.1);
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44, 62, 80, 0.3);
        }
        
        .btn-secondary-custom {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-upload {
            background: linear-gradient(135deg, var(--secondary) 0%, #c0392b 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-upload:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(231, 76, 60, 0.3);
        }
        
        .upload-area {
            border: 2px dashed #007bff;
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
            background: #f8f9ff;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .upload-area:hover {
            background: #e3f2fd;
            border-color: var(--primary);
        }
        
        .upload-area.dragover {
            background: #e3f2fd;
            border-color: var(--primary);
            transform: scale(1.02);
        }
        
        .progress-bar-custom {
            background: linear-gradient(135deg, var(--secondary) 0%, #c0392b 100%);
        }
        
        .section-title {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light-bg);
        }
        
        @media (max-width: 768px) {
            .card-body-custom {
                padding: 1.5rem;
            }
            
            .size-label {
                padding: 10px 15px;
                min-width: 60px;
                font-size: 0.9rem;
            }
        }
        
        .form-control {
    font-family: 'Segoe UI Emoji', 'Apple Color Emoji', 'Noto Color Emoji', sans-serif;
}

#description {
    font-family: 'Segoe UI Emoji', 'Apple Color Emoji', 'Noto Color Emoji', sans-serif;
    line-height: 1.6;
}
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-crown me-2"></i>Hustle<span>Hood</span>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../admin.php">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="form-container">
            <?php echo $message; ?>
            
            <div class="main-card">
                <div class="card-header-custom">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="mb-2"><i class="fas fa-plus-circle me-3"></i>Add New Product</h1>
                            <p class="mb-0 opacity-75">Fill in the details below to add a new product to your store</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="feature-icon">
                                <i class="fas fa-tshirt"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card-body-custom">
                    <form method="POST" id="productForm" enctype="multipart/form-data">
                        <!-- Basic Information -->
                        <div class="mb-5">
                            <h3 class="section-title">
                                <i class="fas fa-info-circle me-2"></i>Basic Information
                            </h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label for="name" class="form-label fw-bold">Product Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required
                                               placeholder="Enter product name">
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="price" class="form-label fw-bold">Price (Tk) *</label>
                                        <input type="number" class="form-control" id="price" name="price" 
                                               step="0.01" min="0" value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>" required
                                               placeholder="0.00">
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="category" class="form-label fw-bold">Category *</label>
                                        <select class="form-select" id="category" name="category" required>
                                            <option value="">Select a category</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat); ?>" 
                                                    <?php echo (($_POST['category'] ?? '') == $cat) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat); ?>
                                                </option>
                                            <?php endforeach; ?>
                                            <option value="other" <?php echo (($_POST['category'] ?? '') == 'other') ? 'selected' : ''; ?>>Other (specify below)</option>
                                        </select>
                                        <input type="text" class="form-control mt-2" id="newCategory" name="new_category" 
                                               placeholder="Enter new category name"
                                               value="<?php echo htmlspecialchars($_POST['new_category'] ?? ''); ?>"
                                               style="display: <?php echo (($_POST['category'] ?? '') == 'other') ? 'block' : 'none'; ?>;">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label for="stock_quantity" class="form-label fw-bold">Stock Quantity *</label>
                                        <input type="number" class="form-control" id="stock_quantity" name="stock_quantity" 
                                               min="0" value="<?php echo htmlspecialchars($_POST['stock_quantity'] ?? '0'); ?>" required
                                               placeholder="0">
                                        <div class="form-text">
                                            <i class="fas fa-info-circle me-1"></i>Set to 0 for out of stock
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Product Image</label>
                                        
                                        <!-- File Upload -->
                                        <div class="upload-area" onclick="document.getElementById('product_image').click()">
                                            <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-3"></i>
                                            <h5>Click to Upload Image</h5>
                                            <p class="text-muted mb-2">or drag and drop here</p>
                                            <small class="text-muted">Supports: JPG, PNG, GIF, WEBP (Max 5MB)</small>
                                            <input type="file" class="d-none" id="product_image" name="product_image" accept="image/*">
                                        </div>
                                        
                                        <!-- Selected File Info -->
                                        <div id="fileInfo" class="mt-3" style="display: none;">
                                            <div class="alert alert-info d-flex align-items-center">
                                                <i class="fas fa-file-image me-2"></i>
                                                <div>
                                                    <strong id="fileName"></strong>
                                                    <small class="d-block text-muted" id="fileSize"></small>
                                                </div>
                                                <button type="button" class="btn-close ms-auto" onclick="clearFileSelection()"></button>
                                            </div>
                                        </div>

                                        <!-- Upload Progress -->
                                        <div id="uploadProgress" class="mt-3" style="display: none;">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar progress-bar-custom progress-bar-striped progress-bar-animated" 
                                                     role="progressbar" style="width: 0%"></div>
                                            </div>
                                            <small class="text-muted mt-1">Uploading image...</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Image Preview -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Image Preview</label>
                                <div class="preview-container">
                                    <div id="imagePreview" class="text-muted">
                                        <i class="fas fa-image fa-3x mb-3 opacity-50"></i>
                                        <p class="mb-0">No image selected</p>
                                        <small>Upload an image to see preview</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Size Selection -->
                        <div class="mb-5">
                            <h3 class="section-title">
                                <i class="fas fa-ruler-combined me-2"></i>Size Selection
                            </h3>
                            <div class="mb-3">
                                <label class="form-label fw-bold mb-3">Available Sizes *</label>
                                <div class="text-center">
                                    <?php
                                    $available_sizes = ['M', 'L', 'XL', 'XXL'];
                                    $selected_sizes = $_POST['sizes'] ?? [];
                                    foreach ($available_sizes as $size):
                                    ?>
                                    <div class="size-option">
                                        <input class="size-checkbox" type="checkbox" name="sizes[]" 
                                               value="<?php echo $size; ?>" 
                                               id="size_<?php echo $size; ?>"
                                               <?php echo in_array($size, $selected_sizes) ? 'checked' : ''; ?>>
                                        <label class="size-label" for="size_<?php echo $size; ?>">
                                            <?php echo $size; ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="form-text text-center mt-3">
                                    <i class="fas fa-info-circle me-1"></i>Select all sizes available for this product
                                </div>
                            </div>
                        </div>
                        
                        <!-- Description -->
                        <div class="mb-5">
                            <h3 class="section-title">
                                <i class="fas fa-align-left me-2"></i>Product Description
                            </h3>
                            <div class="mb-3">
                                <textarea class="form-control" id="description" name="description" 
          rows="5" placeholder="Enter detailed product description..."
          style="font-family: 'Segoe UI Emoji', 'Apple Color Emoji', sans-serif;">
<?php echo htmlspecialchars($_POST['description'] ?? ''); ?>
</textarea>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="d-grid gap-3 d-md-flex justify-content-md-end">
                            <button type="reset" class="btn btn-secondary-custom me-md-3" onclick="resetForm()">
                                <i class="fas fa-redo me-2"></i>Reset Form
                            </button>
                            <button type="submit" class="btn btn-primary-custom">
                                <i class="fas fa-plus-circle me-2"></i>Add Product
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // File upload handling
        const fileInput = document.getElementById('product_image');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const uploadProgress = document.getElementById('uploadProgress');
        const imagePreview = document.getElementById('imagePreview');
        const uploadArea = document.querySelector('.upload-area');

        fileInput.addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                displayFileInfo(file);
                previewImage(file);
            }
        });

        // Drag and drop functionality
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                fileInput.files = e.dataTransfer.files;
                const file = e.dataTransfer.files[0];
                displayFileInfo(file);
                previewImage(file);
            }
        });

        function displayFileInfo(file) {
            fileName.textContent = file.name;
            fileSize.textContent = formatFileSize(file.size);
            fileInfo.style.display = 'block';
        }

        function clearFileSelection() {
            fileInput.value = '';
            fileInfo.style.display = 'none';
            imagePreview.innerHTML = `
                <i class="fas fa-image fa-3x mb-3 opacity-50"></i>
                <p class="mb-0">No image selected</p>
                <small>Upload an image to see preview</small>
            `;
        }

        function previewImage(file) {
            if (file.type.match('image.*')) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    imagePreview.innerHTML = `
                        <img src="${e.target.result}" class="preview-image" alt="Preview">
                        <p class="mt-2 mb-0">Image Preview</p>
                        <small>${file.name}</small>
                    `;
                };
                
                reader.readAsDataURL(file);
            }
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // New category input
        document.getElementById('category').addEventListener('change', function() {
            const newCategoryInput = document.getElementById('newCategory');
            if (this.value === 'other') {
                newCategoryInput.style.display = 'block';
                newCategoryInput.required = true;
            } else {
                newCategoryInput.style.display = 'none';
                newCategoryInput.required = false;
            }
        });

        // Form validation
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const category = document.getElementById('category').value;
            const newCategory = document.getElementById('newCategory');
            const sizeCheckboxes = document.querySelectorAll('input[name="sizes[]"]:checked');
            
            // Validate category
            if (category === 'other') {
                if (!newCategory.value.trim()) {
                    e.preventDefault();
                    alert('Please enter a new category name.');
                    newCategory.focus();
                    return;
                }
            }
            
            // Validate sizes
            if (sizeCheckboxes.length === 0) {
                e.preventDefault();
                alert('Please select at least one size for the product.');
                return;
            }
            
            // Validate required fields
            const requiredFields = ['name', 'price', 'stock_quantity'];
            for (let field of requiredFields) {
                const element = document.getElementById(field);
                if (!element.value.trim()) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                    element.focus();
                    return;
                }
            }
            
            // Validate price is numeric
            const price = document.getElementById('price').value;
            if (isNaN(price) || parseFloat(price) <= 0) {
                e.preventDefault();
                alert('Please enter a valid price (greater than 0).');
                document.getElementById('price').focus();
                return;
            }
            
            // Validate stock quantity
            const stockQuantity = document.getElementById('stock_quantity').value;
            if (isNaN(stockQuantity) || parseInt(stockQuantity) < 0) {
                e.preventDefault();
                alert('Please enter a valid stock quantity (0 or greater).');
                document.getElementById('stock_quantity').focus();
                return;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Adding Product...';
            submitBtn.disabled = true;
            
            // Re-enable button after 8 seconds if form doesn't submit
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 8000);
        });

        function resetForm() {
            clearFileSelection();
            document.getElementById('imagePreview').innerHTML = `
                <i class="fas fa-image fa-3x mb-3 opacity-50"></i>
                <p class="mb-0">No image selected</p>
                <small>Upload an image to see preview</small>
            `;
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