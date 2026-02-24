<?php
/**
 * Test PHPMailer Setup
 * Run this script in browser: http://localhost/optovision_API/test_email.php
 */

require_once 'smtp_mailer.php';

echo "<h2>PHPMailer Setup Test</h2>";

// Check if files exist
$files = ['PHPMailer.php', 'SMTP.php', 'Exception.php'];
echo "<h3>1. Checking required files:</h3>";
foreach ($files as $file) {
    $exists = file_exists(__DIR__ . '/' . $file);
    echo "$file: " . ($exists ? "✅ Found" : "❌ Missing") . "<br>";
}

// Test sending email
echo "<br><h3>2. Testing email send:</h3>";

$testEmail = isset($_GET['email']) ? $_GET['email'] : 'tprem6565@gmail.com';
$testSubject = "OptoVision Test Email";
$testBody = "
<html>
<body style='font-family: Arial, sans-serif;'>
    <h2>Test Email from OptoVision</h2>
    <p>If you received this email, PHPMailer is working correctly!</p>
    <p>Test sent at: " . date('Y-m-d H:i:s') . "</p>
    <p>Best regards,<br>OptoVision Team</p>
</body>
</html>
";

echo "Sending test email to: $testEmail<br><br>";

try {
    $result = sendSmtpEmail($testEmail, $testSubject, $testBody);
    if ($result) {
        echo "✅ Email function returned success!<br>";
        echo "<br><b>Check your inbox (and spam folder) for the test email.</b><br>";
    } else {
        echo "❌ Email function returned false<br>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Show recent log
echo "<br><h3>3. Recent email status log:</h3>";
$statusLog = __DIR__ . '/email_logs/status_log.txt';
if (file_exists($statusLog)) {
    $lines = file($statusLog);
    $recent = array_slice($lines, -5); // Last 5 entries
    echo "<pre>" . implode("", $recent) . "</pre>";
} else {
    echo "No status log yet.";
}

echo "<br><br><a href='?email=" . urlencode($testEmail) . "'>Send another test</a>";
?>
