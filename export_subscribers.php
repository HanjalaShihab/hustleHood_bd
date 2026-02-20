<?php
session_start();
require_once 'config.php';

// Check if user is admin
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

// Get all subscribers
$subscribers = getAllNewsletterSubscribers();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=hustlehood_subscribers_' . date('Y-m-d') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add CSV headers
fputcsv($output, ['ID', 'Email', 'Subscribed Date']);

// Add subscriber data
foreach ($subscribers as $subscriber) {
    fputcsv($output, [
        $subscriber['id'],
        $subscriber['email'],
        $subscriber['subscribed_at']
    ]);
}

fclose($output);
exit();