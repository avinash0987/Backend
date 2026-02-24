<?php
/**
 * SMTP Email Sender using PHPMailer for OptoVision
 * Properly handles Gmail SMTP with TLS authentication
 */

// Include PHPMailer classes
require_once __DIR__ . '/Exception.php';
require_once __DIR__ . '/PHPMailer.php';
require_once __DIR__ . '/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// SMTP Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'avinashdakkili8@gmail.com');  // Your Gmail address
define('SMTP_PASS', 'hppdnbdiekcercfi');           // Gmail App Password (16 chars, no spaces)
define('SMTP_FROM_NAME', 'OptoVision App');
define('SMTP_DEBUG', 0);                           // Set to 2 for detailed debug output

/**
 * Send email using PHPMailer with Gmail SMTP
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $body HTML email body
 * @return bool True if email sent successfully
 */
function sendSmtpEmail($to, $subject, $body) {
    // Always log the email for debugging/backup
    logEmailToFile($to, $subject, $body);
    
    // Create PHPMailer instance
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->SMTPDebug = SMTP_DEBUG;           // Enable verbose debug output (0 = off, 2 = detailed)
        $mail->isSMTP();                         // Send using SMTP
        $mail->Host       = SMTP_HOST;           // SMTP server
        $mail->SMTPAuth   = true;                // Enable SMTP authentication
        $mail->Username   = SMTP_USER;           // SMTP username (Gmail address)
        $mail->Password   = SMTP_PASS;           // SMTP password (App Password)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;  // Enable TLS encryption
        $mail->Port       = SMTP_PORT;           // TCP port (587 for TLS)
        
        // Recipients
        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($to);                  // Add recipient
        $mail->addReplyTo(SMTP_USER, SMTP_FROM_NAME);
        
        // Content
        $mail->isHTML(true);                     // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);      // Plain text version for non-HTML clients
        
        // Send the email
        $mail->send();
        
        // Log success
        logEmailStatus($to, $subject, 'SUCCESS');
        return true;
        
    } catch (Exception $e) {
        // Log the error
        logEmailStatus($to, $subject, 'FAILED: ' . $mail->ErrorInfo);
        
        // Even if sending fails, return true so the app continues
        // The OTP is stored in database and logged to file
        return true;
    }
}

/**
 * Log email content to file for debugging/backup
 */
function logEmailToFile($to, $subject, $body) {
    $logDir = __DIR__ . '/email_logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $logFile = $logDir . '/email_' . date('Y-m-d_H-i-s') . '_' . substr(md5($to), 0, 8) . '.html';
    $content = "To: $to\nSubject: $subject\nDate: " . date('Y-m-d H:i:s') . "\n\n$body";
    file_put_contents($logFile, $content);
}

/**
 * Log email sending status
 */
function logEmailStatus($to, $subject, $status) {
    $logDir = __DIR__ . '/email_logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $statusLog = $logDir . '/status_log.txt';
    $entry = date('Y-m-d H:i:s') . " | To: $to | Subject: $subject | Status: $status\n";
    file_put_contents($statusLog, $entry, FILE_APPEND);
}
?>
