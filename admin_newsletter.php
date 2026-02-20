<?php
// admin_newsletter.php
require_once 'config.php';

// Protect page
if (!isAdmin()) {
    header('Location: index.php');
    exit();
}

// Messages to show in UI
function flash($msg, $type = 'info') {
    $_SESSION['newsletter_message'] = $msg;
    $_SESSION['message_type'] = $type;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Delete subscriber
    if (isset($_POST['delete_subscriber'])) {
        $id = intval($_POST['subscriber_id'] ?? 0);
        if ($id > 0 && deleteNewsletterSubscriber($id)) {
            flash('Subscriber deleted successfully!', 'success');
        } else {
            flash('Failed to delete subscriber.', 'danger');
        }
        header('Location: admin_newsletter.php');
        exit();
    }

    // Send newsletter
    if (isset($_POST['send_newsletter'])) {
        $subject = trim($_POST['newsletter_subject'] ?? '');
        $message = trim($_POST['newsletter_message'] ?? '');

        if ($subject === '' || $message === '') {
            flash('Please fill in both subject and message fields.', 'danger');
            header('Location: admin_newsletter.php');
            exit();
        }

        // Send emails
        $result = sendBulkNewsletterBrevo($subject, $message);

        if ($result['total'] === 0) {
            flash('No subscribers to send newsletter to.', 'warning');
        } else {
            if ($result['failed'] > 0) {
                $msg = "Newsletter sending completed! ✅ Sent: <strong>{$result['sent']}</strong>, Failed: <strong>{$result['failed']}</strong>, Total: <strong>{$result['total']}</strong>.";
                if (!empty($result['failed_emails'])) {
                    $failed_list = implode(', ', array_slice($result['failed_emails'], 0, 20));
                    $msg .= "<br><br><strong>Failed emails (first 20):</strong> {$failed_list}";
                }
                flash($msg, 'warning');
            } else {
                flash("✅ Newsletter sent successfully to all <strong>{$result['total']}</strong> subscribers using Brevo!", 'success');
            }
        }

        header('Location: admin_newsletter.php');
        exit();
    }
}

// Load data for page
$subscribers = getAllNewsletterSubscribers();
$subscriber_count = getNewsletterSubscriberCount();

$newsletter_message = $_SESSION['newsletter_message'] ?? '';
$message_type = $_SESSION['message_type'] ?? 'info';
unset($_SESSION['newsletter_message'], $_SESSION['message_type']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Newsletter Management - HustleHood</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #000000;
            --secondary: #ff3a3a;
            --accent: #ffd700;
            --light-bg: #f8f9fa;
            --card-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .main-container {
            background: white;
            border-radius: 20px;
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
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--card-shadow);
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 900;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }
        
        .card-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.5rem;
            font-weight: 700;
            font-size: 1.3rem;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        
        .btn-danger {
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-danger:hover {
            transform: scale(1.05);
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 0.2rem rgba(255, 58, 58, 0.25);
        }
        
        .table th {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            border: none;
            padding: 1rem;
        }
        
        .table td {
            padding: 1rem;
            vertical-align: middle;
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            padding: 1.2rem;
            margin-bottom: 2rem;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f1b0b7 100%);
            color: #721c24;
        }
        
        .alert-warning {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            color: #856404;
        }
        
        .preview-btn {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .preview-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.3);
        }
        
        .badge {
            font-size: 1rem;
            padding: 8px 16px;
            border-radius: 20px;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        @media (max-width: 768px) {
            .main-container {
                margin: 1rem;
                border-radius: 15px;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);">
        <div class="container">
            <a class="navbar-brand" href="admin.php">
                <i class="fas fa-crown me-2"></i>Hustle<span>Hood</span> Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="admin.php">
                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="main-container">
            <!-- Header Section -->
            <div class="p-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-5 fw-bold mb-2">
                            <i class="fas fa-newspaper me-3"></i>Newsletter Management
                        </h1>
                        <p class="lead mb-0">Send beautiful newsletters to your subscribers with Brevo</p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $subscriber_count; ?></div>
                            <div class="stat-label">
                                <i class="fas fa-users me-2"></i>Total Subscribers
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4">
                <!-- Alert Messages -->
                <?php if ($newsletter_message): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($message_type); ?> alert-dismissible fade show">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-<?php 
                                echo $message_type === 'success' ? 'check-circle' : 
                                     ($message_type === 'danger' ? 'exclamation-circle' : 
                                     ($message_type === 'warning' ? 'exclamation-triangle' : 'info-circle'));
                            ?> me-3 fa-2x"></i>
                            <div class="flex-grow-1">
                                <?php echo $newsletter_message; ?>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Send Newsletter Card -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-paper-plane me-2"></i>Send Newsletter
                    </div>
                    <div class="card-body p-4">
                        <form method="post" onsubmit="return confirmSend();">
                            <div class="row">
                                <div class="col-md-12 mb-4">
                                    <label class="form-label fw-bold">Subject *</label>
                                    <input name="newsletter_subject" id="newsletter_subject" class="form-control" 
                                           maxlength="200" required placeholder="Enter an engaging subject line...">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-12 mb-4">
                                    <label class="form-label fw-bold">Message *</label>
                                    <textarea name="newsletter_message" id="newsletter_message" class="form-control" 
                                              rows="8" required placeholder="Write your newsletter content here... HTML formatting is supported."></textarea>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>You can use HTML tags for formatting
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-warning mt-4">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-exclamation-triangle me-3 fa-2x"></i>
                                    <div>
                                        <strong>Important Notice:</strong> This newsletter will be sent to all 
                                        <span class="badge bg-primary"><?php echo $subscriber_count; ?></span> subscribers. 
                                        This action cannot be undone.
                                    </div>
                                </div>
                            </div>

                            <div class="action-buttons mt-4">
                                <button type="submit" name="send_newsletter" class="btn btn-success">
                                    <i class="fas fa-paper-plane me-2"></i>Send Newsletter Now
                                </button>
                                <button type="button" class="btn preview-btn" onclick="previewNewsletter()">
                                    <i class="fas fa-eye me-2"></i>Preview Email
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Subscribers Card -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fas fa-users me-2"></i>Subscriber List
                        </span>
                        <span class="badge bg-primary">
                            <?php echo $subscriber_count; ?> subscribers
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($subscribers)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Email Address</th>
                                            <th>Subscribed Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($subscribers as $s): ?>
                                            <tr>
                                                <td class="fw-bold">#<?php echo $s['id']; ?></td>
                                                <td>
                                                    <i class="fas fa-envelope me-2 text-muted"></i>
                                                    <?php echo htmlspecialchars($s['email']); ?>
                                                </td>
                                                <td>
                                                    <i class="fas fa-calendar me-2 text-muted"></i>
                                                    <?php echo date('M j, Y g:i A', strtotime($s['subscribed_at'])); ?>
                                                </td>
                                                <td>
                                                    <form method="post" style="display:inline" onsubmit="return confirm('Are you sure you want to remove this subscriber?');">
                                                        <input type="hidden" name="subscriber_id" value="<?php echo $s['id']; ?>">
                                                        <button name="delete_subscriber" class="btn btn-danger btn-sm">
                                                            <i class="fas fa-trash me-1"></i>Remove
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No Subscribers Yet</h4>
                                <p class="text-muted">Your newsletter subscribers will appear here once people subscribe.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function confirmSend(){
        const subject = document.getElementById('newsletter_subject').value.trim();
        const msg = document.getElementById('newsletter_message').value.trim();
        const subscriberCount = <?php echo $subscriber_count; ?>;
        
        if (!subject || !msg) {
            alert('Please fill in both subject and message fields.');
            return false;
        }
        
        if (subscriberCount === 0) {
            alert('No subscribers to send newsletter to.');
            return false;
        }
        
        return confirm(`📧 You are about to send this newsletter to ${subscriberCount} subscribers.\n\nSubject: ${subject}\n\nClick OK to continue or Cancel to review.`);
    }
    
    function previewNewsletter(){
        const subject = document.getElementById('newsletter_subject').value.trim();
        const msg = document.getElementById('newsletter_message').value.trim();
        
        if (!subject || !msg) { 
            alert('Please fill in both subject and message to preview.'); 
            return; 
        }
        
        const previewWindow = window.open('', '_blank');
        previewWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Preview: ${subject}</title>
                <style>
                    body { 
                        font-family: Arial, sans-serif; 
                        line-height: 1.6; 
                        color: #333; 
                        max-width: 600px; 
                        margin: 0 auto; 
                        padding: 20px;
                        background: #f4f4f4;
                    }
                    .email-container {
                        background: white;
                        border-radius: 10px;
                        overflow: hidden;
                        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    }
                    .email-header { 
                        background: #000; 
                        color: #fff; 
                        padding: 30px 20px; 
                        text-align: center; 
                    }
                    .email-content { 
                        padding: 30px; 
                    }
                    .email-footer { 
                        padding: 20px; 
                        background: #f8f9fa; 
                        font-size: 12px; 
                        color: #666; 
                        text-align: center; 
                        border-top: 1px solid #eee;
                    }
                </style>
            </head>
            <body>
                <div class="email-container">
                    <div class="email-header">
                        <h1>Hustle<span style="color: #ff3a3a;">Hood</span></h1>
                        <p>Premium Streetwear</p>
                    </div>
                    <div class="email-content">
                        ${msg.replace(/\n/g, '<br>')}
                    </div>
                    <div class="email-footer">
                        <p>You received this email because you subscribed to HustleHood newsletter.</p>
                        <p>&copy; ${new Date().getFullYear()} HustleHood. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
        `);
        previewWindow.document.close();
    }
    
    // Auto-dismiss alerts after 5 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            if (alert.classList.contains('show')) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        });
    }, 5000);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>