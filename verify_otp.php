<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$email = isset($data['email']) ? trim($data['email']) : '';
$otp = isset($data['otp']) ? trim($data['otp']) : '';
$type = isset($data['type']) ? $data['type'] : 'verification'; // 'verification' or 'password_reset'

// Validate inputs
if (empty($email) || empty($otp)) {
    sendResponse(false, 'Email and OTP are required');
}

// Connect to database
$conn = getConnection();

// Get user
$stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, 'User not found');
}

$user = $result->fetch_assoc();

// Verify OTP
$stmt = $conn->prepare("SELECT code, expiry FROM verification_codes WHERE user_id = ? ORDER BY expiry DESC LIMIT 1");
$stmt->bind_param("i", $user['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, 'No verification code found. Please request a new one.');
}

$codeData = $result->fetch_assoc();

// Check if OTP matches
if ($codeData['code'] !== $otp) {
    sendResponse(false, 'Invalid verification code');
}

// Check if OTP expired
if (strtotime($codeData['expiry']) < time()) {
    sendResponse(false, 'Verification code has expired. Please request a new one.');
}

// OTP verified - update user or allow password reset
if ($type === 'verification') {
    // Mark user as verified
    $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user['user_id']);
    $stmt->execute();
    
    // Delete used OTP
    $stmt = $conn->prepare("DELETE FROM verification_codes WHERE user_id = ?");
    $stmt->bind_param("i", $user['user_id']);
    $stmt->execute();
    
    sendResponse(true, 'Email verified successfully', [
        'user_id' => $user['user_id']
    ]);
} else {
    // Password reset - return token for reset
    sendResponse(true, 'OTP verified. You can now reset your password.', [
        'user_id' => $user['user_id'],
        'reset_allowed' => true
    ]);
}

$stmt->close();
$conn->close();
?>
