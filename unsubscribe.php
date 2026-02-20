<?php
session_start();
require_once 'config.php';

$message = '';
$email = $_GET['email'] ?? '';

if ($_POST && isset($_POST['email'])) {
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    
    if ($email) {
        $result = unsubscribeFromNewsletter($email);
        if ($result) {
            $message = '<div class="alert alert-success">You have been successfully unsubscribed from our newsletter.</div>';
        } else {
            $message = '<div class="alert alert-danger">Error unsubscribing. Please try again or contact support.</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Please enter a valid email address.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unsubscribe - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .unsubscribe-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="unsubscribe-card p-5">
                    <div class="text-center mb-4">
                        <a class="navbar-brand" href="index.php" style="font-size: 2rem; color: #000; text-decoration: none;">
                            Hustle<span style="color: #ff3a3a;">Hood</span>
                        </a>
                        <h2 class="mt-3">Unsubscribe from Newsletter</h2>
                        <p class="text-muted">We're sorry to see you go!</p>
                    </div>

                    <?php echo $message; ?>

                    <?php if (!$message || strpos($message, 'success') === false): ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($email); ?>" required 
                                   placeholder="Enter your email address">
                        </div>
                        <button type="submit" class="btn btn-danger w-100">
                            <i class="fas fa-envelope me-2"></i>Unsubscribe
                        </button>
                    </form>
                    <?php endif; ?>

                    <div class="text-center mt-4">
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-home me-2"></i>Back to Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>