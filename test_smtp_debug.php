<?php
/**
 * Debug SMTP Connection Test
 * Run in browser: http://localhost/optovision_API/test_smtp_debug.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>SMTP Debug Test</h2>";
echo "<pre>";

// Include PHPMailer classes
require_once __DIR__ . '/Exception.php';
require_once __DIR__ . '/PHPMailer.php';
require_once __DIR__ . '/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Configuration
$smtpHost = 'smtp.gmail.com';
$smtpPort = 587;
$smtpUser = 'avinashdakkili8@gmail.com';
$smtpPass = 'hppdnbdiekcercfi';  // Your App Password - remove spaces if any

$testEmail = isset($_GET['email']) ? $_GET['email'] : 'tprem6565@gmail.com';

echo "Testing SMTP connection to: $smtpHost:$smtpPort\n";
echo "From: $smtpUser\n";
echo "To: $testEmail\n";
echo "Password length: " . strlen($smtpPass) . " characters\n\n";

$mail = new PHPMailer(true);

try {
    // Enable FULL debug output
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;  // Show server communication
    $mail->Debugoutput = function($str, $level) {
        echo "DEBUG [$level]: $str\n";
    };
    
    $mail->isSMTP();
    $mail->Host = $smtpHost;
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUser;
    $mail->Password = $smtpPass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $smtpPort;
    
    // Set timeout
    $mail->Timeout = 30;
    
    $mail->setFrom($smtpUser, 'OptoVision Test');
    $mail->addAddress($testEmail);
    
    $mail->isHTML(true);
    $mail->Subject = 'SMTP Debug Test - ' . date('H:i:s');
    $mail->Body = '<h1>Test Email</h1><p>If you see this, SMTP is working!</p><p>Sent at: ' . date('Y-m-d H:i:s') . '</p>';
    
    echo "\n--- Attempting to send... ---\n\n";
    
    $mail->send();
    
    echo "\n\n✅ SUCCESS! Email sent to $testEmail\n";
    echo "Check your inbox (and spam folder).\n";
    
} catch (Exception $e) {
    echo "\n\n❌ FAILED!\n";
    echo "Error: " . $mail->ErrorInfo . "\n";
    echo "\nPossible causes:\n";
    echo "1. App Password is invalid or expired\n";
    echo "2. 2-Step Verification not enabled on Gmail account\n";
    echo "3. Firewall blocking port 587\n";
    echo "4. Gmail account has security restrictions\n\n";
    echo "To fix: Go to https://myaccount.google.com/apppasswords and generate a new App Password\n";
}

echo "</pre>";
?>
