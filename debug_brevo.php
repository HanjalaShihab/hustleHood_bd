<?php
session_start();
require_once 'config.php';

if (!isAdmin()) {
    die("Admin access required.");
}

echo "<h1>Brevo Debug Test</h1>";

// Test 1: API Connection
$api_key = getenv('BREVO_API_KEY') ?: 'YOUR_BREVO_API_KEY';
$test_url = 'https://api.brevo.com/v3/account';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $test_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['accept: application/json', 'api-key: ' . $api_key]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($http_code === 200) {
    echo "✅ Brevo API Connected!<br>";
    $account_info = json_decode($response, true);
    echo "Account Plan: " . ($account_info['plan'][0]['type'] ?? 'Unknown') . "<br>";
} else {
    echo "❌ API Connection Failed (HTTP $http_code)<br>";
    echo "Response: " . htmlspecialchars($response) . "<br>";
    exit;
}

// Test 2: Check if sender is verified
echo "<hr><h3>Testing Sender Verification...</h3>";

$test_email = 'hanjalashihab1@gmail.com';
subscribeToNewsletter($test_email);

// Test sending with detailed error reporting
$test_data = [
    'sender' => [
        'name' => 'HustleHood',
        'email' => 'hanjalashihab1@gmail.com'
    ],
    'to' => [
        [
            'email' => $test_email,
            'name' => 'Test User'
        ]
    ],
    'subject' => 'Brevo Debug Test',
    'htmlContent' => '<p>This is a debug test email.</p>'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.brevo.com/v3/smtp/email');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($test_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'accept: application/json',
    'content-type: application/json',
    'api-key: ' . $api_key
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Send Test HTTP Code: $http_code<br>";
echo "Response: " . htmlspecialchars($response) . "<br>";

if ($http_code === 201) {
    echo "✅ Email sent successfully! Check your inbox.<br>";
} else {
    $error_data = json_decode($response, true);
    echo "❌ Email sending failed!<br>";
    echo "Error: " . ($error_data['message'] ?? 'Unknown error') . "<br>";
    
    if (isset($error_data['code'])) {
        echo "Error Code: " . $error_data['code'] . "<br>";
        
        // Common error codes
        $error_codes = [
            'unauthorized' => 'Invalid API key',
            'invalid_parameter' => 'Invalid sender email',
            'missing_parameter' => 'Required parameter missing',
            'sender_not_verified' => 'Sender email not verified in Brevo'
        ];
        
        if (isset($error_codes[$error_data['code']])) {
            echo "Meaning: " . $error_codes[$error_data['code']] . "<br>";
        }
    }
}

// Clean up
$pdo->prepare("DELETE FROM newsletter_subscribers WHERE email = ?")->execute([$test_email]);

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "1. Go to Brevo Dashboard → Senders & IPs<br>";
echo "2. Verify your sender email: hanjalashihab1@gmail.com<br>";
echo "3. Run this test again<br>";

echo "<br><a href='https://app.brevo.com/settings/keys/api' target='_blank' class='btn btn-primary'>Go to Brevo Senders</a>";
echo " <a href='real_test.php' class='btn btn-success'>Test Again</a>";
?>