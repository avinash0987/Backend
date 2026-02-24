<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'optovision');

// Include SMTP Mailer
require_once 'smtp_mailer.php';

// API response settings
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

// Create database connection
function getConnection() {
    // Suppress warnings and errors for mysqli
    mysqli_report(MYSQLI_REPORT_OFF);
    
    // Use @ to suppress the warning output
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        sendResponse(false, 'Database connection failed: ' . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Send JSON response
function sendResponse($success, $message, $data = null) {
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit();
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Generate OTP
function generateOTP($length = 6) {
    return str_pad(rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

// Send email using SMTP mailer
function sendEmail($to, $subject, $body) {
    return sendSmtpEmail($to, $subject, $body);
}

// Get POST data as JSON
function getPostData() {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    // Also try form data
    if (empty($data)) {
        $data = $_POST;
    }
    
    return $data;
}
?>
